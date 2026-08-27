<?php

namespace ImranAli\SmartTimezone\Support;

class BladeExpression
{
    /**
     * Split a Blade directive expression into its first argument and the
     * remainder, respecting nested parentheses, brackets, and quoted strings.
     *
     * Given: "$post->created_at, 'd M Y, g:i A'"
     * Returns: ['$post->created_at', "'d M Y, g:i A'"]
     *
     * Given: "data_get($x, 'a')"
     * Returns: ["data_get(\$x, 'a')", null]
     *
     * @return array{0: string, 1: string|null}
     */
    public static function splitFirstArgument(string $expression): array
    {
        $depth = 0;
        $quote = null;
        $length = strlen($expression);

        for ($i = 0; $i < $length; $i++) {
            $char = $expression[$i];

            if ($quote !== null) {
                if ($char === $quote && ($i === 0 || $expression[$i - 1] !== '\\')) {
                    $quote = null;
                }

                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;

                continue;
            }

            if ($char === '(' || $char === '[') {
                $depth++;

                continue;
            }

            if ($char === ')' || $char === ']') {
                $depth--;

                continue;
            }

            if ($char === ',' && $depth === 0) {
                return [
                    trim(substr($expression, 0, $i)),
                    trim(substr($expression, $i + 1)),
                ];
            }
        }

        return [trim($expression), null];
    }
}
