<?php

namespace App\Enums;

enum FeeKind: string
{
    case ClassFee = 'class';
    case AirCondition = 'ac';
    case Tute = 'tute';
    case Other = 'other';
}
