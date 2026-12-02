<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'partner_type', 'name', 'tax_code', 'phone', 'email', 'address', 'status', 'created_by'])]
class Partner extends Model {}
