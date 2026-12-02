<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['activity_id', 'relatable_type', 'relatable_id'])]
class ActivityRelation extends Model
{
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function relatable(): MorphTo
    {
        return $this->morphTo();
    }
}
