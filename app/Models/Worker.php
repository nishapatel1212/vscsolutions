<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Worker extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'suburb',
        'role',
        'licence_no',
        'licence_expiry',
        'white_card',
        'white_card_no',
        'employment_type',
        'abn',
        'days_available',
        'experience_years',
        'own_transport',
        'notes',
        'cv_path',
        'source',
        'external_id',
        'status',
        'licence_alert_sent_at',
    ];

    protected $casts = [
        'licence_expiry' => 'date',
        'white_card' => 'boolean',
        'own_transport' => 'boolean',
        'days_available' => 'array',
        'licence_alert_sent_at' => 'datetime',
    ];

    public function jobs()
    {
        return $this->belongsToMany(ServiceJob::class, 'job_worker', 'worker_id', 'job_id')
            ->withPivot(['date', 'start_time', 'hours', 'pay_rate', 'notes'])
            ->withTimestamps();
    }
}
