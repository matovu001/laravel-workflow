<?php

namespace Matrich\Workflow\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Matrich\Workflow\Models\ExternalApprovalToken;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Creates the external approver's token and sends them the signed link.
 *
 * The link needs no login: it carries a random token that expires
 * (default 72 hours) and is marked used after one decision. Replace
 * the Log call with a real Mail in your app.
 */
class SendExternalApprovalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public WorkflowRun $run,
        public string $stepKey,
        public array $config = [],
    ) {
        $this->onQueue(config('workflow.queue'));
    }

    public function backoff(): array
    {
        return config('workflow.job_backoff', [10, 30, 60]);
    }

    public function handle(): void
    {
        $email = $this->config['email'] ?? $this->run->subject_data['external_approver_email'] ?? null;

        if (! $email) {
            Log::warning('External approval requested but no approver email is configured.', [
                'run_id' => $this->run->id, 'step' => $this->stepKey,
            ]);

            return;
        }

        $token = ExternalApprovalToken::generate(
            $this->run,
            $this->stepKey,
            $email,
            (int) config('workflow.external_approval.token_ttl_hours', 72),
        );

        $url = URL::signedRoute(
            'workflow.external-approval.show',
            ['token' => $token->token],
            now()->addHours((int) config('workflow.external_approval.token_ttl_hours', 72)),
        );

        Log::info('External approval link created', [
            'run_id' => $this->run->id,
            'step' => $this->stepKey,
            'email' => $email,
            'url' => $url,
        ]);
    }
}
