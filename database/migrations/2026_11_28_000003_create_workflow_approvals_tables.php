<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('workflow_runs')->cascadeOnDelete();
            $table->string('step_key');
            $table->unsignedInteger('stage')->nullable();
            $table->string('approver_type')->default('user'); // user | external
            $table->unsignedBigInteger('approver_id')->nullable();
            $table->string('approver_email')->nullable();
            $table->string('decision')->nullable(); // approved | rejected
            $table->text('comment')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['run_id', 'step_key']);
        });

        Schema::create('workflow_external_approval_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('workflow_runs')->cascadeOnDelete();
            $table->string('step_key');
            $table->string('token', 64)->unique();
            $table->string('approver_email');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_external_approval_tokens');
        Schema::dropIfExists('workflow_approvals');
    }
};
