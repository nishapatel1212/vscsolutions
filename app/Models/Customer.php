<?php

// app/Models/Customer.php
namespace App\Models;

use App\Notifications\CustomerResetPasswordNotification;
use App\Notifications\CustomerVerifyEmailNotification;
use App\Traits\Auditable;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Customer doubles as the customer-portal auth identity (guard `customer`,
 * provider `customers` — see config/auth.php) rather than a separate
 * customer_accounts table: one login per customer, no need for multiple
 * portal users per customer, so a second table would only add a join for
 * no benefit. password/email_verified_at/portal_invited_at stay nullable —
 * a Customer exists long before anyone sets a password.
 *
 * Extending Illuminate\Foundation\Auth\User (the same base Laravel's own
 * User model extends) already brings Authenticatable/Authorizable/
 * CanResetPassword — only MustVerifyEmail's *contract* needs adding here
 * (the trait is already pulled in by the parent; Laravel's 'verified'
 * middleware gates on the contract, not the trait).
 */
class Customer extends Authenticatable implements MustVerifyEmailContract
{
    use Auditable, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'address', 'notes',
        'password', 'email_verified_at', 'portal_invited_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'portal_invited_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function quotes()
    {
        return $this->hasMany(Quote::class)->where('type', 'quote');
    }

    public function invoices()
    {
        return $this->hasMany(Quote::class)->where('type', 'invoice');
    }

    public function serviceJobs()
    {
        return $this->hasMany(ServiceJob::class);
    }

    public function safetyCheckReports()
    {
        return $this->hasMany(SafetyCheckReport::class);
    }

    /** active | invited | none — shown on the admin customer page. */
    public function getPortalStatusAttribute(): string
    {
        if ($this->password && $this->email_verified_at) {
            return 'active';
        }

        if ($this->portal_invited_at) {
            return 'invited';
        }

        return 'none';
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomerResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new CustomerVerifyEmailNotification());
    }
}
