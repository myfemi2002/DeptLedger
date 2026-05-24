<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeductionRequest;
use App\Models\Deduction;
use App\Models\Receipt;
use App\Services\AuditLogService;
use App\Services\LedgerService;
use App\Services\TransactionIdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeductionController extends Controller
{
    public function __construct(
        private readonly TransactionIdService $transactionIdService,
        private readonly LedgerService $ledgerService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function index(): JsonResponse
    {
        $query = Deduction::with(['category', 'creator', 'approver', 'approval', 'receipts']);

        if (request()->filled('q')) {
            $search = request()->string('q');
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('requested_by', 'like', "%{$search}%")
                    ->orWhere('paid_to', 'like', "%{$search}%")
                    ->orWhere('payment_method', 'like', "%{$search}%");
            });
        }

        if (request()->filled('status')) {
            $query->where('status', request()->string('status'));
        }

        if (request()->filled('date_from')) {
            $query->whereDate('date', '>=', request()->string('date_from'));
        }

        if (request()->filled('date_to')) {
            $query->whereDate('date', '<=', request()->string('date_to'));
        }

        if (request()->filled('category_id')) {
            $query->where('category_id', request()->integer('category_id'));
        }

        return response()->json(
            $query
                ->latest('date')
                ->paginate()
        );
    }

    public function store(DeductionRequest $request): JsonResponse
    {
        $this->ledgerService->ensureDeductionWithinBalance((float) $request->validated('amount'));

        $deduction = DB::transaction(function () use ($request): Deduction {
            $data = $request->safe()->except('receipt');
            $data['transaction_id'] = $this->transactionIdService->generate('DED');
            $data['created_by'] = $request->user()->id;
            $data['tenant_id'] = $request->user()->tenant_id;

            $deduction = Deduction::create($data);
            $this->storeReceipt($request, $deduction);

            $deduction->approval()->create([
                'status' => 'pending',
                'requested_by' => $request->user()->id,
            ]);

            $this->auditLogService->log('deduction.created', $deduction, $deduction->toArray(), $request);

            return $deduction->load('approval', 'receipts', 'category');
        });

        return response()->json($deduction, 201);
    }

    public function show(Deduction $deduction): JsonResponse
    {
        return response()->json($deduction->load(['category', 'creator', 'approver', 'approval', 'receipts']));
    }

    public function update(DeductionRequest $request, Deduction $deduction): JsonResponse
    {
        if ($deduction->status === 'approved') {
            return response()->json([
                'message' => 'Approved transactions cannot be edited directly. Create a correction request or reversal entry instead.',
            ], 422);
        }

        $this->ledgerService->ensureDeductionWithinBalance((float) $request->validated('amount'));

        $deduction = DB::transaction(function () use ($request, $deduction): Deduction {
            $deduction->update($request->safe()->except('receipt'));
            $this->storeReceipt($request, $deduction);

            $this->auditLogService->log('deduction.updated', $deduction, $deduction->toArray(), $request);

            return $deduction->load('approval', 'receipts', 'category');
        });

        return response()->json($deduction);
    }

    private function storeReceipt(Request $request, Deduction $deduction): void
    {
        if (! $request->hasFile('receipt')) {
            return;
        }

        $file = $request->file('receipt');
        $path = $file->store('receipts/deductions', 'local');

        $deduction->update(['receipt_path' => $path]);

        Receipt::create([
            'receiptable_type' => $deduction::class,
            'receiptable_id' => $deduction->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);
    }
}
