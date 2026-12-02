@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tổng Quan Kinh Doanh']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Tổng Quan Kinh Doanh</h1>
            <p class="text-[12.5px] text-[#64748B]">
                Số liệu tổng hợp thực tế từ hệ thống · Múi giờ {{ config('crm.business_timezone') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('settings.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] font-medium inline-flex items-center gap-1.5">
                <x-crm.icon name="settings" class="w-3.5 h-3.5 text-[#64748B]" />
                <span>Cài Đặt</span>
            </a>
            <a href="{{ route('audit-logs.index') }}" class="h-8 px-3 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
                <x-crm.icon name="history" class="w-3.5 h-3.5" />
                <span>Nhật Ký Hệ Thống</span>
            </a>
        </div>
    </div>

    {{-- Khối chỉ số kinh doanh chính --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <div class="bg-white border border-[#E2E8F0] rounded-md p-3">
            <div class="text-[12px] text-[#64748B]">Doanh Số Hôm Nay</div>
            <div class="text-[18px] font-semibold text-[#0F172A] tabular-nums mt-1">{{ $businessStats['today_sales'] }}</div>
            <div class="text-[11px] text-[#64748B] mt-1">Chưa có bút toán ghi doanh số (Phase 7)</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded-md p-3">
            <div class="text-[12px] text-[#64748B]">Thực Thu Trong Kỳ</div>
            <div class="text-[18px] font-semibold text-[#16A34A] tabular-nums mt-1">{{ $businessStats['collected_amount'] }}</div>
            <div class="text-[11px] text-[#64748B] mt-1">Nguồn từ phiếu thu xác minh (Phase 9)</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded-md p-3">
            <div class="text-[12px] text-[#64748B]">Công Nợ Còn Phải Thu</div>
            <div class="text-[18px] font-semibold text-[#D97706] tabular-nums mt-1">{{ $businessStats['receivable_balance'] }}</div>
            <div class="text-[11px] text-[#64748B] mt-1">Quá hạn: {{ $businessStats['overdue_receivable'] }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded-md p-3">
            <div class="text-[12px] text-[#64748B]">Giá Trị Pipeline Mở</div>
            <div class="text-[18px] font-semibold text-[#2563EB] tabular-nums mt-1">{{ $businessStats['pipeline_value'] }}</div>
            <div class="text-[11px] text-[#64748B] mt-1">{{ $businessStats['open_opportunities_count'] }} cơ hội đang mở (Phase 3)</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Tình trạng nền tảng Phase 1 --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Nền Tảng Hệ Thống (Phase 1)</h2>
            <dl class="divide-y divide-[#E2E8F0] text-[13px]">
                <div class="py-2 flex items-center justify-between">
                    <dt class="text-[#64748B]">Tài khoản hoạt động</dt>
                    <dd class="font-semibold tabular-nums">{{ $systemReadiness['users_count'] }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between">
                    <dt class="text-[#64748B]">Phòng ban</dt>
                    <dd class="font-semibold tabular-nums">{{ $systemReadiness['departments_count'] }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between">
                    <dt class="text-[#64748B]">Bộ sinh mã chứng từ</dt>
                    <dd class="font-semibold tabular-nums">{{ $systemReadiness['sequences_count'] }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between">
                    <dt class="text-[#64748B]">Thông báo chưa đọc</dt>
                    <dd class="font-semibold tabular-nums">{{ $systemReadiness['unread_notifications'] }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between">
                    <dt class="text-[#64748B]">Bản ghi Audit Log</dt>
                    <dd class="font-semibold tabular-nums">{{ number_format($systemReadiness['audit_logs_count'], 0, ',', '.') }}</dd>
                </div>
            </dl>
        </div>

        {{-- Nhật ký hoạt động gần đây --}}
        <div class="lg:col-span-2 bg-white border border-[#E2E8F0] rounded-md p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-[14px] font-semibold text-[#0F172A]">Hoạt Động Hệ Thống Gần Đây</h2>
                <a href="{{ route('audit-logs.index') }}" class="text-[12.5px] text-[#2563EB] hover:underline">Xem tất cả</a>
            </div>

            @if ($recentActivities->isEmpty())
                <div class="py-8 text-center text-[13px] text-[#64748B]">Chưa có sự kiện nào được ghi nhận.</div>
            @else
                <div class="divide-y divide-[#E2E8F0]">
                    @foreach ($recentActivities as $log)
                        <div class="py-2 flex items-center justify-between gap-3 text-[13px]">
                            <div class="min-w-0">
                                <div class="font-medium text-[#0F172A] truncate">{{ $log->action }}</div>
                                <div class="text-[11.5px] text-[#64748B] truncate">
                                    {{ $log->actor?->name ?? 'Hệ thống' }} · {{ $log->ip_address ?? '—' }} · {{ $log->source }}
                                </div>
                            </div>
                            <div class="text-[12px] text-[#64748B] tabular-nums shrink-0">
                                {{ AppFormatter::datetime($log->created_at) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.crm>
