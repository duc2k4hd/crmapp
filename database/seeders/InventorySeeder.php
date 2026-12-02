<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        Warehouse::query()->firstOrCreate(
            ['code' => 'KHO-CHINH'],
            [
                'name' => 'Kho Chính Trung Tâm',
                'source_of_truth' => 'internal',
                'allow_negative_stock' => false,
                'is_quarantine' => false,
                'is_default' => true,
                'is_active' => true,
            ]
        );

        Warehouse::query()->firstOrCreate(
            ['code' => 'KHO-CACHLY'],
            [
                'name' => 'Kho Cách Ly / Hàng Hỏng',
                'source_of_truth' => 'internal',
                'allow_negative_stock' => false,
                'is_quarantine' => true,
                'is_default' => false,
                'is_active' => true,
            ]
        );
    }
}
