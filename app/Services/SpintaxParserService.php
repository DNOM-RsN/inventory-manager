<?php

namespace App\Services;

class SpintaxParserService
{
    /**
     * Parsea un texto con sintaxis Spintax {opcion1|opcion2} de forma recursiva
     * y reemplaza variables proporcionadas {variable}.
     *
     * @param  array<string, mixed>  $variables
     */
    public function parse(string $text, array $variables = []): string
    {
        // 1. Resolver Spintax recursivo {a|b|c}
        $spintaxResolved = $this->resolveSpintax($text);

        // 2. Reemplazar variables dinámicas {cliente}, {monto}, etc.
        return $this->replaceVariables($spintaxResolved, $variables);
    }

    /**
     * Resuelve los bloques Spintax de adentro hacia afuera de forma recursiva.
     */
    public function resolveSpintax(string $text): string
    {
        $pattern = '/\{([^{}]+)\}/';

        while (preg_match($pattern, $text)) {
            $text = preg_replace_callback($pattern, function (array $matches): string {
                $content = $matches[1];

                // Si no contiene el separador '|', es probablemente una variable {cliente}, la dejamos intacta por ahora
                if (! str_contains($content, '|')) {
                    return '{'.$content.'}';
                }

                $options = explode('|', $content);
                $selected = $options[array_rand($options)];

                return $selected;
            }, $text);

            // Si ya no cambia (por ejemplo solo quedan variables sin '|'), salimos del bucle
            if (! preg_match('/\{([^{}]+)\|([^{}]+)\}/', $text)) {
                break;
            }
        }

        return trim(preg_replace('/[ \t]+/', ' ', $text));
    }

    /**
     * Reemplaza variables en el formato {nombre_variable} o {NOMBRE_VARIABLE}.
     *
     * @param  array<string, mixed>  $variables
     */
    public function replaceVariables(string $text, array $variables): string
    {
        if (empty($variables)) {
            return $text;
        }

        foreach ($variables as $key => $value) {
            $valueStr = is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))
                ? (string) $value
                : '';

            // Reemplazo insensible a mayúsculas/minúsculas para {variable}
            $text = preg_replace('/\{'.preg_quote($key, '/').'\}/i', $valueStr, $text);
        }

        return $text;
    }

    /**
     * Extrae todas las variables requeridas en una plantilla (ej. {cliente}, {monto}).
     * Ignora bloques Spintax que contengan '|'.
     *
     * @return array<int, string>
     */
    public function extractVariables(string $text): array
    {
        preg_match_all('/\{([a-zA-Z0-9_\-]+)\}/', $text, $matches);

        if (empty($matches[1])) {
            return [];
        }

        return array_values(array_unique($matches[1]));
    }

    /**
     * Genera una lista de variaciones únicas para vista previa en el panel de control.
     *
     * @param  array<string, mixed>  $variables
     * @return array<int, string>
     */
    public function generateVariants(string $text, int $count = 3, array $variables = []): array
    {
        $variants = [];
        $maxAttempts = $count * 5;
        $attempts = 0;

        while (count($variants) < $count && $attempts < $maxAttempts) {
            $variant = $this->parse($text, $variables);
            if (! in_array($variant, $variants, true)) {
                $variants[] = $variant;
            }
            $attempts++;
        }

        return $variants;
    }
}
