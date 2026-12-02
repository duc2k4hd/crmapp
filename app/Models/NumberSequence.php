<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['scope_key', 'prefix', 'include_year', 'period_key', 'padding', 'current_number'])]
class NumberSequence extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'include_year' => 'boolean',
            'padding' => 'integer',
            'current_number' => 'integer',
        ];
    }
}
