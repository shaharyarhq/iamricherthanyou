<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Commands\Support\SchemaParser;
use App\Console\Commands\Support\TableParser;
use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Yaml\Yaml;

final class GenerateFilamentResourcesCommand extends Command
{
    protected $signature = 'filament:generate
                            {file? : Path to the YAML file (default: filament.yaml in project root)}
                            {--force : Overwrite existing resources}';

    protected $description = 'Generate Filament resources from a YAML definition file';

    protected array $generatedFiles = [];

    public function handle(): int
    {
        $file = $this->argument('file') ?? base_path('filament.yaml');

        if (! file_exists($file)) {
            $this->error("YAML file not found: {$file}");
            $this->line('');
            $this->line('Create a <comment>filament.yaml</comment> in your project root.');

            return self::FAILURE;
        }

        $yaml = Yaml::parseFile($file);

        if (empty($yaml['panel'])) {
            $this->error("YAML must have a top-level 'panel' key.");

            return self::FAILURE;
        }

        $schemaParser = new SchemaParser();
        $tableParser = new TableParser();

        foreach ($yaml['panel'] as $panelId => $panelConfig) {
            $resources = $panelConfig['resources'] ?? [];

            if (empty($resources)) {
                $this->warn("Panel '{$panelId}' has no resources defined. Skipping.");

                continue;
            }

            $this->info("Panel: {$panelId}");

            foreach ($resources as $resourceKey => $resourceConfig) {
                $resourceConfig ??= [];

                // Parse "Group/ResourceName" or plain "ResourceName"
                [$group, $resourceName] = $this->parseResourceKey($resourceKey);

                $label = $group
                    ? "<comment>{$group}</comment>/<comment>{$resourceName}</comment>"
                    : "<comment>{$resourceName}</comment>";

                $this->line("  Generating {$label}Resource...");

                $resourceFile = $this->resolveResourcePath($panelId, $resourceName, $group);

                if (file_exists($resourceFile) && ! $this->option('force')) {
                    $this->line("  <fg=yellow>⚠ Skipping {$resourceName}Resource — already exists (use --force to overwrite)</>");

                    continue;
                }

                $args = [
                    'model' => $resourceName,
                    '--panel' => $panelId,
                    '--record-title-attribute' => $resourceConfig['title_attribute'] ?? 'name',
                    '--no-interaction' => true,
                    '--view' => true,
                ];

                // Auto-resolve model namespace from group if not explicitly provided
                // Masters/Customer → --model-namespace=App\Models\Masters
                if (! empty($resourceConfig['model_namespace'])) {
                    $args['--model-namespace'] = $resourceConfig['model_namespace'];
                } elseif ($group) {
                    $args['--model-namespace'] = "App\\Models\\{$group}";
                }

                if ($this->option('force')) {
                    $args['--force'] = true;
                }

                if (! empty($resourceConfig['simple'])) {
                    $args['--simple'] = true;
                }

                if (! empty($resourceConfig['soft_deletes'])) {
                    $args['--soft-deletes'] = true;
                }

                if (! empty($resourceConfig['generate'])) {
                    $args['--generate'] = true;
                }

                if (! empty($resourceConfig['nested'])) {
                    $args['--nested'] = $resourceConfig['nested'];
                }

                if (isset($resourceConfig['view']) && $resourceConfig['view'] === false) {
                    unset($args['--view']);
                }

                $before = $this->snapshotFilament($panelId);

                $this->call('make:filament-resource', $args);

                $after = $this->snapshotFilament($panelId);
                $newFiles = array_diff($after, $before);
                $this->generatedFiles = array_merge($this->generatedFiles, $newFiles);

                // Move generated files into Group subfolder + fix namespaces
                if ($group) {
                    $movedFiles = $this->moveToGroup($newFiles, $panelId, $resourceName, $group);

                    // Replace original paths with moved paths for downstream use
                    $this->generatedFiles = array_merge(
                        array_diff($this->generatedFiles, $newFiles),
                        $movedFiles,
                    );

                    $newFiles = $movedFiles;
                }

                if (! empty($resourceConfig['schema'])) {
                    $this->injectSchema(
                        resourceName: $resourceName,
                        panelId: $panelId,
                        schema: $resourceConfig['schema'],
                        parser: $schemaParser,
                        group: $group,
                    );
                }

                if (! empty($resourceConfig['table'])) {
                    $this->injectTable(
                        resourceName: $resourceName,
                        panelId: $panelId,
                        table: $resourceConfig['table'],
                        parser: $tableParser,
                        group: $group,
                    );
                }

                if (! empty($resourceConfig['relationManagers'])) {
                    $this->generateRelationManagers(
                        resourceName: $resourceName,
                        panelId: $panelId,
                        relationManagers: $resourceConfig['relationManagers'],
                        group: $group,
                    );
                }

                if ($group) {
                    $this->injectNavigationGroup(
                        resourceName: $resourceName,
                        panelId: $panelId,
                        group: $group,
                        navigationGroup: $resourceConfig['navigation_group'] ?? $group,
                    );
                }
            }
        }

        $this->cacheGeneratedFiles();

        $this->line('');
        $this->info('Done!');

        return self::SUCCESS;
    }

    /**
     * Parse "Group/ResourceName" into [$group, $resourceName].
     * Plain "ResourceName" with no slash returns [null, $resourceName].
     *
     * Examples:
     *   "Masters/Customer"   → ['Masters',    'Customer']
     *   "Accounting/Invoice" → ['Accounting', 'Invoice']
     *   "Customer"           → [null,          'Customer']
     */
    protected function parseResourceKey(string $key): array
    {
        if (str_contains($key, '/')) {
            [$group, $resourceName] = explode('/', $key, 2);

            return [Str::studly(mb_trim($group)), Str::studly(mb_trim($resourceName))];
        }

        return [null, Str::studly(mb_trim($key))];
    }

    /**
     * Resolve the expected resource file path, accounting for optional group subfolder.
     */
    protected function resolveResourcePath(string $panelId, string $resourceName, ?string $group): string
    {
        $plural = Str::pluralStudly($resourceName);
        $panelPath = app_path('Filament/' . Str::studly($panelId) . '/Resources');

        return $group
            ? "{$panelPath}/{$group}/{$plural}/{$resourceName}Resource.php"
            : "{$panelPath}/{$plural}/{$resourceName}Resource.php";
    }

    /**
     * Filament always generates flat into Resources/ — this method physically
     * moves the files into Resources/Group/ and rewrites namespace declarations.
     *
     * Returns the new file paths.
     */
    protected function moveToGroup(array $files, string $panelId, string $resourceName, string $group): array
    {
        $panelStudly = Str::studly($panelId);
        $basePath = app_path("Filament/{$panelStudly}/Resources");
        $groupPath = "{$basePath}/{$group}";
        $baseNs = "App\\Filament\\{$panelStudly}\\Resources";
        $groupedNs = "App\\Filament\\{$panelStudly}\\Resources\\{$group}";
        $movedFiles = [];

        foreach ($files as $file) {
            if (! file_exists($file) || ! str_ends_with($file, '.php')) {
                continue;
            }

            $relativePath = mb_ltrim(str_replace($basePath, '', $file), '/');
            $newPath = "{$groupPath}/{$relativePath}";
            $newDir = dirname($newPath);

            if (! is_dir($newDir)) {
                mkdir($newDir, 0755, recursive: true);
            }

            $content = file_get_contents($file);

            // Fix namespace App\Filament\Panel\Resources\Foo → App\Filament\Panel\Resources\Group\Foo
            $content = str_replace(
                "namespace {$baseNs}\\",
                "namespace {$groupedNs}\\",
                $content,
            );

            // Fix flat namespace App\Filament\Panel\Resources; → App\Filament\Panel\Resources\Group;
            $content = preg_replace(
                '/^namespace ' . preg_quote($baseNs, '/') . ';$/m',
                "namespace {$groupedNs};",
                $content,
            );

            // Fix use statements referencing sibling classes in flat namespace
            $plural = Str::pluralStudly($resourceName);
            $content = str_replace(
                "use {$baseNs}\\{$plural}\\",
                "use {$groupedNs}\\{$plural}\\",
                $content,
            );

            file_put_contents($newPath, $content);
            unlink($file);

            // Recursively clean up empty directories left behind, up to Resources/
            $this->pruneEmptyDirs(dirname($file), $basePath);

            $movedFiles[] = $newPath;
        }

        $this->line("    <fg=green>✓ Moved into Resources/{$group}/ with updated namespaces</>");

        return $movedFiles;
    }

    /**
     * Walk up the directory tree removing empty dirs,
     * stopping before we reach or go above $stopAt.
     */
    protected function pruneEmptyDirs(string $dir, string $stopAt): void
    {
        // Normalise — never delete the stop boundary itself
        $stopAt = mb_rtrim($stopAt, '/');

        while (true) {
            $dir = mb_rtrim($dir, '/');

            // Never go above or equal to the stop boundary
            if ($dir === $stopAt || ! str_starts_with($dir, $stopAt)) {
                break;
            }

            if (! is_dir($dir)) {
                break;
            }

            // scandir always returns ['.', '..'] for empty dirs — 2 entries = empty
            if (count(scandir($dir)) !== 2) {
                break;
            }

            rmdir($dir);

            // Move one level up
            $dir = dirname($dir);
        }
    }

    /**
     * Inject $navigationGroup property into the Resource class automatically.
     */
    protected function injectNavigationGroup(
        string $resourceName,
        string $panelId,
        string $group,
        string $navigationGroup,
    ): void {
        $resourceFile = $this->resolveResourcePath($panelId, $resourceName, $group);

        if (! file_exists($resourceFile)) {
            return;
        }

        $content = file_get_contents($resourceFile);

        if (str_contains($content, 'navigationGroup')) {
            return;
        }

        $content = preg_replace(
            '/(protected static \?string \$model = [^;]+;)/m',
            "$1\n\n    protected static string|\\UnitEnum|null \$navigationGroup = '{$navigationGroup}';",
            $content,
        );

        file_put_contents($resourceFile, $content);

        $this->line("    <fg=green>✓ navigationGroup set to '{$navigationGroup}'</>");
    }

    protected function generateRelationManagers(
        string $resourceName,
        string $panelId,
        array $relationManagers,
        ?string $group = null,
    ): void {
        $plural = Str::pluralStudly($resourceName);
        $panelStudly = Str::studly($panelId);

        $resourceFqn = $group
            ? "App\\Filament\\{$panelStudly}\\Resources\\{$group}\\{$plural}\\{$resourceName}Resource"
            : "App\\Filament\\{$panelStudly}\\Resources\\{$plural}\\{$resourceName}Resource";

        foreach ($relationManagers as $relationship => $config) {
            $config = $config ?? [];

            $this->line("    Generating <comment>{$relationship}RelationManager</comment>...");

            $args = [
                'resource' => $resourceFqn,
                'relationship' => $relationship,
                '--panel' => $panelId,
                '--record-title-attribute' => $config['title_attribute'] ?? 'name',
                '--no-interaction' => true,
            ];

            if (! empty($config['related_resource'])) {
                // Support "Group/RelatedResource" syntax here too
                [$relatedGroup, $relatedName] = $this->parseResourceKey($config['related_resource']);
                $relatedGroup = $relatedGroup ?? $group;
                $relatedPlural = Str::pluralStudly($relatedName);
                $args['--related-resource'] = $relatedGroup
                    ? "App\\Filament\\{$panelStudly}\\Resources\\{$relatedGroup}\\{$relatedPlural}\\{$relatedName}Resource"
                    : "App\\Filament\\{$panelStudly}\\Resources\\{$relatedPlural}\\{$relatedName}Resource";
            }

            if (! empty($config['view'])) {
                $args['--view'] = true;
            }

            if (! empty($config['soft_deletes'])) {
                $args['--soft-deletes'] = true;
            }

            if ($this->option('force')) {
                $args['--force'] = true;
            }

            $before = $this->snapshotFilament($panelId);
            $this->call('make:filament-relation-manager', $args);
            $after = $this->snapshotFilament($panelId);
            $newFiles = array_diff($after, $before);
            $this->generatedFiles = array_merge($this->generatedFiles, $newFiles);

            if ($group) {
                $movedFiles = $this->moveToGroup($newFiles, $panelId, $resourceName, $group);
                $this->generatedFiles = array_merge(
                    array_diff($this->generatedFiles, $newFiles),
                    $movedFiles,
                );
            }
        }
    }

    protected function snapshotFilament(string $panelId): array
    {
        $dir = app_path('Filament/' . Str::studly($panelId));

        if (! is_dir($dir)) {
            return [];
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
        );

        return array_map(
            fn($file) => $file->getPathname(),
            iterator_to_array($iterator),
        );
    }

    protected function cacheGeneratedFiles(): void
    {
        $cache = base_path('.filament');

        $existing = file_exists($cache)
            ? json_decode(file_get_contents($cache), true)
            : [];

        $merged = array_unique(array_merge($existing, $this->generatedFiles));

        file_put_contents($cache, json_encode($merged, JSON_PRETTY_PRINT));
    }

    protected function injectSchema(
        string $resourceName,
        string $panelId,
        array $schema,
        SchemaParser $parser,
        ?string $group = null,
    ): void {
        $plural = Str::pluralStudly($resourceName);
        $formFile = $group
            ? app_path('Filament/' . Str::studly($panelId) . "/Resources/{$group}/{$plural}/Schemas/{$resourceName}Form.php")
            : app_path('Filament/' . Str::studly($panelId) . "/Resources/{$plural}/Schemas/{$resourceName}Form.php");

        if (! file_exists($formFile)) {
            $this->warn("    Could not find {$resourceName}Form.php — skipping schema injection.");

            return;
        }

        $parser->resetImports();

        $generated = $parser->parse($schema);
        $imports = $parser->getImports();
        $content = file_get_contents($formFile);

        $content = preg_replace(
            '/->components\(\[\s*\/\/\s*\]\)/',
            "->components([\n{$generated},\n            ])",
            $content,
        );

        $content = $this->injectImports($content, $imports);

        file_put_contents($formFile, $content);

        $this->line("    <fg=green>✓ Schema injected into {$resourceName}Form.php</>");
    }

    protected function injectTable(
        string $resourceName,
        string $panelId,
        array $table,
        TableParser $parser,
        ?string $group = null,
    ): void {
        $plural = Str::pluralStudly($resourceName);
        $tableFile = $group
            ? app_path('Filament/' . Str::studly($panelId) . "/Resources/{$group}/{$plural}/Tables/{$plural}Table.php")
            : app_path('Filament/' . Str::studly($panelId) . "/Resources/{$plural}/Tables/{$plural}Table.php");

        if (! file_exists($tableFile)) {
            $this->warn("    Could not find {$plural}Table.php — skipping table injection.");

            return;
        }

        $parser->resetImports();

        $parsed = $parser->parse($table);
        $imports = $parser->getImports();
        $content = file_get_contents($tableFile);

        if (! empty($parsed['columns'])) {
            $content = preg_replace(
                '/->columns\(\[\s*\/\/\s*\]\)/',
                "->columns([\n{$parsed['columns']},\n            ])",
                $content,
            );
        }

        if (! empty($parsed['filters'])) {
            $content = preg_replace(
                '/->filters\(\[\s*\/\/\s*\]\)/',
                "->filters([\n{$parsed['filters']},\n            ])",
                $content,
            );
        }

        if (! empty($parsed['recordActions'])) {
            $content = preg_replace(
                '/->recordActions\(\[[\s\S]*?\]\)/',
                "->recordActions([\n{$parsed['recordActions']},\n            ])",
                $content,
            );
        }

        if (! empty($parsed['toolbarActions'])) {
            $content = preg_replace(
                '/->toolbarActions\(\[[\s\S]*?\]\)/',
                "->toolbarActions([\n{$parsed['toolbarActions']},\n            ])",
                $content,
            );
        }

        $content = $this->injectImports($content, $imports);

        file_put_contents($tableFile, $content);

        $this->line("    <fg=green>✓ Table injected into {$plural}Table.php</>");
    }

    protected function injectImports(string $content, array $imports): string
    {
        if (empty($imports)) {
            return $content;
        }

        sort($imports);

        $useStatements = implode("\n", array_filter(
            array_map(fn($i) => "use {$i};", $imports),
            fn($statement) => ! str_contains($content, $statement),
        ));

        if (empty($useStatements)) {
            return $content;
        }

        return preg_replace(
            '/((?:^use [^;]+;\n)+)/m',
            "$1{$useStatements}\n",
            $content,
            limit: 1,
        );
    }
}
