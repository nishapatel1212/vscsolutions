<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'trigger_event',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    public function steps()
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('step_order');
    }

    public function runs()
    {
        return $this->hasMany(WorkflowRun::class);
    }
}
