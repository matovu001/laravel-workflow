<?php

namespace Matrich\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A workflow definition: the blueprint for a workflow.
 *
 * A definition has a slug (e.g. "leave-approval"), a version, and a JSON
 * config for workflow-wide settings (for example an HR threshold).
 * Its steps live in WorkflowDefinitionStep rows, so an admin can change
 * the steps, their order and their rules without a code change.
 *
 * Runs snapshot the definition version they started with, so changing a
 * definition never rewrites a workflow that is already running.
 */
class WorkflowDefinition extends Model
{
    protected $table = 'workflow_definitions';

    protected $fillable = ['slug', 'name', 'version', 'is_active', 'config'];

    protected $casts = [
        'is_active' => 'boolean',
        'config' => 'array',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowDefinitionStep::class, 'definition_id')
            ->orderBy('stage')
            ->orderBy('sort_order');
    }

    public function activeSteps(): HasMany
    {
        return $this->steps()->where('is_active', true);
    }

    /** Find the active definition for a slug, or null. */
    public static function findActive(string $slug): ?self
    {
        return static::where('slug', $slug)->where('is_active', true)->first();
    }
}
