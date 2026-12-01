<?php

namespace App\Models\Concerns;

use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            AuditService::record(
                actor: null,
                event: $model->auditEventPrefix().'.created',
                auditable: $model,
                oldValues: null,
                newValues: $model->getAttributes(),
            );
        });

        static::updated(function (Model $model): void {
            $dirty = $model->getChanges();
            unset($dirty['updated_at']);

            if ($dirty === []) {
                return;
            }

            $old = [];
            foreach (array_keys($dirty) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            AuditService::record(
                actor: null,
                event: $model->auditEventPrefix().'.updated',
                auditable: $model,
                oldValues: $old,
                newValues: $dirty,
            );
        });

        static::deleted(function (Model $model): void {
            AuditService::record(
                actor: null,
                event: $model->auditEventPrefix().'.deleted',
                auditable: $model,
                oldValues: $model->getOriginal(),
                newValues: null,
            );
        });
    }

    public function auditEventPrefix(): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', class_basename($this)));
    }
}
