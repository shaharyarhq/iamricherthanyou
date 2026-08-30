<?php

declare(strict_types=1);

namespace App\Console\Commands\Support;

use Illuminate\Support\Str;

final class SchemaParser
{
    private array $usedImports = [];

    private array $classMap = [];

    public function __construct()
    {
        $this->classMap = require base_path('vendor/composer/autoload_classmap.php');
    }

    public function resetImports(): void
    {
        $this->usedImports = [];
    }

    /** @return array<string> */
    public function getImports(): array
    {
        return array_unique($this->usedImports);
    }

    public function parse(array $schema, int $depth = 3): string
    {
        $lines = [];
        $indent = str_repeat('    ', $depth);

        foreach ($schema as $key => $value) {
            if (is_string($value)) {
                $lines[] = $indent . $this->parseField($key, $value);
            } elseif (is_array($value) && $this->isLayoutComponent($value)) {
                $lines[] = $indent . $this->parseLayoutComponent($key, $value, $depth);
            }
        }

        return implode(",\n", $lines);
    }

    private function trackImport(string $component): void
    {
        $fqn = array_key_first(array_filter(
            $this->classMap,
            fn($path, $class) => class_basename($class) === $component,
            ARRAY_FILTER_USE_BOTH,
        ));

        if ($fqn) {
            $this->usedImports[] = $fqn;
        }
    }

    private function trackImportsInExpression(string $expression): void
    {
        // Match any ClassName:: references e.g. UnitForm::, SomeClass::
        preg_match_all('/\\\\?([A-Z][A-Za-z]+)::/', $expression, $matches);

        foreach ($matches[1] as $className) {
            $this->trackImport($className);
        }
    }

    private function parseField(string $name, string $definition): string
    {
        $parts = preg_split('/\s+/', mb_trim($definition));
        $component = array_shift($parts);
        $modifiers = $parts;

        $this->trackImport($component);

        $chain = "{$component}::make('{$name}')";

        foreach ($modifiers as $modifier) {
            $chain .= $this->resolveModifier($modifier);
        }

        return $chain;
    }

    private function parseLayoutComponent(string $key, array $value, int $depth): string
    {
        $componentName = array_key_first($value);
        $config = $value[$componentName] ?? [];

        $this->trackImport($componentName);

        $innerIndent = str_repeat('    ', $depth + 1);
        $chain = "{$componentName}::make('{$key}')";

        foreach ($config as $property => $propValue) {
            if ($property === 'schema' && is_array($propValue)) {
                $nestedCode = $this->parse($propValue, $depth + 2);
                $chain .= "\n{$innerIndent}->schema([\n{$nestedCode},\n{$innerIndent}])";

                continue;
            }

            if (is_array($propValue) && $property !== 'schema') {
                // Check if it's a map of component definitions (e.g. table columns)
                // vs a plain array (e.g. ['material', 'supplier'])
                $isComponentMap = array_keys($propValue) !== range(0, count($propValue) - 1);

                if ($isComponentMap) {
                    $componentLines = [];
                    foreach ($propValue as $itemName => $itemDefinition) {
                        $parts = preg_split('/\s+/', mb_trim($itemDefinition));
                        $component = array_shift($parts);
                        $modifiers = $parts;

                        $this->trackImport($component);

                        $chain2 = "{$component}::make('{$itemName}')";
                        foreach ($modifiers as $modifier) {
                            $chain2 .= $this->resolveModifier($modifier);
                        }

                        $componentLines[] = str_repeat('    ', $depth + 2) . $chain2;
                    }
                    $code = implode(",\n", $componentLines);
                    $chain .= "\n{$innerIndent}->" . Str::camel($property) . "([\n{$code},\n{$innerIndent}])";
                } else {
                    // Plain array → ['value1', 'value2']
                    $items = implode(', ', array_map(fn($v) => is_numeric($v) ? $v : "'{$v}'", $propValue));
                    $chain .= "\n{$innerIndent}->" . Str::camel($property) . "([{$items}])";
                }

                continue;
            }

            if ($propValue === true || $propValue === null) {
                $chain .= "\n{$innerIndent}->" . Str::camel($property) . '()';

                continue;
            }

            $arg = match (true) {
                $propValue === null || $propValue === true => null,
                $propValue === false => 'false',
                is_numeric($propValue) => $propValue,
                default => "'{$propValue}'",
            };

            $chain .= "\n{$innerIndent}->" . Str::camel($property) . ($arg === null ? '()' : "({$arg})");
        }

        return $chain;
    }

    private function resolveModifier(string $modifier): string
    {
        if (str_contains($modifier, ':')) {
            $parts = explode(':', $modifier);
            $method = array_shift($parts);
            $raw = implode(':', $parts);

            $values = array_map(fn($v) => mb_trim($v), explode(',', $raw));

            $args = implode(', ', array_map(
                function ($v) {
                    if (preg_match('/^\{(.+)\}$/', $v, $matches)) {
                        // Auto-import any ClassName:: references inside {}
                        $this->trackImportsInExpression($matches[1]);

                        return $matches[1];
                    }

                    return is_numeric($v) ? $v : "'{$v}'";
                },
                $values,
            ));

            return '->' . Str::camel($method) . "({$args})";
        }

        return '->' . Str::camel($modifier) . '()';
    }

    /*************  ✨ Windsurf Command ⭐  *************/
    /**
     * Determines if the given array's first key is a layout component.
     */
    /*******  5bf02702-93df-4f20-adf1-9de839e5bfec  *******/
    private function isLayoutComponent(array $value): bool
    {
        $layoutComponents = ['Section', 'Grid', 'Tabs', 'Tab', 'Fieldset', 'Split', 'Group', 'Repeater'];

        return in_array(array_key_first($value), $layoutComponents, strict: true);
    }
}
