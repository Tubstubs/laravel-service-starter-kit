<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\SettingValueType;
use App\Enums\ThemeColor;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes system_settings: every adjustable value of the app in one table.
 * A missing row means "use the default in the code".
 */
class SystemSettingService
{
    /**
     * Every stored value by key, read once per request (the service is scoped).
     *
     * @var array<string, string>|null
     */
    private ?array $values = null;

    public function __construct(private readonly AuditLogService $audit) {}

    public function string(string $key, string $default): string
    {
        $value = $this->raw($key);

        return $value ?? $default;
    }

    public function boolean(string $key, bool $default): bool
    {
        $value = $this->raw($key);

        return $value === null ? $default : $value === '1';
    }

    public function integer(string $key, int $default): int
    {
        $value = $this->raw($key);

        return $value === null || ! is_numeric($value) ? $default : (int) $value;
    }

    /** True when the row exists, i.e. someone changed the value from its default. */
    public function has(string $key): bool
    {
        return $this->raw($key) !== null;
    }

    public function set(string $key, string|int|bool $value, ?User $user = null, ?string $description = null): SystemSetting
    {
        $type = match (true) {
            is_bool($value) => SettingValueType::Boolean,
            is_int($value) => SettingValueType::Integer,
            default => SettingValueType::String,
        };

        $stored = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        $setting = SystemSetting::query()->firstOrNew(['key' => $key]);

        if ($setting->exists && $setting->value === $stored) {
            return $setting;
        }

        $setting->fill([
            'value' => $stored,
            'value_type' => $type,
            'updated_by' => $user?->id,
        ]);

        if (! $setting->exists) {
            $setting->created_by = $user?->id;
        }

        if ($description !== null) {
            $setting->description = $description;
        }

        $setting->save();
        $this->values = null;

        return $setting;
    }

    /** Saves a whole number and records the change in the audit trail. Nothing happens when it stays the same. */
    public function changeInteger(string $key, int $old, int $new, string $description, User $user, Request $request): void
    {
        if ($old === $new) {
            return;
        }

        DB::transaction(function () use ($key, $old, $new, $description, $user, $request): void {
            $this->audit->record(
                AuditEvent::Updated,
                $this->set($key, $new, $user, $description),
                $request,
                actor: $user,
                oldValues: [$key => $old],
                newValues: [$key => $new],
            );
        });
    }

    /** Remove the row, so the default in the code applies again. */
    public function forget(string $key): void
    {
        SystemSetting::query()->where('key', $key)->delete();
        $this->values = null;
    }

    /**
     * The color everyone sees, the login page included. Blue until the Super Admin picks another.
     */
    public function themeColor(): ThemeColor
    {
        return ThemeColor::tryFrom($this->string('theme_color', ThemeColor::Blue->value)) ?? ThemeColor::Blue;
    }

    public function setThemeColor(ThemeColor $color, ?User $user = null): SystemSetting
    {
        return $this->set('theme_color', $color->value, $user, 'Color of buttons and the selected menu item, for everyone');
    }

    private function raw(string $key): ?string
    {
        $this->values ??= SystemSetting::query()
            ->get(['key', 'value'])
            ->mapWithKeys(fn (SystemSetting $setting): array => [$setting->key => $setting->value])
            ->all();

        return $this->values[$key] ?? null;
    }
}
