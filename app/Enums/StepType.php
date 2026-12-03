<?php

namespace App\Enums;

enum StepType: string
{
    case Condition = 'condition';
    case Approval = 'approval';
    case Notification = 'notification';
    case Task = 'task';
    case Delay = 'delay';

    public function label(): string
    {
        return match ($this) {
            self::Condition => 'Condition',
            self::Approval => 'Approval',
            self::Notification => 'Notification',
            self::Task => 'Task',
            self::Delay => 'Delay',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Condition => 'Only continue when the input matches.',
            self::Approval => 'Someone has to approve before the flow continues.',
            self::Notification => 'Send a message to a person or a team.',
            self::Task => 'Create work for a person or a team.',
            self::Delay => 'Wait before the next step.',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
