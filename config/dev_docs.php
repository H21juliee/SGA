<?php

declare(strict_types=1);

return [
    'enabled' => filter_var(env('DEV_DOCS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'key' => (string) env('DEV_DOCS_KEY', ''),
];
