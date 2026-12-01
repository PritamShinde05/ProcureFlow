<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case SUBMITTED = 'SUBMITTED';
    case APPROVED_FOR_PAYMENT = 'APPROVED_FOR_PAYMENT';
    case DISCREPANCY_HOLD = 'DISCREPANCY_HOLD';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Submitted',
            self::APPROVED_FOR_PAYMENT => 'Approved for Payment',
            self::DISCREPANCY_HOLD => 'Discrepancy Hold',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SUBMITTED => 'bg-sky-50 text-sky-800 border-sky-300',
            self::APPROVED_FOR_PAYMENT => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::DISCREPANCY_HOLD => 'bg-amber-50 text-amber-900 border-amber-400',
            self::REJECTED => 'bg-rose-50 text-rose-800 border-rose-300',
        };
    }
}
