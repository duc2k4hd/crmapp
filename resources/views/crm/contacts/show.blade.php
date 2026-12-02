<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Liên Hệ', 'url' => route('contacts.index')], ['label' => $contact->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $contact->full_name }}</h1>
        <div class="text-[12.5px] text-[#64748B] mb-4">
            {{ $contact->code }} · {{ $contact->job_title ?? 'Chưa có chức danh' }} · {{ $contact->phone ?? '—' }} · {{ $contact->work_email ?? '—' }}
        </div>

        <h2 class="text-[14px] font-semibold mb-2">Công Ty / Khách Hàng Liên Kết</h2>
        <div class="divide-y divide-[#E2E8F0] text-[13px]">
            @forelse ($contact->customers as $customer)
                <div class="py-2 flex items-center justify-between">
                    <a href="{{ route('customers.show', $customer) }}" class="text-[#2563EB] hover:underline font-medium">
                        {{ $customer->code }} — {{ $customer->name }}
                    </a>
                    <span class="text-[12px] text-[#64748B]">{{ $customer->pivot->employment_status === 'resigned' ? 'Đã nghỉ việc' : 'Đang công tác' }}</span>
                </div>
            @empty
                <div class="py-4 text-[#64748B]">Chưa gắn với khách hàng nào.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
