// Every permission name the server shares in auth.can. Must match app/Enums/Permission.php;
// tests/Feature/PermissionNamesTest.php fails when the two lists drift apart.
export const permissionNames = [
    'categories.view',
    'categories.manage',
    'users.view',
    'users.unlock',
    'audit.view',
    'lists.export',
    'users.manage',
    'roles.manage',
    'app-settings.manage',
] as const;

export type PermissionName = (typeof permissionNames)[number];
