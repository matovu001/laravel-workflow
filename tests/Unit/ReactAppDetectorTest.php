<?php

use Matrich\Workflow\Support\ReactAppDetector;

function makeAppDir(?array $packageJson = null, bool $jsDir = true): string
{
    $dir = sys_get_temp_dir().'/wf-detect-'.uniqid();
    mkdir($dir, 0755, true);

    if ($packageJson !== null) {
        file_put_contents($dir.'/package.json', json_encode($packageJson));
    }

    if ($jsDir) {
        mkdir($dir.'/resources/js', 0755, true);
    }

    return $dir;
}

it('detects an Inertia React app from package.json', function () {
    $dir = makeAppDir(['dependencies' => ['react' => '^19.0.0', '@inertiajs/react' => '^3.0.0']]);

    $detector = new ReactAppDetector($dir);

    expect($detector->isInertiaReactApp())->toBeTrue()
        ->and($detector->isReactApp())->toBeTrue();
});

it('detects react in devDependencies too', function () {
    $dir = makeAppDir(['devDependencies' => ['react' => '^19.0.0', '@inertiajs/react' => '^3.0.0']]);

    expect((new ReactAppDetector($dir))->isInertiaReactApp())->toBeTrue();
});

it('does not flag a Vue app as an Inertia React app', function () {
    $dir = makeAppDir(['dependencies' => ['vue' => '^3.0.0', '@inertiajs/vue3' => '^3.0.0']]);

    $detector = new ReactAppDetector($dir);

    expect($detector->isInertiaReactApp())->toBeFalse()
        ->and($detector->isReactApp())->toBeFalse();
});

it('does not flag an app with no package.json', function () {
    $dir = makeAppDir(null);

    expect((new ReactAppDetector($dir))->isInertiaReactApp())->toBeFalse();
});

it('requires the resources/js directory', function () {
    $dir = makeAppDir(['dependencies' => ['react' => '^19.0.0', '@inertiajs/react' => '^3.0.0']], jsDir: false);

    expect((new ReactAppDetector($dir))->isInertiaReactApp())->toBeFalse();
});
