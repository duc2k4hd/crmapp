@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Kho & Giao Hàng'], ['label' => 'Sổ Cái Tồn Kho']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Kho &amp; Sổ Cái Tồn Kho</h1>
            <p class="text-[12.5px] text-[#64748B]">Mọi biến động tồn kho ghi qua Stock Movements · Tồn khả dụng = Tồn vật lý - Đang giữ hàng</p>
        </div>
        <form method="GET" action="{{ route('inventory.index') }}" class="flex items-center gap-2">
            <select name="warehouse_id" onchange="this.form.submit()" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                <option value="">Tất cả kho</option>
                @foreach ($warehouses as $w)
                    <option value="{{ $w->id }}" @selected($selectedWarehouseId === $w->id)>{{ $w->code }} — {{ $w->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Form Nhập kho / Tồn đầu kỳ nhanh --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold mb-3">Nhập Kho / Ghi Tồn Đầu Kỳ</h2>
        <form method="POST" action="{{ route('inventory.receive') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-[12.5px]">
            @csrf
            <select name="warehouse_id" required class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                @foreach ($warehouses as $w)
                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                @endforeach
            </select>
            <select name="product_id" required class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="">-- Chọn hàng hóa --</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}">{{ $p->sku }} — {{ $p->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.0001" min="0.0001" name="quantity" required placeholder="Số lượng" class="h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
            <select name="movement_type" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="receipt">Nhập mua hàng</option>
                <option value="opening">Tồn đầu kỳ</option>
                <option value="adjustment">Điều chỉnh tăng</option>
            </select>
            <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white font-medium">+ Nhập Kho</button>
        </form>
    </div>

    {{-- Bảng Tồn Kho Hiện Tại --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold mb-3">Số Dư Tồn Kho (Stock Balances)</h2>
        <div class="overflow-x-auto border border-[#E2E8F0] rounded">
            <table class="w-full text-[13px] border-collapse">
                <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                    <tr>
                        <th class="px-3 py-2 text-left">Kho</th>
                        <th class="px-3 py-2 text-left">Hàng Hóa</th>
                        <th class="px-3 py-2 text-right">Tồn Vật Lý (On Hand)</th>
                        <th class="px-3 py-2 text-right">Đang Giữ (Reserved)</th>
                        <th class="px-3 py-2 text-right">Khả Dụng (Available)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($balances as $b)
                        <tr>
                            <td class="px-3 py-2">
                                <span class="font-medium">{{ $b->warehouse->name }}</span>
                                @if ($b->warehouse->is_quarantine)
                                    <span class="ml-1 px-1.5 py-0.5 text-[10.5px] rounded bg-[#DC2626]/10 text-[#DC2626]">Cách ly</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <span class="font-mono text-[#2563EB]">{{ $b->product->sku }}</span> — {{ $b->product->name }}
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums font-medium">{{ rtrim(rtrim((string) $b->on_hand_qty, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums text-[#D97706]">{{ rtrim(rtrim((string) $b->reserved_qty, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums font-semibold text-[#16A34A]">{{ rtrim(rtrim((string) $b->available_qty, '0'), '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-[#64748B]">Chưa có dữ liệu tồn kho.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $balances->links() }}</div>
    </div>

    {{-- Thẻ Kho Gần Đây --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">Thẻ Kho Gần Đây (Stock Movements)</h2>
        <div class="divide-y divide-[#E2E8F0] text-[12.5px]">
            @forelse ($movements as $m)
                <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono text-[#64748B]">{{ $m->movement_no }}</span>
                        · <span class="font-medium">{{ $m->product?->sku }} — {{ $m->product?->name }}</span>
                        · {{ $m->warehouse?->name }} · <span class="text-[#64748B]">{{ $m->note }}</span>
                    </div>
                    <div class="tabular-nums">
                        <span class="font-semibold {{ bccomp((string) $m->qty_delta, '0', 4) >= 0 ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                            {{ bccomp((string) $m->qty_delta, '0', 4) >= 0 ? '+' : '' }}{{ rtrim(rtrim((string) $m->qty_delta, '0'), '.') }}
                        </span>
                        <span class="text-[#64748B] ml-2">Tồn sau: {{ rtrim(rtrim((string) $m->balance_after, '0'), '.') }}</span>
                        <span class="text-[#64748B] ml-2">{{ AppFormatter::datetime($m->moved_at) }}</span>
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-[#64748B]">Chưa có bút toán xuất nhập kho nào.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
