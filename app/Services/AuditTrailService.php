<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\AuditModule;
use App\Http\Requests\TableRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\ListExport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Reads the audit trail for its page. Each entry is cut down to what the viewer may see anyway:
 * AuditModule::permission().
 *
 * @phpstan-type Change array{label: string, old: string|null, new: string|null}
 */
class AuditTrailService
{
    /** Fields whose name does not read well on its own. */
    private const LABELS = [
        'session_timeout_minutes' => 'Minutes Before Sign-Out',
    ];

    /** What the search box looks in for the record's name, besides who made the change. */
    private const SEARCH = [
        User::class => ['name', 'username'],
        Role::class => ['name'],
        Category::class => ['name'],
    ];

    /**
     * The list, with its search and filters: who, module, action, date and one record.
     *
     * @return TableQueryService<AuditLog>
     */
    public function table(TableRequest $request, User $viewer): TableQueryService
    {
        return TableQueryService::for(AuditLog::query()->with(['user', 'auditable' => $this->withRemoved(...)]), $request)
            ->search(['user.name'], fn (Builder $query, string $pattern) => $this->searchRecords($query, $pattern, $viewer))
            ->filters([
                TableQueryService::in('user', 'user_id', array_column($this->userOptions(), 'value')),
                TableQueryService::in('module', 'auditable_type', array_column($this->moduleOptions(), 'value'), $this->modelsOf(...)),
                TableQueryService::in('event', 'event', array_column($this->eventOptions(), 'value')),
                TableQueryService::dateRange('date', 'created_at'),
                TableQueryService::scope('record', 'forRecord'),
            ])
            ->sorts(['date' => 'created_at'], default: '-date');
    }

    /**
     * Everyone who made a change.
     *
     * @return list<array{value: string, label: string}>
     */
    public function userOptions(): array
    {
        return array_values(User::query()
            ->whereIn('id', AuditLog::query()->select('user_id')->whereNotNull('user_id'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['value' => (string) $user->id, 'label' => $user->name])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function moduleOptions(): array
    {
        return array_map(fn (AuditModule $module): array => ['value' => $module->value, 'label' => $module->label()], AuditModule::cases());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function eventOptions(): array
    {
        return array_map(fn (AuditEvent $event): array => ['value' => $event->value, 'label' => $event->label()], AuditEvent::cases());
    }

    /**
     * One row of the list.
     *
     * @return array{id: int, at: string|null, user: string|null, event: string, module: string|null, type: string, record: string, record_key: string, fields: list<string>, is_private: bool, reason: string|null}
     */
    public function row(AuditLog $log, User $viewer): array
    {
        $isPrivate = ! $this->maySee($log->auditable_type, $viewer);

        return [
            'id' => $log->id,
            'at' => $log->created_at?->toIso8601String(),
            'user' => $log->user?->name,
            'event' => $log->event->label(),
            'module' => AuditModule::of($log->auditable_type)?->label(),
            'type' => $this->typeLabel($log->auditable_type),
            'record' => $isPrivate ? "No. {$log->auditable_id}" : $this->recordName($log),
            'record_key' => $log->recordKey(),
            // A new or deleted record changed all of its fields.
            'fields' => $isPrivate || $log->event !== AuditEvent::Updated ? [] : array_map($this->fieldLabel(...), $this->fields($log)),
            'is_private' => $isPrivate,
            'reason' => $isPrivate ? null : $log->reason,
        ];
    }

    /**
     * The list as a file, with what the viewer sees on screen and never the changed values.
     */
    public function export(TableRequest $request, User $viewer): ListExport
    {
        $table = $this->table($request, $viewer);
        $filters = $table->describe([
            'date' => ['label' => 'When'],
            'user' => ['label' => 'Who', 'options' => $this->userOptions()],
            'event' => ['label' => 'Action', 'options' => $this->eventOptions()],
            'module' => ['label' => 'Module', 'options' => $this->moduleOptions()],
        ]);
        $key = $request->filterValues()['record'] ?? null;

        if ($key !== null) {
            $record = $this->recordFor($key, $viewer);
            $filters['Record'] = $record === null ? 'Not found' : "{$record['name']} ({$record['type']})";
        }

        $columns = [
            'When' => ['width' => 22, 'format' => ListExport::DATE_TIME],
            'Who' => ['width' => 22],
            'Action' => ['width' => 18],
            'Record' => ['width' => 34],
            'Type' => ['width' => 18],
            'What Changed' => ['width' => 50],
            'Module' => ['width' => 16],
        ];

        return ListExport::of($table, 'Audit trail', $columns, $filters, fn (Collection $logs): array => array_values($logs->map(function (AuditLog $log) use ($viewer): array {
            $row = $this->row($log, $viewer);

            return [
                $log->created_at,
                $row['user'] ?? 'System',
                $row['event'],
                $row['record'],
                $row['type'],
                $row['is_private'] ? 'Private' : ($row['fields'] === [] ? $row['reason'] : implode(', ', $row['fields'])),
                $row['module'],
            ];
        })->all()));
    }

    /**
     * One entry with its old and new values.
     *
     * @return array{id: int, at: string|null, user: string|null, event: string, module: string|null, type: string, record: string, record_key: string, fields: list<string>, is_private: bool, changes: list<Change>, has_old: bool, has_new: bool, reason: string|null, ip_address: string|null}
     */
    public function entry(AuditLog $log, User $viewer): array
    {
        $log->load(['user', 'auditable' => $this->withRemoved(...)]);
        $row = $this->row($log, $viewer);
        $changes = [];

        foreach ($row['is_private'] ? [] : $this->fields($log) as $field) {
            $changes[] = [
                'label' => $this->fieldLabel($field),
                'old' => $this->readable($log, $field, $log->old_values[$field] ?? null),
                'new' => $this->readable($log, $field, $log->new_values[$field] ?? null),
            ];
        }

        return [
            ...$row,
            'changes' => $changes,
            'has_old' => $log->old_values !== null,
            'has_new' => $log->new_values !== null,
            // The app's own changes come from no address.
            'ip_address' => $log->user_id === null && $log->event !== AuditEvent::LoginFailed ? null : $log->ip_address,
        ];
    }

    /**
     * What the list is narrowed to when it shows one record, for its heading.
     *
     * @return array{type: string, name: string}|null
     */
    public function recordFor(string $key, User $viewer): ?array
    {
        $log = AuditLog::query()->with(['auditable' => $this->withRemoved(...)])->forRecord($key)->latest('id')->first();

        if ($log === null) {
            return null;
        }

        return [
            'type' => $this->typeLabel($log->auditable_type),
            'name' => $this->maySee($log->auditable_type, $viewer) ? $this->recordName($log) : "No. {$log->auditable_id}",
        ];
    }

    private function maySee(string $type, User $viewer): bool
    {
        $permission = AuditModule::of($type)?->permission();

        return $permission === null || $viewer->can($permission);
    }

    /**
     * Records whose name matches. Only kinds the viewer may see: a match would tell them the name.
     *
     * @param  Builder<AuditLog>  $query
     */
    private function searchRecords(Builder $query, string $pattern, User $viewer): void
    {
        $types = array_values(array_filter(array_keys(self::SEARCH), fn (string $type): bool => $this->maySee($type, $viewer)));

        $query->whereHasMorph('auditable', $types, function (Builder $record, string $type) use ($pattern): void {
            $record->withoutGlobalScope(SoftDeletingScope::class)->where(function (Builder $names) use ($pattern, $type): void {
                foreach (self::SEARCH[$type] ?? [] as $column) {
                    if (str_contains($column, '.')) {
                        $names->orWhereRelation(Str::beforeLast($column, '.'), Str::afterLast($column, '.'), 'like', $pattern);
                    } else {
                        $names->orWhere($names->qualifyColumn($column), 'like', $pattern);
                    }
                }
            });
        });
    }

    /**
     * @param  list<string>  $modules
     * @return list<string>
     */
    private function modelsOf(array $modules): array
    {
        return array_merge(...array_map(fn (string $module): array => AuditModule::from($module)->models(), $modules));
    }

    /**
     * A record in the recycle bin (SoftDeletes) keeps its name in the trail.
     *
     * @param  MorphTo<Model, AuditLog>  $relation
     */
    private function withRemoved(MorphTo $relation): void
    {
        $relation->withoutGlobalScope(SoftDeletingScope::class);
    }

    /** "Purchase Order" for App\Models\PurchaseOrder. */
    private function typeLabel(string $type): string
    {
        return match ($type) {
            User::class => 'Account',
            SystemSetting::class => 'Setting',
            default => $this->titleCase(class_basename($type)),
        };
    }

    private function recordName(AuditLog $log): string
    {
        $record = $log->auditable;

        // A deleted record is named by what the entry kept of it.
        $name = $record instanceof SystemSetting
            ? $this->fieldLabel($record->key)
            : $this->nameIn($record?->getAttributes() ?? $log->old_values ?? $log->new_values ?? []);

        return $name ?? "No. {$log->auditable_id}";
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function nameIn(array $values): ?string
    {
        foreach (['name', 'title', 'label', 'code'] as $column) {
            $name = $values[$column] ?? null;

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return null;
    }

    /**
     * Sorted, because MySQL doesn't keep the order the fields were saved in.
     *
     * @return list<string>
     */
    private function fields(AuditLog $log): array
    {
        return array_values(Arr::sort(array_keys(($log->new_values ?? []) + ($log->old_values ?? []))));
    }

    /** "Category" for category_id, "Teams" for team_ids, "Enabled" for is_enabled. */
    private function fieldLabel(string $field): string
    {
        if (isset(self::LABELS[$field])) {
            return self::LABELS[$field];
        }

        $name = (string) preg_replace('/^is_|_id$/', '', $field);

        if (str_ends_with($name, '_ids')) {
            $name = Str::plural(Str::beforeLast($name, '_ids'));
        }

        return $this->titleCase(str_replace('.', ' ', $name));
    }

    /** Title Case with abbreviations whole and the short words small, unless they come last ("Decided By"). */
    private function titleCase(string $words): string
    {
        $title = Str::headline($words);

        return ucfirst((string) preg_replace_callback('/\b(?:(Of|And|Or|To|In|On|For|By|At|The)(?= )|Id|Ip|Url|Pdf)\b/', fn (array $match): string => isset($match[1])
            ? strtolower($match[1])
            : strtoupper($match[0]), $title));
    }

    /** A value in words: Yes or No, a date, or the name behind an id. */
    private function readable(AuditLog $log, string $field, mixed $value): ?string
    {
        return match (true) {
            $value === null, $value === '', $value === [] => null,
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => $this->readableList($log, $field, $value),
            is_int($value) => $this->nameBehind($log->auditable_type, $field, $value) ?? (string) $value,
            is_string($value) => $this->readableText($value),
            is_float($value) => (string) $value,
            default => null,
        };
    }

    /**
     * @param  array<mixed>  $values
     */
    private function readableList(AuditLog $log, string $field, array $values): string
    {
        $lines = [];

        foreach ($values as $key => $value) {
            $text = $this->readable($log, Str::singular($field), $value) ?? 'Not set';
            $lines[] = is_string($key) ? $this->fieldLabel($key).': '.$text : $text;
        }

        return implode(array_is_list($values) ? ', ' : "\n", $lines);
    }

    private function readableText(string $value): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return CarbonImmutable::parse($value)->format('M j, Y');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', $value) === 1) {
            return CarbonImmutable::parse($value)->setTimezone(config()->string('app.timezone'))->format('M j, Y, g:i A');
        }

        return $value;
    }

    /** The name of the record an id column points at, found through the model's own relation. */
    private function nameBehind(string $type, string $field, int $id): ?string
    {
        $related = $this->relatedModel($type, $field);

        if ($related === null) {
            return null;
        }

        $record = $related->newQueryWithoutScopes()->find($id);

        return $this->nameIn($record instanceof Model ? $record->getAttributes() : []) ?? "No. {$id}";
    }

    private function relatedModel(string $type, string $field): ?Model
    {
        $relation = Str::camel(Str::beforeLast($field, '_id'));

        if (is_subclass_of($type, Model::class) && method_exists($type, $relation)) {
            $related = (new $type)->{$relation}();

            if ($related instanceof BelongsTo) {
                return $related->getRelated();
            }
        }

        return str_ends_with($field, '_by') ? new User : null;
    }
}
