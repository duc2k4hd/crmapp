<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Currency;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use Illuminate\Database\Seeder;

class ProductPricingSeeder extends Seeder
{
    public function run(): void
    {
        Currency::query()->firstOrCreate(
            ['code' => 'VND'],
            ['name' => 'Việt Nam Đồng', 'symbol' => '₫', 'decimal_places' => 0, 'is_default' => true, 'is_active' => true]
        );

        Currency::query()->firstOrCreate(
            ['code' => 'USD'],
            ['name' => 'Đô la Mỹ', 'symbol' => '$', 'decimal_places' => 2, 'is_default' => false, 'is_active' => true]
        );

        $units = [
            ['code' => 'CHIEC', 'name' => 'Chiếc'],
            ['code' => 'CAI', 'name' => 'Cái'],
            ['code' => 'BO', 'name' => 'Bộ'],
            ['code' => 'HOP', 'name' => 'Hộp'],
            ['code' => 'THUNG', 'name' => 'Thùng'],
            ['code' => 'KG', 'name' => 'Kg'],
            ['code' => 'MET', 'name' => 'Mét'],
            ['code' => 'GOI', 'name' => 'Gói dịch vụ'],
            ['code' => 'THANG', 'name' => 'Tháng'],
        ];

        foreach ($units as $unit) {
            ProductUnit::query()->firstOrCreate(['code' => $unit['code']], ['name' => $unit['name'], 'is_active' => true]);
        }

        $categories = [
            ['code' => 'TB', 'name' => 'Thiết Bị & Phần Cứng'],
            ['code' => 'VT', 'name' => 'Vật Tư & Linh Kiện'],
            ['code' => 'DV', 'name' => 'Dịch Vụ Kỹ Thuật & Bảo Trì'],
            ['code' => 'PM', 'name' => 'Phần Mềm & Bản Quyền'],
        ];

        foreach ($categories as $cat) {
            ProductCategory::query()->firstOrCreate(['code' => $cat['code']], ['name' => $cat['name'], 'is_active' => true]);
        }

        Brand::query()->firstOrCreate(['code' => 'OEM'], ['name' => 'OEM / Tiêu chuẩn', 'is_active' => true]);
    }
}
