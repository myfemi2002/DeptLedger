<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deduction;
use App\Models\LedgerEntry;
use App\Models\MoneyReceived;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function show(string $id): JsonResponse
    {
        $moneyReceived = MoneyReceived::with(['creator', 'approver', 'approval', 'receipts'])->where('transaction_id', $id)->first();

        if ($moneyReceived) {
            $ledgerEntry = LedgerEntry::query()
                ->where('entryable_type', MoneyReceived::class)
                ->where('entryable_id', $moneyReceived->id)
                ->first();

            return response()->json([
                'type' => 'money_received',
                'transaction' => $moneyReceived,
                'ledger_entry' => $ledgerEntry,
            ]);
        }

        $deduction = Deduction::with(['category', 'creator', 'approver', 'approval', 'receipts'])->where('transaction_id', $id)->first();

        if ($deduction) {
            $ledgerEntry = LedgerEntry::query()
                ->where('entryable_type', Deduction::class)
                ->where('entryable_id', $deduction->id)
                ->first();

            return response()->json([
                'type' => 'deduction',
                'transaction' => $deduction,
                'ledger_entry' => $ledgerEntry,
            ]);
        }

        return response()->json(['message' => 'Transaction not found.'], 404);
    }
}
