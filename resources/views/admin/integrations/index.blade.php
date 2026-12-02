<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Quản Trị Hệ Thống'], ['label' => 'Dữ Liệu, Webhook & Mở Rộng']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Dữ Liệu (Import/Export An Toàn), Webhook HMAC &amp; Phân Hệ Mở Rộng</h1>
        <p class="text-[12.5px] text-[#64748B]">Xuất CSV UTF-8 BOM chống Formula Injection, nhập CSV kiểm tra trùng, Webhook ký HMAC-SHA256, Dự án bán hàng &amp; Đối tác/NCC</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
        {{-- Export & Import --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">1. Xuất &amp; Nhập Dữ Liệu CSV An Toàn</h2>
            <div class="flex flex-wrap gap-2 mb-4">
                <a href="{{ route('integrations.export.customers') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-white text-[12.5px] font-medium inline-flex items-center">Xuất CSV Khách Hàng</a>
                <a href="{{ route('integrations.export.orders') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-white text-[12.5px] font-medium inline-flex items-center">Xuất CSV Đơn Hàng</a>
                <a href="{{ route('health') }}" target="_blank" class="h-8 px-3 rounded border border-[#16A34A]/40 text-[#16A34A] text-[12.5px] inline-flex items-center">Health Check (/health)</a>
            </div>

            <form method="POST" action="{{ route('integrations.import.customers') }}" class="space-y-2 text-[12.5px]">
                @csrf
                <label class="block text-[#64748B]">Nhập nhanh Khách hàng từ CSV (<code>name,phone,email,tax_code</code>):</label>
                <textarea name="csv_text" rows="3" required placeholder="Công Ty TNHH ABC,0901234567,abc@company.vn,0312345678" class="w-full p-2 border border-[#E2E8F0] rounded font-mono text-[12px]"></textarea>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white font-medium">Chạy Import Khách Hàng</button>
            </form>
        </div>

        {{-- Webhooks HMAC --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">2. Webhook Outbound (Ký HMAC-SHA256)</h2>
            <form method="POST" action="{{ route('integrations.webhooks.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-3 text-[12.5px]">
                @csrf
                <input type="text" name="name" required placeholder="Tên đích (VD: Kế toán ERP)" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <select name="event" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="order.confirmed">order.confirmed</option>
                    <option value="invoice.issued">invoice.issued</option>
                    <option value="payment.verified">payment.verified</option>
                    <option value="*">Tất cả sự kiện (*)</option>
                </select>
                <input type="url" name="target_url" required placeholder="https://erp.example.com/webhooks/crm" class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <button type="submit" class="sm:col-span-2 h-8 rounded bg-[#2563EB] text-white font-medium">+ Đăng Ký Webhook</button>
            </form>
            <div class="divide-y divide-[#E2E8F0] text-[12.5px]">
                @forelse ($webhooks as $wh)
                    <div class="py-2">
                        <div class="font-medium">{{ $wh->name }} <span class="text-[#64748B] font-mono text-[11.5px]">({{ $wh->deliveries_count }} lần gửi)</span></div>
                        <div class="text-[11.5px] text-[#64748B] truncate">{{ $wh->target_url }}</div>
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có Webhook Endpoint nào.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Extended CRM: Dự án bán hàng & Đối tác/NCC --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">3. Dự Án Bán Hàng ({{ $projects->count() }})</h2>
            <form method="POST" action="{{ route('integrations.projects.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-3 text-[12.5px]">
                @csrf
                <input type="text" name="name" required placeholder="Tên dự án bán hàng..." class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded">
                <input type="number" step="0.01" min="0" name="estimated_budget" placeholder="Ngân sách (₫)" class="h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
                <select name="customer_id" required class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Khách hàng --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Tạo Dự Án</button>
            </form>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($projects as $pr)
                    <div class="py-2 flex justify-between">
                        <span><strong>{{ $pr->code }}</strong> — {{ $pr->name }} ({{ $pr->customer?->name }})</span>
                        <span class="tabular-nums">{{ \App\Support\AppFormatter::money($pr->estimated_budget) }}</span>
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có dự án bán hàng nào.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">4. Nhà Cung Cấp, Đại Lý &amp; Đối Tác ({{ $partners->count() }})</h2>
            <form method="POST" action="{{ route('integrations.partners.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-3 text-[12.5px]">
                @csrf
                <select name="partner_type" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="supplier">Nhà cung cấp</option>
                    <option value="distributor">Nhà phân phối</option>
                    <option value="partner">Đối tác</option>
                    <option value="competitor">Đối thủ cạnh tranh</option>
                </select>
                <input type="text" name="name" required placeholder="Tên đơn vị..." class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded">
                <input type="text" name="phone" placeholder="Điện thoại" class="h-8 px-2 border border-[#E2E8F0] rounded">
                <input type="email" name="email" placeholder="Email" class="h-8 px-2 border border-[#E2E8F0] rounded">
                <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Thêm Đối Tác</button>
            </form>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($partners as $pt)
                    <div class="py-2 flex justify-between">
                        <span><strong>{{ $pt->code }}</strong> — {{ $pt->name }}</span>
                        <span class="text-[11.5px] uppercase text-[#64748B]">{{ $pt->partner_type }}</span>
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có đối tác / nhà cung cấp nào.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.crm>
