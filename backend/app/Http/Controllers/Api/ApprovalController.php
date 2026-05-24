<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectTransactionRequest;
use App\Models\Approval;
use App\Models\Deduction;
use App\Models\MoneyReceived;
use App\Services\AuditLogService;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function index(): JsonResponse
    {
        $approvals = Approval::with(['requester', 'approver'])
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->map(function (Approval $approval): array {
                $transaction = $this->resolveApprovalTransaction($approval);

                return [
                    'id' => $approval->id,
                    'record_id' => $transaction?->transaction_id,
                    'type' => $transaction instanceof MoneyReceived ? 'Money Received' : 'Deduction',
                    'title' => $transaction instanceof MoneyReceived ? $transaction->source : $transaction?->paid_to,
                    'requested_by' => $approval->requester?->name,
                    'submitted_at' => optional($approval->created_at)->toDateTimeString(),
                    'amount' => $transaction?->amount,
                    'note' => $transaction instanceof MoneyReceived ? $transaction->description : $transaction?->reason,
                    'status' => $approval->status,
                ];
            })
            ->values();

        return response()->json($approvals);
    }

    public function approve(Request $request, string $id): JsonResponse
    {
        $transaction = $this->resolveTransaction($id);

        if (! $transaction) {
          return response()->json(['message' => 'Transaction not found.'], 404);
        }

        if ($transaction->status === 'approved') {
            return response()->json(['message' => 'Transaction is already approved.'], 422);
        }

        if ($transaction instanceof Deduction) {
            $this->ledgerService->ensureDeductionWithinBalance((float) $transaction->amount);
        }

        $transaction = DB::transaction(function () use ($transaction, $request) {
            $transaction->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $transaction->approval()->updateOrCreate(
                ['approvable_type' => $transaction::class, 'approvable_id' => $transaction->id],
                [
                    'status' => 'approved',
                    'requested_by' => $transaction->created_by,
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'comment' => $request->input('comment'),
                ]
            );

            $this->ledgerService->postApprovedEntry($transaction);
            $this->auditLogService->log('transaction.approved', $transaction, ['transaction_id' => $transaction->transaction_id], $request);

            return $transaction->refresh()->load('approval');
        });

        return response()->json($transaction);
    }

    public function reject(RejectTransactionRequest $request, string $id): JsonResponse
    {
        $transaction = $this->resolveTransaction($id);

        if (! $transaction) {
            return response()->json(['message' => 'Transaction not found.'], 404);
        }

        $transaction = DB::transaction(function () use ($transaction, $request) {
            $transaction->update([
                'status' => 'rejected',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $transaction->approval()->updateOrCreate(
                ['approvable_type' => $transaction::class, 'approvable_id' => $transaction->id],
                [
                    'status' => 'rejected',
                    'requested_by' => $transaction->created_by,
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'comment' => $request->validated('comment'),
                ]
            );

            $this->ledgerService->removeEntryFor($transaction);
            $this->auditLogService->log('transaction.rejected', $transaction, ['transaction_id' => $transaction->transaction_id], $request);

            return $transaction->refresh()->load('approval');
        });

        return response()->json($transaction);
    }

    private function resolveTransaction(string $id): MoneyReceived|Deduction|null
    {
        return MoneyReceived::where('transaction_id', $id)->first()
            ?? Deduction::where('transaction_id', $id)->first();
    }

    private function resolveApprovalTransaction(Approval $approval): MoneyReceived|Deduction|null
    {
        if ($approval->approvable_type === MoneyReceived::class) {
            return MoneyReceived::find($approval->approvable_id);
        }

        if ($approval->approvable_type === Deduction::class) {
            return Deduction::find($approval->approvable_id);
        }

        return null;
    }
}
