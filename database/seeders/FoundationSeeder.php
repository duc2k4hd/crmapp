<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\NumberSequence;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        $rootDept = Department::query()->firstOrCreate(
            ['code' => 'BGD'],
            ['name' => 'Ban Giám Đốc', 'is_active' => true]
        );

        Department::query()->firstOrCreate(
            ['code' => 'PKD'],
            ['name' => 'Phòng Kinh Doanh', 'parent_id' => $rootDept->id, 'is_active' => true]
        );

        $adminEmail = env('CRM_ADMIN_EMAIL', 'admin@crmapp.id.vn');
        $adminPassword = env('CRM_ADMIN_PASSWORD');

        if (is_string($adminPassword) && $adminPassword !== '' || app()->environment(['local', 'testing'])) {
            $admin = User::query()->firstOrCreate(
                ['email' => $adminEmail],
                [
                    'code' => 'NV-000001',
                    'name' => 'Quản Trị Hệ Thống',
                    'role' => 'Admin',
                    'department_id' => $rootDept->id,
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => Hash::make($adminPassword ?: 'Admin@123456'),
                ]
            );

            if ($rootDept->manager_id === null) {
                $rootDept->update(['manager_id' => $admin->id]);
            }

            UserSetting::query()->firstOrCreate(
                ['user_id' => $admin->id],
                [
                    'compact_mode' => false,
                    'sidebar_collapsed' => false,
                    'theme' => 'light',
                    'default_page' => 'dashboard',
                ]
            );
        }

        $year = now(config('crm.business_timezone'))->format('Y');

        foreach (config('crm.sequences', []) as $scopeKey => $rule) {
            $periodKey = $rule['include_year'] ? $year : '';

            NumberSequence::query()->firstOrCreate(
                ['scope_key' => $scopeKey, 'period_key' => $periodKey],
                [
                    'prefix' => $rule['prefix'],
                    'include_year' => (bool) $rule['include_year'],
                    'padding' => (int) $rule['padding'],
                    'current_number' => 0,
                ]
            );
        }

        $defaultSettings = [
            ['group' => 'company', 'key' => 'name', 'value' => 'CRM App', 'value_type' => 'string'],
            ['group' => 'company', 'key' => 'short_name', 'value' => 'CRM', 'value_type' => 'string'],
            ['group' => 'company', 'key' => 'tax_code', 'value' => '', 'value_type' => 'string'],
            ['group' => 'company', 'key' => 'address', 'value' => '', 'value_type' => 'string'],
            ['group' => 'company', 'key' => 'hotline', 'value' => '', 'value_type' => 'string'],
            ['group' => 'company', 'key' => 'email', 'value' => 'contact@crmapp.id.vn', 'value_type' => 'string'],
            ['group' => 'company', 'key' => 'website', 'value' => 'https://crmapp.id.vn', 'value_type' => 'string'],
            ['group' => 'company', 'key' => 'representative', 'value' => '', 'value_type' => 'string'],

            ['group' => 'sales', 'key' => 'default_currency', 'value' => 'VND', 'value_type' => 'string'],
            ['group' => 'sales', 'key' => 'default_tax_rate', 'value' => '10', 'value_type' => 'decimal'],
            ['group' => 'sales', 'key' => 'quotation_valid_days', 'value' => '15', 'value_type' => 'integer'],
            ['group' => 'sales', 'key' => 'require_approved_quotation_for_order', 'value' => '1', 'value_type' => 'boolean'],
            ['group' => 'sales', 'key' => 'sales_recognition_basis', 'value' => 'pre_tax', 'value_type' => 'string'],
            ['group' => 'sales', 'key' => 'receivable_recognition_mode', 'value' => 'on_confirmed_order', 'value_type' => 'string'],
            ['group' => 'sales', 'key' => 'default_credit_limit', 'value' => '0', 'value_type' => 'decimal'],

            ['group' => 'crm', 'key' => 'business_timezone', 'value' => 'Asia/Ho_Chi_Minh', 'value_type' => 'string'],
            ['group' => 'crm', 'key' => 'date_format', 'value' => 'd/m/Y', 'value_type' => 'string'],
            ['group' => 'crm', 'key' => 'week_starts_on', 'value' => 'monday', 'value_type' => 'string'],

            ['group' => 'system', 'key' => 'audit_retention_days', 'value' => '365', 'value_type' => 'integer'],
            ['group' => 'system', 'key' => 'backup_retention_days', 'value' => '30', 'value_type' => 'integer'],

            ['group' => 'ui', 'key' => 'default_theme', 'value' => 'light', 'value_type' => 'string'],
            ['group' => 'ui', 'key' => 'compact_mode', 'value' => '0', 'value_type' => 'boolean'],
        ];

        foreach ($defaultSettings as $item) {
            Setting::query()->firstOrCreate(
                ['group' => $item['group'], 'key' => $item['key']],
                [
                    'value' => $item['value'],
                    'value_type' => $item['value_type'],
                    'is_encrypted' => false,
                    'version' => 1,
                ]
            );
        }
    }
}
