<?php

use Matrich\Workflow\Support\LivewireAppDetector;

function makeComposerApp(?array $composer = null): string
{
    $dir = sys_get_temp_dir().'/wf-lw-detect-'.uniqid();
    mkdir($dir, 0755, true);

    if ($composer !== null) {
        file_put_contents($dir.'/composer.json', json_encode($composer));
    }

    return $dir;
}

it('detects livewire/livewire in require', function () {
    $dir = makeComposerApp(['require' => ['livewire/livewire' => '^3.0']]);

    expect((new LivewireAppDetector($dir))->isLivewireApp())->toBeTrue();
});

it('detects livewire/livewire in require-dev', function () {
    $dir = makeComposerApp(['require-dev' => ['livewire/livewire' => '^3.0']]);

    expect((new LivewireAppDetector($dir))->isLivewireApp())->toBeTrue();
});

it('does not flag an app without Livewire', function () {
    $dir = makeComposerApp(['require' => ['inertiajs/inertia-laravel' => '^2.0']]);

    expect((new LivewireAppDetector($dir))->isLivewireApp())->toBeFalse();
});

it('does not flag an app with no composer.json', function () {
    $dir = makeComposerApp(null);

    expect((new LivewireAppDetector($dir))->isLivewireApp())->toBeFalse();
});
