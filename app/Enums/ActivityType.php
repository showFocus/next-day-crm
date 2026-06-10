<?php

namespace App\Enums;

enum ActivityType: string
{
    case Note = 'note';
    case Call = 'call';
    case Email = 'email';
    case Visit = 'visit';
    case StageChange = 'stage_change';
    case Assignment = 'assignment';
}
