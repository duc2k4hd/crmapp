<?php

namespace App\Domains\System\Services;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Lead;
use App\Models\LeadPool;
use App\Models\Opportunity;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Support\AppFormatter;

class GlobalSearchService
{
    /**
     * @return array<string, list<array{id: string, title: string, subtitle: string, url: string, badge: string}>>
     */
    public function search(string $query, User $user): array
    {
        $trimmed = trim($query);
        if (mb_strlen($trimmed) < 2) {
            return [];
        }

        $safeLike = '%'.addcslashes($trimmed, '%_\\').'%';
        $asciiKeyword = AppFormatter::toAsciiSearchText($trimmed);
        $asciiLike = '%'.addcslashes($asciiKeyword, '%_\\').'%';
        $normalizedPhone = AppFormatter::normalizePhone($trimmed);

        $groups = [];

        $shortcuts = $this->searchModuleShortcuts($asciiKeyword);
        if ($shortcuts !== []) {
            $groups['Phân Hệ & Chức Năng'] = $shortcuts;
        }

        $customers = Customer::query()
            ->whereNull('merged_into_id')
            ->where(function ($builder) use ($safeLike, $asciiLike, $normalizedPhone): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('name', 'like', $safeLike)
                    ->orWhere('tax_code', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
                if ($normalizedPhone) {
                    $builder->orWhere('normalized_phone', 'like', '%'.$normalizedPhone.'%');
                }
            })
            ->limit(6)
            ->get(['id', 'code', 'name', 'phone', 'tax_code', 'status']);

        if ($customers->isNotEmpty()) {
            $groups['Khách Hàng'] = $customers->map(fn (Customer $item): array => [
                'id' => 'customer-'.$item->id,
                'title' => $item->name,
                'subtitle' => implode(' · ', array_filter([$item->code, $item->phone, $item->tax_code])),
                'url' => route('customers.show', $item),
                'badge' => 'Khách hàng',
            ])->all();
        }

        $contacts = Contact::query()
            ->where(function ($builder) use ($safeLike, $asciiLike, $normalizedPhone): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('full_name', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
                if ($normalizedPhone) {
                    $builder->orWhere('normalized_phone', 'like', '%'.$normalizedPhone.'%');
                }
            })
            ->limit(5)
            ->get(['id', 'code', 'full_name', 'job_title', 'phone']);

        if ($contacts->isNotEmpty()) {
            $groups['Liên Hệ'] = $contacts->map(fn (Contact $item): array => [
                'id' => 'contact-'.$item->id,
                'title' => $item->full_name,
                'subtitle' => implode(' · ', array_filter([$item->code, $item->job_title, $item->phone])),
                'url' => route('contacts.show', $item),
                'badge' => 'Liên hệ',
            ])->all();
        }

        $opportunities = Opportunity::query()
            ->with('customer:id,name')
            ->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('name', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            })
            ->limit(5)
            ->get(['id', 'code', 'name', 'customer_id', 'official_value', 'status']);

        if ($opportunities->isNotEmpty()) {
            $groups['Cơ Hội Bán Hàng'] = $opportunities->map(fn (Opportunity $item): array => [
                'id' => 'opp-'.$item->id,
                'title' => $item->name,
                'subtitle' => implode(' · ', array_filter([$item->code, $item->customer?->name, AppFormatter::money($item->official_value)])),
                'url' => route('opportunities.show', $item),
                'badge' => 'Cơ hội',
            ])->all();
        }

        $quotations = Quotation::query()
            ->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('title', 'like', $safeLike)
                    ->orWhere('customer_name_snapshot', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'code', 'title', 'customer_name_snapshot', 'grand_total']);

        if ($quotations->isNotEmpty()) {
            $groups['Báo Giá'] = $quotations->map(fn (Quotation $item): array => [
                'id' => 'quote-'.$item->id,
                'title' => $item->code.' — '.$item->title,
                'subtitle' => $item->customer_name_snapshot.' · '.AppFormatter::money($item->grand_total),
                'url' => route('quotations.show', $item),
                'badge' => 'Báo giá',
            ])->all();
        }

        $orders = Order::query()
            ->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('customer_po', 'like', $safeLike)
                    ->orWhere('title', 'like', $safeLike)
                    ->orWhere('customer_name_snapshot', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'code', 'title', 'customer_name_snapshot', 'grand_total']);

        if ($orders->isNotEmpty()) {
            $groups['Đơn Hàng'] = $orders->map(fn (Order $item): array => [
                'id' => 'order-'.$item->id,
                'title' => $item->code.' — '.$item->title,
                'subtitle' => $item->customer_name_snapshot.' · '.AppFormatter::money($item->grand_total),
                'url' => route('orders.show', $item),
                'badge' => 'Đơn hàng',
            ])->all();
        }

        $contracts = Contract::query()
            ->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('contract_number', 'like', $safeLike)
                    ->orWhere('title', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'code', 'contract_number', 'title', 'total_value']);

        if ($contracts->isNotEmpty()) {
            $groups['Hợp Đồng'] = $contracts->map(fn (Contract $item): array => [
                'id' => 'contract-'.$item->id,
                'title' => $item->contract_number.' — '.$item->title,
                'subtitle' => $item->code.' · '.AppFormatter::money($item->total_value),
                'url' => route('contracts.show', $item),
                'badge' => 'Hợp đồng',
            ])->all();
        }

        $products = Product::query()
            ->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('sku', 'like', $safeLike)
                    ->orWhere('model', 'like', $safeLike)
                    ->orWhere('name', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            })
            ->limit(5)
            ->get(['id', 'code', 'sku', 'name', 'sale_price']);

        if ($products->isNotEmpty()) {
            $groups['Hàng Hóa'] = $products->map(fn (Product $item): array => [
                'id' => 'prod-'.$item->id,
                'title' => $item->name,
                'subtitle' => implode(' · ', array_filter([$item->sku, AppFormatter::money($item->sale_price)])),
                'url' => route('products.show', $item),
                'badge' => 'Hàng hóa',
            ])->all();
        }

        $leads = Lead::query()
            ->where(function ($builder) use ($safeLike, $asciiLike, $normalizedPhone): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('full_name', 'like', $safeLike)
                    ->orWhere('company_name', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
                if ($normalizedPhone) {
                    $builder->orWhere('normalized_phone', 'like', '%'.$normalizedPhone.'%');
                }
            })
            ->limit(5)
            ->get(['id', 'code', 'full_name', 'company_name', 'phone']);

        if ($leads->isNotEmpty()) {
            $groups['Tiềm Năng'] = $leads->map(fn (Lead $item): array => [
                'id' => 'lead-'.$item->id,
                'title' => $item->full_name,
                'subtitle' => implode(' · ', array_filter([$item->code, $item->company_name, $item->phone])),
                'url' => route('leads.show', $item),
                'badge' => 'Tiềm năng',
            ])->all();
        }

        $leadPools = LeadPool::query()
            ->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('full_name', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            })
            ->limit(4)
            ->get(['id', 'code', 'full_name', 'phone']);

        if ($leadPools->isNotEmpty()) {
            $groups['Ao Cơ Hội'] = $leadPools->map(fn (LeadPool $item): array => [
                'id' => 'pool-'.$item->id,
                'title' => $item->full_name,
                'subtitle' => implode(' · ', array_filter([$item->code, $item->phone])),
                'url' => route('lead-pools.index', ['search' => $item->code]),
                'badge' => 'Ao cơ hội',
            ])->all();
        }

        $users = User::query()
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('name', 'like', $safeLike)
                    ->orWhere('email', 'like', $safeLike)
                    ->orWhere('code', 'like', $safeLike);
            })
            ->limit(4)
            ->get(['id', 'code', 'name', 'email', 'role']);

        if ($users->isNotEmpty()) {
            $groups['Nhân Sự'] = $users->map(fn (User $item): array => [
                'id' => 'user-'.$item->id,
                'title' => $item->name,
                'subtitle' => trim(($item->code ?? '').' · '.$item->email, ' ·'),
                'url' => route('security.index'),
                'badge' => $item->role,
            ])->all();
        }

        $departments = Department::query()
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('name', 'like', $safeLike)
                    ->orWhere('code', 'like', $safeLike);
            })
            ->limit(4)
            ->get(['id', 'code', 'name']);

        if ($departments->isNotEmpty()) {
            $groups['Phòng Ban'] = $departments->map(fn (Department $dept): array => [
                'id' => 'dept-'.$dept->id,
                'title' => $dept->name,
                'subtitle' => $dept->code,
                'url' => route('settings.index', ['group' => 'crm']),
                'badge' => 'Phòng ban',
            ])->all();
        }

        $audits = AuditLog::query()
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('action', 'like', $safeLike)
                    ->orWhere('correlation_id', 'like', $safeLike);
            })
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'action', 'source', 'created_at']);

        if ($audits->isNotEmpty()) {
            $groups['Nhật Ký Hệ Thống'] = $audits->map(fn (AuditLog $log): array => [
                'id' => 'audit-'.$log->id,
                'title' => $log->action,
                'subtitle' => AppFormatter::datetime($log->created_at).' · '.$log->source,
                'url' => route('audit-logs.index', ['search' => $log->action]),
                'badge' => 'Audit',
            ])->all();
        }

        return $groups;
    }

    /**
     * @return list<array{id: string, title: string, subtitle: string, url: string, badge: string}>
     */
    private function searchModuleShortcuts(string $asciiKeyword): array
    {
        $catalog = [
            ['title' => 'Tổng Quan Kinh Doanh', 'keywords' => 'tong quan dashboard kpi', 'url' => route('dashboard'), 'badge' => 'Bàn làm việc'],
            ['title' => 'Quản Lý Ao Cơ Hội', 'keywords' => 'ao co hoi lead pool tiep nhan', 'url' => route('lead-pools.index'), 'badge' => 'Khách hàng'],
            ['title' => 'Quản Lý Tiềm Năng', 'keywords' => 'tiem nang lead chuyen doi', 'url' => route('leads.index'), 'badge' => 'Khách hàng'],
            ['title' => 'Quản Lý Khách Hàng', 'keywords' => 'khach hang customer 360', 'url' => route('customers.index'), 'badge' => 'Khách hàng'],
            ['title' => 'Quản Lý Liên Hệ', 'keywords' => 'lien he contact', 'url' => route('contacts.index'), 'badge' => 'Khách hàng'],
            ['title' => 'Cài Đặt Hệ Thống', 'keywords' => 'cai dat settings doanh nghiep ma chung tu', 'url' => route('settings.index'), 'badge' => 'Quản trị'],
            ['title' => 'Bảo Mật Tài Khoản & 2FA', 'keywords' => 'bao mat 2fa mat khau phien dang nhap security', 'url' => route('security.index'), 'badge' => 'Bảo mật'],
            ['title' => 'Nhật Ký Hệ Thống', 'keywords' => 'nhat ky audit log lich su', 'url' => route('audit-logs.index'), 'badge' => 'Quản trị'],
            ['title' => 'Trung Tâm Thông Báo', 'keywords' => 'thong bao notifications', 'url' => route('notifications.index'), 'badge' => 'Hệ thống'],
        ];

        $matches = [];
        foreach ($catalog as $index => $item) {
            $titleAscii = AppFormatter::toAsciiSearchText($item['title']);
            if (str_contains($titleAscii, $asciiKeyword) || str_contains($item['keywords'], $asciiKeyword)) {
                $matches[] = [
                    'id' => 'shortcut-'.$index,
                    'title' => $item['title'],
                    'subtitle' => 'Đi tới màn hình '.$item['title'],
                    'url' => $item['url'],
                    'badge' => $item['badge'],
                ];
            }
        }

        return array_slice($matches, 0, 5);
    }
}
