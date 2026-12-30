<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes the audit trail. Rows are append-only: written once, never changed.
 */
class AuditLogService
{
    /** Kept in place of a value that is private even here: encrypted text and file locations. */
    public const KEPT_PRIVATE = '(kept private)';

    /** Columns that say who saved the row and when: the entry itself has both. */
    private const BOOKKEEPING = ['id', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'deleted_by'];

    /** Never written here, not even that they changed: the reason says so. */
    private const SECRET = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /**
     * Record one event against the record it happened to.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        AuditEvent $event,
        Model $auditable,
        Request $request,
        ?User $actor = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
    ): AuditLog {
        return AuditLog::create($this->entry($event, $auditable, $request, $actor, $oldValues, $newValues, $reason));
    }

    /**
     * Record a change made in this request by the signed-in user; without one, the app did it itself.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function recordNow(AuditEvent $event, Model $auditable, ?array $oldValues = null, ?array $newValues = null, ?string $reason = null): AuditLog
    {
        $user = Auth::user();

        return $this->record($event, $auditable, request(), $user instanceof User ? $user : null, $oldValues, $newValues, $reason);
    }

    /**
     * Record what was just saved on a model, reading the old and new values from it. An edit that
     * changed nothing worth keeping is not recorded, unless it comes with a reason.
     */
    public function recordSaved(AuditEvent $event, Model $model, ?string $reason = null): ?AuditLog
    {
        $old = null;
        $new = null;

        if ($event === AuditEvent::Created) {
            $new = $this->filled($this->values($model, $model->getAttributes()));
        } elseif ($event === AuditEvent::Deleted) {
            $old = $this->filled($this->values($model, $model->getAttributes()));
        } elseif ($event === AuditEvent::Updated) {
            [$old, $new] = [$this->values($model, $model->getPrevious()), $this->values($model, $model->getChanges())];

            if ($new === [] && $reason === null) {
                return null;
            }
        }

        return $this->recordNow($event, $model, $old, $new, $reason);
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @return array<string, mixed>
     */
    private function entry(AuditEvent $event, Model $auditable, Request $request, ?User $actor, ?array $oldValues, ?array $newValues, ?string $reason): array
    {
        return [
            'user_id' => $actor?->id,
            'event' => $event,
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'url' => Str::limit($request->fullUrl(), 500, ''),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ];
    }

    /**
     * Stored values as the entry keeps them: yes or no as true or false, dates without a time,
     * lists as lists, and private text left out.
     *
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    private function values(Model $model, array $stored): array
    {
        $casts = $model->getCasts();
        $values = [];

        foreach (array_diff_key($stored, array_flip([...self::BOOKKEEPING, ...self::SECRET])) as $column => $value) {
            $cast = is_string($casts[$column] ?? null) ? $casts[$column] : '';

            $values[$column] = match (true) {
                $value === null => null,
                str_starts_with($cast, 'encrypted'), str_ends_with($column, '_path'), in_array($column, $model->getHidden(), true) => self::KEPT_PRIVATE,
                in_array($cast, ['bool', 'boolean'], true) => (bool) $value,
                $cast === 'array' && is_string($value) => json_decode($value, true),
                in_array($cast, ['date', 'immutable_date'], true) && is_string($value) => substr($value, 0, 10),
                default => $value,
            };
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function filled(array $values): array
    {
        return array_filter($values, fn (mixed $value): bool => $value !== null);
    }
}
