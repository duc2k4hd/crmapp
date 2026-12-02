<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'entity_type', 'master_id', 'merged_ids_json',
    'field_choices_json', 'merged_by', 'merged_at', 'notes',
])]
class CustomerMerge extends Model
{
    protected function casts(): array
    {
        return [
            'merged_ids_json' => 'array',
            'field_choices_json' => 'array',
            'merged_at' => 'datetime',
        ];
    }

    public function merger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merged_by');
    }
}
