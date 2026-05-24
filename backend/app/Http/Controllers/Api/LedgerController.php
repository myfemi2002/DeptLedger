<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;

class LedgerController extends Controller
{
    public function __construct(private readonly LedgerService $ledgerService)
    {
    }

    public function index(): JsonResponse
    {
        $entries = $this->ledgerService->statement(
            request()->only(['q', 'status', 'date_from', 'date_to'])
        );
        $chronologicalEntries = $entries->reverse()->values();
        $openingBalance = 0;

        if ($chronologicalEntries->isNotEmpty()) {
            $firstEntry = $chronologicalEntries->first();
            $openingBalance = (float) $firstEntry->balance - (float) $firstEntry->credit + (float) $firstEntry->debit;
        }

        return response()->json([
            'summary' => [
                'opening_balance' => $openingBalance,
                'closing_balance' => $entries->first()?->balance ?? 0,
                'total_increases' => $entries->sum('credit'),
                'total_decreases' => $entries->sum('debit'),
            ],
            'data' => $entries,
        ]);
    }
}
