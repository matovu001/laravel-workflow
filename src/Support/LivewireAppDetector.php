<?php

namespace Matrich\Workflow\Support;

/**
 * Detects whether the host application uses Livewire, by reading its
 * composer.json (Livewire is a PHP dependency, so — unlike React, which
 * is detected from package.json — this is where the evidence lives).
 * Used to keep the Livewire builder strictly opt-in.
 */
class LivewireAppDetector
{
    public function __construct(private readonly string $basePath) {}

    /** @return array{composer_json: bool, livewire: bool} */
    public function detect(): array
    {
        $composerPath = $this->basePath.'/composer.json';
        $result = ['composer_json' => is_file($composerPath), 'livewire' => false];

        if ($result['composer_json']) {
            $composer = json_decode((string) file_get_contents($composerPath), true) ?: [];
            $requires = array_merge(
                (array) ($composer['require'] ?? []),
                (array) ($composer['require-dev'] ?? []),
            );

            $result['livewire'] = array_key_exists('livewire/livewire', $requires);
        }

        return $result;
    }

    public function isLivewireApp(): bool
    {
        return $this->detect()['livewire'];
    }
}
