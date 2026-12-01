<?php

namespace App\Enums;

enum RfqStatus: string
{
    case DRAFT = 'DRAFT';
    case OPEN = 'OPEN';
    case CLOSED = 'CLOSED';
    case AWARDED = 'AWARDED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::OPEN => 'Open (Sealed)',
            self::CLOSED => 'Closed (Ready to Compare)',
            self::AWARDED => 'Awarded',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-slate-100 text-slate-700 border-slate-300',
            self::OPEN => 'bg-sky-50 text-sky-800 border-sky-300',
            self::CLOSED => 'bg-amber-50 text-amber-800 border-amber-300',
            self::AWARDED => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::CANCELLED => 'bg-rose-50 text-rose-800 border-rose-300',
        };
    }
}
