<?php

namespace App\Services;

use App\Models\Deduction;
use App\Models\MoneyReceived;

class TransactionIdService
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function generate(string $prefix): string
    {
        $tenantCode = optional($this->tenantContext->tenant())->code ?? 'GEN';
        $base = strtoupper($prefix).'-'.strtoupper($tenantCode).'-'.now()->format('ymd');

        $latestMoney = MoneyReceived::withoutGlobalScopes()->where('tenant_id', $this->tenantContext->tenantId())->where('transaction_id', 'like', $base.'-%')->count();
        $latestDeduction = Deduction::withoutGlobalScopes()->where('tenant_id', $this->tenantContext->tenantId())->where('transaction_id', 'like', $base.'-%')->count();
        $sequence = str_pad((string) ($latestMoney + $latestDeduction + 1), 4, '0', STR_PAD_LEFT);

        return "{$base}-{$sequence}";
    }
}
