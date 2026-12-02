<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Quản Trị'], ['label' => 'Quy Trình Bán Hàng']]">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Quy Trình Bán Hàng (Sales Pipelines)</h1>
            <p class="text-[12.5px] text-[#64748B]">Cấu hình đa quy trình bán hàng, giai đoạn, xác suất mặc định và thời hạn tối đa.</p>
        </div>
    </div>

    <div class="space-y-4">
        @foreach ($pipelines as $pipeline)
            <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <span class="font-semibold text-[15px] text-[#0F172A]">{{ $pipeline->name }}</span>
                        <span class="ml-2 font-mono text-[12px] text-[#64748B]">{{ $pipeline->code }}</span>
                        @if ($pipeline->is_default)
                            <span class="ml-1 px-1.5 py-0.5 text-[11px] rounded bg-[#2563EB]/10 text-[#2563EB] font-medium">Mặc định</span>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[13px] border-collapse">
                        <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#64748B]">
                            <tr class="h-9">
                                <th class="px-3">STT</th>
                                <th class="px-3">Tên Giai Đoạn</th>
                                <th class="px-3">Loại Dự Báo</th>
                                <th class="px-3 text-right">Xác Suất (%)</th>
                                <th class="px-3 text-right">Số Ngày Tối Đa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach ($pipeline->stages as $stage)
                                <tr class="h-9">
                                    <td class="px-3 tabular-nums">{{ $stage->sort_order }}</td>
                                    <td class="px-3 font-medium">{{ $stage->name }}</td>
                                    <td class="px-3 text-[#64748B]">{{ $stage->forecast_category }}</td>
                                    <td class="px-3 text-right tabular-nums">{{ number_format((float) $stage->default_probability, 0) }}%</td>
                                    <td class="px-3 text-right tabular-nums text-[#64748B]">{{ $stage->max_days_in_stage ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.crm>
