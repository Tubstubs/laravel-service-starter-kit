<?php

namespace App\Enums;

use App\Models\Category;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/**
 * The parts of the app the audit trail is filtered by. Every model that is logged belongs to one;
 * tests/Feature/Admin/AuditCoverageTest.php fails when a new model is left out.
 */
enum AuditModule: string
{
    case Accounts = 'accounts';
    case Settings = 'settings';
    case Categories = 'categories';

    public function label(): string
    {
        return match ($this) {
            self::Accounts => 'Accounts',
            self::Settings => 'Settings',
            self::Categories => 'Categories',
        };
    }

    /**
     * Who may see what changed, besides audit.view. Without it, an entry says only that a record of
     * this kind changed, when and by whom. Null when audit.view is enough.
     */
    public function permission(): ?Permission
    {
        return match ($this) {
            self::Categories => Permission::CategoriesView,
            default => null,
        };
    }

    /**
     * @return list<class-string<Model>>
     */
    public function models(): array
    {
        return match ($this) {
            self::Accounts => [User::class, Role::class],
            self::Settings => [SystemSetting::class],
            self::Categories => [Category::class],
        };
    }

    /** The module a logged record belongs to, by its stored type. */
    public static function of(string $type): ?self
    {
        foreach (self::cases() as $module) {
            if (in_array($type, $module->models(), true)) {
                return $module;
            }
        }

        return null;
    }
}
