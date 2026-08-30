<?php

declare(strict_types=1);

namespace App\Console\Commands\Support;

use Illuminate\Support\Str;

/**
 * Surgically patches existing Filament schema/table files based on YAML diffs.
 *
 * Strategy:
 * - Compare new YAML definition against stored snapshot
 * - For each field: compute added/removed modifiers
 * - Patch only the changed chains in the PHP file
 * - Never delete modifiers (warn only) — safety first
 * - Never change component type — warn and skip
 * - New fields get appended
 * - Snapshots updated after each successful patch
 */
final class SchemaPatcher
{
    /**
     * Patch a form schema file based on old vs new YAML definitions.
     *
     * @param  string  $filePath  Absolute path to the PHP file
     * @param  array  $oldSchema  Previous YAML schema (from snapshot)
     * @param  array  $newSchema  New YAML schema
     * @param  SchemaParser  $parser  For generating new field code
     */
    public function patchSchema(
        string $filePath,
        array $oldSchema,
        array $newSchema,
        SchemaParser $parser,
    ): PatchResult {
        $content = file_get_contents($filePath);
        $result = new PatchResult();

        $oldFlat = $this->flattenSchema($oldSchema);
        $newFlat = $this->flattenSchema($newSchema);

        foreach ($newFlat as $fieldName => $newDefinition) {
            $oldDefinition = $oldFlat[$fieldName] ?? null;

            // Brand new field — needs to be appended
            if ($oldDefinition === null) {
                $result->addPending('append', $fieldName, $newDefinition);

                continue;
            }

            // No change — skip
            if ($oldDefinition === $newDefinition) {
                continue;
            }

            $oldParts = $this->parseDefinition($oldDefinition);
            $newParts = $this->parseDefinition($newDefinition);
            $oldComponent = $oldParts['component'];
            $newComponent = $newParts['component'];

            // Component type changed — too dangerous, warn and skip
            if ($oldComponent !== $newComponent) {
                $result->warn($fieldName, "Component type changed from '{$oldComponent}' to '{$newComponent}' — skipping (change manually)");

                continue;
            }

            $oldModifiers = $oldParts['modifiers'];
            $newModifiers = $newParts['modifiers'];

            $added = array_diff($newModifiers, $oldModifiers);
            $removed = array_diff($oldModifiers, $newModifiers);

            // Warn about removals — never auto-remove
            foreach ($removed as $modifier) {
                $result->warn($fieldName, "Modifier '{$modifier}' removed in YAML — skipping auto-removal (remove manually if intended)");
            }

            // Nothing to add
            if (empty($added)) {
                continue;
            }

            // Patch the file content
            [$content, $patched] = $this->appendModifiersToField(
                content: $content,
                fieldName: $fieldName,
                component: $oldComponent,
                modifiers: $added,
            );

            if ($patched) {
                $result->patched($fieldName, $added);
            } else {
                $result->warn($fieldName, "Could not locate '{$oldComponent}::make('{$fieldName}')' in file — skipping");
            }
        }

        // Warn about fields removed from YAML
        $removedFields = array_diff_key($oldFlat, $newFlat);
        foreach ($removedFields as $fieldName => $definition) {
            $result->warn($fieldName, 'Field removed from YAML — skipping auto-removal (remove manually if intended)');
        }

        // Write file if anything was patched
        if ($result->hasPatches()) {
            file_put_contents($filePath, $content);
        }

        // Handle appends separately (caller does this via SchemaParser)
        return $result;
    }

    /**
     * Patch a table columns file based on old vs new YAML definitions.
     */
    public function patchTable(
        string $filePath,
        array $oldTable,
        array $newTable,
    ): PatchResult {
        $content = file_get_contents($filePath);
        $result = new PatchResult();

        $sections = ['columns', 'filters', 'recordActions', 'toolbarActions'];

        foreach ($sections as $section) {
            $oldItems = $oldTable[$section] ?? [];
            $newItems = $newTable[$section] ?? [];

            if ($section === 'columns') {
                [$content, $sectionResult] = $this->patchTableColumns($content, $oldItems, $newItems);
                $result->merge($sectionResult);
            }
            // filters/actions: simple list — append only for now
        }

        if ($result->hasPatches()) {
            file_put_contents($filePath, $content);
        }

        return $result;
    }

    // -------------------------------------------------------------------------
    // Private: Schema helpers
    // -------------------------------------------------------------------------

    /**
     * Flatten a nested schema (handles Sections, Grids, etc.) into
     * a single-level map of fieldName => definition string.
     */
    private function flattenSchema(array $schema, array &$flat = []): array
    {
        $layoutComponents = ['Section', 'Grid', 'Tabs', 'Tab', 'Fieldset', 'Split', 'Group', 'Repeater'];

        foreach ($schema as $key => $value) {
            if (is_string($value)) {
                // Simple field definition
                $flat[$key] = $value;
            } elseif (is_array($value)) {
                $componentName = array_key_first($value);
                if (in_array($componentName, $layoutComponents, strict: true)) {
                    // Recurse into layout component's schema
                    $innerSchema = $value[$componentName]['schema'] ?? [];
                    $this->flattenSchema($innerSchema, $flat);
                }
            }
        }

        return $flat;
    }

    /**
     * Parse a field definition string into component + modifiers.
     * "TextInput required maxLength:255" → ['component' => 'TextInput', 'modifiers' => ['required', 'maxLength:255']]
     */
    private function parseDefinition(string $definition): array
    {
        $parts = preg_split('/\s+/', mb_trim($definition));

        return [
            'component' => array_shift($parts),
            'modifiers' => $parts,
        ];
    }

    /**
     * Find the field chain in PHP content and append new modifiers to it.
     * Handles both single-line and multiline chains.
     *
     * Returns [updatedContent, wasPatched]
     */
    private function appendModifiersToField(
        string $content,
        string $fieldName,
        string $component,
        array $modifiers,
    ): array {
        $resolvedModifiers = implode('', array_map(
            fn($m) => $this->resolveModifier($m),
            $modifiers,
        ));

        // Match the make() call and everything chained after it on the same
        // or subsequent lines (until we hit a comma or closing bracket on its own line)
        // Pattern: Component::make('fieldName') followed by any ->method() chains
        $pattern = '/(' . preg_quote($component, '/') . '::make\(\'' . preg_quote($fieldName, '/') . '\'\))((?:\s*->[\w]+\([^)]*\))*)/';

        if (preg_match($pattern, $content)) {
            $content = preg_replace(
                $pattern,
                '$1$2' . $resolvedModifiers,
                $content,
                limit: 1,
            );

            return [$content, true];
        }

        return [$content, false];
    }

    // -------------------------------------------------------------------------
    // Private: Table helpers
    // -------------------------------------------------------------------------

    private function patchTableColumns(string $content, array $oldColumns, array $newColumns): array
    {
        $result = new PatchResult();

        foreach ($newColumns as $fieldName => $newDefinition) {
            $oldDefinition = $oldColumns[$fieldName] ?? null;

            if ($oldDefinition === null) {
                $result->addPending('append_column', $fieldName, $newDefinition);

                continue;
            }

            if ($oldDefinition === $newDefinition) {
                continue;
            }

            $oldParts = $this->parseDefinition($oldDefinition);
            $newParts = $this->parseDefinition($newDefinition);

            if ($oldParts['component'] !== $newParts['component']) {
                $result->warn($fieldName, 'Column component type changed — skipping');

                continue;
            }

            $added = array_diff($newParts['modifiers'], $oldParts['modifiers']);
            $removed = array_diff($oldParts['modifiers'], $newParts['modifiers']);

            foreach ($removed as $modifier) {
                $result->warn($fieldName, "Column modifier '{$modifier}' removed in YAML — remove manually");
            }

            if (empty($added)) {
                continue;
            }

            [$content, $patched] = $this->appendModifiersToField(
                content: $content,
                fieldName: $fieldName,
                component: $oldParts['component'],
                modifiers: $added,
            );

            if ($patched) {
                $result->patched($fieldName, $added);
            } else {
                $result->warn($fieldName, "Could not locate column '{$fieldName}' in file");
            }
        }

        return [$content, $result];
    }

    // -------------------------------------------------------------------------
    // Shared: Modifier resolver (mirrors SchemaParser logic)
    // -------------------------------------------------------------------------

    private function resolveModifier(string $modifier): string
    {
        if (str_contains($modifier, ':')) {
            $parts = explode(':', $modifier);
            $method = array_shift($parts);
            $raw = implode(':', $parts);
            $values = array_map(fn($v) => mb_trim($v), explode(',', $raw));
            $args = implode(', ', array_map(function ($v) {
                if (preg_match('/^\{(.+)\}$/', $v, $matches)) {
                    return $matches[1];
                }

                return is_numeric($v) ? $v : "'{$v}'";
            }, $values));

            return '->' . Str::camel($method) . "({$args})";
        }

        return '->' . Str::camel($modifier) . '()';
    }
}
