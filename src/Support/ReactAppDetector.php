<?php

namespace Matrich\Workflow\Support;

/**
 * Detects whether the host application is a React (ideally Inertia React)
 * app, by reading its package.json. Used to keep the React Flow builder
 * strictly opt-in: non-React apps are never prompted and never get
 * React files copied into them.
 */
class ReactAppDetector
{
    public function __construct(private readonly string $basePath) {}

    /** @return array{package_json: bool, react: bool, inertia_react: bool, js_dir: bool} */
    public function detect(): array
    {
        $packageJsonPath = $this->basePath.'/package.json';
        $result = [
            'package_json' => is_file($packageJsonPath),
            'react' => false,
            'inertia_react' => false,
            'js_dir' => is_dir($this->basePath.'/resources/js'),
        ];

        if ($result['package_json']) {
            $package = json_decode((string) file_get_contents($packageJsonPath), true) ?: [];
            $deps = array_merge(
                (array) ($package['dependencies'] ?? []),
                (array) ($package['devDependencies'] ?? []),
            );

            $result['react'] = array_key_exists('react', $deps);
            $result['inertia_react'] = array_key_exists('@inertiajs/react', $deps);
        }

        return $result;
    }

    /** True only for an Inertia React app — the stack the builder page is written for. */
    public function isInertiaReactApp(): bool
    {
        $d = $this->detect();

        return $d['react'] && $d['inertia_react'] && $d['js_dir'];
    }

    public function isReactApp(): bool
    {
        return $this->detect()['react'];
    }
}
