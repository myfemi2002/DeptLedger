<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Receipt extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'receiptable_type',
        'receiptable_id',
        'original_name',
        'path',
        'mime_type',
        'size',
        'uploaded_by',
    ];

    public function receiptable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
