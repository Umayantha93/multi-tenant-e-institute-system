<?php

namespace App\Enums;

enum PayoutBasis: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
}
