import type { PermissionName } from './permissions';

export type User = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    avatar?: string;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    can: Record<PermissionName, boolean>;
};

/** The session timeout every signed-in page counts down from. */
export type SessionTimeout = {
    minutes: number;
    warning_seconds: number;
};
