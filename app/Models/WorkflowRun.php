<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class WorkflowRun extends Model
{
    use Auditable;

    protected $fillable = [
        'workflow_id',
        'related_type',
        'related_id',
        'current_step',
        'status',
        'cancel_reason',
        'next_run_at',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'current_step' => 'integer',
        'next_run_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    /**
     * The Lead/Quote/ServiceJob this run is attached to. Not a true
     * Eloquent morphTo — the related models aren't uniform enough to
     * declare one cleanly, so this is an explicit lookup instead (same
     * explicit style already used by AutomationRuleEngine::alreadySent()).
     */
    public function related()
    {
        if (!class_exists($this->related_type)) {
            return null;
        }

        return $this->related_type::find($this->related_id);
    }

    public function currentStep(): ?WorkflowStep
    {
        return $this->workflow->steps->get($this->current_step);
    }
}
