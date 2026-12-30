<?php

namespace App\Enums;

/** What an audit log entry records. */
enum AuditEvent: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Restored = 'restored';
    case Exported = 'exported';
    case Printed = 'printed';
    case Login = 'login';
    case Logout = 'logout';
    case LoginFailed = 'login_failed';

    /** The event in plain words, as shown in the audit trail. */
    public function label(): string
    {
        return match ($this) {
            self::Created => 'Added',
            self::Updated => 'Edited',
            self::Deleted => 'Deleted',
            self::Restored => 'Restored',
            self::Exported => 'Opened or downloaded',
            self::Printed => 'Printed',
            self::Login => 'Logged in',
            self::Logout => 'Logged out',
            self::LoginFailed => 'Failed log-in',
        };
    }
}
