<?php

namespace App\Enums;

/** How a system_settings value is read back. */
enum SettingValueType: string
{
    case Integer = 'integer';
    case Decimal = 'decimal';
    case String = 'string';
    case Boolean = 'boolean';
    case Json = 'json';
}
