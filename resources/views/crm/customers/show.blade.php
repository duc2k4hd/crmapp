@php
    use App\Support\AppFormatter;

    $tabs = [
        'overview' => 'Tổng Quan',
        'contacts' => 'Liên Hệ ('.$customer->contacts->count().')',
        'addresses' => 'Địa Chỉ ('.$customer->addresses->count().')',
        'opportunities' => 'Cơ Hội',
        'quotations' => 'Báo Giá',
        'orders' => 'Đơn Hàng',
        'receivables' => 'Công Nợ',
        'activities' => 'Hoạt Động & Ghi Chú',
        'audit' => 'Lịch Sử Thay Đổi',
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Khách Hàng', 'url' => route('customers.index')], ['label' => $customer->code]]">
    {{-- Customer 360 Header & KPI Strip chuẩn thiết kế tham chiếu --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-md bg-[#2563EB]/10 text-[#2563EB] font-semibold text-[16px] flex items-center justify-center shrink-0">
                    {{ $customer->initials() }}
                </div>
                <div class="min-w-0">
                    <h1 class="text-[20px] font-semibold text-[#0F172A] truncate">{{ $customer->name }}</h1>
                    <div class="text-[12.5px] text-[#64748B]">
                        {{ $customer->entity_kind === 'organization' ? 'Khách hàng doanh nghiệp' : 'Khách hàng cá nhân' }} · {{ $customer->code }}
                        @if ($customer->tax_code)
                            · MST: {{ $customer->tax_code }}
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($customer->phone)
                    <a href="tel:{{ $customer->phone }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center" title="Mở ứng dụng gọi điện trên thiết bị">
                        Gọi Điện
                    </a>
                @endif
                @if ($customer->email)
                    <a href="mailto:{{ $customer->email }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">
                        Email
                    </a>
                @endif
                <a href="{{ route('customers.edit', $customer) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">
                    Chỉnh Sửa
                </a>
                <a href="{{ route('quotations.create', ['customer_id' => $customer->id]) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] font-medium inline-flex items-center">
                    + Báo Giá
                </a>
                <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="h-8 px-3 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center">
                    + Đơn Hàng
                </a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Doanh số</div>
                <div class="text-[18px] font-semibold text-[#0F172A] tabular-nums mt-0.5">{{ $kpis['sales_amount'] }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Thực thu</div>
                <div class="text-[18px] font-semibold text-[#0F172A] tabular-nums mt-0.5">{{ $kpis['collected_amount'] }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Công nợ</div>
                <div class="text-[18px] font-semibold text-[#D97706] tabular-nums mt-0.5">{{ $kpis['receivable_balance'] }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Đơn hàng</div>
                <div class="text-[18px] font-semibold text-[#0F172A] tabular-nums mt-0.5">{{ $kpis['orders_count'] }}</div>
            </div>
        </div>

        {{-- Tabs Navigation --}}
        <div class="flex items-center gap-5 border-b border-[#E2E8F0] overflow-x-auto text-[13px]">
            @foreach ($tabs as $tabKey => $tabLabel)
                <a
                    href="{{ route('customers.show', ['customer' => $customer, 'tab' => $tabKey]) }}"
                    class="py-2 whitespace-nowrap border-b-2 {{ $activeTab === $tabKey ? 'border-[#2563EB] text-[#2563EB] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#0F172A]' }}"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        {{-- Tab Content --}}
        <div class="pt-4">
            @if ($activeTab === 'overview')
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div>
                        <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Thông Tin Khách Hàng</h2>
                        <dl class="text-[13px] space-y-2">
                            @php($primaryContact = $customer->contacts->first())
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Người liên hệ</dt>
                                <dd class="col-span-2 font-medium">{{ $primaryContact?->full_name ?? $customer->representative_name ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Điện thoại</dt>
                                <dd class="col-span-2 tabular-nums">{{ $customer->phone ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Email</dt>
                                <dd class="col-span-2">{{ $customer->email ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Nhóm khách hàng</dt>
                                <dd class="col-span-2">{{ $customer->customerGroup?->name ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Điều khoản TT</dt>
                                <dd class="col-span-2">{{ $customer->payment_terms ?: ($customer->debt_days > 0 ? $customer->debt_days.' ngày' : '—') }}</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Hạn mức nợ</dt>
                                <dd class="col-span-2 tabular-nums">{{ AppFormatter::money($customer->credit_limit) }}</dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Nguồn tiếp nhận</dt>
                                <dd class="col-span-2">
                                    {{ $customer->source?->name ?? '—' }}
                                    @if ($customer->sourceLead)
                                        (Từ <a href="{{ route('leads.show', $customer->sourceLead) }}" class="text-[#2563EB] hover:underline">{{ $customer->sourceLead->code }}</a>)
                                    @endif
                                </dd>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <dt class="text-[#64748B]">Người phụ trách</dt>
                                <dd class="col-span-2">{{ $customer->owner?->name ?? '—' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="lg:border-l lg:border-[#E2E8F0] lg:pl-6">
                        <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Hoạt Động Gần Đây</h2>
                        <form method="POST" action="{{ route('customers.notes.store', $customer) }}" class="flex gap-2 mb-3">
                            @csrf
                            <input type="text" name="content" required placeholder="Thêm ghi chú chăm sóc nhanh..." class="flex-1 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">Lưu</button>
                        </form>

                        <div class="space-y-3">
                            @forelse ($customer->noteEntries as $note)
                                <div class="flex items-start gap-2.5 text-[13px]">
                                    <span class="w-2 h-2 rounded-full bg-[#2563EB] mt-1.5 shrink-0"></span>
                                    <div>
                                        <div class="text-[#0F172A]">{{ $note->content }}</div>
                                        <div class="text-[11.5px] text-[#64748B]">
                                            {{ $note->creator?->name ?? 'Hệ thống' }} · {{ AppFormatter::datetime($note->created_at) }}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="py-4 text-[13px] text-[#64748B]">Chưa có hoạt động hay ghi chú gần đây.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @elseif ($activeTab === 'contacts')
                <div class="flex justify-between items-center mb-3">
                    <h2 class="text-[14px] font-semibold">Danh Sách Liên Hệ</h2>
                    <a href="{{ route('contacts.create', ['customer_id' => $customer->id]) }}" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium inline-flex items-center">+ Thêm Liên Hệ</a>
                </div>
                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($customer->contacts as $contact)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('contacts.show', $contact) }}" class="font-medium text-[#2563EB] hover:underline">{{ $contact->full_name }}</a>
                                <span class="text-[#64748B] ml-1">{{ $contact->job_title ? "({$contact->job_title})" : '' }}</span>
                                @if ($contact->pivot->employment_status === 'resigned')
                                    <span class="ml-1 px-1.5 py-0.5 text-[11px] rounded bg-[#DC2626]/10 text-[#DC2626]">Đã nghỉ việc</span>
                                @endif
                                <div class="text-[12px] text-[#64748B]">{{ $contact->phone ?? '—' }} · {{ $contact->work_email ?? $contact->personal_email ?? '—' }}</div>
                            </div>
                            @if ($contact->pivot->employment_status !== 'resigned')
                                <form method="POST" action="{{ route('contacts.resign', [$contact, $customer]) }}">
                                    @csrf
                                    <button type="submit" class="text-[12px] text-[#64748B] hover:text-[#DC2626]">Đánh dấu nghỉ việc</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có liên hệ nào gắn với khách hàng này.</div>
                    @endforelse
                </div>
            @elseif ($activeTab === 'addresses')
                <form method="POST" action="{{ route('customers.addresses.store', $customer) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-4">
                    @csrf
                    <select name="address_type" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="headquarters">Trụ sở</option>
                        <option value="shipping">Địa chỉ giao hàng</option>
                        <option value="billing">Địa chỉ xuất hóa đơn</option>
                        <option value="office">Văn phòng</option>
                        <option value="warehouse">Kho hàng</option>
                    </select>
                    <input type="text" name="address_line" required placeholder="Địa chỉ chi tiết..." class="sm:col-span-2 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                    <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">+ Thêm Địa Chỉ</button>
                </form>

                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($customer->addresses as $addr)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <span class="font-medium">{{ $addr->address_type }}</span>
                                @if ($addr->is_default)
                                    <span class="ml-1 px-1.5 py-0.5 text-[11px] rounded bg-[#2563EB]/10 text-[#2563EB]">Mặc định</span>
                                @endif
                                <div class="text-[#64748B]">{{ $addr->fullAddress() }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có địa chỉ nào.</div>
                    @endforelse
                </div>
            @elseif ($activeTab === 'opportunities')
                <div class="flex justify-between items-center mb-3">
                    <h2 class="text-[14px] font-semibold">Cơ Hội Bán Hàng ({{ $customer->opportunities->count() }})</h2>
                    <a href="{{ route('opportunities.create', ['customer_id' => $customer->id]) }}" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium inline-flex items-center">+ Tạo Cơ Hội</a>
                </div>
                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($customer->opportunities as $opp)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('opportunities.show', $opp) }}" class="font-medium text-[#2563EB] hover:underline">{{ $opp->code }} — {{ $opp->name }}</a>
                                <div class="text-[12px] text-[#64748B]">Giai đoạn: {{ $opp->stage?->name ?? '—' }} · Xác suất {{ number_format((float) $opp->win_probability, 0) }}%</div>
                            </div>
                            <div class="text-right tabular-nums">
                                <div class="font-semibold">{{ AppFormatter::money($opp->official_value) }}</div>
                                <div class="text-[11.5px] text-[#64748B]">Kỳ vọng: {{ AppFormatter::money($opp->weighted_value) }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có cơ hội bán hàng nào của khách hàng này.</div>
                    @endforelse
                </div>
            @elseif ($activeTab === 'quotations')
                <div class="flex justify-between items-center mb-3">
                    <h2 class="text-[14px] font-semibold">Báo Giá ({{ $customer->quotations->count() }})</h2>
                    <a href="{{ route('quotations.create', ['customer_id' => $customer->id]) }}" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium inline-flex items-center">+ Lập Báo Giá</a>
                </div>
                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($customer->quotations as $quote)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('quotations.show', $quote) }}" class="font-medium text-[#2563EB] hover:underline">{{ $quote->code }} (v{{ $quote->revision_number }}) — {{ $quote->title }}</a>
                                <div class="text-[12px] text-[#64748B]">
                                    Ngày: {{ AppFormatter::date($quote->quotation_date) }} · Hiệu lực đến: {{ AppFormatter::date($quote->valid_until) }} · Trạng thái: {{ $quote->lifecycle_status }}
                                </div>
                            </div>
                            <div class="text-right tabular-nums font-semibold">
                                {{ AppFormatter::money($quote->grand_total, $quote->currency_code) }}
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có báo giá nào của khách hàng này.</div>
                    @endforelse
                </div>
            @elseif ($activeTab === 'orders')
                <div class="flex justify-between items-center mb-3">
                    <h2 class="text-[14px] font-semibold">Đơn Hàng ({{ $customer->orders->count() }})</h2>
                    <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium inline-flex items-center">+ Tạo Đơn Hàng</a>
                </div>
                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($customer->orders as $ord)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('orders.show', $ord) }}" class="font-medium text-[#2563EB] hover:underline">{{ $ord->code }} — {{ $ord->title }}</a>
                                <div class="text-[12px] text-[#64748B]">
                                    Ngày đặt: {{ AppFormatter::date($ord->order_date) }} · Đơn: {{ $ord->order_status }} · Giao: {{ $ord->delivery_status }} · TT: {{ $ord->payment_status }}
                                </div>
                            </div>
                            <div class="text-right tabular-nums font-semibold">
                                {{ AppFormatter::money($ord->grand_total, $ord->currency_code) }}
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có đơn hàng nào của khách hàng này.</div>
                    @endforelse
                </div>
            @elseif ($activeTab === 'receivables')
                <div class="flex justify-between items-center mb-3">
                    <h2 class="text-[14px] font-semibold">Công Nợ Phải Thu ({{ $customer->receivables->count() }})</h2>
                    <a href="{{ route('payments.index') }}" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium inline-flex items-center">+ Ghi Nhận Thanh Toán</a>
                </div>
                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($customer->receivables as $rec)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono font-medium">{{ $rec->code }}</span>
                                · Hạn TT: <span class="tabular-nums {{ $rec->isOverdue() ? 'text-[#DC2626] font-medium' : '' }}">{{ AppFormatter::date($rec->due_date) }}</span>
                                · Trạng thái: {{ $rec->status }}
                            </div>
                            <div class="text-right tabular-nums">
                                <span class="text-[#64748B] mr-2">Đã thu: {{ AppFormatter::money($rec->allocated_paid_amount, $rec->currency_code) }}</span>
                                <span class="font-semibold text-[#D97706]">Còn nợ: {{ AppFormatter::money($rec->remaining_balance, $rec->currency_code) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có khoản công nợ nào của khách hàng này.</div>
                    @endforelse
                </div>
            @elseif ($activeTab === 'activities')
                <form method="POST" action="{{ route('activities.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-4">
                    @csrf
                    <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                    <select name="type" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="call">Cuộc gọi</option>
                        <option value="task">Nhiệm vụ</option>
                        <option value="meeting">Lịch hẹn</option>
                        <option value="email">Email</option>
                        <option value="care">Chăm sóc</option>
                    </select>
                    <input type="text" name="title" required placeholder="Nội dung hoạt động..." class="sm:col-span-2 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                    <input type="date" name="planned_date" value="{{ now(config('crm.business_timezone'))->toDateString() }}" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
                    <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">+ Lưu Hoạt Động</button>
                </form>

                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($customer->activities as $act)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="px-1.5 py-0.5 text-[11px] rounded bg-[#F8FAFC] border border-[#E2E8F0] uppercase mr-1">{{ $act->type }}</span>
                                <span class="font-medium {{ $act->status === 'completed' ? 'line-through text-[#64748B]' : '' }}">{{ $act->title }}</span>
                                <div class="text-[11.5px] text-[#64748B]">
                                    Kế hoạch: {{ AppFormatter::date($act->planned_date) }} · Hạn: {{ AppFormatter::datetime($act->due_date) }} · Phụ trách: {{ $act->assignee?->name ?? '—' }}
                                </div>
                            </div>
                            @if ($act->status !== 'completed')
                                <form method="POST" action="{{ route('activities.complete', $act) }}">
                                    @csrf
                                    <button type="submit" class="text-[12px] text-[#16A34A] hover:underline font-medium">Hoàn thành</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có hoạt động chăm sóc nào.</div>
                    @endforelse
                </div>
            @elseif ($activeTab === 'audit')
                <div class="divide-y divide-[#E2E8F0] text-[13px]">
                    @forelse ($auditHistories as $log)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <span class="font-medium">{{ $log->action }}</span>
                                <span class="text-[#64748B] ml-1">bởi {{ $log->actor?->name ?? 'Hệ thống' }}</span>
                            </div>
                            <span class="text-[12px] text-[#64748B] tabular-nums">{{ AppFormatter::datetime($log->created_at) }}</span>
                        </div>
                    @empty
                        <div class="py-6 text-center text-[#64748B]">Chưa có lịch sử thay đổi.</div>
                    @endforelse
                </div>
            @else
                <div class="py-8 text-center text-[13px] text-[#64748B]">
                    Dữ liệu của phân hệ này sẽ tự động hiển thị sau khi triển khai các Phase bán hàng / công nợ tiếp theo.
                </div>
            @endif
        </div>
    </div>
</x-layouts.crm>
