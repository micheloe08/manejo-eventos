<?php

namespace App\Enums;

enum ConsentType: string
{
    case Privacy = 'privacy';
    case PromoIn = 'promo_in';
    case PromoOut = 'promo_out';
}
