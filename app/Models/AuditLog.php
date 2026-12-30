<?php

namespace App\Models;

use App\Enums\AuditEvent;
use App\Enums\AuditModule;
use App\Models\Builders\AuditLogBuilder;
use Carbon\CarbonImmutable;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use LogicException;

/**
 * One entry of the audit trail: a record added, edited, deleted or restored, an export, or a log-in.
 * Append-only: it can't be changed or deleted.
 *
 * @property int $id
 * @property int|null $user_id
 * @property AuditEvent $event
 * @property string $auditable_type
 * @property int $auditable_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $reason
 * @property string|null $url
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property CarbonImmutable|null $created_at
 * @property-read User|null $user
 * @property-read Model|null $auditable
 */
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /** Append-only: rows are written once and never updated. */
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Audit trail entries are permanent: they cannot be changed or deleted.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    public function newEloquentBuilder($query): AuditLogBuilder
    {
        return new AuditLogBuilder($query);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'reason',
        'url',
        'ip_address',
        'user_agent',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The record the entry is about; gone when it was removed for good.
     *
     * @return MorphTo<Model, $this>
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /** One record in an address, like "User-12". See scopeForRecord(). */
    public function recordKey(): string
    {
        return class_basename($this->auditable_type).'-'.$this->auditable_id;
    }

    /**
     * Every entry of one record, by its recordKey(). Anything else finds nothing.
     *
     * @param  Builder<AuditLog>  $query
     */
    public function scopeForRecord(Builder $query, string $key): void
    {
        $name = Str::beforeLast($key, '-');
        $models = array_merge(...array_map(fn (AuditModule $module): array => $module->models(), AuditModule::cases()));

        $query
            ->whereIn('auditable_type', array_filter($models, fn (string $model): bool => class_basename($model) === $name))
            ->where('auditable_id', (int) Str::afterLast($key, '-'));
    }
}
