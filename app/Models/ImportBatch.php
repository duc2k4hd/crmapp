<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code', 'module', 'filename', 'total_rows', 'imported_rows',
    'skipped_rows', 'errors_json', 'status', 'created_by',
])]
class ImportBatch extends Model
{
    protected function casts(): array
    {
        return [
            'errors_json' => 'array',
        ];
    }
}
