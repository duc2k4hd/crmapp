@props([
    'pageTitle' => null,
    'breadcrumb' => [],
])

@php
    $user = auth()->user();
    $userSetting = $user?->setting;
    $compactMode = (bool) ($userSetting?->compact_mode ?? false);
    $sidebarCollapsedDefault = (bool) ($userSetting?->sidebar_collapsed ?? false);
    $unreadNotifications = $user ? $user->unreadNotifications()->count() : 0;

    $branding = app(\App\Domains\System\Services\AppSettingsService::class)->getGroup('branding');
    $appName = ($branding['app_name'] ?? '') !== '' ? $branding['app_name'] : config('crm.name');
    $siteTitle = ($branding['site_title'] ?? '') !== '' ? $branding['site_title'] : config('crm.website_title');
    $faviconPath = ($branding['favicon_path'] ?? '') !== '' ? $branding['favicon_path'] : 'assets/branding/favicon.png';
    $logoPath = (string) ($branding['logo_path'] ?? '');
    $primaryColor = ($branding['primary_color'] ?? '') !== '' ? $branding['primary_color'] : '#2563EB';
    $systemAnnouncement = trim((string) ($branding['system_announcement'] ?? ''));

    $rawNavGroups = [
        [
            'label' => 'Bàn Làm Việc',
            'items' => [
                ['label' => 'Tổng Quan', 'route' => 'dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('dashboard')],
                ['label' => 'Công Việc Hôm Nay', 'route' => 'tasks.index', 'icon' => 'check', 'active' => request()->routeIs('tasks.*', 'activities.*'), 'perm' => ['activities.manage']],
                ['label' => 'Lịch Làm Việc', 'route' => 'calendar.index', 'icon' => 'history', 'active' => request()->routeIs('calendar.*'), 'perm' => ['activities.manage']],
                ['label' => 'Thông Báo', 'route' => 'notifications.index', 'icon' => 'bell', 'active' => request()->routeIs('notifications.*'), 'badge' => $unreadNotifications > 0 ? $unreadNotifications : null],
            ],
        ],
        [
            'label' => 'Khách Hàng & Bán Hàng',
            'items' => [
                ['label' => 'Ao Cơ Hội', 'route' => 'lead-pools.index', 'icon' => 'users', 'active' => request()->routeIs('lead-pools.*'), 'perm' => ['lead_pools.manage']],
                ['label' => 'Tiềm Năng', 'route' => 'leads.index', 'icon' => 'users', 'active' => request()->routeIs('leads.*'), 'perm' => ['leads.manage']],
                ['label' => 'Khách Hàng', 'route' => 'customers.index', 'icon' => 'users', 'active' => request()->routeIs('customers.*'), 'perm' => ['customers.view', 'customers.manage']],
                ['label' => 'Liên Hệ', 'route' => 'contacts.index', 'icon' => 'users', 'active' => request()->routeIs('contacts.*'), 'perm' => ['customers.view', 'customers.manage']],
                ['label' => 'Cơ Hội', 'route' => 'opportunities.index', 'icon' => 'briefcase', 'active' => request()->routeIs('opportunities.*'), 'perm' => ['opportunities.manage']],
                ['label' => 'Báo Giá', 'route' => 'quotations.index', 'icon' => 'file-text', 'active' => request()->routeIs('quotations.*'), 'perm' => ['quotations.manage', 'quotations.approve']],
                ['label' => 'Đơn Hàng', 'route' => 'orders.index', 'icon' => 'shopping-cart', 'active' => request()->routeIs('orders.*'), 'perm' => ['orders.view', 'orders.manage']],
                ['label' => 'Hợp Đồng', 'route' => 'contracts.index', 'icon' => 'file-text', 'active' => request()->routeIs('contracts.*'), 'perm' => ['orders.view', 'orders.manage']],
                ['label' => 'Ghi Nhận Doanh Số', 'route' => 'sales-recognitions.index', 'icon' => 'check', 'active' => request()->routeIs('sales-recognitions.*'), 'perm' => ['sales_recognition.request', 'sales_recognition.approve']],
            ],
        ],
        [
            'label' => 'Hàng Hóa & Kho',
            'items' => [
                ['label' => 'Hàng Hóa', 'route' => 'products.index', 'icon' => 'package', 'active' => request()->routeIs('products.*'), 'perm' => ['products.view', 'products.manage']],
                ['label' => 'Chính Sách Giá', 'route' => 'price-policies.index', 'icon' => 'file-text', 'active' => request()->routeIs('price-policies.*'), 'perm' => ['products.view', 'products.manage']],
                ['label' => 'Khuyến Mại', 'route' => 'promotions.index', 'icon' => 'file-text', 'active' => request()->routeIs('promotions.*'), 'perm' => ['products.view', 'products.manage']],
                ['label' => 'Kho & Tồn Kho', 'route' => 'inventory.index', 'icon' => 'package', 'active' => request()->routeIs('inventory.*'), 'perm' => ['inventory.manage']],
                ['label' => 'Giao Hàng', 'route' => 'deliveries.index', 'icon' => 'shopping-cart', 'active' => request()->routeIs('deliveries.*'), 'perm' => ['inventory.manage']],
                ['label' => 'Yêu Cầu Mua Hàng', 'route' => 'purchase-requests.index', 'icon' => 'file-text', 'active' => request()->routeIs('purchase-requests.*'), 'perm' => ['inventory.manage']],
            ],
        ],
        [
            'label' => 'Tài Chính & Công Nợ',
            'items' => [
                ['label' => 'Hóa Đơn', 'route' => 'invoices.index', 'icon' => 'file-text', 'active' => request()->routeIs('invoices.*'), 'perm' => ['finance.view', 'finance.manage']],
                ['label' => 'Thanh Toán', 'route' => 'payments.index', 'icon' => 'check', 'active' => request()->routeIs('payments.*'), 'perm' => ['finance.view', 'finance.manage']],
                ['label' => 'Công Nợ & Tuổi Nợ', 'route' => 'receivables.index', 'icon' => 'history', 'active' => request()->routeIs('receivables.*'), 'perm' => ['finance.view', 'finance.manage']],
                ['label' => 'Trả Lại Hàng Bán', 'route' => 'sales-returns.index', 'icon' => 'history', 'active' => request()->routeIs('sales-returns.*'), 'perm' => ['finance.view', 'finance.manage', 'inventory.manage', 'orders.manage']],
            ],
        ],
        [
            'label' => 'Chăm Sóc Khách Hàng',
            'items' => [
                ['label' => 'Thẻ Chăm Sóc & Tư Vấn', 'route' => 'care-cards.index', 'icon' => 'users', 'active' => request()->routeIs('care-cards.*'), 'perm' => ['care.manage']],
                ['label' => 'Hỗ Trợ / Ticket', 'route' => 'support-tickets.index', 'icon' => 'bell', 'active' => request()->routeIs('support-tickets.*'), 'perm' => ['care.manage']],
                ['label' => 'Bảo Hành & Serial', 'route' => 'warranties.index', 'icon' => 'shield-check', 'active' => request()->routeIs('warranties.*'), 'perm' => ['care.manage']],
                ['label' => 'Chiến Dịch Marketing', 'route' => 'campaigns.index', 'icon' => 'briefcase', 'active' => request()->routeIs('campaigns.*'), 'perm' => ['marketing.manage']],
            ],
        ],
        [
            'label' => 'Báo Cáo & KPI',
            'items' => [
                ['label' => 'Báo Cáo Kinh Doanh', 'route' => 'reports.index', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('reports.*'), 'perm' => ['reports.view']],
                ['label' => 'Mục Tiêu KPI', 'route' => 'targets.index', 'icon' => 'check', 'active' => request()->routeIs('targets.*'), 'perm' => ['targets.manage']],
            ],
        ],
        [
            'label' => 'Quản Trị Hệ Thống',
            'items' => [
                ['label' => 'Nhân Sự & Phòng Ban', 'route' => 'admin.users.index', 'icon' => 'users', 'active' => request()->routeIs('admin.users.*'), 'perm' => ['admin.users']],
                ['label' => 'Vai Trò & Phân Quyền', 'route' => 'admin.roles.index', 'icon' => 'shield-check', 'active' => request()->routeIs('admin.roles.*'), 'perm' => ['admin.roles']],
                ['label' => 'Quy Trình Bán Hàng', 'route' => 'pipelines.index', 'icon' => 'briefcase', 'active' => request()->routeIs('pipelines.*'), 'perm' => ['admin.pipelines']],
                ['label' => 'Tự Động Hóa & Tùy Biến', 'route' => 'automation.index', 'icon' => 'settings', 'active' => request()->routeIs('automation.*'), 'perm' => ['admin.automation']],
                ['label' => 'Dữ Liệu & Tích Hợp', 'route' => 'integrations.index', 'icon' => 'package', 'active' => request()->routeIs('integrations.*'), 'perm' => ['admin.integrations', 'data.export', 'data.import']],
                ['label' => 'Nhật Ký Hệ Thống', 'route' => 'audit-logs.index', 'icon' => 'history', 'active' => request()->routeIs('audit-logs.*'), 'perm' => ['admin.audit']],
                ['label' => 'Bảo Mật & 2FA', 'route' => 'security.index', 'icon' => 'shield-check', 'active' => request()->routeIs('security.*')],
                ['label' => 'Cài Đặt Hệ Thống', 'route' => 'settings.index', 'icon' => 'settings', 'active' => request()->routeIs('settings.*'), 'perm' => ['admin.settings']],
            ],
        ],
    ];

    $navGroups = [];
    foreach ($rawNavGroups as $group) {
        $visibleItems = array_values(array_filter($group['items'], function (array $item) use ($user): bool {
            if (empty($item['perm'])) {
                return true;
            }

            return $user !== null && $user->hasAnyPermission($item['perm']);
        }));

        if ($visibleItems !== []) {
            $navGroups[] = [
                'label' => $group['label'],
                'items' => $visibleItems,
            ];
        }
    }
@endphp

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="{{ asset($faviconPath) }}">
    <link rel="apple-touch-icon" href="{{ asset($faviconPath) }}">
    <meta name="theme-color" content="{{ $primaryColor }}">
    <title>{{ $pageTitle ?? $siteTitle }}</title>
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'], 'assets/build')
</head>
<body
    class="bg-[#F8FAFC] text-[#0F172A] overflow-x-hidden {{ $compactMode ? 'text-[12.5px]' : '' }}"
    x-data="{
        sidebarCollapsed: {{ $sidebarCollapsedDefault ? 'true' : 'false' }},
        searchOpen: false,
        searchQuery: '',
        searchGroups: {},
        searchLoading: false,
        mobileMoreOpen: false,
        quickCreateOpen: false,
        async runSearch() {
            if (this.searchQuery.trim().length < 2) {
                this.searchGroups = {};
                return;
            }
            this.searchLoading = true;
            try {
                const res = await fetch('{{ route('api.v1.search') }}?q=' + encodeURIComponent(this.searchQuery), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.searchGroups = data.groups || {};
            } catch (e) {
                this.searchGroups = {};
            } finally {
                this.searchLoading = false;
            }
        }
    }"
    x-on:crm-open-global-search.window="searchOpen = true; $nextTick(() => $refs.globalSearchInput?.focus())"
    x-on:keydown.escape.window="searchOpen = false; mobileMoreOpen = false; quickCreateOpen = false"
>
<div class="min-h-screen md:h-screen md:overflow-hidden flex">
    {{-- Desktop Sidebar --}}
    <aside
        class="hidden md:flex flex-col shrink-0 h-full overflow-hidden bg-white border-r border-[#E2E8F0] transition-[width] duration-150 select-none"
        :class="sidebarCollapsed ? 'w-[58px]' : 'w-[224px]'"
    >
        <div
            class="h-[52px] shrink-0 border-b border-[#E2E8F0] flex items-center"
            :class="sidebarCollapsed ? 'justify-center px-0' : 'justify-between px-3 gap-2'"
        >
            <a x-show="!sidebarCollapsed" href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                @if ($logoPath !== '' && file_exists(public_path($logoPath)))
                    <img src="{{ asset($logoPath) }}" alt="{{ $appName }}" class="w-7 h-7 rounded object-contain shrink-0">
                @else
                    <div class="w-7 h-7 rounded text-white flex items-center justify-center font-semibold text-xs shrink-0" style="background-color: {{ $primaryColor }}">
                        {{ mb_strtoupper(mb_substr($appName, 0, 2)) }}
                    </div>
                @endif
                <span class="font-semibold text-[14px] text-[#0F172A] truncate">
                    {{ $appName }}
                </span>
            </a>
            <button
                type="button"
                @click="sidebarCollapsed = !sidebarCollapsed"
                class="w-7 h-7 rounded flex items-center justify-center text-[#64748B] hover:text-[#2563EB] hover:bg-[#2563EB]/10 transition-colors shrink-0"
                :class="sidebarCollapsed ? 'bg-[#F8FAFC] border border-[#E2E8F0]' : ''"
                :title="sidebarCollapsed ? 'Mở rộng thanh điều hướng' : 'Thu gọn thanh điều hướng'"
            >
                <x-crm.icon name="chevron-left" class="w-4 h-4 transition-transform" x-bind:class="sidebarCollapsed ? 'rotate-180' : ''" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto crm-no-scrollbar py-2 px-2 space-y-3">
            @foreach ($navGroups as $group)
                <div>
                    <div
                        x-show="!sidebarCollapsed"
                        class="px-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]"
                    >
                        {{ $group['label'] }}
                    </div>
                    <div class="space-y-0.5">
                        @foreach ($group['items'] as $item)
                            @if (isset($item['route']))
                                <a
                                    href="{{ route($item['route']) }}"
                                    class="flex items-center gap-2 py-1.5 rounded text-[13px] font-medium transition-colors {{ ($item['active'] ?? false) ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#F8FAFC]' }}"
                                    :class="sidebarCollapsed ? 'justify-center px-0' : 'justify-between px-2.5'"
                                    title="{{ $item['label'] }}"
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <x-crm.icon :name="$item['icon']" class="w-4 h-4 shrink-0 {{ ($item['active'] ?? false) ? 'text-[#2563EB]' : 'text-[#64748B]' }}" />
                                        <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if (!empty($item['badge']))
                                        <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 text-[11px] rounded bg-[#DC2626] text-white tabular-nums">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            @else
                                <div
                                    class="flex items-center gap-2 py-1.5 rounded text-[13px] text-[#64748B]/80 cursor-default"
                                    :class="sidebarCollapsed ? 'justify-center px-0' : 'justify-between px-2.5'"
                                    title="{{ $item['label'] }} (Kế hoạch {{ $item['phase'] }})"
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <x-crm.icon :name="$item['icon']" class="w-4 h-4 shrink-0 text-[#64748B]/60" />
                                        <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    <span x-show="!sidebarCollapsed" class="text-[10.5px] px-1 py-0.5 rounded bg-[#F8FAFC] border border-[#E2E8F0] text-[#64748B]">
                                        {{ $item['phase'] }}
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
    </aside>

    {{-- Main Area --}}
    <div class="flex-1 min-w-0 md:h-full flex flex-col md:overflow-hidden pb-16 md:pb-0">
        {{-- Topbar --}}
        <header class="h-[52px] shrink-0 bg-white border-b border-[#E2E8F0] px-4 flex items-center justify-between gap-3 sticky top-0 z-30">
            <div class="flex items-center gap-2 min-w-0 text-[13px]">
                <a href="{{ route('dashboard') }}" class="md:hidden w-7 h-7 rounded bg-[#2563EB] text-white flex items-center justify-center font-semibold text-xs shrink-0">
                    CR
                </a>
                <nav class="flex items-center gap-1.5 text-[#64748B] truncate" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="hover:text-[#0F172A]">CRM App</a>
                    @foreach ($breadcrumb as $crumb)
                        <span>/</span>
                        @if (!empty($crumb['url']))
                            <a href="{{ $crumb['url'] }}" class="hover:text-[#0F172A] truncate">{{ $crumb['label'] }}</a>
                        @else
                            <span class="text-[#0F172A] font-medium truncate">{{ $crumb['label'] }}</span>
                        @endif
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="searchOpen = true; $nextTick(() => $refs.globalSearchInput?.focus())"
                    class="flex items-center gap-2 h-8 px-2.5 rounded border border-[#E2E8F0] bg-[#F8FAFC] text-[#64748B] hover:text-[#0F172A] text-[12.5px] w-40 sm:w-64 justify-between"
                >
                    <span class="flex items-center gap-1.5 truncate">
                        <x-crm.icon name="search" class="w-3.5 h-3.5 shrink-0" />
                        <span class="truncate">Tìm kiếm toàn hệ thống...</span>
                    </span>
                    <kbd class="hidden sm:inline-block text-[11px] px-1 py-0.5 bg-white border border-[#E2E8F0] rounded text-[#64748B]">Ctrl+K</kbd>
                </button>

                <a
                    href="{{ route('notifications.index') }}"
                    class="relative h-8 w-8 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] flex items-center justify-center text-[#0F172A]"
                    title="Thông báo"
                >
                    <x-crm.icon name="bell" class="w-4 h-4" />
                    @if ($unreadNotifications > 0)
                        <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#DC2626] text-white text-[10px] flex items-center justify-center tabular-nums">
                            {{ $unreadNotifications }}
                        </span>
                    @endif
                </a>

                <div class="relative" x-data="{ open: false }">
                    <button
                        type="button"
                        @click="open = !open"
                        class="h-8 px-2 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] flex items-center gap-2 text-[13px]"
                    >
                        <span class="w-5 h-5 rounded bg-[#2563EB] text-white text-[11px] font-semibold flex items-center justify-center">
                            {{ mb_strtoupper(mb_substr($user?->name ?? 'A', 0, 1)) }}
                        </span>
                        <span class="hidden sm:inline max-w-[120px] truncate font-medium">{{ $user?->name }}</span>
                        <x-crm.icon name="chevron-down" class="w-3.5 h-3.5 text-[#64748B]" />
                    </button>

                    <div
                        x-show="open"
                        @click.outside="open = false"
                        x-cloak
                        class="absolute right-0 mt-1 w-52 bg-white border border-[#E2E8F0] rounded-md shadow-sm py-1 z-50 text-[13px]"
                    >
                        <div class="px-3 py-2 border-b border-[#E2E8F0]">
                            <div class="font-medium text-[#0F172A] truncate">{{ $user?->name }}</div>
                            <div class="text-[11.5px] text-[#64748B] truncate">{{ $user?->email }} · {{ $user?->role }}</div>
                        </div>
                        <a href="{{ route('security.index') }}" class="flex items-center gap-2 px-3 py-1.5 hover:bg-[#F8FAFC]">
                            <x-crm.icon name="shield-check" class="w-4 h-4 text-[#64748B]" />
                            <span>Bảo mật &amp; 2FA</span>
                        </a>
                        <a href="{{ route('settings.index') }}" class="flex items-center gap-2 px-3 py-1.5 hover:bg-[#F8FAFC]">
                            <x-crm.icon name="settings" class="w-4 h-4 text-[#64748B]" />
                            <span>Cài đặt hệ thống</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-[#E2E8F0] mt-1 pt-1">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 text-left text-[#DC2626] hover:bg-[#F8FAFC]">
                                <x-crm.icon name="log-out" class="w-4 h-4" />
                                <span>Đăng xuất</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1 md:overflow-y-auto crm-no-scrollbar p-3 sm:p-4 max-w-full">
            @if ($systemAnnouncement !== '')
                <div class="mb-3 px-3 py-2 text-[12.5px] rounded border border-[#2563EB]/30 bg-[#2563EB]/10 text-[#1E40AF] font-medium">
                    📢 {{ $systemAnnouncement }}
                </div>
            @endif

            @if (session('status'))
                <div class="mb-3 px-3 py-2 text-[13px] rounded border border-[#16A34A]/30 bg-[#16A34A]/10 text-[#16A34A]">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-3 px-3 py-2 text-[13px] rounded border border-[#DC2626]/30 bg-[#DC2626]/10 text-[#DC2626]">
                    {{ $errors->first() }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

{{-- Mobile Bottom Navigation --}}
<nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-[#E2E8F0] z-40 grid grid-cols-5 h-14 pb-[env(safe-area-inset-bottom)]">
    <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] {{ request()->routeIs('dashboard') ? 'text-[#2563EB] font-semibold' : 'text-[#64748B]' }}">
        <x-crm.icon name="layout-dashboard" class="w-4 h-4" />
        <span>Tổng Quan</span>
    </a>
    <a href="{{ route('customers.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] {{ request()->routeIs('customers.*') ? 'text-[#2563EB] font-semibold' : 'text-[#64748B]' }}">
        <x-crm.icon name="users" class="w-4 h-4" />
        <span>Khách Hàng</span>
    </a>
    <button type="button" @click="quickCreateOpen = true" class="flex flex-col items-center justify-center gap-0.5 text-[11px] text-[#2563EB] font-medium">
        <span class="w-8 h-8 rounded-full bg-[#2563EB] text-white flex items-center justify-center">
            <x-crm.icon name="plus" class="w-4 h-4" />
        </span>
    </button>
    <a href="{{ route('tasks.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] {{ request()->routeIs('tasks.*', 'activities.*') ? 'text-[#2563EB] font-semibold' : 'text-[#64748B]' }}">
        <x-crm.icon name="check" class="w-4 h-4" />
        <span>Công Việc</span>
    </a>
    <button type="button" @click="mobileMoreOpen = true" class="flex flex-col items-center justify-center gap-0.5 text-[11px] text-[#64748B]">
        <x-crm.icon name="menu" class="w-4 h-4" />
        <span>Thêm Nữa</span>
    </button>
</nav>

{{-- Mobile Quick Create / More Bottom Sheet --}}
<div x-show="quickCreateOpen || mobileMoreOpen" x-cloak class="md:hidden fixed inset-0 z-50 bg-[#0F172A]/40 flex items-end">
    <div @click.outside="quickCreateOpen = false; mobileMoreOpen = false" class="w-full max-h-[80vh] overflow-y-auto bg-white rounded-t-lg border-t border-[#E2E8F0] p-4 space-y-3">
        <div class="flex items-center justify-between sticky top-0 bg-white pb-1">
            <span class="font-semibold text-[14px]" x-text="quickCreateOpen ? 'Thao Tác Nhanh' : 'Danh Mục Hệ Thống'"></span>
            <button type="button" @click="quickCreateOpen = false; mobileMoreOpen = false" class="p-2 text-[#64748B]">
                <x-crm.icon name="x" class="w-4 h-4" />
            </button>
        </div>

        <div x-show="quickCreateOpen" class="grid grid-cols-2 gap-2 text-[13px]">
            <a href="{{ route('leads.create') }}" class="p-2.5 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] flex items-center gap-2">
                <x-crm.icon name="plus" class="w-4 h-4 text-[#2563EB]" />
                <span>+ Tiềm Năng</span>
            </a>
            <a href="{{ route('customers.create') }}" class="p-2.5 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] flex items-center gap-2">
                <x-crm.icon name="plus" class="w-4 h-4 text-[#2563EB]" />
                <span>+ Khách Hàng</span>
            </a>
            <a href="{{ route('opportunities.create') }}" class="p-2.5 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] flex items-center gap-2">
                <x-crm.icon name="plus" class="w-4 h-4 text-[#2563EB]" />
                <span>+ Cơ Hội</span>
            </a>
            <a href="{{ route('quotations.create') }}" class="p-2.5 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] flex items-center gap-2">
                <x-crm.icon name="plus" class="w-4 h-4 text-[#2563EB]" />
                <span>+ Báo Giá</span>
            </a>
            <a href="{{ route('orders.create') }}" class="p-2.5 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] flex items-center gap-2">
                <x-crm.icon name="plus" class="w-4 h-4 text-[#2563EB]" />
                <span>+ Đơn Hàng</span>
            </a>
            <a href="{{ route('support-tickets.index') }}" class="p-2.5 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] flex items-center gap-2">
                <x-crm.icon name="bell" class="w-4 h-4 text-[#2563EB]" />
                <span>+ Ticket Hỗ Trợ</span>
            </a>
        </div>

        <div x-show="mobileMoreOpen" class="space-y-3 text-[13px]">
            @foreach ($navGroups as $group)
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">{{ $group['label'] }}</div>
                    <div class="grid grid-cols-2 gap-1.5">
                        @foreach ($group['items'] as $item)
                            @if (isset($item['route']))
                                <a href="{{ route($item['route']) }}" class="p-2 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] flex items-center gap-2 truncate {{ ($item['active'] ?? false) ? 'border-[#2563EB] bg-[#2563EB]/5 text-[#2563EB] font-medium' : 'text-[#0F172A]' }}">
                                    <x-crm.icon :name="$item['icon']" class="w-3.5 h-3.5 shrink-0" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Global Search Command Palette (Ctrl+K) --}}
<div x-show="searchOpen" x-cloak class="fixed inset-0 z-50 bg-[#0F172A]/40 flex items-start justify-center pt-16 px-3">
    <div @click.outside="searchOpen = false" class="w-full max-w-[580px] bg-white border border-[#E2E8F0] rounded-md shadow-lg overflow-hidden">
        <div class="flex items-center gap-2 px-3 py-2.5 border-b border-[#E2E8F0]">
            <x-crm.icon name="search" class="w-4 h-4 text-[#64748B] shrink-0" />
            <input
                x-ref="globalSearchInput"
                type="text"
                x-model="searchQuery"
                x-on:input.debounce.250ms="runSearch()"
                placeholder="Tìm phân hệ, nhân sự, phòng ban, nhật ký (gõ ít nhất 2 ký tự)..."
                class="w-full text-[13.5px] bg-transparent outline-none text-[#0F172A]"
            >
            <button type="button" @click="searchOpen = false" class="text-[11px] px-1.5 py-0.5 border border-[#E2E8F0] rounded text-[#64748B]">
                ESC
            </button>
        </div>

        <div class="max-h-[360px] overflow-y-auto crm-scrollbar p-2">
            <template x-if="searchLoading">
                <div class="py-6 text-center text-[13px] text-[#64748B]">Đang tìm kiếm...</div>
            </template>

            <template x-if="!searchLoading && searchQuery.trim().length < 2">
                <div class="py-6 text-center text-[12.5px] text-[#64748B]">
                    Nhập tối thiểu 2 ký tự để tìm kiếm trên toàn hệ thống.
                </div>
            </template>

            <template x-if="!searchLoading && searchQuery.trim().length >= 2 && Object.keys(searchGroups).length === 0">
                <div class="py-6 text-center text-[13px] text-[#64748B]">Không tìm thấy kết quả phù hợp.</div>
            </template>

            <template x-for="(items, groupName) in searchGroups" :key="groupName">
                <div class="mb-2">
                    <div class="px-2 py-1 text-[11px] font-semibold uppercase text-[#64748B]" x-text="groupName"></div>
                    <template x-for="item in items" :key="item.id">
                        <a :href="item.url" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded hover:bg-[#F8FAFC]">
                            <div class="min-w-0">
                                <div class="text-[13px] font-medium text-[#0F172A] truncate" x-text="item.title"></div>
                                <div class="text-[11.5px] text-[#64748B] truncate" x-text="item.subtitle"></div>
                            </div>
                            <span class="text-[11px] px-1.5 py-0.5 rounded bg-[#F8FAFC] border border-[#E2E8F0] text-[#64748B] shrink-0" x-text="item.badge"></span>
                        </a>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>

@livewireScripts
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
</body>
</html>
