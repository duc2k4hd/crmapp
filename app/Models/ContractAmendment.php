<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'contract_id', 'amendment_number', 'title', 'signed_date',
    'effective_date', 'value_delta', 'new_expiry_date', 'content', 'created_by',
])]
class ContractAmendment extends Model
{
    protected function casts(): array
    {
        return [
            'signed_date' => 'date',
            'effective_date' => 'date',
            'new_expiry_date' => 'date',
            'value_delta' => 'decimal:2',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
