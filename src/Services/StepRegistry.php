<?php

namespace Matrich\Workflow\Services;

use Matrich\Workflow\Actions\Action;
use Matrich\Workflow\Exceptions\StepNotFoundException;

/**
 * Maps a step key (the string stored in the database) to an Action class.
 *
 * Adding a new step means: write one Action class, register it here
 * (config/workflow.php or StepRegistry::register()), and add a
 * workflow_definition_steps row. The engine never changes.
 */
class StepRegistry
{
    /** @var array<string, class-string<Action>> */
    protected array $steps = [];

    public function register(string $key, string $actionClass): self
    {
        $this->steps[$key] = $actionClass;

        return $this;
    }

    public function has(string $key): bool
    {
        return isset($this->steps[$key]);
    }

    /** @return class-string<Action> */
    public function resolve(string $key): string
    {
        if (! $this->has($key)) {
            throw StepNotFoundException::forKey($key);
        }

        return $this->steps[$key];
    }

    public function make(string $key): Action
    {
        $class = $this->resolve($key);

        return new $class();
    }

    /** @return array<string, class-string<Action>> */
    public function all(): array
    {
        return $this->steps;
    }
}
