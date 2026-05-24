<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class MoneyReceived extends Model
{
    use BelongsToTenant;

    protected $table = 'money_received';

    protected $fillable = [
        'tenant_id',
        'transaction_id',
        'date_received',
        'amount',
        'source',
        'description',
        'payment_method',
        'reference_number',
        'received_by',
        'receipt_path',
        'status',
        'approved_by',
        'approved_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date_received' => 'date',
            'approved_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approval(): MorphOne
    {
        return $this->morphOne(Approval::class, 'approvable');
    }

    public function receipts(): MorphMany
    {
        return $this->morphMany(Receipt::class, 'receiptable');
    }
}
