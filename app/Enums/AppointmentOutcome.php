<?php

namespace App\Enums;

enum AppointmentOutcome: string
{
    case Attended = 'attended';
    case NoShow = 'no_show';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
}
