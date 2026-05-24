<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Deduction;
use App\Models\MoneyReceived;
use App\Models\User;

class ReportService
{
    public function generate(): array
    {
        return [
            'daily_report' => MoneyReceived::whereDate('date_received', today())->sum('amount') - Deduction::whereDate('date', today())->sum('amount'),
            'weekly_report' => [
                'income' => MoneyReceived::whereBetween('date_received', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount'),
                'deductions' => Deduction::whereBetween('date', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount'),
            ],
            'monthly_report' => [
                'income' => MoneyReceived::whereMonth('date_received', now()->month)->sum('amount'),
                'deductions' => Deduction::whereMonth('date', now()->month)->sum('amount'),
            ],
            'yearly_report' => [
                'income' => MoneyReceived::whereYear('date_received', now()->year)->sum('amount'),
                'deductions' => Deduction::whereYear('date', now()->year)->sum('amount'),
            ],
            'income_report' => MoneyReceived::latest('date_received')->get(),
            'deduction_report' => Deduction::latest('date')->get(),
            'category_report' => Category::withCount('deductions')->get(),
            'user_activity_report' => User::withCount('createdMoneyReceived', 'createdDeductions')
                ->get()
                ->map(fn (User $user) => [
                    'name' => $user->name,
                    'role' => $user->role?->name,
                    'records_created' => $user->created_money_received_count + $user->created_deductions_count,
                ]),
            'audit_tail' => AuditLog::latest()->take(20)->get(),
            'export_formats' => ['pdf', 'excel'],
        ];
    }
}
