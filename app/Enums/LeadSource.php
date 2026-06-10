<?php

namespace App\Enums;

enum LeadSource: string
{
    case OnlineResearch = 'online_research';
    case Referral = 'referral';
    case Inbound = 'inbound';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::OnlineResearch => 'Online Research',
            self::Referral => 'Referral',
            self::Inbound => 'Inbound',
            self::Other => 'Other',
        };
    }
}
