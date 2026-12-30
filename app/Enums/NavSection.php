<?php

namespace App\Enums;

/** The sections of the sidebar. Settings holds the NavGroup links. */
enum NavSection: string
{
    case Menu = 'menu';
    case Settings = 'settings';
}
