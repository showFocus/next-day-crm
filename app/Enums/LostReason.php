<?php

namespace App\Enums;

enum LostReason: string
{
    case NotInterested = 'not_interested';
    case NoDecisionMaker = 'no_decision_maker';
    case Pricing = 'pricing';
    case UsingCompetitor = 'using_competitor';
    case BadFit = 'bad_fit';
    case Unreachable = 'unreachable';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NotInterested => 'Not Interested',
            self::NoDecisionMaker => 'No Decision Maker',
            self::Pricing => 'Pricing',
            self::UsingCompetitor => 'Using Competitor',
            self::BadFit => 'Bad Fit',
            self::Unreachable => 'Unreachable',
            self::Other => 'Other',
        };
    }
}
