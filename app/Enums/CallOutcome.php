<?php

namespace App\Enums;

enum CallOutcome: string
{
    case NoAnswer = 'no_answer';
    case Gatekeeper = 'gatekeeper';
    case DecisionMakerReached = 'decision_maker_reached';
    case CallbackRequested = 'callback_requested';
    case WrongNumber = 'wrong_number';
    case NotInterested = 'not_interested';
}
