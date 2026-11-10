<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            $model->writeAuditLog('created', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if (empty($changes)) {
                return;
            }

            $original = array_intersect_key($model->getOriginal(), $changes);

            $model->writeAuditLog('updated', $original, $changes);
        });

        static::deleted(function ($model) {
            $model->writeAuditLog('deleted', $model->getAttributes(), null);
        });
    }

    protected function writeAuditLog(string $action, ?array $old, ?array $new): void
    {
        AuditLog::create([
            // Explicitly the `web` (staff) guard, never Auth::id() — under
            // `auth:customer` middleware Laravel's shouldUse() flips the
            // *default* guard to `customer` for the rest of the request, so
            // Auth::id() would return a customers.id here, violating this
            // column's FK to `users`. A portal-only write correctly logs
            // user_id=null either way (no staff actor performed it).
            'user_id' => Auth::guard('web')->id(),
            'action' => $action,
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'auditable_label' => $this->auditLabel(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => Request::ip(),
        ]);
    }

    public function auditLabel(): ?string
    {
        foreach (['name', 'title', 'quote_number', 'invoice_number', 'client_name', 'email'] as $field) {
            if (!empty($this->{$field})) {
                return (string) $this->{$field};
            }
        }

        return '#' . $this->getKey();
    }
}
