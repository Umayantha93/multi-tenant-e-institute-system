<?php

namespace App\Enums;

enum FeeCadence: string
{
    case Monthly = 'monthly';
    case PerSession = 'per_session';
}
