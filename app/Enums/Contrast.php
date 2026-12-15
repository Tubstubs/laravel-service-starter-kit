<?php

namespace App\Enums;

/** System follows the device's "increase contrast" setting. */
enum Contrast: string
{
    case System = 'system';
    case Standard = 'standard';
    case High = 'high';
}
