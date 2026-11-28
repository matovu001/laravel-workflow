<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->index();
            $table->string('name');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->json('config')->nullable();
            $table->timestamps();
            $table->unique(['slug', 'version']);
        });

        Schema::create('workflow_definition_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
            $table->string('step_key');
            $table->string('step_class')->nullable();
            $table->unsignedInteger('stage')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('parallel_group')->nullable();
            $table->string('approval_strategy')->default('all'); // all | any | majority
            $table->json('approvers')->nullable();
            $table->json('rule')->nullable();
            $table->json('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('compensates')->nullable();
            $table->timestamps();
            $table->index(['definition_id', 'stage', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_definition_steps');
        Schema::dropIfExists('workflow_definitions');
    }
};
