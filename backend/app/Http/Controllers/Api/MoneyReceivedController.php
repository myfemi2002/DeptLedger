<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoneyReceivedRequest;
use App\Models\MoneyReceived;
use App\Models\Receipt;
use App\Services\AuditLogService;
use App\Services\TransactionIdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MoneyReceivedController extends Controller
{
    public function __construct(
        private readonly TransactionIdService $transactionIdService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function index(): JsonResponse
    {
        $query = MoneyReceived::with(['creator', 'approver', 'approval', 'receipts']);

        if (request()->filled('q')) {
            $search = request()->string('q');
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('received_by', 'like', "%{$search}%");
            });
        }

        if (request()->filled('status')) {
            $query->where('status', request()->string('status'));
        }

        if (request()->filled('date_from')) {
            $query->whereDate('date_received', '>=', request()->string('date_from'));
        }

        if (request()->filled('date_to')) {
            $query->whereDate('date_received', '<=', request()->string('date_to'));
        }

        return response()->json(
            $query
                ->latest('date_received')
                ->paginate()
        );
    }

    public function store(MoneyReceivedRequest $request): JsonResponse
    {
        $moneyReceived = DB::transaction(function () use ($request): MoneyReceived {
            $data = $request->safe()->except('receipt');
            $data['transaction_id'] = $this->transactionIdService->generate('MR');
            $data['created_by'] = $request->user()->id;
            $data['tenant_id'] = $request->user()->tenant_id;

            $moneyReceived = MoneyReceived::create($data);

            $this->storeReceipt($request, $moneyReceived);

            $moneyReceived->approval()->create([
                'status' => 'pending',
                'requested_by' => $request->user()->id,
            ]);

            $this->auditLogService->log('money_received.created', $moneyReceived, $moneyReceived->toArray(), $request);

            return $moneyReceived->load('approval', 'receipts');
        });

        return response()->json($moneyReceived, 201);
    }

    public function show(MoneyReceived $moneyReceived): JsonResponse
    {
        return response()->json($moneyReceived->load(['creator', 'approver', 'approval', 'receipts']));
    }

    public function update(MoneyReceivedRequest $request, MoneyReceived $moneyReceived): JsonResponse
    {
        if ($moneyReceived->status === 'approved') {
            return response()->json([
                'message' => 'Approved transactions cannot be edited directly. Create a correction request or reversal entry instead.',
            ], 422);
        }

        $moneyReceived = DB::transaction(function () use ($request, $moneyReceived): MoneyReceived {
            $moneyReceived->update($request->safe()->except('receipt'));
            $this->storeReceipt($request, $moneyReceived);

            $this->auditLogService->log('money_received.updated', $moneyReceived, $moneyReceived->toArray(), $request);

            return $moneyReceived->load('approval', 'receipts');
        });

        return response()->json($moneyReceived);
    }

    private function storeReceipt(Request $request, MoneyReceived $moneyReceived): void
    {
        if (! $request->hasFile('receipt')) {
            return;
        }

        $file = $request->file('receipt');
        $path = $file->store('receipts/money-received', 'local');

        $moneyReceived->update(['receipt_path' => $path]);

        Receipt::create([
            'receiptable_type' => $moneyReceived::class,
            'receiptable_id' => $moneyReceived->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);
    }
}
