<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    use Auditable;

    protected $fillable = [
        'quote_number',
        'quote_date',
        'customer_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_address',
        'subtotal',
        'tax',
        'total',
        'notes',
        'type',
        'source_quote_id',
        'status',
        'sent_at',
        'due_date',
    ];

    protected $casts = [
        'quote_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'sent_at' => 'datetime',
        'due_date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(QuoteItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoiceCopy()
    {
        return $this->hasOne(Quote::class, 'source_quote_id')->where('type', 'invoice');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'invoice_id');
    }

    public function getAmountPaidAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getBalanceRemainingAttribute(): float
    {
        return round((float) $this->total - $this->amount_paid, 2);
    }

    /**
     * unpaid | partial | paid | overdue — only meaningful for type='invoice' rows.
     */
    public function getPaymentStatusAttribute(): string
    {
        if ($this->balance_remaining <= 0) {
            return 'paid';
        }

        if ($this->due_date && now()->toDateString() > $this->due_date->toDateString()) {
            return 'overdue';
        }

        return $this->amount_paid > 0 ? 'partial' : 'unpaid';
    }
}
