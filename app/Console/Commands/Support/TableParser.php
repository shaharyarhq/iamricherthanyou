<?php

declare(strict_types=1);

namespace App\Console\Commands\Support;

use Illuminate\Support\Str;

final class TableParser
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

    /**
     * Parse the full table definition and return per-section generated code.
     *
     * @return array{columns: string, filters: string, recordActions: string, toolbarActions: string}
     */
    public function parse(array $table): array
    {
        return [
            'columns' => $this->parseColumns($table['columns'] ?? []),
            'filters' => $this->parseSimpleList($table['filters'] ?? []),
            'recordActions' => $this->parseSimpleList($table['recordActions'] ?? []),
            'toolbarActions' => $this->parseToolbarActions($table['toolbarActions'] ?? []),
        ];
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

    /**
     * Parse column definitions.
     * "name: TextColumn searchable sortable" → TextColumn::make('name')->searchable()->sortable()
     */
    private function parseColumns(array $columns): string
    {
        $lines = [];
        $indent = str_repeat('    ', 4);

        foreach ($columns as $name => $definition) {
            $parts = preg_split('/\s+/', mb_trim($definition));
            $component = array_shift($parts);
            $modifiers = $parts;

            $this->trackImport($component);

            $chain = "{$component}::make('{$name}')";

            foreach ($modifiers as $modifier) {
                $chain .= $this->resolveModifier($modifier);
            }

            $lines[] = $indent . $chain;
        }

        return implode(",\n", $lines);
    }

    /**
     * Parse a simple list of actions or filters.
     * - ViewAction → ViewAction::make()
     */
    private function parseSimpleList(array $items): string
    {
        $lines = [];
        $indent = str_repeat('    ', 4);

        foreach ($items as $item) {
            $this->trackImport($item);
            $lines[] = $indent . "{$item}::make()";
        }

        return implode(",\n", $lines);
    }

    /**
     * Parse toolbar actions — supports BulkActionGroup wrapping children.
     *
     * - BulkActionGroup:
     *     - DeleteBulkAction
     *     - ForceDeleteBulkAction
     */
    private function parseToolbarActions(array $items): string
    {
        $lines = [];
        $indent = str_repeat('    ', 4);

        foreach ($items as $item) {
            // Simple action string
            if (is_string($item)) {
                $this->trackImport($item);
                $lines[] = $indent . "{$item}::make()";

                continue;
            }

            // BulkActionGroup or similar wrapper with children
            if (is_array($item)) {
                $wrapper = array_key_first($item);
                $children = $item[$wrapper] ?? [];

                $this->trackImport($wrapper);

                $childLines = [];
                foreach ($children as $child) {
                    $this->trackImport($child);
                    $childLines[] = $indent . "        {$child}::make()";
                }

                $childCode = implode(",\n", $childLines);
                $lines[] = $indent . "{$wrapper}::make([\n{$childCode},\n{$indent}    ])";
            }
        }

        return implode(",\n", $lines);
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
                    // {expression} → raw PHP
                    if (preg_match('/^\{(.+)\}$/', $v, $matches)) {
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
}
