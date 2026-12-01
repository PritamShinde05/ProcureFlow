<?php

namespace App\Enums;

enum KycStatus: string
{
    case PENDING = 'PENDING';
    case VERIFIED = 'VERIFIED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending Review',
            self::VERIFIED => 'Verified',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING => 'bg-amber-50 text-amber-800 border-amber-300',
            self::VERIFIED => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::REJECTED => 'bg-rose-50 text-rose-800 border-rose-300',
        };
    }
}
