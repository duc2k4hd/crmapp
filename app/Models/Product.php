<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code', 'sku', 'barcode', 'name', 'english_name', 'model', 'brand_id', 'category_id',
    'product_type', 'base_unit_id', 'sale_price', 'is_tax_inclusive_price',
    'purchase_price', 'reference_cost_price', 'floor_price', 'ceiling_price',
    'tax_rate', 'tax_type', 'track_inventory', 'track_serial', 'track_lot',
    'warranty_months', 'expected_lead_days', 'is_sales_recognized',
    'sales_recognition_tax_mode', 'origin', 'description', 'specifications',
    'image_path', 'status', 'created_by', 'updated_by', 'search_text_ascii', 'version',
])]
class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'reference_cost_price' => 'decimal:2',
            'floor_price' => 'decimal:2',
            'ceiling_price' => 'decimal:2',
            'tax_rate' => 'decimal:4',
            'is_tax_inclusive_price' => 'boolean',
            'track_inventory' => 'boolean',
            'track_serial' => 'boolean',
            'track_lot' => 'boolean',
            'is_sales_recognized' => 'boolean',
            'warranty_months' => 'integer',
            'expected_lead_days' => 'integer',
            'version' => 'integer',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'base_unit_id');
    }

    public function unitConversions(): HasMany
    {
        return $this->hasMany(UnitConversion::class);
    }
}
