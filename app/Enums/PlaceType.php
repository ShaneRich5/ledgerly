<?php

declare(strict_types=1);

namespace App\Enums;

enum PlaceType: string
{
    case Physical = 'physical';
    case Online = 'online';
    case Popup = 'popup';
}
