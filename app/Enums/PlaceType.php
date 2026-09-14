<?php

namespace App\Enums;

enum PlaceType: string
{
    case Physical = 'physical';
    case Online = 'online';
    case Popup = 'popup';
}
