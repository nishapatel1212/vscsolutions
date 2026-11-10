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
        'accepted_at',
        'declined_at',
        'accepted_by',
        'declined_by',
        'accepted_via',
        'declined_via',
        'due_date',
    ];

    protected $casts = [
        'quote_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
        'declined_at' => 'datetime',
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

    public function acceptedBy()
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function declinedBy()
    {
        return $this->belongsTo(User::class, 'declined_by');
    }

    /**
     * Shared accept/decline transition, used by both the staff accept/
     * decline actions (QuoteController) and the portal ones — only valid
     * from 'sent'. $staffUserId stays null for a portal action (there's no
     * staff `web`-guard user, see Auditable's user_id capture note).
     */
    public function markAccepted(?int $staffUserId, string $via): void
    {
        $this->update([
            'status' => 'accepted',
            'accepted_at' => now(),
            'accepted_by' => $staffUserId,
            'accepted_via' => $via,
        ]);
    }

    public function markDeclined(?int $staffUserId, string $via): void
    {
        $this->update([
            'status' => 'declined',
            'declined_at' => now(),
            'declined_by' => $staffUserId,
            'declined_via' => $via,
        ]);
    }

    /**
     * True once a sent quote (type='quote') has gone stale without an
     * accept/decline. Only meaningful for type='quote' rows. "Stale" is
     * company('quote_valid_days') days (Settings > Company Profile),
     * not a stored status — computed, so it needs no cron to keep it
     * accurate, and a late acceptance still just works.
     */
    public function isExpired(): bool
    {
        return $this->type === 'quote'
            && $this->status === 'sent'
            && $this->sent_at
            && $this->sent_at->lt(now()->subDays((int) company('quote_valid_days', 30)));
    }

    /**
     * draft | sent | accepted | declined | expired — what the UI shows for
     * a quote (type='quote'). 'expired' is computed, never stored (see
     * isExpired()); the status column itself stays 'sent' underneath.
     */
    public function getDisplayStatusAttribute(): string
    {
        return $this->isExpired() ? 'expired' : (string) $this->status;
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
