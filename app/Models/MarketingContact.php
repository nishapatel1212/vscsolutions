<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MarketingContact extends Model
{
    use Auditable;

    protected $fillable = [
        'email',
        'first_name',
        'company_name',
        'phone',
        'tags',
        'consent_type',
        'consent_source',
        'consent_note',
        'consented_at',
        'status',
        'unsubscribe_token',
        'confirm_token',
        'last_emailed_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'consented_at' => 'datetime',
        'last_emailed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $contact) {
            $contact->unsubscribe_token ??= Str::random(40);
        });
    }

    public function sends()
    {
        return $this->hasMany(MarketingSend::class, 'contact_id');
    }

    public function auditLabel(): ?string
    {
        return $this->email;
    }
}
