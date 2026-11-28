<?php

namespace Matrich\Workflow\Actions;

/** What an Action returns to the engine. */
class ActionResult
{
    public function __construct(
        public string $status, // 'ok' | 'waiting_approval' | 'failed'
        public ?string $message = null,
        public array $data = [],
    ) {
    }

    public static function ok(?string $message = null, array $data = []): self
    {
        return new self('ok', $message, $data);
    }

    /** The step is done for now; the workflow pauses for an approval. */
    public static function waitingApproval(?string $message = null): self
    {
        return new self('waiting_approval', $message);
    }

    public static function failed(string $message, array $data = []): self
    {
        return new self('failed', $message, $data);
    }

    public function isOk(): bool
    {
        return $this->status === 'ok';
    }

    public function isWaitingApproval(): bool
    {
        return $this->status === 'waiting_approval';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
