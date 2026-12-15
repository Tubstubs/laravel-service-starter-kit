<?php

namespace App\Enums;

/** Light or dark. System follows the device. */
enum Appearance: string
{
    case System = 'system';
    case Light = 'light';
    case Dark = 'dark';
}
