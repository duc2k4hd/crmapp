<?php

namespace Database\Seeders;

use App\Models\PipelineStage;
use App\Models\SalesPipeline;
use Illuminate\Database\Seeder;

class SalesPipelineSeeder extends Seeder
{
    public function run(): void
    {
        $pipeline = SalesPipeline::query()->firstOrCreate(
            ['code' => 'B2B-STD'],
            [
                'name' => 'Quy Trình Bán Hàng Chuẩn',
                'description' => 'Quy trình 8 giai đoạn chuẩn theo dõi cơ hội bán hàng từ tiếp nhận đến chốt đơn.',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        $stages = [
            ['sort_order' => 1, 'name' => 'Tiếp Nhận Nhu Cầu', 'color' => '#64748B', 'default_probability' => 10, 'forecast_category' => 'open', 'max_days_in_stage' => 7],
            ['sort_order' => 2, 'name' => 'Xác Minh Nhu Cầu', 'color' => '#38BDF8', 'default_probability' => 20, 'forecast_category' => 'open', 'max_days_in_stage' => 7],
            ['sort_order' => 3, 'name' => 'Tư Vấn Giải Pháp', 'color' => '#3B82F6', 'default_probability' => 40, 'forecast_category' => 'open', 'max_days_in_stage' => 14],
            ['sort_order' => 4, 'name' => 'Gửi Báo Giá', 'color' => '#2563EB', 'default_probability' => 60, 'forecast_category' => 'open', 'max_days_in_stage' => 14],
            ['sort_order' => 5, 'name' => 'Đàm Phán', 'color' => '#D97706', 'default_probability' => 75, 'forecast_category' => 'open', 'max_days_in_stage' => 14],
            ['sort_order' => 6, 'name' => 'Chờ Quyết Định', 'color' => '#D97706', 'default_probability' => 90, 'forecast_category' => 'open', 'max_days_in_stage' => 7],
            ['sort_order' => 7, 'name' => 'Thành Công', 'color' => '#16A34A', 'default_probability' => 100, 'forecast_category' => 'won', 'max_days_in_stage' => null],
            ['sort_order' => 8, 'name' => 'Thất Bại', 'color' => '#DC2626', 'default_probability' => 0, 'forecast_category' => 'lost', 'max_days_in_stage' => null],
        ];

        foreach ($stages as $stage) {
            PipelineStage::query()->firstOrCreate(
                ['pipeline_id' => $pipeline->id, 'sort_order' => $stage['sort_order']],
                [
                    'name' => $stage['name'],
                    'color' => $stage['color'],
                    'default_probability' => $stage['default_probability'],
                    'forecast_category' => $stage['forecast_category'],
                    'max_days_in_stage' => $stage['max_days_in_stage'],
                    'is_active' => true,
                ]
            );
        }
    }
}
