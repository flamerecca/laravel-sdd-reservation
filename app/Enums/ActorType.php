<?php

namespace App\Enums;

enum ActorType: string
{
    case Guest = 'guest';
    case Staff = 'staff';
    case System = 'system';
}
