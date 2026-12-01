<?php

namespace App\Enums;

enum EmailStatus: string
{
    case PENDING = 'PENDING';
    case SENT = 'SENT';
    case FAILED = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Queued',
            self::SENT => 'Sent',
            self::FAILED => 'Failed',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING => 'bg-amber-50 text-amber-800 border-amber-300',
            self::SENT => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::FAILED => 'bg-rose-50 text-rose-800 border-rose-300',
        };
    }
}
