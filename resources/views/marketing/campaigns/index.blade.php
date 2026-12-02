@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Marketing'], ['label' => 'Chiến Dịch']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Chiến Dịch Marketing &amp; Attribution</h1>
        <p class="text-[12.5px] text-[#64748B]">Quản lý ngân sách, chi phí thực tế, thành viên (consent/unsubscribe) và đo lường CPL / CPA / ROI không đếm trùng</p>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold mb-3">Tạo Chiến Dịch Mới</h2>
        <form method="POST" action="{{ route('campaigns.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-[12.5px]">
            @csrf
            <input type="text" name="name" required placeholder="Tên chiến dịch Marketing..." class="sm:col-span-2 h-8 px-2.5 border border-[#E2E8F0] rounded">
            <select name="campaign_type" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="ads">Quảng cáo (Ads)</option>
                <option value="email">Email Marketing</option>
                <option value="webinar">Hội thảo / Webinar</option>
                <option value="event">Sự kiện</option>
                <option value="facebook">Facebook</option>
                <option value="zalo">Zalo</option>
                <option value="website">Website</option>
                <option value="retention">Chăm sóc khách cũ</option>
            </select>
            <input type="date" name="start_date" required value="{{ now(config('crm.business_timezone'))->toDateString() }}" class="h-8 px-2 border border-[#E2E8F0] rounded">
            <input type="date" name="end_date" required value="{{ now(config('crm.business_timezone'))->addDays(30)->toDateString() }}" class="h-8 px-2 border border-[#E2E8F0] rounded">
            <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Tạo Chiến Dịch</button>
            <input type="number" step="0.01" min="0" name="budget_amount" placeholder="Ngân sách (₫)" class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
            <input type="number" step="0.01" min="0" name="actual_cost" placeholder="Chi phí thực tế (₫)" class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
            <select name="attribution_model" class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="last_touch">Attribution: Last Touch</option>
                <option value="first_touch">Attribution: First Touch</option>
            </select>
        </form>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <table class="w-full text-[13px] border-collapse">
            <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                <tr>
                    <th class="px-3 py-2 text-left">Mã</th>
                    <th class="px-3 py-2 text-left">Chiến Dịch</th>
                    <th class="px-3 py-2 text-left">Thời Gian</th>
                    <th class="px-3 py-2 text-right">Chi Phí Thực Tế</th>
                    <th class="px-3 py-2 text-right">Thành Viên / Đơn</th>
                    <th class="px-3 py-2 text-right">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($campaigns as $c)
                    <tr class="hover:bg-[#F8FAFC]">
                        <td class="px-3 py-2 font-mono font-medium"><a href="{{ route('campaigns.show', $c) }}" class="text-[#2563EB] hover:underline">{{ $c->code }}</a></td>
                        <td class="px-3 py-2">
                            <a href="{{ route('campaigns.show', $c) }}" class="font-medium hover:text-[#2563EB]">{{ $c->name }}</a>
                            <div class="text-[11.5px] text-[#64748B] uppercase">{{ $c->campaign_type }} · {{ $c->attribution_model }}</div>
                        </td>
                        <td class="px-3 py-2 tabular-nums text-[12px]">{{ AppFormatter::date($c->start_date) }} &rarr; {{ AppFormatter::date($c->end_date) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums font-medium">{{ AppFormatter::money($c->actual_cost) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $c->members_count }} TV / {{ $c->attributions_count }} đơn</td>
                        <td class="px-3 py-2 text-right"><a href="{{ route('campaigns.show', $c) }}" class="text-[#2563EB] hover:underline">Phân tích ROI</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-[#64748B]">Chưa có chiến dịch Marketing nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.crm>
