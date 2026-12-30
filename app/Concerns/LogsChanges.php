<?php

namespace App\Concerns;

use App\Enums\AuditEvent;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes every create, edit, delete and restore of the model to the audit trail, with the
 * old and new values.
 *
 * A service that logs a change itself, usually to add the reason, saves with saveQuietly() or
 * updateQuietly() so the change is not logged twice. Updates made straight on the query (without a
 * loaded model) are not seen here: log those by hand.
 *
 * @mixin Model
 */
trait LogsChanges
{
    protected static function bootLogsChanges(): void
    {
        foreach ([AuditEvent::Created, AuditEvent::Updated, AuditEvent::Deleted, AuditEvent::Restored] as $event) {
            static::registerModelEvent($event->value, function (Model $model) use ($event): void {
                app(AuditLogService::class)->recordSaved($event, $model);
            });
        }
    }
}
