<?php

namespace App\Services;

use App\Models\Deduction;
use App\Models\LedgerEntry;
use App\Models\MoneyReceived;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class LedgerService
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function availableBalance(): float
    {
        return (float) (LedgerEntry::query()
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->value('balance') ?? 0.0);
    }

    public function ensureDeductionWithinBalance(float $amount): void
    {
        $allowOverdraft = filter_var(Setting::query()->where('key', 'allow_overdraft')->value('value') ?? false, FILTER_VALIDATE_BOOL);

        if (! $allowOverdraft && $amount > $this->availableBalance()) {
            throw ValidationException::withMessages([
                'amount' => 'Deduction cannot exceed the available approved balance while overdraft is disabled.',
            ]);
        }
    }

    public function postApprovedEntry(Model $transaction): LedgerEntry
    {
        $entry = LedgerEntry::updateOrCreate(
            [
                'entryable_type' => $transaction::class,
                'entryable_id' => $transaction->getKey(),
            ],
            [
                'tenant_id' => $transaction->tenant_id,
                'entry_date' => $transaction instanceof MoneyReceived ? $transaction->date_received : $transaction->date,
                'transaction_id' => $transaction->transaction_id,
                'description' => $transaction instanceof MoneyReceived ? $transaction->source : $transaction->paid_to,
                'credit' => $transaction instanceof MoneyReceived ? $transaction->amount : 0,
                'debit' => $transaction instanceof Deduction ? $transaction->amount : 0,
                'status' => 'approved',
            ]
        );

        $this->recalculateBalances();

        return $entry->refresh();
    }

    public function removeEntryFor(Model $transaction): void
    {
        LedgerEntry::query()
            ->where('entryable_type', $transaction::class)
            ->where('entryable_id', $transaction->getKey())
            ->delete();

        $this->recalculateBalances();
    }

    public function recalculateBalances(): void
    {
        $balance = 0.0;

        LedgerEntry::query()
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get()
            ->each(function (LedgerEntry $entry) use (&$balance): void {
                $balance += (float) $entry->credit;
                $balance -= (float) $entry->debit;
                $entry->updateQuietly(['balance' => $balance]);
            });
    }

    public function statement(array $filters = []): Collection
    {
        $query = LedgerEntry::query();

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('entry_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('entry_date', '<=', $filters['date_to']);
        }

        return $query
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get();
    }
}
