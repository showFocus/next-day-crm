<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Prospector = 'prospector';
    case Setter = 'setter';
    case FieldRep = 'field_rep';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Prospector => 'Prospector',
            self::Setter => 'Appointment Setter',
            self::FieldRep => 'Field Rep',
        };
    }
}
