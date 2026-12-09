<?php

namespace App\Enums;

enum LeadStage: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Replied = 'replied';
    case OfferSent = 'offer_sent';
    case SetupDone = 'setup_done';
    case Paid = 'paid';
    case RenewalDue = 'renewal_due';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::Replied => 'Replied',
            self::OfferSent => 'Offer Sent',
            self::SetupDone => 'Setup Done',
            self::Paid => 'Paid',
            self::RenewalDue => 'Renewal Due',
            self::Lost => 'Lost',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Contacted => 'bg-sky-50 text-sky-700 border-sky-200',
            self::Replied => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::OfferSent => 'bg-amber-50 text-amber-700 border-amber-200',
            self::SetupDone => 'bg-violet-50 text-violet-700 border-violet-200',
            self::Paid => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::RenewalDue => 'bg-orange-50 text-orange-700 border-orange-200',
            self::Lost => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    public function columnHeaderClasses(): string
    {
        return match ($this) {
            self::New => 'border-t-slate-400',
            self::Contacted => 'border-t-sky-500',
            self::Replied => 'border-t-indigo-500',
            self::OfferSent => 'border-t-amber-500',
            self::SetupDone => 'border-t-violet-500',
            self::Paid => 'border-t-emerald-500',
            self::RenewalDue => 'border-t-orange-500',
            self::Lost => 'border-t-rose-500',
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
