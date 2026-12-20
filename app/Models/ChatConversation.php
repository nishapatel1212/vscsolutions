<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ChatConversation extends Model
{
    use Auditable;

    protected $fillable = [
        'visitor_token',
        'name',
        'phone',
        'email',
        'status',
        'lead_id',
        'customer_id',
        'assigned_user_id',
        'source_url',
        'ip_hash',
        'last_message_at',
        'last_visitor_seen_at',
        'last_staff_reply_at',
        'handover_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'last_visitor_seen_at' => 'datetime',
        'last_staff_reply_at' => 'datetime',
        'handover_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $conversation) {
            $conversation->visitor_token = $conversation->visitor_token ?: (string) Str::uuid();
        });
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * Still waiting on a staff reply at all — the only thing
     * ChatHandoverEngine needs to decide whether to hand over.
     */
    public function hasStaffReplied(): bool
    {
        return $this->last_staff_reply_at !== null;
    }

    public function auditLabel(): ?string
    {
        return 'Chat with ' . ($this->name ?? 'visitor') . ' (#' . $this->id . ')';
    }
}
