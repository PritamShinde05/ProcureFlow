<?php

namespace App\Enums;

enum PrStatus: string
{
    case DRAFT = 'DRAFT';
    case SUBMITTED = 'SUBMITTED';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case RFQ_CREATED = 'RFQ_CREATED';
    case PO_CREATED = 'PO_CREATED';
    case CANCELLED = 'CANCELLED';
    case CLOSED = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SUBMITTED => 'Submitted',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::RFQ_CREATED => 'RFQ Created',
            self::PO_CREATED => 'PO Created',
            self::CANCELLED => 'Cancelled',
            self::CLOSED => 'Closed',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-slate-100 text-slate-700 border-slate-300',
            self::SUBMITTED => 'bg-amber-50 text-amber-800 border-amber-300',
            self::APPROVED => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::REJECTED => 'bg-rose-50 text-rose-800 border-rose-300',
            self::RFQ_CREATED => 'bg-indigo-50 text-indigo-800 border-indigo-300',
            self::PO_CREATED => 'bg-sky-50 text-sky-800 border-sky-300',
            self::CANCELLED => 'bg-zinc-100 text-zinc-600 border-zinc-300',
            self::CLOSED => 'bg-slate-200 text-slate-800 border-slate-400',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::DRAFT => in_array($next, [self::SUBMITTED, self::CANCELLED], true),
            self::SUBMITTED => in_array($next, [self::APPROVED, self::REJECTED, self::CANCELLED], true),
            self::APPROVED => in_array($next, [self::RFQ_CREATED, self::CANCELLED], true),
            self::RFQ_CREATED => $next === self::PO_CREATED,
            self::PO_CREATED => $next === self::CLOSED,
            self::REJECTED, self::CANCELLED, self::CLOSED => false,
        };
    }
}
