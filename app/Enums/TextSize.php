<?php

namespace App\Enums;

/** Scales all text and spacing: 100%, 112.5% or 125%. */
enum TextSize: string
{
    case Default = 'default';
    case Large = 'large';
    case Larger = 'larger';
}
