<?php

use Illuminate\Support\Facades\Artisan;

function makeLivewireTargetApp(bool $livewire): string
{
    $dir = sys_get_temp_dir().'/wf-lw-install-'.uniqid();
    mkdir($dir.'/routes', 0755, true);
    file_put_contents($dir.'/routes/web.php', "<?php\n");

    file_put_contents($dir.'/composer.json', json_encode($livewire
        ? ['require' => ['livewire/livewire' => '^3.0']]
        : ['require' => ['inertiajs/inertia-laravel' => '^2.0']]));

    config(['workflow.livewire_ui.target_path' => $dir]);

    return $dir;
}

it('installs nothing into a non-Livewire app, even with --yes', function () {
    $dir = makeLivewireTargetApp(livewire: false);

    $exit = Artisan::call('workflow:install-livewire-builder', ['--yes' => true]);

    expect($exit)->toBe(0)
        ->and(file_exists($dir.'/app/Livewire/WorkflowBuilder.php'))->toBeFalse();
});

it('installs the component, view and routes into a Livewire app and wires the routes once', function () {
    $dir = makeLivewireTargetApp(livewire: true);

    $exit = Artisan::call('workflow:install-livewire-builder', ['--yes' => true]);

    expect($exit)->toBe(0)
        ->and(file_exists($dir.'/app/Livewire/WorkflowBuilder.php'))->toBeTrue()
        ->and(file_exists($dir.'/resources/views/livewire/workflow-builder.blade.php'))->toBeTrue()
        ->and(file_exists($dir.'/routes/workflow-builder-livewire.php'))->toBeTrue();

    $before = (string) file_get_contents($dir.'/routes/web.php');
    expect($before)->toContain('workflow-builder-livewire');

    Artisan::call('workflow:install-livewire-builder', ['--yes' => true]);
    expect((string) file_get_contents($dir.'/routes/web.php'))->toBe($before);
});

it('does not overwrite an existing component without --force', function () {
    $dir = makeLivewireTargetApp(livewire: true);
    mkdir($dir.'/app/Livewire', 0755, true);
    file_put_contents($dir.'/app/Livewire/WorkflowBuilder.php', '<?php // my own component');

    Artisan::call('workflow:install-livewire-builder', ['--yes' => true]);
    expect((string) file_get_contents($dir.'/app/Livewire/WorkflowBuilder.php'))->toBe('<?php // my own component');

    Artisan::call('workflow:install-livewire-builder', ['--yes' => true, '--force' => true]);
    expect((string) file_get_contents($dir.'/app/Livewire/WorkflowBuilder.php'))->not->toBe('<?php // my own component');
});
