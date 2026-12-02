<?php

namespace Database\Seeders;

use App\Models\CustomerGroup;
use App\Models\CustomerType;
use App\Models\LeadSource;
use Illuminate\Database\Seeder;

class CrmCoreSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            ['code' => 'WEB', 'name' => 'Website'],
            ['code' => 'LANDING', 'name' => 'Landing Page'],
            ['code' => 'WEBFORM', 'name' => 'Webform'],
            ['code' => 'FB', 'name' => 'Facebook'],
            ['code' => 'ZALO', 'name' => 'Zalo'],
            ['code' => 'EMAIL', 'name' => 'Email'],
            ['code' => 'HOTLINE', 'name' => 'Hotline / Tổng đài'],
            ['code' => 'REFERRAL', 'name' => 'Khách hàng giới thiệu'],
            ['code' => 'CAMPAIGN', 'name' => 'Chiến dịch Marketing'],
            ['code' => 'MANUAL', 'name' => 'Nhập thủ công'],
        ];

        foreach ($sources as $source) {
            LeadSource::query()->firstOrCreate(
                ['code' => $source['code']],
                ['name' => $source['name'], 'is_active' => true]
            );
        }

        $groups = [
            ['code' => 'RETAIL', 'name' => 'Khách lẻ', 'description' => 'Khách hàng mua lẻ tiêu dùng'],
            ['code' => 'SME', 'name' => 'Doanh nghiệp vừa & nhỏ', 'description' => 'Khách hàng B2B SME'],
            ['code' => 'ENTERPRISE', 'name' => 'Doanh nghiệp lớn / Dự án', 'description' => 'Khách hàng dự án quy mô lớn'],
            ['code' => 'VIP', 'name' => 'Khách hàng VIP', 'description' => 'Khách hàng trọng điểm lâu năm'],
            ['code' => 'DEALER', 'name' => 'Đại lý / Nhà phân phối', 'description' => 'Kênh phân phối thương mại'],
        ];

        foreach ($groups as $group) {
            CustomerGroup::query()->firstOrCreate(
                ['code' => $group['code']],
                ['name' => $group['name'], 'description' => $group['description'], 'is_active' => true]
            );
        }

        $types = [
            ['code' => 'END_USER', 'name' => 'Khách hàng sử dụng cuối'],
            ['code' => 'CONTRACTOR', 'name' => 'Nhà thầu / Thi công'],
            ['code' => 'DISTRIBUTOR', 'name' => 'Đại lý / Phân phối'],
            ['code' => 'PARTNER', 'name' => 'Đối tác'],
        ];

        foreach ($types as $type) {
            CustomerType::query()->firstOrCreate(
                ['code' => $type['code']],
                ['name' => $type['name'], 'is_active' => true]
            );
        }
    }
}
