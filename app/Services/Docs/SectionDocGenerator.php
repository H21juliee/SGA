<?php

declare(strict_types=1);

namespace App\Services\Docs;

use Illuminate\Support\Facades\File;

/**
 * Genera archivos Markdown de documentación técnica y funcional por cada sección del sistema.
 */
class SectionDocGenerator
{
    public function __construct(
        private readonly RouteSectionExtractor $routeExtractor,
        private readonly PhpAstValidationExtractor $astExtractor,
        private readonly SystemLabels $labels,
    ) {
    }

    /**
     * Genera la documentación para todas las secciones (o una filtrada) en la carpeta destino.
     *
     * @return array<int, array{section: string, file: string, routes: int, rules: int}>
     */
    public function generate(string $outputDir, ?string $filterSection = null): array
    {
        $sections = $this->routeExtractor->extractGroupedBySection($filterSection);
        $policies = $this->astExtractor->extractPolicies();

        File::ensureDirectoryExists($outputDir);

        $summary = [];

        foreach ($sections as $sectionKey => $routes) {
            $analyzedRoutes = $this->analyzeSectionRoutes($routes);
            $markdown = $this->renderSectionMarkdown($sectionKey, $analyzedRoutes, $policies);

            $filePath = $outputDir . DIRECTORY_SEPARATOR . $sectionKey . '.md';
            File::put($filePath, $markdown);

            $rulesCount = $this->countRules($analyzedRoutes);
            $summary[] = [
                'section' => $sectionKey,
                'file' => $filePath,
                'routes' => count($analyzedRoutes),
                'rules' => $rulesCount,
            ];
        }

        if ($filterSection === null || $filterSection === '') {
            File::put(
                $outputDir . DIRECTORY_SEPARATOR . 'README.md',
                $this->renderIndexMarkdown($summary)
            );
        }

        return $summary;
    }

    /**
     * @param  array<int, array<string, mixed>>  $routes
     * @return array<int, array<string, mixed>>
     */
    private function analyzeSectionRoutes(array $routes): array
    {
        $analyzed = [];

        foreach ($routes as $route) {
            $controllerInfo = $route['controller'] !== '' && $route['method'] !== ''
                ? $this->astExtractor->extractControllerMethod($route['controller'], $route['method'])
                : [];

            $formRequestInfo = null;
            if (!empty($controllerInfo['formRequestClass'])) {
                $formRequestInfo = $this->astExtractor->extractFormRequest($controllerInfo['formRequestClass']);
            }

            $analyzed[] = [
                'route' => $route,
                'controller' => $controllerInfo,
                'formRequest' => $formRequestInfo,
            ];
        }

        return $analyzed;
    }

    /**
     * @param  array<int, array<string, mixed>>  $analyzedRoutes
     * @param  array<string, array<string, mixed>>  $policies
     */
    private function renderSectionMarkdown(string $sectionKey, array $analyzedRoutes, array $policies): string
    {
        $meta = $this->labels->sectionMeta($sectionKey);
        $allPermissionLabels = [];
        $allViews = [];
        $relatedPolicies = $this->matchPolicies($sectionKey, $policies);

        foreach ($analyzedRoutes as $item) {
            foreach ($item['route']['permissions'] as $perm) {
                $allPermissionLabels[] = $this->labels->translatePermissionMiddleware($perm);
            }
            foreach ($item['controller']['inertiaViews'] ?? [] as $view) {
                $allViews[] = $view;
            }
        }

        $allPermissionLabels = array_values(array_unique($allPermissionLabels));
        $allViews = array_values(array_unique($allViews));

        $lines = [
            "# {$meta['title']}",
            '',
            '## 1. Resumen general',
            '',
            "- **Ubicación en el menú:** {$meta['menuPath']}",
            "- **Propósito:** {$meta['purpose']}",
            "- **Flujo en la interfaz:** {$meta['uiFlow']}",
            '- **Total de rutas:** ' . count($analyzedRoutes),
            '- **Permisos en el sistema:** ' . ($allPermissionLabels !== [] ? implode(', ', array_map(fn (string $p): string => "**{$p}**", $allPermissionLabels)) : 'Acceso autenticado o público según la ruta'),
            '- **Vistas Vue/Inertia asociadas:** ' . ($allViews !== [] ? implode(', ', array_map(fn (string $v): string => "`resources/js/Pages/{$v}.vue`", $allViews)) : 'Sin vistas Inertia directas (respuestas JSON / redirecciones)'),
        ];

        if ($relatedPolicies !== []) {
            $policyLabels = array_map(fn (string $pName): string => "`app/Policies/{$pName}.php`", array_keys($relatedPolicies));
            $lines[] = '- **Policies relacionadas:** ' . implode(', ', $policyLabels);
        }

        $uiDetails = $this->labels->uiSectionDetails($sectionKey);
        if ($uiDetails['uiActions'] !== []) {
            $lines[] = '';
            $lines[] = '## Qué hace cada acción en la interfaz';
            $lines[] = '';
            foreach ($uiDetails['uiActions'] as $action) {
                $lines[] = "### {$action['title']}";
                $lines[] = '';
                $lines[] = "- **Cuándo se usa:** {$action['when']}";
                $lines[] = '- **Pasos del usuario:**';
                foreach ($action['steps'] as $step) {
                    $lines[] = "  - {$step}";
                }
                $lines[] = "- **Resultado en pantalla:** {$action['result']}";
                $lines[] = '';
            }
        }

        $lines[] = '';
        $lines = array_merge(
            $lines,
            $this->renderProcessDiagram($meta, $analyzedRoutes, $allPermissionLabels, $relatedPolicies)
        );
        $lines[] = '## 3. Mapa de endpoints y permisos';
        $lines[] = '';
        $lines[] = '| Flujo / Acción | Método | URI | Permiso en el sistema | Controlador (líneas) |';
        $lines[] = '| --- | --- | --- | --- | --- |';

        foreach ($analyzedRoutes as $item) {
            $route = $item['route'];
            $ctrl = $item['controller'];
            $actionLabel = $this->labels->actionLabel($route['method'], $route['name']);
            $methods = implode(', ', $route['methods']);
            $perms = $this->formatPermissionsList($route['permissions']);
            $location = !empty($ctrl['file'])
                ? "`{$ctrl['file']}:L{$ctrl['startLine']}-L{$ctrl['endLine']}`"
                : "`{$route['controller']}@{$route['method']}`";

            $lines[] = '| ' . $this->escapeCell($actionLabel)
                . ' | `' . $methods . '`'
                . ' | `' . $route['uri'] . '`'
                . ' | ' . $this->escapeCell($perms)
                . ' | ' . $location . ' |';
        }

        $lines[] = '';
        $lines[] = '## 4. Validaciones por acción (a nivel de código)';
        $lines[] = '';

        $hasAnyValidation = false;

        foreach ($analyzedRoutes as $item) {
            $route = $item['route'];
            $ctrl = $item['controller'];
            $formRequest = $item['formRequest'];

            $inline = $ctrl['inlineValidations'] ?? [];
            $business = $ctrl['businessChecks'] ?? [];
            $serviceChecks = $ctrl['serviceChecks'] ?? [];

            if ($formRequest === null && $inline === [] && $business === [] && $serviceChecks === []) {
                continue;
            }

            $hasAnyValidation = true;
            $actionLabel = $this->labels->actionLabel($route['method'], $route['name']);
            $methods = implode(', ', $route['methods']);

            $lines[] = "### {$actionLabel} (`{$methods} {$route['uri']}`)";
            $lines[] = '';

            if ($route['permissions'] !== []) {
                $lines[] = '- **Permiso requerido:** ' . $this->formatPermissionsList($route['permissions']);
            }

            if ($formRequest !== null) {
                $lines = array_merge($lines, $this->renderFormRequestBlock($formRequest));
            }

            foreach ($inline as $inlineBlock) {
                $lines = array_merge($lines, $this->renderInlineValidationBlock($inlineBlock));
            }

            if ($business !== []) {
                $lines[] = '- **Validaciones de negocio / guardas en controlador:**';
                foreach ($business as $check) {
                    $lines[] = "  - `[{$check['type']}]` (`{$check['file']}:L{$check['line']}`): `" . $this->escapeInlineCode($check['detail']) . '`';
                }
            }

            if ($serviceChecks !== []) {
                $lines[] = '- **Validaciones en Servicios / Actions inyectados:**';
                foreach ($serviceChecks as $svc) {
                    foreach ($svc['checks'] as $check) {
                        $lines[] = "  - `{$svc['service']}` (`{$check['file']}:L{$check['line']}`): `" . $this->escapeInlineCode($check['detail']) . '`';
                    }
                }
            }

            $lines[] = '';
        }

        if (!$hasAnyValidation) {
            $lines[] = '> Esta sección no declara reglas de validación de entrada (`FormRequest` o `$request->validate`) en sus endpoints; su control principal recae en los permisos de acceso y consultas de lectura.';
            $lines[] = '';
        }

        if ($relatedPolicies !== []) {
            $lines[] = '## 5. Reglas de Policy detectadas';
            $lines[] = '';
            foreach ($relatedPolicies as $policyName => $policyData) {
                $lines[] = "### `{$policyName}` (`{$policyData['file']}`)";
                $lines[] = '';
                foreach ($policyData['methods'] as $pMethod => $pInfo) {
                    $lines[] = "- **`{$pMethod}()`** (`L{$pInfo['startLine']}-L{$pInfo['endLine']}`): `" . $this->escapeInlineCode($pInfo['summary']) . '`';
                }
                $lines[] = '';
            }
        }

        $guideNumber = $relatedPolicies !== [] ? '6' : '5';
        $lines = array_merge(
            $lines,
            $this->renderPresentationGuide($guideNumber, $meta, $analyzedRoutes, $allPermissionLabels, $relatedPolicies)
        );

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $formRequest
     * @return array<int, string>
     */
    private function renderFormRequestBlock(array $formRequest): array
    {
        $lines = [
            "- **FormRequest:** `{$formRequest['class']}` (`{$formRequest['file']}`)",
        ];

        if (!empty($formRequest['authorize'])) {
            $auth = $formRequest['authorize'];
            $lines[] = "  - **authorize()** (`L{$auth['line']}`): `" . $this->escapeInlineCode($auth['expression']) . '`';
        }

        if (!empty($formRequest['prepareForValidation'])) {
            $prep = $formRequest['prepareForValidation'];
            $lines[] = "  - **Normalización previa (`prepareForValidation`):** `L{$prep['startLine']}-L{$prep['endLine']}`";
        }

        if ($formRequest['rules'] !== []) {
            $lines[] = '';
            $lines = array_merge($lines, $this->renderRulesTable($formRequest['rules'], $formRequest['attributes'] ?? []));
        }

        if ($formRequest['messages'] !== []) {
            $lines[] = '- **Mensajes personalizados (`messages()`):**';
            foreach ($formRequest['messages'] as $key => $msg) {
                $lines[] = "  - `{$key}`: \"{$msg}\"";
            }
        }

        if ($formRequest['businessChecks'] !== []) {
            $lines[] = '- **Validaciones adicionales en el FormRequest:**';
            foreach ($formRequest['businessChecks'] as $check) {
                $lines[] = "  - `[{$check['type']}]` (`{$check['file']}:L{$check['line']}`): `" . $this->escapeInlineCode($check['detail']) . '`';
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $inlineBlock
     * @return array<int, string>
     */
    private function renderInlineValidationBlock(array $inlineBlock): array
    {
        $lines = [
            "- **Validación inline (`{$inlineBlock['source']}` en `{$inlineBlock['file']}:L{$inlineBlock['startLine']}-L{$inlineBlock['endLine']}`):**",
            '',
        ];

        if ($inlineBlock['rules'] !== []) {
            $lines = array_merge($lines, $this->renderRulesTable($inlineBlock['rules']));
        } else {
            $lines[] = '  > Validación dinámica (reglas construidas mediante variable o método auxiliar en el rango de líneas indicado).';
            $lines[] = '';
        }

        if ($inlineBlock['messages'] !== []) {
            $lines[] = '- **Mensajes personalizados:**';
            foreach ($inlineBlock['messages'] as $key => $msg) {
                $lines[] = "  - `{$key}`: \"{$msg}\"";
            }
        }

        return $lines;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     * @param  array<string, string>  $attributes
     * @return array<int, string>
     */
    private function renderRulesTable(array $rules, array $attributes = []): array
    {
        $lines = [
            '| Campo | Obligatorio | Explicación | Regla en código | Línea |',
            '| --- | --- | --- | --- | --- |',
        ];

        foreach ($rules as $rule) {
            $fieldLabel = $this->labels->fieldDisplayLabel($rule['field'], $attributes);
            $lines[] = '| ' . $this->escapeCell($fieldLabel)
                . ' | ' . $this->escapeCell($rule['required'])
                . ' | ' . $this->escapeCell($rule['description'])
                . ' | `' . $this->escapeCell($rule['raw']) . '`'
                . ' | `' . $rule['file'] . ':L' . $rule['line'] . '` |';
        }

        $lines[] = '';

        return $lines;
    }

    /**
     * Construye una guía narrativa clara para explicar la sección en una ponencia o revisión.
     *
     * @param  array{title: string, menuPath: string, purpose: string}  $meta
     * @param  array<int, array<string, mixed>>  $analyzedRoutes
     * @param  array<int, string>  $permissionLabels
     * @param  array<string, array<string, mixed>>  $relatedPolicies
     * @return array<int, string>
     */
    private function renderPresentationGuide(
        string $sectionNumber,
        array $meta,
        array $analyzedRoutes,
        array $permissionLabels,
        array $relatedPolicies,
    ): array {
        $totalRules = $this->countRules($analyzedRoutes);
        $actions = array_values(array_unique(array_map(
            fn (array $i): string => $this->labels->actionLabel($i['route']['method'], $i['route']['name']),
            $analyzedRoutes
        )));

        $businessCount = 0;
        foreach ($analyzedRoutes as $item) {
            $businessCount += count($item['controller']['businessChecks'] ?? []);
            $businessCount += count($item['controller']['serviceChecks'] ?? []);
            $businessCount += count($item['formRequest']['businessChecks'] ?? []);
        }

        $permissionSummary = $permissionLabels !== []
            ? 'El acceso está controlado por roles y permisos: el usuario necesita contar con ' . implode(', ', array_map(fn (string $p): string => "*{$p}*", $permissionLabels)) . ' según la acción que vaya a realizar.'
            : 'Esta sección opera con acceso autenticado estándar o flujo de entrada del sistema.';

        if ($relatedPolicies !== []) {
            $policyNames = implode(', ', array_keys($relatedPolicies));
            $permissionSummary .= " Además, aplica reglas de propiedad/alcance mediante `{$policyNames}` (por ejemplo, restringir al docente solo a su carga académica asignada).";
        }

        $validationSummary = $totalRules > 0
            ? "Antes de guardar o procesar información, el backend verifica **{$totalRules} reglas de campo** (obligatoriedad, tipos de dato, rangos y existencia en base de datos)"
            : 'Esta sección se centra en consultas y generación de vistas sin formularios complejos de entrada';

        if ($businessCount > 0) {
            $validationSummary .= " y ejecuta **{$businessCount} validaciones de negocio adicionales** (guardas de estado, permisos específicos o `ValidationException`) para evitar inconsistencias.";
        } else {
            $validationSummary .= '.';
        }

        return [
            "## {$sectionNumber}. Guía rápida para explicar esta sección",
            '',
            "- **Qué hace y dónde está:** En el menú se ubica en **{$meta['menuPath']}**. {$meta['purpose']}",
            "- **Cómo opera y quién puede usarla:** {$permissionSummary} Sus flujos principales cubren: " . implode(', ', $actions) . '.',
            "- **Cómo protege los datos:** {$validationSummary}",
            '- **Respaldo en código:** Si durante una explicación necesitas demostrar una regla puntual, cada fila de la sección 4 indica el archivo y la línea exacta (`Archivo.php:Lxx`) donde se ejecuta.',
            '',
        ];
    }

    /**
     * Construye el código fuente Mermaid del diagrama de proceso de una sección.
     *
     * @param  array{title: string, menuPath: string, purpose: string}  $meta
     * @param  array<int, array<string, mixed>>  $analyzedRoutes
     * @param  array<int, string>  $permissionLabels
     * @param  array<string, array<string, mixed>>  $relatedPolicies
     */
    public function buildMermaidCode(
        array $meta,
        array $analyzedRoutes,
        array $permissionLabels,
        array $relatedPolicies,
    ): string {
        $startLabel = $this->sanitizeMermaidLabel("Usuario accede a {$meta['title']}");
        $isPublicAuth = $permissionLabels === [] && str_contains(strtolower($meta['menuPath']), 'acceso al sistema');

        $lines = [
            'flowchart TD',
        ];

        $entryNode = 'Hub["Modulo: ' . $this->sanitizeMermaidLabel($meta['title']) . '"]';

        if ($isPublicAuth) {
            $lines[] = "    Start([\"{$startLabel}\"]) --> {$entryNode}";
        } else {
            $permLabel = $permissionLabels !== []
                ? $this->sanitizeMermaidLabel('Verifica sesion y permisos del modulo')
                : 'Verifica sesion activa';

            $lines[] = "    Start([\"{$startLabel}\"]) --> Auth{\"{$permLabel}\"}";
            $lines[] = '    Auth -->|No autorizado| Denied["403 / Redireccion a Login"]';

            if ($relatedPolicies !== []) {
                $policyList = implode(', ', array_keys($relatedPolicies));
                $lines[] = '    Auth -->|Autorizado| Policy{"Verifica ' . $this->sanitizeMermaidLabel($policyList) . '"}';
                $lines[] = '    Policy -->|No cumple| Denied';
                $lines[] = "    Policy -->|Cumple| {$entryNode}";
            } else {
                $lines[] = "    Auth -->|Autorizado| {$entryNode}";
            }
        }

        $seenActions = [];

        foreach ($analyzedRoutes as $idx => $item) {
            $route = $item['route'];
            $ctrl = $item['controller'];
            $formRequest = $item['formRequest'];
            $actionLabel = $this->sanitizeMermaidLabel($this->labels->actionLabel($route['method'], $route['name']));

            // Evita nodos duplicados cuando dos URIs apuntan al mismo controlador/acción (ej. / y /dashboard)
            $dedupeKey = ($route['controller'] ?? '') . '@' . ($route['method'] ?? '') . '|' . $actionLabel;
            if (isset($seenActions[$dedupeKey])) {
                continue;
            }
            $seenActions[$dedupeKey] = true;

            $nodeId = 'A' . $idx;
            $rulesCount = $formRequest !== null ? count($formRequest['rules']) : 0;
            foreach ($ctrl['inlineValidations'] ?? [] as $inline) {
                $rulesCount += count($inline['rules']);
            }

            $hasBusiness = !empty($ctrl['businessChecks'])
                || !empty($ctrl['serviceChecks'])
                || !empty($formRequest['businessChecks']);

            $outcomeLabel = $this->resolveDiagramOutcomeLabel($route['methods'], $route['method'], $route['uri']);

            $lines[] = "    Hub --> {$nodeId}[\"{$actionLabel}\"]";

            if ($rulesCount > 0) {
                $valId = 'V' . $idx;
                $errId = 'E' . $idx;
                $ruleWord = $rulesCount === 1 ? 'regla' : 'reglas';
                $lines[] = "    {$nodeId} --> {$valId}{\"Valida {$rulesCount} {$ruleWord} de entrada\"}";
                $lines[] = "    {$valId} -->|Error| {$errId}[\"422 Devuelve errores de validacion\"]";

                if ($hasBusiness) {
                    $bizId = 'B' . $idx;
                    $bizErrId = 'BE' . $idx;
                    $okId = 'O' . $idx;
                    $lines[] = "    {$valId} -->|Valido| {$bizId}{\"Valida reglas de negocio\"}";
                    $lines[] = "    {$bizId} -->|Rechazado| {$bizErrId}[\"Detiene proceso con mensaje\"]";
                    $lines[] = "    {$bizId} -->|Aprobado| {$okId}[\"{$outcomeLabel}\"]";
                } else {
                    $okId = 'O' . $idx;
                    $lines[] = "    {$valId} -->|Valido| {$okId}[\"{$outcomeLabel}\"]";
                }
            } elseif ($hasBusiness) {
                $bizId = 'B' . $idx;
                $bizErrId = 'BE' . $idx;
                $okId = 'O' . $idx;
                $lines[] = "    {$nodeId} --> {$bizId}{\"Valida guarda de negocio\"}";
                $lines[] = "    {$bizId} -->|Rechazado| {$bizErrId}[\"403 / Error de negocio\"]";
                $lines[] = "    {$bizId} -->|Aprobado| {$okId}[\"{$outcomeLabel}\"]";
            } else {
                $okId = 'O' . $idx;
                $lines[] = "    {$nodeId} --> {$okId}[\"{$outcomeLabel}\"]";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Determina la etiqueta de resultado final del flujo según el método HTTP y tipo de acción.
     *
     * @param  array<int, string>  $httpMethods
     */
    private function resolveDiagramOutcomeLabel(array $httpMethods, string $controllerMethod, string $uri): string
    {
        if (str_contains($uri, 'pdf') || str_contains($controllerMethod, 'print') || str_contains($controllerMethod, 'download')) {
            return 'Genera y descarga documento PDF';
        }

        if (str_contains($controllerMethod, 'Preview') || str_contains($controllerMethod, 'preview')) {
            return 'Calcula previsualizacion y responde JSON';
        }

        if (str_contains($controllerMethod, 'import')) {
            return 'Procesa archivo e importa registros';
        }

        if (in_array('DELETE', $httpMethods, true)) {
            return 'Elimina o retira registro en BD';
        }

        if (in_array('GET', $httpMethods, true) && count($httpMethods) === 1) {
            return 'Consulta datos y renderiza vista o JSON';
        }

        if ($uri === '/login') {
            return 'Autentica usuario e inicia sesion';
        }

        if ($uri === '/logout') {
            return 'Cierra sesion y redirige';
        }

        return 'Persiste cambios en BD y responde';
    }

    /**
     * Genera un diagrama de flujo Mermaid del proceso completo de la sección.
     *
     * @param  array{title: string, menuPath: string, purpose: string}  $meta
     * @param  array<int, array<string, mixed>>  $analyzedRoutes
     * @param  array<int, string>  $permissionLabels
     * @param  array<string, array<string, mixed>>  $relatedPolicies
     * @return array<int, string>
     */
    private function renderProcessDiagram(
        array $meta,
        array $analyzedRoutes,
        array $permissionLabels,
        array $relatedPolicies,
    ): array {
        return [
            '## 2. Diagrama del proceso',
            '',
            '```mermaid',
            $this->buildMermaidCode($meta, $analyzedRoutes, $permissionLabels, $relatedPolicies),
            '```',
            '',
        ];
    }

    private function sanitizeMermaidLabel(string $text): string
    {
        $clean = str_replace(['"', '<', '>', "\r", "\n"], ["'", '', '', ' ', ' '], $text);

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    /**
     * Definición de grupos y orden del menú principal del sistema.
     *
     * @return array<string, array<int, string>>
     */
    public function menuGroupsDefinition(): array
    {
        return [
            'Principal' => [
                'dashboard',
                'admin-students',
                'admin-guardians',
                'admin-students-create',
                'admin-enrollments',
                'attendance',
                'grades',
                'revisions',
                'admin-council-adjustments',
            ],
            'Académico' => [
                'admin-school-years',
                'admin-sections',
                'admin-pensum',
                'admin-subjects',
                'admin-academic-loads',
                'admin-creation-groups',
                'reports',
                'analytics',
            ],
            'Sistema' => [
                'import',
                'admin-users',
                'admin-roles',
                'admin-audit',
                'admin-settings',
                'admin-communities',
            ],
            'Acceso y Módulos de Soporte' => [
                'login',
                'auth',
                'password',
                'admin-subject-debts',
                'admin-grade-levels',
                'admin-lapses',
                'admin-geo',
            ],
        ];
    }

    /**
     * @param  array<int, array{section: string, file: string, routes: int, rules: int}>  $summary
     */
    private function renderIndexMarkdown(array $summary): string
    {
        $appName = (string) config('app.name', 'LEMBRA');
        $byKey = [];
        foreach ($summary as $item) {
            $byKey[$item['section']] = $item;
        }

        $menuGroups = $this->menuGroupsDefinition();

        $lines = [
            "# Documentación de Secciones — {$appName}",
            '',
            'Registro y Control Académico — Índice organizado según la estructura del menú del sistema.',
            '',
        ];

        $renderedKeys = [];

        foreach ($menuGroups as $groupTitle => $keys) {
            $groupItems = [];
            foreach ($keys as $key) {
                if (isset($byKey[$key])) {
                    $groupItems[] = $byKey[$key];
                    $renderedKeys[$key] = true;
                }
            }

            if ($groupItems === []) {
                continue;
            }

            $lines = array_merge($lines, $this->renderIndexGroupTable($groupTitle, $groupItems));
        }

        $remaining = array_values(array_filter(
            $summary,
            fn (array $item): bool => !isset($renderedKeys[$item['section']])
        ));

        if ($remaining !== []) {
            $lines = array_merge($lines, $this->renderIndexGroupTable('Otros Módulos', $remaining));
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, array{section: string, file: string, routes: int, rules: int}>  $items
     * @return array<int, string>
     */
    private function renderIndexGroupTable(string $groupTitle, array $items): array
    {
        $lines = [
            "## {$groupTitle}",
            '',
            '| Sección en el menú | Ubicación en el menú | Archivo | Rutas | Reglas de campo |',
            '| --- | --- | --- | ---: | ---: |',
        ];

        foreach ($items as $item) {
            $meta = $this->labels->sectionMeta($item['section']);
            $fileName = basename($item['file']);
            $lines[] = "| {$meta['title']} | {$meta['menuPath']} | [{$fileName}](./{$fileName}) | {$item['routes']} | {$item['rules']} |";
        }

        $lines[] = '';

        return $lines;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function formatPermissionsList(array $permissions): string
    {
        if ($permissions === []) {
            return 'Acceso autenticado / público según ruta';
        }

        $translated = array_map(
            fn (string $perm): string => $this->labels->translatePermissionMiddleware($perm),
            $permissions
        );

        return implode(', ', array_unique($translated));
    }

    /**
     * @param  array<int, array<string, mixed>>  $analyzedRoutes
     */
    private function countRules(array $analyzedRoutes): int
    {
        $count = 0;

        foreach ($analyzedRoutes as $item) {
            if ($item['formRequest'] !== null) {
                $count += count($item['formRequest']['rules']);
            }
            foreach ($item['controller']['inlineValidations'] ?? [] as $inline) {
                $count += count($inline['rules']);
            }
        }

        return $count;
    }

    /**
     * @param  array<string, array<string, mixed>>  $policies
     * @return array<string, array<string, mixed>>
     */
    public function matchPolicies(string $sectionKey, array $policies): array
    {
        $matched = [];
        $normalizedSection = str_replace(['admin-', '-', '_'], '', strtolower($sectionKey));

        foreach ($policies as $policyName => $policyData) {
            $base = strtolower(str_replace('Policy', '', $policyName));
            if (str_contains($normalizedSection, $base) || str_contains($base, $normalizedSection)) {
                $matched[$policyName] = $policyData;
            }
        }

        return $matched;
    }

    private function escapeCell(string $value): string
    {
        return str_replace(['|', "\r", "\n"], ['\\|', ' ', ' '], $value);
    }

    private function escapeInlineCode(string $value): string
    {
        return str_replace(['`', "\r", "\n"], ["'", ' ', ' '], $value);
    }
}
