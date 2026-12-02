<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Cơ Hội', 'url' => route('opportunities.index')], ['label' => 'Thêm mới']]">
    <div class="max-w-3xl bg-white border border-[#E2E8F0] rounded-md p-4">
        <h1 class="text-[18px] font-semibold text-[#0F172A] mb-4">Thêm Cơ Hội Bán Hàng</h1>

        <form method="POST" action="{{ route('opportunities.store') }}" class="space-y-3.5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-[12.5px] font-medium mb-1">Tên cơ hội *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="VD: Cung cấp hệ thống máy chủ năm 2026" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Khách hàng *</label>
                    <select name="customer_id" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="">Chọn khách hàng...</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" @selected((int) old('customer_id', $opportunity->customer_id) === $cust->id)>{{ $cust->code }} — {{ $cust->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Liên hệ chính</label>
                    <select name="contact_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="">Chọn liên hệ...</option>
                        @foreach ($contacts as $c)
                            <option value="{{ $c->id }}" @selected((int) old('contact_id') === $c->id)>{{ $c->code }} — {{ $c->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Quy trình bán hàng *</label>
                    <select name="pipeline_id" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        @foreach ($pipelines as $pl)
                            <option value="{{ $pl->id }}" @selected((int) old('pipeline_id', $opportunity->pipeline_id) === $pl->id)>{{ $pl->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Giai đoạn ban đầu *</label>
                    <select name="stage_id" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        @foreach ($pipelines->first()?->stages ?? [] as $st)
                            <option value="{{ $st->id }}" @selected((int) old('stage_id', $opportunity->stage_id) === $st->id)>
                                {{ $st->sort_order }}. {{ $st->name }} ({{ number_format((float) $st->default_probability, 0) }}%)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Giá trị dự kiến (₫) *</label>
                    <input type="number" name="official_value" value="{{ old('official_value', 0) }}" min="0" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Ngày dự kiến chốt</label>
                    <input type="date" name="expected_close_date" value="{{ old('expected_close_date') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Sản phẩm quan tâm</label>
                    <input type="text" name="interested_products" value="{{ old('interested_products') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Đối thủ cạnh tranh</label>
                    <input type="text" name="competitors_summary" value="{{ old('competitors_summary') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
            </div>

            <div>
                <label class="block text-[12.5px] font-medium mb-1">Tóm tắt nhu cầu</label>
                <textarea name="need_summary" rows="2" class="w-full p-2.5 border border-[#E2E8F0] rounded text-[13px]">{{ old('need_summary') }}</textarea>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">Tạo Cơ Hội</button>
                <a href="{{ route('opportunities.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center">Hủy</a>
            </div>
        </form>
    </div>
</x-layouts.crm>
