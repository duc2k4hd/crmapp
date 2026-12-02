<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'compact_mode',
    'sidebar_collapsed',
    'theme',
    'default_page',
    'dashboard_layout',
    'table_preferences',
    'recent_searches',
])]
class UserSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'compact_mode' => 'boolean',
            'sidebar_collapsed' => 'boolean',
            'dashboard_layout' => 'array',
            'table_preferences' => 'array',
            'recent_searches' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
