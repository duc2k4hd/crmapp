@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Quản Trị Hệ Thống'], ['label' => 'Tự Động Hóa & Tùy Biến']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Tự Động Hóa (Workflow), Phê Duyệt Đa Cấp &amp; Trường Tùy Chỉnh</h1>
        <p class="text-[12.5px] text-[#64748B]">Workflow Engine an toàn (không dùng eval, chống vòng lặp), quy trình duyệt nhiều cấp và mở rộng trường động</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
        {{-- Workflow Rules --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">1. Quy Tắc Tự Động Hóa ({{ $workflowRules->count() }})</h2>
            <form method="POST" action="{{ route('automation.workflows.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-3 text-[12.5px]">
                @csrf
                <input type="text" name="name" required placeholder="Tên quy tắc (VD: Tạo thẻ chăm sóc sau giao)" class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <select name="module" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="order">Đơn hàng</option>
                    <option value="quotation">Báo giá</option>
                    <option value="opportunity">Cơ hội</option>
                    <option value="lead">Tiềm năng</option>
                    <option value="customer">Khách hàng</option>
                    <option value="ticket">Ticket hỗ trợ</option>
                </select>
                <select name="trigger_event" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="created">Khi tạo mới</option>
                    <option value="status_changed">Khi đổi trạng thái</option>
                    <option value="amount_exceeded">Khi vượt giá trị</option>
                </select>
                <select name="action_type" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="create_care_card">Hành động: Tạo Thẻ Chăm Sóc</option>
                    <option value="create_activity">Hành động: Tạo Nhiệm Vụ</option>
                </select>
                <input type="text" name="action_title" required placeholder="Tiêu đề việc / mục tiêu..." class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <button type="submit" class="sm:col-span-2 h-8 rounded bg-[#2563EB] text-white font-medium">+ Thêm Workflow Rule</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[12.5px]">
                @forelse ($workflowRules as $wf)
                    <div class="py-2 flex justify-between">
                        <div>
                            <span class="font-mono text-[#64748B]">{{ $wf->code }}</span>
                            <span class="font-medium ml-1">{{ $wf->name }}</span>
                            <div class="text-[11.5px] text-[#64748B]">{{ $wf->module }} · {{ $wf->trigger_event }}</div>
                        </div>
                        <span class="px-1.5 py-0.5 h-fit rounded bg-[#16A34A]/10 text-[#16A34A] text-[11px]">Active</span>
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có Workflow Rule nào.</div>
                @endforelse
            </div>
        </div>

        {{-- Approval Workflows --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">2. Quy Trình Phê Duyệt Đa Cấp ({{ $approvalWorkflows->count() }})</h2>
            <form method="POST" action="{{ route('automation.approvals.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-3 text-[12.5px]">
                @csrf
                <input type="text" name="name" required placeholder="Tên quy trình duyệt (VD: Duyệt Báo giá > 50tr)" class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <select name="module" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="quotation">Báo giá</option>
                    <option value="order">Đơn hàng</option>
                    <option value="sales_return">Trả lại hàng bán</option>
                    <option value="contract">Hợp đồng</option>
                </select>
                <input type="number" step="0.01" min="0" name="condition_min_amount" placeholder="Ngưỡng giá trị (₫)" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white tabular-nums">
                <select name="step1_approver_id" required class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">Cấp 1: {{ $u->name }}</option>
                    @endforeach
                </select>
                <select name="step2_approver_id" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Không cần cấp 2 --</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">Cấp 2: {{ $u->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="sm:col-span-2 h-8 rounded bg-[#2563EB] text-white font-medium">+ Thêm Quy Trình Duyệt</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[12.5px]">
                @forelse ($approvalWorkflows as $ap)
                    <div class="py-2 flex justify-between">
                        <div>
                            <span class="font-mono text-[#64748B]">{{ $ap->code }}</span>
                            <span class="font-medium ml-1">{{ $ap->name }}</span>
                            <div class="text-[11.5px] text-[#64748B]">{{ $ap->module }} · {{ count($ap->steps_json ?? []) }} cấp duyệt · Ngưỡng >= {{ AppFormatter::money($ap->condition_min_amount) }}</div>
                        </div>
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có quy trình duyệt đa cấp nào.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Custom Fields --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">3. Trường Tùy Chỉnh Động (Custom Fields — {{ $customFields->count() }})</h2>
        <form method="POST" action="{{ route('automation.custom-fields.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-3 text-[12.5px]">
            @csrf
            <select name="module" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="customer">Khách hàng</option>
                <option value="lead">Tiềm năng</option>
                <option value="opportunity">Cơ hội</option>
                <option value="quotation">Báo giá</option>
                <option value="order">Đơn hàng</option>
                <option value="product">Hàng hóa</option>
            </select>
            <input type="text" name="field_key" required placeholder="Mã trường (vd: industry_tier)" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white font-mono">
            <input type="text" name="label" required placeholder="Tên hiển thị..." class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
            <select name="field_type" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="text">Văn bản (Text)</option>
                <option value="number">Số (Number)</option>
                <option value="date">Ngày (Date)</option>
                <option value="boolean">Có/Không</option>
            </select>
            <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Thêm Trường</button>
        </form>

        <div class="divide-y divide-[#E2E8F0] text-[13px]">
            @forelse ($customFields as $cf)
                <div class="py-2 flex justify-between">
                    <div>
                        <span class="px-1.5 py-0.5 text-[11px] rounded bg-[#F8FAFC] border border-[#E2E8F0] uppercase">{{ $cf->module }}</span>
                        <span class="font-medium ml-1">{{ $cf->label }}</span>
                        <span class="font-mono text-[12px] text-[#64748B] ml-1">({{ $cf->field_key }})</span>
                    </div>
                    <span class="text-[12px] text-[#64748B]">{{ $cf->field_type }}</span>
                </div>
            @empty
                <div class="py-4 text-center text-[#64748B]">Chưa có trường tùy chỉnh nào.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
