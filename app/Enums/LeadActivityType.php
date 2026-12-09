<?php

namespace App\Enums;

enum LeadActivityType: string
{
    case StageChange = 'stage_change';
    case MessageCopied = 'message_copied';
    case MessageSent = 'message_sent';
    case Note = 'note';
    case Payment = 'payment';

    public function label(): string
    {
        return match ($this) {
            self::StageChange => 'Stage Change',
            self::MessageCopied => 'Message Copied',
            self::MessageSent => 'Message Sent',
            self::Note => 'Note',
            self::Payment => 'Payment',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
