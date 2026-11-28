<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('definition_id')->nullable()->constrained('workflow_definitions')->nullOnDelete();
            $table->string('definition_slug');
            $table->unsignedInteger('definition_version');
            $table->nullableMorphs('subject');
            $table->json('subject_data')->nullable();
            $table->string('status')->default('pending');
            $table->unsignedInteger('current_stage')->nullable();
            $table->unsignedBigInteger('started_by')->nullable();
            $table->timestamps();
            $table->index(['definition_slug', 'status']);
        });

        Schema::create('workflow_run_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('workflow_runs')->cascadeOnDelete();
            $table->string('step_key')->nullable();
            $table->unsignedInteger('stage')->nullable();
            $table->string('status');
            $table->text('message')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
            $table->index(['run_id', 'step_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_run_logs');
        Schema::dropIfExists('workflow_runs');
    }
};
