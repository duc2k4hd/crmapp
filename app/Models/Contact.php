<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code', 'salutation', 'full_name', 'job_title', 'department_name',
    'phone', 'normalized_phone', 'personal_email', 'normalized_personal_email',
    'work_email', 'normalized_work_email', 'address', 'birthday', 'decision_role',
    'owner_id', 'assigned_to', 'created_by', 'updated_by', 'department_id',
    'status', 'notes', 'search_text_ascii', 'version',
])]
class Contact extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'birthday' => 'date',
            'version' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_contacts')
            ->withPivot([
                'is_primary',
                'is_representative',
                'is_invoice_recipient',
                'is_delivery_recipient',
                'employment_status',
                'started_at',
                'ended_at',
            ])
            ->withTimestamps();
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function noteEntries(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable')->orderByDesc('created_at');
    }
}
