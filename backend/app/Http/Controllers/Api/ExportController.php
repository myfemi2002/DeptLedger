<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deduction;
use App\Models\LedgerEntry;
use App\Models\MoneyReceived;
use App\Services\CsvExportService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly ReportService $reportService,
    ) {
    }

    public function moneyReceived(Request $request): StreamedResponse
    {
        $query = MoneyReceived::query()->with(['creator', 'approver']);

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('received_by', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date_received', '>=', $request->string('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date_received', '<=', $request->string('date_to'));
        }

        $rows = $query
            ->latest('date_received')
            ->get()
            ->map(fn (MoneyReceived $record) => [
                $record->transaction_id,
                optional($record->date_received)->toDateString(),
                $record->source,
                $record->description,
                $record->amount,
                $record->payment_method,
                $record->reference_number,
                $record->received_by,
                $record->status,
                $record->creator?->name,
                $record->approver?->name,
                optional($record->approved_at)?->toDateTimeString(),
            ]);

        return $this->csvExportService->download(
            'money-received.csv',
            ['Transaction ID', 'Date Received', 'Source', 'Description', 'Amount', 'Payment Method', 'Reference Number', 'Received By', 'Status', 'Created By', 'Approved By', 'Approved At'],
            $rows
        );
    }

    public function deductions(Request $request): StreamedResponse
    {
        $query = Deduction::query()->with(['category', 'creator', 'approver']);

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('requested_by', 'like', "%{$search}%")
                    ->orWhere('paid_to', 'like', "%{$search}%")
                    ->orWhere('payment_method', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->string('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->string('date_to'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        $rows = $query
            ->latest('date')
            ->get()
            ->map(fn (Deduction $record) => [
                $record->transaction_id,
                optional($record->date)->toDateString(),
                $record->reason,
                $record->category?->name,
                $record->amount,
                $record->requested_by,
                $record->paid_to,
                $record->payment_method,
                $record->status,
                $record->creator?->name,
                $record->approver?->name,
                optional($record->approved_at)?->toDateTimeString(),
            ]);

        return $this->csvExportService->download(
            'deductions.csv',
            ['Transaction ID', 'Date', 'Reason', 'Category', 'Amount', 'Requested By', 'Paid To', 'Payment Method', 'Status', 'Created By', 'Approved By', 'Approved At'],
            $rows
        );
    }

    public function ledger(Request $request): StreamedResponse
    {
        $query = LedgerEntry::query();

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('entry_date', '>=', $request->string('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('entry_date', '<=', $request->string('date_to'));
        }

        $rows = $query
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (LedgerEntry $entry) => [
                optional($entry->entry_date)->toDateString(),
                $entry->transaction_id,
                $entry->description,
                $entry->credit,
                $entry->debit,
                $entry->balance,
                $entry->status,
            ]);

        return $this->csvExportService->download(
            'ledger.csv',
            ['Date', 'Transaction ID', 'Description', 'Credit', 'Debit', 'Balance', 'Status'],
            $rows
        );
    }

    public function reports(): StreamedResponse
    {
        $report = $this->reportService->generate();

        $rows = [
            ['Daily Report', $report['daily_report']],
            ['Weekly Income', $report['weekly_report']['income']],
            ['Weekly Deductions', $report['weekly_report']['deductions']],
            ['Monthly Income', $report['monthly_report']['income']],
            ['Monthly Deductions', $report['monthly_report']['deductions']],
            ['Yearly Income', $report['yearly_report']['income']],
            ['Yearly Deductions', $report['yearly_report']['deductions']],
        ];

        foreach ($report['category_report'] as $category) {
            $rows[] = ["Category: {$category->name}", $category->deductions_count];
        }

        foreach ($report['user_activity_report'] as $userActivity) {
            $rows[] = ["User Activity: {$userActivity['name']} ({$userActivity['role']})", $userActivity['records_created']];
        }

        return $this->csvExportService->download(
            'reports-summary.csv',
            ['Metric', 'Value'],
            $rows
        );
    }
}
