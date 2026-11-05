<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use Auditable;

    protected $fillable = [
        'invoice_id',
        'amount',
        'method',
        'reference',
        'paid_at',
        'recorded_by',
        'notes',
        'stripe_event_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Quote::class, 'invoice_id');
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function auditLabel(): ?string
    {
        return 'Payment #' . $this->getKey() . ' for ' . ($this->invoice?->quote_number ?? 'invoice #' . $this->invoice_id);
    }
}
