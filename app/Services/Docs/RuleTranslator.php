<?php

declare(strict_types=1);

namespace App\Services\Docs;

/**
 * Traduce reglas de validación de Laravel a explicaciones claras en español.
 */
class RuleTranslator
{
    /**
     * Determina si un conjunto de reglas hace obligatorio al campo.
     *
     * @param  array<int, string>  $rules
     */
    public function requirementLabel(array $rules): string
    {
        foreach ($rules as $rule) {
            $name = $this->extractRuleName($rule);

            if ($name === 'required') {
                return 'Sí';
            }

            if (str_starts_with($name, 'required_')) {
                return 'Condicional';
            }

            if ($name === 'nullable') {
                return 'No (opcional)';
            }
        }

        return 'Opcional / según contexto';
    }

    /**
     * Traduce una lista de reglas de Laravel a una descripción legible.
     *
     * @param  array<int, string>  $rules
     */
    public function translateList(array $rules): string
    {
        $descriptions = [];

        foreach ($rules as $rule) {
            $translated = $this->translateSingle($rule);
            if ($translated !== '') {
                $descriptions[] = $translated;
            }
        }

        return implode('; ', array_unique($descriptions));
    }

    /**
     * Convierte una expresión de regla (string o código) en un arreglo normalizado de reglas.
     *
     * @return array<int, string>
     */
    public function splitRules(string $rawExpression): array
    {
        $trimmed = trim($rawExpression);

        if (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']')) {
            $inner = substr($trimmed, 1, -1);
            $parts = $this->splitTopLevel($inner, ',');

            return array_values(array_filter(array_map(
                fn (string $part): string => trim($part, " \t\n\r\0\x0B'\""),
                $parts
            )));
        }

        $unquoted = trim($trimmed, "'\"");

        if (str_contains($unquoted, '|') && !str_contains($unquoted, 'Rule::')) {
            return array_values(array_filter(array_map('trim', explode('|', $unquoted))));
        }

        return $unquoted !== '' ? [$unquoted] : [];
    }

    private function translateSingle(string $rule): string
    {
        $rule = trim($rule);
        if ($rule === '') {
            return '';
        }

        if (str_contains($rule, 'Rule::unique') || str_starts_with($rule, 'unique:')) {
            return $this->translateUnique($rule);
        }

        if (str_contains($rule, 'Rule::exists') || str_starts_with($rule, 'exists:')) {
            return $this->translateExists($rule);
        }

        if (str_contains($rule, 'Rule::in') || str_starts_with($rule, 'in:')) {
            return $this->translateIn($rule);
        }

        if (str_contains($rule, 'Rule::enum')) {
            return 'Debe ser un valor válido del catálogo Enum configurado';
        }

        [$name, $param] = array_pad(explode(':', $rule, 2), 2, '');
        $name = strtolower(trim($name));

        return match ($name) {
            'required' => 'Campo obligatorio',
            'nullable' => 'Acepta valor nulo',
            'sometimes' => 'Se valida solo si está presente en la petición',
            'present' => 'El campo debe existir en la petición',
            'filled' => 'Si se envía, no puede estar vacío',
            'string' => 'Texto',
            'integer' => 'Número entero',
            'numeric' => 'Valor numérico',
            'boolean' => 'Booleano (verdadero/falso)',
            'array' => 'Lista / arreglo de elementos',
            'email' => 'Correo electrónico válido',
            'date' => 'Fecha válida',
            'file' => 'Archivo adjunto',
            'image' => 'Imagen válida',
            'confirmed' => 'Debe coincidir con su campo de confirmación',
            'distinct' => 'No puede haber elementos duplicados en la lista',
            'min' => "Mínimo {$param}",
            'max' => "Máximo {$param}",
            'size' => "Tamaño exacto {$param}",
            'between' => "Debe estar entre {$param}",
            'digits' => "Exactamente {$param} dígitos",
            'digits_between' => "Entre {$param} dígitos",
            'mimes' => "Formatos permitidos: {$param}",
            'mimetypes' => "Tipos MIME permitidos: {$param}",
            'regex' => 'Debe cumplir con el formato de expresión regular definido',
            'after' => "Fecha posterior a {$param}",
            'after_or_equal' => "Fecha igual o posterior a {$param}",
            'before' => "Fecha anterior a {$param}",
            'before_or_equal' => "Fecha igual o anterior a {$param}",
            'required_if' => "Obligatorio si {$param}",
            'required_unless' => "Obligatorio salvo que {$param}",
            'required_with' => "Obligatorio cuando está presente {$param}",
            'required_without' => "Obligatorio cuando falta {$param}",
            'same' => "Debe coincidir con {$param}",
            'different' => "Debe ser distinto de {$param}",
            'gt' => "Mayor que {$param}",
            'gte' => "Mayor o igual que {$param}",
            'lt' => "Menor que {$param}",
            'lte' => "Menor o igual que {$param}",
            default => "Regla `{$rule}`",
        };
    }

    private function translateUnique(string $rule): string
    {
        if (str_starts_with($rule, 'unique:')) {
            $target = substr($rule, 7);
            $parts = explode(',', $target);
            $table = $parts[0] ?? $target;
            $column = $parts[1] ?? 'mismo campo';

            return "Valor único en tabla `{$table}` (columna `{$column}`)";
        }

        return 'Valor único en base de datos (con exclusión o filtro condicional)';
    }

    private function translateExists(string $rule): string
    {
        if (str_starts_with($rule, 'exists:')) {
            $target = substr($rule, 7);
            $parts = explode(',', $target);
            $table = $parts[0] ?? $target;
            $column = $parts[1] ?? 'id';

            return "Debe existir en `{$table}.{$column}`";
        }

        return 'Debe existir en base de datos (con filtro condicional)';
    }

    private function translateIn(string $rule): string
    {
        if (str_starts_with($rule, 'in:')) {
            $values = substr($rule, 3);

            return "Solo permite los valores: {$values}";
        }

        return 'Solo permite un conjunto cerrado de valores';
    }

    private function extractRuleName(string $rule): string
    {
        $parts = explode(':', trim($rule), 2);

        return strtolower(trim($parts[0]));
    }

    /**
     * Divide una cadena por un separador respetando paréntesis, corchetes y comillas.
     *
     * @return array<int, string>
     */
    private function splitTopLevel(string $input, string $delimiter): array
    {
        $result = [];
        $current = '';
        $depth = 0;
        $inQuote = null;
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            $char = $input[$i];
            $prev = $i > 0 ? $input[$i - 1] : '';

            if (($char === "'" || $char === '"') && $prev !== '\\') {
                if ($inQuote === $char) {
                    $inQuote = null;
                } elseif ($inQuote === null) {
                    $inQuote = $char;
                }
            } elseif ($inQuote === null) {
                if ($char === '(' || $char === '[' || $char === '{') {
                    $depth++;
                } elseif ($char === ')' || $char === ']' || $char === '}') {
                    $depth = max(0, $depth - 1);
                } elseif ($char === $delimiter && $depth === 0) {
                    $result[] = $current;
                    $current = '';
                    continue;
                }
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $result[] = $current;
        }

        return $result;
    }
}
