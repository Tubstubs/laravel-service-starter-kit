<?php

namespace App\Enums;

/**
 * The settings links in the sidebar. Each opens a page with horizontal tabs, one tab per page
 * in the group (NavPage::group()). The order here is the order in the sidebar.
 */
enum NavGroup: string
{
    case PeopleAccess = 'people-access';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::PeopleAccess => 'People and Access',
            self::System => 'System',
        };
    }
}
