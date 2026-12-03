<?php

use Illuminate\Support\Facades\Artisan;

function makeTargetApp(bool $react): string
{
    $dir = sys_get_temp_dir().'/wf-install-'.uniqid();
    mkdir($dir.'/resources/js', 0755, true);
    mkdir($dir.'/routes', 0755, true);
    file_put_contents($dir.'/routes/web.php', "<?php\n");

    file_put_contents($dir.'/package.json', json_encode($react
        ? ['dependencies' => ['react' => '^19.0.0', '@inertiajs/react' => '^3.0.0']]
        : ['dependencies' => ['vue' => '^3.0.0']]));

    config(['workflow.react_ui.target_path' => $dir]);

    return $dir;
}

it('installs nothing into a non-React app, even with --yes', function () {
    $dir = makeTargetApp(react: false);

    $exit = Artisan::call('workflow:install-react-builder', ['--yes' => true]);

    expect($exit)->toBe(0)
        ->and(file_exists($dir.'/resources/js/pages/workflow/builder.tsx'))->toBeFalse()
        ->and(file_exists($dir.'/app/Http/Controllers/WorkflowBuilderController.php'))->toBeFalse();
});

it('installs the controller, page and routes into a React app and wires the routes once', function () {
    $dir = makeTargetApp(react: true);

    $exit = Artisan::call('workflow:install-react-builder', ['--yes' => true]);

    expect($exit)->toBe(0)
        ->and(file_exists($dir.'/app/Http/Controllers/WorkflowBuilderController.php'))->toBeTrue()
        ->and(file_exists($dir.'/resources/js/pages/workflow/builder.tsx'))->toBeTrue()
        ->and(file_exists($dir.'/routes/workflow-builder.php'))->toBeTrue()
        ->and(substr_count((string) file_get_contents($dir.'/routes/web.php'), 'workflow-builder'))->toBeGreaterThanOrEqual(1);

    // Running it again must not duplicate the require line in routes/web.php.
    $before = (string) file_get_contents($dir.'/routes/web.php');
    Artisan::call('workflow:install-react-builder', ['--yes' => true]);
    expect((string) file_get_contents($dir.'/routes/web.php'))->toBe($before);
});

it('does not overwrite an existing page without --force', function () {
    $dir = makeTargetApp(react: true);
    mkdir($dir.'/resources/js/pages/workflow', 0755, true);
    file_put_contents($dir.'/resources/js/pages/workflow/builder.tsx', '// my own page');

    Artisan::call('workflow:install-react-builder', ['--yes' => true]);
    expect((string) file_get_contents($dir.'/resources/js/pages/workflow/builder.tsx'))->toBe('// my own page');

    Artisan::call('workflow:install-react-builder', ['--yes' => true, '--force' => true]);
    expect((string) file_get_contents($dir.'/resources/js/pages/workflow/builder.tsx'))->not->toBe('// my own page');
});
