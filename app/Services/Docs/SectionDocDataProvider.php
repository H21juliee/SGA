<?php

declare(strict_types=1);

namespace App\Services\Docs;

/**
 * Provee la estructura de menú y los datos técnicos de cada sección en formato estructurado para Inertia/Vue.
 */
class SectionDocDataProvider
{
    public function __construct(
        private readonly RouteSectionExtractor $routeExtractor,
        private readonly PhpAstValidationExtractor $astExtractor,
        private readonly SystemLabels $labels,
        private readonly SectionDocGenerator $docGenerator,
    ) {
    }

    /**
     * Retorna el árbol de navegación agrupado según el menú del sistema y el total de métricas.
     *
     * @return array{
     *     groups: array<int, array{label: string, items: array<int, array<string, mixed>>}>,
     *     stats: array{sections: int, routes: int, rules: int}
     * }
     */
    public function getNavigationTree(): array
    {
        $allSections = $this->routeExtractor->extractGroupedBySection();
        $menuGroups = $this->docGenerator->menuGroupsDefinition();

        $itemsByKey = [];
        $totalRoutes = 0;
        $totalRules = 0;

        foreach ($allSections as $key => $routes) {
            $meta = $this->labels->sectionMeta($key);
            $rulesCount = $this->countSectionRules($routes);
            $routeCount = count($routes);

            $totalRoutes += $routeCount;
            $totalRules += $rulesCount;

            $itemsByKey[$key] = [
                'key' => $key,
                'title' => $meta['title'],
                'menuPath' => $meta['menuPath'],
                'purpose' => $meta['purpose'],
                'routesCount' => $routeCount,
                'rulesCount' => $rulesCount,
            ];
        }

        $groups = [];
        $used = [];

        foreach ($menuGroups as $groupLabel => $keys) {
            $groupItems = [];
            foreach ($keys as $key) {
                if (isset($itemsByKey[$key])) {
                    $groupItems[] = $itemsByKey[$key];
                    $used[$key] = true;
                }
            }

            if ($groupItems !== []) {
                $groups[] = [
                    'label' => $groupLabel,
                    'items' => $groupItems,
                ];
            }
        }

        $remaining = array_values(array_filter(
            $itemsByKey,
            fn (array $item): bool => !isset($used[$item['key']])
        ));

        if ($remaining !== []) {
            $groups[] = [
                'label' => 'Otros Módulos',
                'items' => $remaining,
            ];
        }

        return [
            'groups' => $groups,
            'stats' => [
                'sections' => count($itemsByKey),
                'routes' => $totalRoutes,
                'rules' => $totalRules,
            ],
        ];
    }

    /**
     * Retorna la documentación estructurada completa de una sección.
     *
     * @return array<string, mixed>|null
     */
    public function getSectionDetail(string $sectionKey): ?array
    {
        $sections = $this->routeExtractor->extractGroupedBySection($sectionKey);
        if (!isset($sections[$sectionKey])) {
            return null;
        }

        $routes = $sections[$sectionKey];
        $policies = $this->astExtractor->extractPolicies();
        $meta = $this->labels->sectionMeta($sectionKey);

        $analyzedRoutes = [];
        $allPermissions = [];
        $allViews = [];

        foreach ($routes as $route) {
            $ctrl = $route['controller'] !== '' && $route['method'] !== ''
                ? $this->astExtractor->extractControllerMethod($route['controller'], $route['method'])
                : [];

            $formRequest = !empty($ctrl['formRequestClass'])
                ? $this->astExtractor->extractFormRequest($ctrl['formRequestClass'])
                : null;

            $permLabels = array_map(
                fn (string $p): string => $this->labels->translatePermissionMiddleware($p),
                $route['permissions']
            );
            $allPermissions = array_merge($allPermissions, $permLabels);

            foreach ($ctrl['inertiaViews'] ?? [] as $view) {
                $allViews[] = "resources/js/Pages/{$view}.vue";
            }

            $analyzedRoutes[] = [
                'route' => $route,
                'controller' => $ctrl,
                'formRequest' => $formRequest,
                'actionLabel' => $this->labels->actionLabel($route['method'], $route['name']),
                'permissions' => array_values(array_unique($permLabels)),
            ];
        }

        $allPermissions = array_values(array_unique($allPermissions));
        $allViews = array_values(array_unique($allViews));
        $relatedPolicies = $this->docGenerator->matchPolicies($sectionKey, $policies);
        $mermaid = $this->docGenerator->buildMermaidCode($meta, $analyzedRoutes, $allPermissions, $relatedPolicies);

        $endpoints = [];
        $validations = [];
        $totalRules = 0;
        $businessCount = 0;

        foreach ($analyzedRoutes as $item) {
            $route = $item['route'];
            $ctrl = $item['controller'];
            $formRequest = $item['formRequest'];

            $endpoints[] = [
                'action' => $item['actionLabel'],
                'methods' => $route['methods'],
                'uri' => $route['uri'],
                'permissions' => $item['permissions'],
                'location' => !empty($ctrl['file'])
                    ? "{$ctrl['file']}:L{$ctrl['startLine']}-L{$ctrl['endLine']}"
                    : "{$route['controller']}@{$route['method']}",
            ];

            $inline = $ctrl['inlineValidations'] ?? [];
            $business = $ctrl['businessChecks'] ?? [];
            $serviceChecks = $ctrl['serviceChecks'] ?? [];

            $businessCount += count($business) + count($serviceChecks) + count($formRequest['businessChecks'] ?? []);

            if ($formRequest === null && $inline === [] && $business === [] && $serviceChecks === []) {
                continue;
            }

            $formRequestFormatted = null;
            if ($formRequest !== null) {
                $totalRules += count($formRequest['rules']);
                $attributes = $formRequest['attributes'] ?? [];
                $formRequestFormatted = [
                    'class' => $formRequest['class'],
                    'file' => $formRequest['file'],
                    'authorize' => $formRequest['authorize'],
                    'prepareForValidation' => $formRequest['prepareForValidation'],
                    'rules' => $this->formatRules($formRequest['rules'], $attributes),
                    'messages' => $formRequest['messages'],
                    'businessChecks' => $formRequest['businessChecks'],
                ];
            }

            $inlineFormatted = [];
            foreach ($inline as $block) {
                $totalRules += count($block['rules']);
                $inlineFormatted[] = [
                    'source' => $block['source'],
                    'file' => $block['file'],
                    'startLine' => $block['startLine'],
                    'endLine' => $block['endLine'],
                    'rules' => $this->formatRules($block['rules']),
                    'messages' => $block['messages'],
                ];
            }

            $validations[] = [
                'action' => $item['actionLabel'],
                'methods' => implode(', ', $route['methods']),
                'uri' => $route['uri'],
                'permissions' => $item['permissions'],
                'formRequest' => $formRequestFormatted,
                'inlineValidations' => $inlineFormatted,
                'businessChecks' => $business,
                'serviceChecks' => $serviceChecks,
            ];
        }

        $uiDetails = $this->labels->uiSectionDetails($sectionKey);

        return [
            'key' => $sectionKey,
            'title' => $meta['title'],
            'menuPath' => $meta['menuPath'],
            'purpose' => $meta['purpose'],
            'uiFlow' => $meta['uiFlow'],
            'uiActions' => $uiDetails['uiActions'],
            'interactiveGraph' => $uiDetails['interactiveGraph'],
            'permissions' => $allPermissions,
            'inertiaViews' => $allViews,
            'policies' => $relatedPolicies,
            'mermaid' => $mermaid,
            'endpoints' => $endpoints,
            'validations' => $validations,
            'guide' => [
                'totalRules' => $totalRules,
                'businessChecksCount' => $businessCount,
                'actions' => array_values(array_unique(array_column($endpoints, 'action'))),
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $routes
     */
    private function countSectionRules(array $routes): int
    {
        $count = 0;

        foreach ($routes as $route) {
            $ctrl = $route['controller'] !== '' && $route['method'] !== ''
                ? $this->astExtractor->extractControllerMethod($route['controller'], $route['method'])
                : [];

            if (!empty($ctrl['formRequestClass'])) {
                $fr = $this->astExtractor->extractFormRequest($ctrl['formRequestClass']);
                $count += count($fr['rules'] ?? []);
            }

            foreach ($ctrl['inlineValidations'] ?? [] as $inline) {
                $count += count($inline['rules']);
            }
        }

        return $count;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     * @param  array<string, string>  $attributes
     * @return array<int, array<string, mixed>>
     */
    private function formatRules(array $rules, array $attributes = []): array
    {
        return array_map(function (array $rule) use ($attributes): array {
            return [
                'label' => $this->labels->fieldDisplayLabel($rule['field'], $attributes),
                'field' => $rule['field'],
                'required' => $rule['required'],
                'description' => $rule['description'],
                'raw' => $rule['raw'],
                'location' => "{$rule['file']}:L{$rule['line']}",
            ];
        }, $rules);
    }
}
