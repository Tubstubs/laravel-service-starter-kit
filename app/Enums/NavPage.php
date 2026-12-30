<?php

namespace App\Enums;

/**
 * Every page the sidebar can show, in one place and in sidebar order: a page that is added here
 * shows up for the people allowed to open it. The icon for each key lives in
 * resources/js/composables/useNavItems.ts.
 */
enum NavPage: string
{
    case Overview = 'overview';
    case Categories = 'categories';
    case Users = 'users';
    case Roles = 'roles';
    case AuditTrail = 'audit-trail';
    case SecuritySettings = 'security-settings';
    case ThemeColor = 'theme-color';

    /** The name shown in the sidebar (Title Case, like a button). */
    public function title(): string
    {
        return match ($this) {
            self::Overview => 'Overview',
            self::Categories => 'Categories',
            self::Users => 'Users',
            self::Roles => 'Roles',
            self::AuditTrail => 'Audit Trail',
            self::SecuritySettings => 'Security Settings',
            self::ThemeColor => 'Theme Color',
        };
    }

    /** The label on the page's tab inside its settings group, shorter than the title. */
    public function tabLabel(): string
    {
        return match ($this) {
            self::SecuritySettings => 'Security',
            default => $this->title(),
        };
    }

    /** The settings link this page is a tab of, or null for a page in the main menu. */
    public function group(): ?NavGroup
    {
        return match ($this) {
            self::Users, self::Roles, self::AuditTrail => NavGroup::PeopleAccess,
            self::SecuritySettings, self::ThemeColor => NavGroup::System,
            default => null,
        };
    }

    /** The named route the page opens at. */
    public function routeName(): string
    {
        return match ($this) {
            self::Overview => 'dashboard',
            self::Categories => 'categories.index',
            self::Users => 'admin.users.index',
            self::Roles => 'admin.roles.index',
            self::AuditTrail => 'admin.audit-trail.index',
            self::SecuritySettings => 'admin.security-settings.edit',
            self::ThemeColor => 'admin.theme-color.edit',
        };
    }

    /** Who may open it: a permission, or null for every signed-in user. */
    public function permission(): ?Permission
    {
        return match ($this) {
            self::Overview => null,
            self::Categories => Permission::CategoriesView,
            self::Users => Permission::UsersView,
            self::Roles => Permission::RolesManage,
            self::AuditTrail => Permission::AuditView,
            self::SecuritySettings, self::ThemeColor => Permission::AppSettingsManage,
        };
    }

    public function section(): NavSection
    {
        return $this->group() === null ? NavSection::Menu : NavSection::Settings;
    }
}
