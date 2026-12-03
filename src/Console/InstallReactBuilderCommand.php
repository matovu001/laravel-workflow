<?php

namespace Matrich\Workflow\Console;

use Illuminate\Console\Command;
use Matrich\Workflow\Support\ReactAppDetector;

/**
 * Optional React Flow builder installer.
 *
 * Why a command? A Composer package cannot prompt during
 * `composer require` — packages never run interactive code then. So the
 * flow is: install the package, run this command once. It AUTO-DETECTS
 * a React + Inertia app from package.json; in any other app it does
 * nothing at all. In a React app it ASKS before copying anything.
 *
 *   php artisan workflow:install-react-builder          (detects + asks)
 *   php artisan workflow:install-react-builder --yes    (detects, no prompt)
 *   php artisan workflow:install-react-builder --force  (overwrite files)
 *
 * It copies three stubs into the host app (controller, React Flow page,
 * routes file), adds a marked require line to routes/web.php, and tells
 * you the one npm package to install — it never runs npm for you.
 */
class InstallReactBuilderCommand extends Command
{
    protected $signature = 'workflow:install-react-builder {--yes : Skip the confirmation prompt} {--force : Overwrite files that already exist}';

    protected $description = 'Install the optional React Flow workflow builder (React + Inertia apps only, auto-detected)';

    private const MARKER = '// workflow-builder (added by workflow:install-react-builder)';

    public function handle(): int
    {
        $target = (string) (config('workflow.react_ui.target_path') ?: base_path());
        $detector = new ReactAppDetector($target);

        if (! $detector->isInertiaReactApp()) {
            $this->info("No React + Inertia app detected at {$target} — the React Flow builder is optional and was not installed. Nothing changed.");

            return self::SUCCESS;
        }

        $this->info('React + Inertia app detected.');

        if (! $this->option('yes') && ! $this->confirm('Install the optional React Flow workflow builder into this app?', false)) {
            $this->info('Skipped — nothing was installed.');

            return self::SUCCESS;
        }

        $files = [
            'WorkflowBuilderController.php.stub' => 'app/Http/Controllers/WorkflowBuilderController.php',
            'builder.tsx.stub' => 'resources/js/pages/workflow/builder.tsx',
            'workflow-builder-routes.php.stub' => 'routes/workflow-builder.php',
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

            copy(__DIR__.'/../../stubs/react/'.$stub, $destination);
            $this->line("Installed: {$relative}");
        }

        $this->ensureRoutesAreLoaded($target);

        $this->newLine();
        $this->info('Done. One step left: npm install @xyflow/react');
        $this->line('Then open /workflow-builder in your browser.');

        return self::SUCCESS;
    }

    /** Add a single marked require line to routes/web.php (idempotent). */
    private function ensureRoutesAreLoaded(string $target): void
    {
        $web = $target.'/routes/web.php';

        if (! is_file($web)) {
            $this->warn('routes/web.php not found — add this line to your routes file yourself:');
            $this->line("    require __DIR__.'/workflow-builder.php';");

            return;
        }

        $contents = (string) file_get_contents($web);

        if (str_contains($contents, self::MARKER)) {
            return;
        }

        file_put_contents($web, rtrim($contents)."\n\n".self::MARKER."\nrequire __DIR__.'/workflow-builder.php';\n");
        $this->line('Routes: added the workflow-builder require line to routes/web.php');
    }
}
