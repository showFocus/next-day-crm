<?php

namespace App\Enums;

enum LeadStage: string
{
    case Prospect = 'prospect';
    case Qualified = 'qualified';
    case Contacting = 'contacting';
    case AppointmentSet = 'appointment_set';
    case Negotiation = 'negotiation';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Prospect => 'Prospect',
            self::Qualified => 'Qualified',
            self::Contacting => 'Contacting',
            self::AppointmentSet => 'Appointment Set',
            self::Negotiation => 'Negotiation',
            self::Won => 'Won',
            self::Lost => 'Lost',
        };
    }
}
