<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceJob extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'customer_id',
        'quote_id',
        'title',
        'scheduled_date',
        'start_time',
        'end_time',
        'technician',
        'status',
        'notes',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function workers()
    {
        return $this->belongsToMany(Worker::class, 'job_worker', 'job_id', 'worker_id')
            ->withPivot(['date', 'start_time', 'hours', 'pay_rate', 'notes'])
            ->withTimestamps();
    }
}
