<?php

declare(strict_types=1);

namespace App\Services\Docs;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use ReflectionClass;

/**
 * Extrae reglas de validación, autorizaciones, vistas Inertia y reglas de negocio usando el AST de PHP.
 */
class PhpAstValidationExtractor
{
    private Parser $parser;

    private NodeFinder $finder;

    private Standard $printer;

    /** @var array<string, array<int, Node\Stmt>> */
    private array $astCache = [];

    public function __construct(
        private readonly RuleTranslator $translator,
    ) {
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
        $this->finder = new NodeFinder();
        $this->printer = new Standard();
    }

    /**
     * Extrae la información de validación de una clase FormRequest.
     *
     * @return array<string, mixed>|null
     */
    public function extractFormRequest(string $className): ?array
    {
        if (!class_exists($className)) {
            return null;
        }

        $reflection = new ReflectionClass($className);
        $filePath = $reflection->getFileName();
        if (!$filePath || !is_file($filePath)) {
            return null;
        }

        $ast = $this->parseFile($filePath);
        if ($ast === []) {
            return null;
        }

        $methods = $this->indexMethods($ast);

        $rulesData = isset($methods['rules'])
            ? $this->extractRulesFromReturnArray($methods['rules'], $filePath)
            : [];

        $messages = isset($methods['messages'])
            ? $this->extractKeyValueStringsFromMethod($methods['messages'])
            : [];

        $attributes = isset($methods['attributes'])
            ? $this->extractKeyValueStringsFromMethod($methods['attributes'])
            : [];

        $authorizeInfo = isset($methods['authorize'])
            ? [
                'line' => $methods['authorize']->getStartLine(),
                'expression' => $this->summarizeMethodBody($methods['authorize']),
            ]
            : null;

        $prepareInfo = isset($methods['prepareForValidation'])
            ? [
                'startLine' => $methods['prepareForValidation']->getStartLine(),
                'endLine' => $methods['prepareForValidation']->getEndLine(),
            ]
            : null;

        $businessChecks = [];
        foreach (['withValidator', 'after', 'rules'] as $hook) {
            if (isset($methods[$hook])) {
                $businessChecks = array_merge(
                    $businessChecks,
                    $this->extractBusinessChecks($methods[$hook], $filePath)
                );
            }
        }

        return [
            'class' => $className,
            'file' => $this->relativePath($filePath),
            'authorize' => $authorizeInfo,
            'prepareForValidation' => $prepareInfo,
            'rules' => $rulesData,
            'messages' => $messages,
            'attributes' => $attributes,
            'businessChecks' => $businessChecks,
        ];
    }

    /**
     * Extrae validaciones inline, vistas Inertia, autorizaciones y llamadas de negocio de un método de controlador.
     *
     * @return array<string, mixed>
     */
    public function extractControllerMethod(string $controllerClass, string $methodName): array
    {
        $empty = [
            'file' => null,
            'startLine' => null,
            'endLine' => null,
            'inertiaViews' => [],
            'inlineValidations' => [],
            'businessChecks' => [],
            'serviceChecks' => [],
            'formRequestClass' => null,
        ];

        if (!class_exists($controllerClass)) {
            return $empty;
        }

        $reflection = new ReflectionClass($controllerClass);
        if (!$reflection->hasMethod($methodName)) {
            return $empty;
        }

        $methodRef = $reflection->getMethod($methodName);
        $filePath = $methodRef->getFileName();
        if (!$filePath || !is_file($filePath)) {
            return $empty;
        }

        $ast = $this->parseFile($filePath);
        $methods = $this->indexMethods($ast);
        $methodNode = $methods[$methodName] ?? null;

        if (!$methodNode) {
            return $empty;
        }

        $formRequestClass = $this->detectFormRequestParameter($methodRef);
        $inlineValidations = $this->extractInlineValidations($methodNode, $filePath);
        $inertiaViews = $this->extractInertiaViews($methodNode);
        $businessChecks = $this->extractBusinessChecks($methodNode, $filePath);
        $serviceChecks = $this->extractInjectedServiceChecks($methodRef, $methodNode);

        return [
            'file' => $this->relativePath($filePath),
            'startLine' => $methodNode->getStartLine(),
            'endLine' => $methodNode->getEndLine(),
            'inertiaViews' => $inertiaViews,
            'inlineValidations' => $inlineValidations,
            'businessChecks' => $businessChecks,
            'serviceChecks' => $serviceChecks,
            'formRequestClass' => $formRequestClass,
        ];
    }

    /**
     * Extrae middlewares declarados mediante HasMiddleware::middleware() en un controlador.
     *
     * @return array<int, array{middleware: string, only: array<int, string>|null, except: array<int, string>|null}>
     */
    public function extractControllerMiddlewares(string $controllerClass): array
    {
        if (!class_exists($controllerClass) || !method_exists($controllerClass, 'middleware')) {
            return [];
        }

        try {
            $reflection = new ReflectionClass($controllerClass);
            if (!$reflection->implementsInterface(\Illuminate\Routing\Controllers\HasMiddleware::class)) {
                return [];
            }

            $items = $controllerClass::middleware();
            $result = [];

            foreach ($items as $item) {
                if (is_string($item)) {
                    $result[] = ['middleware' => $item, 'only' => null, 'except' => null];
                } elseif ($item instanceof \Illuminate\Routing\Controllers\Middleware) {
                    $mw = is_string($item->middleware) ? $item->middleware : '';
                    if ($mw !== '') {
                        $result[] = [
                            'middleware' => $mw,
                            'only' => $item->only ?: null,
                            'except' => $item->except ?: null,
                        ];
                    }
                }
            }

            return $result;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Extrae información de Policies en app/Policies/.
     *
     * @return array<string, array<string, mixed>>
     */
    public function extractPolicies(): array
    {
        $policyDir = app_path('Policies');
        if (!is_dir($policyDir)) {
            return [];
        }

        $policies = [];
        foreach (glob($policyDir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $filePath) {
            $ast = $this->parseFile($filePath);
            $methods = $this->indexMethods($ast);
            $className = pathinfo($filePath, PATHINFO_FILENAME);

            $methodsInfo = [];
            foreach ($methods as $name => $node) {
                $methodsInfo[$name] = [
                    'startLine' => $node->getStartLine(),
                    'endLine' => $node->getEndLine(),
                    'summary' => $this->summarizeMethodBody($node),
                ];
            }

            $policies[$className] = [
                'file' => $this->relativePath($filePath),
                'methods' => $methodsInfo,
            ];
        }

        return $policies;
    }

    /**
     * @return array<int, Node\Stmt>
     */
    private function parseFile(string $filePath): array
    {
        if (isset($this->astCache[$filePath])) {
            return $this->astCache[$filePath];
        }

        $code = file_get_contents($filePath);
        if ($code === false) {
            return [];
        }

        try {
            $ast = $this->parser->parse($code) ?? [];
        } catch (\Throwable) {
            $ast = [];
        }

        $this->astCache[$filePath] = $ast;

        return $ast;
    }

    /**
     * @param  array<int, Node\Stmt>  $ast
     * @return array<string, ClassMethod>
     */
    private function indexMethods(array $ast): array
    {
        /** @var array<int, ClassMethod> $nodes */
        $nodes = $this->finder->findInstanceOf($ast, ClassMethod::class);
        $indexed = [];

        foreach ($nodes as $node) {
            $indexed[$node->name->toString()] = $node;
        }

        return $indexed;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extractRulesFromReturnArray(ClassMethod $method, string $filePath): array
    {
        $rules = [];
        /** @var array<int, Node\Stmt\Return_> $returns */
        $returns = $this->finder->findInstanceOf($method, Node\Stmt\Return_::class);

        foreach ($returns as $returnNode) {
            if ($returnNode->expr instanceof Array_) {
                $rules = array_merge($rules, $this->parseRuleArray($returnNode->expr, $filePath));
            }
        }

        if ($rules === []) {
            /** @var array<int, Array_> $arrays */
            $arrays = $this->finder->findInstanceOf($method, Array_::class);
            foreach ($arrays as $arrayNode) {
                $parsed = $this->parseRuleArray($arrayNode, $filePath);
                if (count($parsed) > 0) {
                    $rules = $parsed;
                    break;
                }
            }
        }

        return $rules;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extractInlineValidations(ClassMethod $method, string $filePath): array
    {
        $validations = [];

        /** @var array<int, MethodCall> $methodCalls */
        $methodCalls = $this->finder->findInstanceOf($method, MethodCall::class);
        foreach ($methodCalls as $call) {
            if (!$call->name instanceof Node\Identifier) {
                continue;
            }

            $callName = $call->name->toString();
            if ($callName !== 'validate') {
                continue;
            }

            $rulesArg = $call->args[0]->value ?? null;
            $messagesArg = $call->args[1]->value ?? null;

            $rules = $rulesArg instanceof Array_
                ? $this->parseRuleArray($rulesArg, $filePath)
                : [];

            $messages = $messagesArg instanceof Array_
                ? $this->parseStringArray($messagesArg)
                : [];

            $validations[] = [
                'source' => $this->printer->prettyPrintExpr($call->var) . '->validate()',
                'file' => $this->relativePath($filePath),
                'startLine' => $call->getStartLine(),
                'endLine' => $call->getEndLine(),
                'rules' => $rules,
                'messages' => $messages,
            ];
        }

        /** @var array<int, StaticCall> $staticCalls */
        $staticCalls = $this->finder->findInstanceOf($method, StaticCall::class);
        foreach ($staticCalls as $call) {
            if (!$call->name instanceof Node\Identifier) {
                continue;
            }

            $className = $call->class instanceof Node\Name ? $call->class->toString() : '';
            if ($className !== 'Validator' || $call->name->toString() !== 'make') {
                continue;
            }

            $rulesArg = $call->args[1]->value ?? null;
            $messagesArg = $call->args[2]->value ?? null;

            $validations[] = [
                'source' => 'Validator::make()',
                'file' => $this->relativePath($filePath),
                'startLine' => $call->getStartLine(),
                'endLine' => $call->getEndLine(),
                'rules' => $rulesArg instanceof Array_ ? $this->parseRuleArray($rulesArg, $filePath) : [],
                'messages' => $messagesArg instanceof Array_ ? $this->parseStringArray($messagesArg) : [],
            ];
        }

        return $validations;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseRuleArray(Array_ $arrayNode, string $filePath): array
    {
        $parsed = [];

        foreach ($arrayNode->items as $item) {
            if (!$item instanceof ArrayItem || !$item->key instanceof String_) {
                continue;
            }

            $field = $item->key->value;
            $rawValue = $this->printer->prettyPrintExpr($item->value);
            $rulesList = $this->translator->splitRules($rawValue);

            $parsed[] = [
                'field' => $field,
                'raw' => $rawValue,
                'rules' => $rulesList,
                'required' => $this->translator->requirementLabel($rulesList),
                'description' => $this->translator->translateList($rulesList),
                'file' => $this->relativePath($filePath),
                'line' => $item->getStartLine(),
            ];
        }

        return $parsed;
    }

    /**
     * @return array<string, string>
     */
    private function extractKeyValueStringsFromMethod(ClassMethod $method): array
    {
        /** @var array<int, Node\Stmt\Return_> $returns */
        $returns = $this->finder->findInstanceOf($method, Node\Stmt\Return_::class);

        foreach ($returns as $returnNode) {
            if ($returnNode->expr instanceof Array_) {
                return $this->parseStringArray($returnNode->expr);
            }
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private function parseStringArray(Array_ $arrayNode): array
    {
        $result = [];

        foreach ($arrayNode->items as $item) {
            if (!$item instanceof ArrayItem || !$item->key instanceof String_) {
                continue;
            }

            if ($item->value instanceof String_) {
                $result[$item->key->value] = $item->value->value;
            } else {
                $result[$item->key->value] = $this->printer->prettyPrintExpr($item->value);
            }
        }

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private function extractInertiaViews(ClassMethod $method): array
    {
        $views = [];
        /** @var array<int, StaticCall> $staticCalls */
        $staticCalls = $this->finder->findInstanceOf($method, StaticCall::class);

        foreach ($staticCalls as $call) {
            $className = $call->class instanceof Node\Name ? $call->class->toString() : '';
            $methodName = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

            if ($className === 'Inertia' && $methodName === 'render') {
                $firstArg = $call->args[0]->value ?? null;
                if ($firstArg instanceof String_) {
                    $views[] = $firstArg->value;
                }
            }
        }

        return array_values(array_unique($views));
    }

    /**
     * Detecta validaciones de negocio: ValidationException, abort_if, abort_unless, authorize.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractBusinessChecks(ClassMethod $method, string $filePath): array
    {
        $checks = [];
        $relFile = $this->relativePath($filePath);

        /** @var array<int, StaticCall> $staticCalls */
        $staticCalls = $this->finder->findInstanceOf($method, StaticCall::class);
        foreach ($staticCalls as $call) {
            $className = $call->class instanceof Node\Name ? $call->class->toString() : '';
            $methodName = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

            if ($className === 'ValidationException' && $methodName === 'withMessages') {
                $checks[] = [
                    'type' => 'ValidationException',
                    'detail' => $this->printer->prettyPrintExpr($call),
                    'file' => $relFile,
                    'line' => $call->getStartLine(),
                ];
            } elseif ($className === 'Gate' && in_array($methodName, ['authorize', 'allows', 'denies'], true)) {
                $checks[] = [
                    'type' => "Gate::{$methodName}",
                    'detail' => $this->printer->prettyPrintExpr($call),
                    'file' => $relFile,
                    'line' => $call->getStartLine(),
                ];
            }
        }

        /** @var array<int, Node\Expr\FuncCall> $funcCalls */
        $funcCalls = $this->finder->findInstanceOf($method, Node\Expr\FuncCall::class);
        foreach ($funcCalls as $call) {
            $fnName = $call->name instanceof Node\Name ? $call->name->toString() : '';
            if (in_array($fnName, ['abort_if', 'abort_unless', 'abort'], true)) {
                $checks[] = [
                    'type' => $fnName,
                    'detail' => $this->singleLine($this->printer->prettyPrintExpr($call)),
                    'file' => $relFile,
                    'line' => $call->getStartLine(),
                ];
            }
        }

        /** @var array<int, MethodCall> $methodCalls */
        $methodCalls = $this->finder->findInstanceOf($method, MethodCall::class);
        foreach ($methodCalls as $call) {
            $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
            if ($name === 'authorize') {
                $checks[] = [
                    'type' => '$this->authorize()',
                    'detail' => $this->singleLine($this->printer->prettyPrintExpr($call)),
                    'file' => $relFile,
                    'line' => $call->getStartLine(),
                ];
            }
        }

        return $checks;
    }

    /**
     * Inspecciona servicios inyectados en el método del controlador para detectar ValidationException o abort_if.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractInjectedServiceChecks(\ReflectionMethod $methodRef, ClassMethod $methodNode): array
    {
        $serviceChecks = [];

        foreach ($methodRef->getParameters() as $param) {
            $type = $param->getType();
            if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
                continue;
            }

            $serviceClass = $type->getName();
            if (!str_starts_with($serviceClass, 'App\\Services\\') && !str_starts_with($serviceClass, 'App\\Actions\\')) {
                continue;
            }

            if (!class_exists($serviceClass)) {
                continue;
            }

            $serviceRef = new ReflectionClass($serviceClass);
            $serviceFile = $serviceRef->getFileName();
            if (!$serviceFile || !is_file($serviceFile)) {
                continue;
            }

            $serviceAst = $this->parseFile($serviceFile);
            $serviceMethods = $this->indexMethods($serviceAst);

            foreach ($serviceMethods as $sMethodName => $sMethodNode) {
                if (str_starts_with($sMethodName, '__')) {
                    continue;
                }

                $checks = $this->extractBusinessChecks($sMethodNode, $serviceFile);
                if ($checks !== []) {
                    $serviceChecks[] = [
                        'service' => class_basename($serviceClass) . "::{$sMethodName}()",
                        'checks' => $checks,
                    ];
                }
            }
        }

        return $serviceChecks;
    }

    private function detectFormRequestParameter(\ReflectionMethod $methodRef): ?string
    {
        foreach ($methodRef->getParameters() as $param) {
            $type = $param->getType();
            if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
                continue;
            }

            $className = $type->getName();
            if (is_subclass_of($className, \Illuminate\Foundation\Http\FormRequest::class)) {
                return $className;
            }
        }

        return null;
    }

    private function summarizeMethodBody(ClassMethod $method): string
    {
        $printed = $this->printer->prettyPrint($method->stmts ?? []);

        return $this->singleLine($printed, 220);
    }

    private function singleLine(string $text, int $limit = 180): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($text)) ?? '';

        if (mb_strlen($collapsed) > $limit) {
            return mb_substr($collapsed, 0, $limit - 3) . '...';
        }

        return $collapsed;
    }

    private function relativePath(string $absolutePath): string
    {
        $base = str_replace('\\', '/', base_path()) . '/';
        $normalized = str_replace('\\', '/', $absolutePath);

        if (str_starts_with($normalized, $base)) {
            return substr($normalized, strlen($base));
        }

        return $normalized;
    }
}
