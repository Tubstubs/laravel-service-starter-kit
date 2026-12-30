<?php

namespace App\Enums;

/**
 * Every permission the app checks. The value is the Spatie permission name, `<module>.<action>` in
 * kebab-case. Add a case here when a module needs one: the seeder creates it, and the Roles page and the
 * pages' `auth.can` list it.
 */
enum Permission: string
{
    // Example module: remove these two with the Categories example.
    case CategoriesView = 'categories.view';
    case CategoriesManage = 'categories.manage';

    case UsersView = 'users.view';
    case UsersUnlock = 'users.unlock';
    case AuditView = 'audit.view';
    case ListsExport = 'lists.export';

    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';
    case AppSettingsManage = 'app-settings.manage';

    /** What the permission lets someone do, as shown on the Roles page. */
    public function label(): string
    {
        return match ($this) {
            self::CategoriesView => 'See categories',
            self::CategoriesManage => 'Add, change and delete categories',
            self::UsersView => 'See the user list',
            self::UsersUnlock => 'Unlock locked accounts',
            self::AuditView => 'See the audit trail',
            self::ListsExport => 'Export the lists they can open to Excel and PDF',
            self::UsersManage => 'Add, edit and deactivate accounts, reset passwords and change roles',
            self::RolesManage => 'Add, change and delete roles',
            self::AppSettingsManage => 'Change app and security settings',
        };
    }

    /** The part of the app the permission belongs to, for grouping on the Roles page. */
    public function area(): string
    {
        return match ($this) {
            self::CategoriesView, self::CategoriesManage => 'Categories',
            self::UsersView, self::UsersUnlock, self::UsersManage, self::RolesManage,
            self::AuditView, self::ListsExport, self::AppSettingsManage => 'Accounts and settings',
        };
    }

    /**
     * Never ticked on a role: only the Super Admin has them, through Gate::before.
     * Keeps the keys to accounts, roles and app settings with one person.
     */
    public function isSuperAdminOnly(): bool
    {
        return in_array($this, [self::UsersManage, self::RolesManage, self::AppSettingsManage], true);
    }

    /**
     * The permissions a role can be given on the Roles page.
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission): bool => ! $permission->isSuperAdminOnly()));
    }
}
