<?php

namespace App\Domains\System\Services;

use App\Models\AuditLog;
use App\Models\Campaign;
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
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Warranty;
use App\Support\AppFormatter;

class GlobalSearchService
{
    public function __construct(private readonly DataScopeService $dataScope) {}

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

        $shortcuts = $this->searchModuleShortcuts($asciiKeyword, $user);
        if ($shortcuts !== []) {
            $groups['Phân Hệ & Chức Năng'] = $shortcuts;
        }

        if ($user->hasAnyPermission(['customers.view', 'customers.manage'])) {
            $customers = $this->dataScope->applyScope(
                Customer::query()->whereNull('merged_into_id'),
                $user
            )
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
                    'subtitle' => implode(' · ', array_filter([$item->code, DataScopeService::maskPhone($item->phone, $user), $item->tax_code])),
                    'url' => route('customers.show', $item),
                    'badge' => 'Khách hàng',
                ])->all();
            }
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

        if ($user->hasAnyPermission(['quotations.manage', 'quotations.approve'])) {
            $quotations = $this->dataScope->applyScope(Quotation::query(), $user)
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
        }

        if ($user->hasAnyPermission(['orders.view', 'orders.manage'])) {
            $orders = $this->dataScope->applyScope(Order::query(), $user)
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

        $tickets = SupportTicket::query()
            ->with('customer:id,name')
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('subject', 'like', $safeLike)
                    ->orWhere('serial_number', 'like', $safeLike);
            })
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'code', 'subject', 'customer_id', 'priority', 'status']);

        if ($tickets->isNotEmpty()) {
            $groups['Hỗ Trợ / Ticket'] = $tickets->map(fn (SupportTicket $ticket): array => [
                'id' => 'ticket-'.$ticket->id,
                'title' => $ticket->code.' — '.$ticket->subject,
                'subtitle' => implode(' · ', array_filter([$ticket->customer?->name, strtoupper((string) $ticket->priority), $ticket->status])),
                'url' => route('support-tickets.show', $ticket),
                'badge' => 'Ticket',
            ])->all();
        }

        $warranties = Warranty::query()
            ->with(['customer:id,name', 'product:id,name'])
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('serial_number', 'like', $safeLike);
            })
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'code', 'serial_number', 'customer_id', 'product_id', 'status']);

        if ($warranties->isNotEmpty()) {
            $groups['Bảo Hành & Serial'] = $warranties->map(fn (Warranty $warranty): array => [
                'id' => 'warranty-'.$warranty->id,
                'title' => $warranty->code.' · SN: '.$warranty->serial_number,
                'subtitle' => implode(' · ', array_filter([$warranty->customer?->name, $warranty->product?->name])),
                'url' => route('warranties.show', $warranty),
                'badge' => 'Bảo hành',
            ])->all();
        }

        $campaigns = Campaign::query()
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('name', 'like', $safeLike);
            })
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'code', 'name', 'status']);

        if ($campaigns->isNotEmpty()) {
            $groups['Chiến Dịch Marketing'] = $campaigns->map(fn (Campaign $campaign): array => [
                'id' => 'campaign-'.$campaign->id,
                'title' => $campaign->code.' — '.$campaign->name,
                'subtitle' => 'Trạng thái: '.$campaign->status,
                'url' => route('campaigns.show', $campaign),
                'badge' => 'Chiến dịch',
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

        if ($user->hasPermission('admin.audit')) {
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
        }

        return $groups;
    }

    /**
     * @return list<array{id: string, title: string, subtitle: string, url: string, badge: string}>
     */
    private function searchModuleShortcuts(string $asciiKeyword, User $user): array
    {
        $catalog = [
            ['title' => 'Tổng Quan Kinh Doanh', 'keywords' => 'tong quan dashboard kpi', 'url' => route('dashboard'), 'badge' => 'Bàn làm việc', 'perm' => null],
            ['title' => 'Công Việc Hôm Nay', 'keywords' => 'cong viec task hoat dong activity', 'url' => route('tasks.index'), 'badge' => 'Bàn làm việc', 'perm' => ['activities.manage']],
            ['title' => 'Lịch Làm Việc', 'keywords' => 'lich lam viec calendar', 'url' => route('calendar.index'), 'badge' => 'Bàn làm việc', 'perm' => ['activities.manage']],
            ['title' => 'Quản Lý Ao Cơ Hội', 'keywords' => 'ao co hoi lead pool tiep nhan', 'url' => route('lead-pools.index'), 'badge' => 'Khách hàng', 'perm' => ['lead_pools.manage']],
            ['title' => 'Quản Lý Tiềm Năng', 'keywords' => 'tiem nang lead chuyen doi', 'url' => route('leads.index'), 'badge' => 'Khách hàng', 'perm' => ['leads.manage']],
            ['title' => 'Quản Lý Khách Hàng', 'keywords' => 'khach hang customer 360', 'url' => route('customers.index'), 'badge' => 'Khách hàng', 'perm' => ['customers.view', 'customers.manage']],
            ['title' => 'Quản Lý Liên Hệ', 'keywords' => 'lien he contact', 'url' => route('contacts.index'), 'badge' => 'Khách hàng', 'perm' => ['customers.view', 'customers.manage']],
            ['title' => 'Cơ Hội Bán Hàng & Kanban', 'keywords' => 'co hoi opportunity kanban pipeline', 'url' => route('opportunities.kanban'), 'badge' => 'Bán hàng', 'perm' => ['opportunities.manage']],
            ['title' => 'Quản Lý Báo Giá', 'keywords' => 'bao gia quotation', 'url' => route('quotations.index'), 'badge' => 'Bán hàng', 'perm' => ['quotations.manage', 'quotations.approve']],
            ['title' => 'Quản Lý Đơn Hàng', 'keywords' => 'don hang order', 'url' => route('orders.index'), 'badge' => 'Bán hàng', 'perm' => ['orders.view', 'orders.manage']],
            ['title' => 'Quản Lý Hợp Đồng', 'keywords' => 'hop dong contract phu luc', 'url' => route('contracts.index'), 'badge' => 'Bán hàng', 'perm' => ['orders.view', 'orders.manage']],
            ['title' => 'Ghi Nhận Doanh Số', 'keywords' => 'ghi nhan doanh so recognition ledger', 'url' => route('sales-recognitions.index'), 'badge' => 'Bán hàng', 'perm' => ['sales_recognition.request', 'sales_recognition.approve']],
            ['title' => 'Danh Mục Hàng Hóa', 'keywords' => 'hang hoa san pham product sku', 'url' => route('products.index'), 'badge' => 'Hàng hóa', 'perm' => ['products.view', 'products.manage']],
            ['title' => 'Chính Sách Giá', 'keywords' => 'chinh sach gia price policy', 'url' => route('price-policies.index'), 'badge' => 'Hàng hóa', 'perm' => ['products.view', 'products.manage']],
            ['title' => 'Chương Trình Khuyến Mại', 'keywords' => 'khuyen mai promotion', 'url' => route('promotions.index'), 'badge' => 'Hàng hóa', 'perm' => ['products.view', 'products.manage']],
            ['title' => 'Kho & Tồn Kho', 'keywords' => 'kho ton kho inventory warehouse', 'url' => route('inventory.index'), 'badge' => 'Kho', 'perm' => ['inventory.manage']],
            ['title' => 'Giao Hàng', 'keywords' => 'giao hang delivery xuat kho', 'url' => route('deliveries.index'), 'badge' => 'Kho', 'perm' => ['inventory.manage']],
            ['title' => 'Yêu Cầu Mua Hàng', 'keywords' => 'yeu cau mua hang purchase request', 'url' => route('purchase-requests.index'), 'badge' => 'Kho', 'perm' => ['inventory.manage']],
            ['title' => 'Quản Lý Hóa Đơn', 'keywords' => 'hoa don invoice vat', 'url' => route('invoices.index'), 'badge' => 'Tài chính', 'perm' => ['finance.view', 'finance.manage']],
            ['title' => 'Thanh Toán & Phân Bổ', 'keywords' => 'thanh toan phieu thu payment', 'url' => route('payments.index'), 'badge' => 'Tài chính', 'perm' => ['finance.view', 'finance.manage']],
            ['title' => 'Công Nợ & Tuổi Nợ', 'keywords' => 'cong no tuoi no receivable aging', 'url' => route('receivables.index'), 'badge' => 'Tài chính', 'perm' => ['finance.view', 'finance.manage']],
            ['title' => 'Trả Lại Hàng Bán', 'keywords' => 'tra hang sales return', 'url' => route('sales-returns.index'), 'badge' => 'Tài chính', 'perm' => ['finance.view', 'finance.manage', 'inventory.manage', 'orders.manage']],
            ['title' => 'Thẻ Chăm Sóc & Tư Vấn', 'keywords' => 'cham soc tu van care card', 'url' => route('care-cards.index'), 'badge' => 'CSKH', 'perm' => ['care.manage']],
            ['title' => 'Hỗ Trợ / Ticket SLA', 'keywords' => 'ho tro ticket sla khieu nai', 'url' => route('support-tickets.index'), 'badge' => 'CSKH', 'perm' => ['care.manage']],
            ['title' => 'Bảo Hành & Serial', 'keywords' => 'bao hanh serial warranty', 'url' => route('warranties.index'), 'badge' => 'CSKH', 'perm' => ['care.manage']],
            ['title' => 'Chiến Dịch Marketing', 'keywords' => 'chien dich marketing campaign roi', 'url' => route('campaigns.index'), 'badge' => 'Marketing', 'perm' => ['marketing.manage']],
            ['title' => 'Báo Cáo Kinh Doanh', 'keywords' => 'bao cao report doanh thu', 'url' => route('reports.index'), 'badge' => 'Báo cáo', 'perm' => ['reports.view']],
            ['title' => 'Mục Tiêu KPI', 'keywords' => 'muc tieu kpi target', 'url' => route('targets.index'), 'badge' => 'Báo cáo', 'perm' => ['targets.manage']],
            ['title' => 'Nhân Sự & Phòng Ban', 'keywords' => 'nhan su phong ban user team doi nhom', 'url' => route('admin.users.index'), 'badge' => 'Quản trị', 'perm' => ['admin.users']],
            ['title' => 'Vai Trò & Phân Quyền', 'keywords' => 'vai tro phan quyen role permission rbac dlp', 'url' => route('admin.roles.index'), 'badge' => 'Quản trị', 'perm' => ['admin.roles']],
            ['title' => 'Tự Động Hóa & Tùy Biến', 'keywords' => 'tu dong hoa workflow approval custom field', 'url' => route('automation.index'), 'badge' => 'Quản trị', 'perm' => ['admin.automation']],
            ['title' => 'Dữ Liệu & Tích Hợp', 'keywords' => 'du lieu tich hop csv import export webhook du an doi tac', 'url' => route('integrations.index'), 'badge' => 'Quản trị', 'perm' => ['admin.integrations', 'data.export', 'data.import']],
            ['title' => 'Cài Đặt Hệ Thống', 'keywords' => 'cai dat settings doanh nghiep ma chung tu', 'url' => route('settings.index'), 'badge' => 'Quản trị', 'perm' => ['admin.settings']],
            ['title' => 'Bảo Mật Tài Khoản & 2FA', 'keywords' => 'bao mat 2fa mat khau phien dang nhap security', 'url' => route('security.index'), 'badge' => 'Bảo mật', 'perm' => null],
            ['title' => 'Nhật Ký Hệ Thống', 'keywords' => 'nhat ky audit log lich su', 'url' => route('audit-logs.index'), 'badge' => 'Quản trị', 'perm' => ['admin.audit']],
            ['title' => 'Trung Tâm Thông Báo', 'keywords' => 'thong bao notifications', 'url' => route('notifications.index'), 'badge' => 'Hệ thống', 'perm' => null],
        ];

        $matches = [];
        foreach ($catalog as $index => $item) {
            if ($item['perm'] !== null && ! $user->hasAnyPermission($item['perm'])) {
                continue;
            }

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
