<?php

namespace App\Enums;

enum PoStatus: string
{
    case ISSUED = 'ISSUED';
    case PARTIALLY_RECEIVED = 'PARTIALLY_RECEIVED';
    case FULLY_RECEIVED = 'FULLY_RECEIVED';
    case CLOSED = 'CLOSED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::ISSUED => 'Issued',
            self::PARTIALLY_RECEIVED => 'Partially Received',
            self::FULLY_RECEIVED => 'Fully Received',
            self::CLOSED => 'Closed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::ISSUED => 'bg-sky-50 text-sky-800 border-sky-300',
            self::PARTIALLY_RECEIVED => 'bg-amber-50 text-amber-800 border-amber-300',
            self::FULLY_RECEIVED => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::CLOSED => 'bg-slate-200 text-slate-800 border-slate-400',
            self::CANCELLED => 'bg-rose-50 text-rose-800 border-rose-300',
        };
    }
}
