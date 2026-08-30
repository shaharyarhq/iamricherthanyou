<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

final class BuildCommand extends Command
{
    protected $signature = 'build
                            {--fresh : Run migrate:fresh --seed after blueprint:build}
                            {--force : Force overwrite existing Filament resources}';

    protected $description = 'Erase, rebuild blueprint, migrate, and generate Filament resources';

    public function handle(): int
    {
        // Step 1: blueprint:erase
        $this->line('');
        $this->line('<fg=blue>▶ Erasing blueprint...</>');
        $this->call('blueprint:erase');

        // Step 2: blueprint:build
        $this->line('');
        $this->line('<fg=blue>▶ Building blueprint...</>');
        $this->call('blueprint:build');

        // Step 3: migrate:fresh --seed (optional)
        if ($this->option('fresh')) {
            $this->line('');
            $this->line('<fg=blue>▶ Running migrate:fresh --seed...</>');
            $this->call('migrate:fresh', ['--seed' => true]);
        }

        // $this->line('');
        // $this->line('<fg=blue>▶ Erasing Filament resources...</>');
        // $this->call('filament:erase', ['--no-interaction' => true]);

        // Step 5: filament:generate
        $this->line('');
        $this->line('<fg=blue>▶ Generating Filament resources...</>');

        $args = [];
        if ($this->option('force')) {
            $args['--force'] = true;
        }

        $this->call('filament:generate', $args);

        $this->line('');
        $this->info('🚀 All done!');

        return self::SUCCESS;
    }
}
