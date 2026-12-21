<?php

namespace App\Enums;

enum ReservationHistoryEvent: string
{
    case Created = 'Created';
    case StatusChanged = 'StatusChanged';
    case TableReassigned = 'TableReassigned';
}
