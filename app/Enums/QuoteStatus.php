<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case SUBMITTED = 'SUBMITTED';
    case AWARDED = 'AWARDED';
    case LOST = 'LOST';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Submitted',
            self::AWARDED => 'Awarded',
            self::LOST => 'Lost',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SUBMITTED => 'bg-sky-50 text-sky-800 border-sky-300',
            self::AWARDED => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::LOST => 'bg-slate-100 text-slate-600 border-slate-300',
        };
    }
}
