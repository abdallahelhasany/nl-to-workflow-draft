<?php

namespace App\Enums;

enum TriggerKind: string
{
    case Event = 'event';
    case Schedule = 'schedule';

    public function label(): string
    {
        return match ($this) {
            self::Event => 'Event',
            self::Schedule => 'Schedule',
        };
    }
}
