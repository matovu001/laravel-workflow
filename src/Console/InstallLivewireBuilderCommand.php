<?php

namespace Matrich\Workflow\Console;

use Illuminate\Console\Command;
use Matrich\Workflow\Support\LivewireAppDetector;

/**
 * Optional Livewire builder installer — the Livewire counterpart of
 * workflow:install-react-builder. Auto-detects Livewire from the host
 * app's composer.json, asks, and only then copies the component, its
 * Blade view and a routes file into the host app.
 *
 *   php artisan workflow:install-livewire-builder          (detects + asks)
 *   php artisan workflow:install-livewire-builder --yes    (detects, no prompt)
 *   php artisan workflow:install-livewire-builder --force  (overwrite files)
 */
class InstallLivewireBuilderCommand extends Command
{
    protected $signature = 'workflow:install-livewire-builder {--yes : Skip the confirmation prompt} {--force : Overwrite files that already exist}';

    protected $description = 'Install the optional Livewire workflow builder (Livewire apps only, auto-detected)';

    private const MARKER = '// workflow-builder-livewire (added by workflow:install-livewire-builder)';

    public function handle(): int
    {
        $target = (string) (config('workflow.livewire_ui.target_path') ?: base_path());
        $detector = new LivewireAppDetector($target);

        if (! $detector->isLivewireApp()) {
            $this->info("No Livewire app detected at {$target} (livewire/livewire not in composer.json) — the Livewire builder is optional and was not installed. Nothing changed.");

            return self::SUCCESS;
        }

        $this->info('Livewire app detected.');

        if (! $this->option('yes') && ! $this->confirm('Install the optional Livewire workflow builder into this app?', false)) {
            $this->info('Skipped — nothing was installed.');

            return self::SUCCESS;
        }

        $files = [
            'WorkflowBuilder.php.stub' => 'app/Livewire/WorkflowBuilder.php',
            'workflow-builder.blade.php.stub' => 'resources/views/livewire/workflow-builder.blade.php',
            'workflow-builder-livewire-routes.php.stub' => 'routes/workflow-builder-livewire.php',
        ];

        foreach ($files as $stub => $relative) {
            $destination = $target.'/'.$relative;

            if (is_file($destination) && ! $this->option('force')) {
                $this->warn("Exists, skipped: {$relative} (use --force to overwrite)");

                continue;
            }

            if (! is_dir(dirname($destination))) {
                mkdir(dirname($destination), 0755, true);
            }

            copy(__DIR__.'/../../stubs/livewire/'.$stub, $destination);
            $this->line("Installed: {$relative}");
        }

        $this->ensureRoutesAreLoaded($target);

        $this->newLine();
        $this->info('Done. Open /workflow-builder-livewire in your browser.');
        $this->line("It renders inside your app's Livewire layout (config 'livewire.layout').");

        return self::SUCCESS;
    }

    /** Add a single marked require line to routes/web.php (idempotent). */
    private function ensureRoutesAreLoaded(string $target): void
    {
        $web = $target.'/routes/web.php';

        if (! is_file($web)) {
            $this->warn('routes/web.php not found — add this line to your routes file yourself:');
            $this->line("    require __DIR__.'/workflow-builder-livewire.php';");

            return;
        }

        $contents = (string) file_get_contents($web);

        if (str_contains($contents, self::MARKER)) {
            return;
        }

        file_put_contents($web, rtrim($contents)."\n\n".self::MARKER."\nrequire __DIR__.'/workflow-builder-livewire.php';\n");
        $this->line('Routes: added the workflow-builder-livewire require line to routes/web.php');
    }
}
