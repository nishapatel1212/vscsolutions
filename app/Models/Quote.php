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
}
