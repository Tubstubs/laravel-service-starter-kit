<?php

namespace App\Enums;

/** System follows the device's "reduce motion" setting. */
enum Motion: string
{
    case System = 'system';
    case Full = 'full';
    case Reduced = 'reduced';
}
