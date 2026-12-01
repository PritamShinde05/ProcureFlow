<?php

namespace App\Enums;

enum UserRole: string
{
    case ORG_ADMIN = 'ORG_ADMIN';
    case EMPLOYEE = 'EMPLOYEE';
    case DEPARTMENT_APPROVER = 'DEPARTMENT_APPROVER';
    case FINANCE_CONTROLLER = 'FINANCE_CONTROLLER';
    case PROCUREMENT_OFFICER = 'PROCUREMENT_OFFICER';
    case VENDOR = 'VENDOR';

    public function label(): string
    {
        return match ($this) {
            self::ORG_ADMIN => 'Org Admin',
            self::EMPLOYEE => 'Employee',
            self::DEPARTMENT_APPROVER => 'Department Approver',
            self::FINANCE_CONTROLLER => 'Finance Controller',
            self::PROCUREMENT_OFFICER => 'Procurement Officer',
            self::VENDOR => 'Vendor',
        };
    }

    public static function internalRoles(): array
    {
        return [
            self::ORG_ADMIN,
            self::EMPLOYEE,
            self::DEPARTMENT_APPROVER,
            self::FINANCE_CONTROLLER,
            self::PROCUREMENT_OFFICER,
        ];
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::ORG_ADMIN => 'bg-slate-800 text-white border-slate-900',
            self::EMPLOYEE => 'bg-sky-50 text-sky-800 border-sky-200',
            self::DEPARTMENT_APPROVER => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::FINANCE_CONTROLLER => 'bg-amber-50 text-amber-800 border-amber-200',
            self::PROCUREMENT_OFFICER => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::VENDOR => 'bg-teal-50 text-teal-800 border-teal-200',
        };
    }
}
