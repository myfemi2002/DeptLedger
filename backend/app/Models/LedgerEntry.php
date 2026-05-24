<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LedgerEntry extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'entryable_type',
        'entryable_id',
        'entry_date',
        'transaction_id',
        'description',
        'credit',
        'debit',
        'balance',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'credit' => 'decimal:2',
            'debit' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    public function entryable(): MorphTo
    {
        return $this->morphTo();
    }
}
