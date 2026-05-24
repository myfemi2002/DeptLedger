<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Deduction;
use App\Models\MoneyReceived;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly LedgerService $ledgerService)
    {
    }

    public function index(): JsonResponse
    {
        $totalReceived = MoneyReceived::where('status', 'approved')->sum('amount');
        $totalDeductions = Deduction::where('status', 'approved')->sum('amount');

        return response()->json([
            'totals' => [
                'money_received' => $totalReceived,
                'deductions' => $totalDeductions,
                'current_balance' => $this->ledgerService->availableBalance(),
                'pending_approvals' => Approval::where('status', 'pending')->count(),
                'this_month_received' => MoneyReceived::where('status', 'approved')->whereMonth('date_received', now()->month)->sum('amount'),
                'this_month_deductions' => Deduction::where('status', 'approved')->whereMonth('date', now()->month)->sum('amount'),
            ],
            'recent_transactions' => [
                'money_received' => MoneyReceived::latest('date_received')->take(5)->get(),
                'deductions' => Deduction::latest('date')->take(5)->get(),
            ],
        ]);
    }
}
