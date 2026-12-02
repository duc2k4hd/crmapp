<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'entry_id', 'user_id', 'department_id', 'role_in_deal', 'share_percent', 'allocated_amount',
])]
class SalesRecognitionAllocation extends Model
{
    protected function casts(): array
    {
        return [
            'share_percent' => 'decimal:4',
            'allocated_amount' => 'decimal:2',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(SalesRecognitionEntry::class, 'entry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
