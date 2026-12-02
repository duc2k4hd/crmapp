<?php

namespace App\Http\Controllers\CrmCore;

use App\Domains\CrmCore\Actions\MergeCustomersAction;
use App\Domains\CrmCore\Services\DuplicateDetectionService;
use App\Domains\Finance\Services\ReceivableService;
use App\Domains\SalesRecognition\Services\SalesRecognitionService;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\DataScopeService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerGroup;
use App\Models\CustomerType;
use App\Models\LeadSource;
use App\Models\Note;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly DuplicateDetectionService $duplicateDetection,
        private readonly AuditLoggerService $auditLogger,
        private readonly DataScopeService $dataScope,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tab = (string) $request->query('tab', 'all');
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'name', 'status', 'created_at'], true)) {
            $sortBy = 'id';
        }

        $query = $this->dataScope->applyScope(
            Customer::query()
                ->whereNull('merged_into_id')
                ->with(['customerGroup', 'owner']),
            $request->user()
        );

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $normalizedPhone = AppFormatter::normalizePhone($search);

            $query->where(function ($builder) use ($safeLike, $asciiLike, $normalizedPhone): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('name', 'like', $safeLike)
                    ->orWhere('tax_code', 'like', $safeLike)
                    ->orWhere('email', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
                if ($normalizedPhone) {
                    $builder->orWhere('normalized_phone', 'like', '%'.$normalizedPhone.'%');
                }
            });
        }

        match ($tab) {
            'new' => $query->where('status', 'new'),
            'active' => $query->where('status', 'active'),
            'needs_care' => $query->where('status', 'needs_care'),
            default => null,
        };

        $totalCount = $this->dataScope->applyScope(
            Customer::query()->whereNull('merged_into_id'),
            $request->user()
        )->count();
        $customers = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('crm.customers.index', [
            'pageTitle' => config('crm.titles.customers'),
            'customers' => $customers,
            'totalCount' => $totalCount,
            'search' => $search,
            'tab' => $tab,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function create(): View
    {
        return view('crm.customers.form', [
            'pageTitle' => 'Thêm Khách Hàng | CRM App',
            'customer' => new Customer(['entity_kind' => 'organization', 'status' => 'new', 'credit_limit' => 0, 'debt_days' => 0]),
            'groups' => CustomerGroup::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => CustomerType::query()->where('is_active', true)->orderBy('name')->get(),
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCustomer($request);
        /** @var User $actor */
        $actor = $request->user();

        if (! $request->boolean('confirm_duplicate')) {
            $duplicates = $this->duplicateDetection->checkCustomer(
                $validated['name'],
                $validated['tax_code'] ?? null,
                $validated['phone'] ?? null,
                $validated['email'] ?? null,
            );

            if ($duplicates['definite'] !== []) {
                return back()
                    ->withInput()
                    ->with('duplicate_warnings', $duplicates['definite'])
                    ->withErrors(['duplicate' => 'Phát hiện khách hàng có định danh trùng khớp (MST/SĐT/Email). Kiểm tra danh sách bên dưới hoặc tích Xác nhận tạo mới.']);
            }
        }

        $customer = Customer::query()->create([
            ...$validated,
            'code' => $this->sequenceGenerator->next('customer'),
            'normalized_phone' => AppFormatter::normalizePhone($validated['phone'] ?? null),
            'normalized_email' => AppFormatter::normalizeEmail($validated['email'] ?? null),
            'owner_id' => $actor->id,
            'assigned_to' => $actor->id,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
            'department_id' => $actor->department_id,
            'became_customer_at' => now(config('crm.business_timezone'))->toDateString(),
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$validated['name'], $validated['short_name'] ?? null, $validated['tax_code'] ?? null, $validated['phone'] ?? null, $validated['email'] ?? null]))
            ),
        ]);

        if (! empty($validated['address_line'])) {
            CustomerAddress::query()->create([
                'customer_id' => $customer->id,
                'address_type' => 'headquarters',
                'label' => 'Địa chỉ chính',
                'address_line' => trim($validated['address_line']),
                'province' => $validated['province'] ?? null,
                'is_default' => true,
            ]);
        }

        $this->auditLogger->log(
            action: 'customer.created',
            entity: $customer,
            newValues: ['code' => $customer->code, 'name' => $customer->name],
            actor: $actor,
            request: $request,
        );

        return redirect()->route('customers.show', $customer)->with('status', "Đã tạo Khách hàng {$customer->code}.");
    }

    public function show(Request $request, Customer $customer): View
    {
        if ($customer->merged_into_id !== null) {
            $customer = $customer->mergedInto()->firstOrFail();
        }

        $this->dataScope->authorizeRecord($request->user(), $customer);

        $customer->load([
            'customerGroup',
            'customerType',
            'source',
            'sourceLead',
            'owner',
            'addresses',
            'contacts' => fn ($q) => $q->orderByPivot('is_primary', 'desc'),
            'noteEntries.creator',
            'opportunities.stage',
            'quotations',
            'orders',
            'receivables',
            'payments',
            'activities.assignee',
        ]);

        $auditHistories = AuditLog::query()
            ->with('actor')
            ->where('entity_type', Customer::class)
            ->where('entity_id', $customer->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $activeTab = (string) $request->query('tab', 'overview');

        $validOrders = $customer->orders->where('order_status', '!=', 'cancelled');
        $netSales = app(SalesRecognitionService::class)->netSalesForCustomer($customer->id);
        $receivableService = app(ReceivableService::class);
        $kpis = [
            'sales_amount' => AppFormatter::money($netSales),
            'collected_amount' => AppFormatter::money($receivableService->customerCollectedAmount($customer->id)),
            'receivable_balance' => AppFormatter::money($receivableService->customerReceivableBalance($customer->id)),
            'orders_count' => $validOrders->count(),
        ];

        return view('crm.customers.show', [
            'pageTitle' => "{$customer->name} | Khách Hàng | CRM App",
            'customer' => $customer,
            'activeTab' => $activeTab,
            'kpis' => $kpis,
            'auditHistories' => $auditHistories,
        ]);
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->dataScope->authorizeRecord($request->user(), $customer);

        return view('crm.customers.form', [
            'pageTitle' => "Chỉnh Sửa {$customer->code} | CRM App",
            'customer' => $customer,
            'groups' => CustomerGroup::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => CustomerType::query()->where('is_active', true)->orderBy('name')->get(),
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->dataScope->authorizeRecord($request->user(), $customer);

        $validated = $this->validateCustomer($request);
        $requestVersion = (int) $request->input('version', $customer->version);

        if ($requestVersion !== $customer->version) {
            return back()->withInput()->withErrors([
                'version' => 'Hồ sơ khách hàng vừa được cập nhật ở phiên khác. Vui lòng tải lại trang trước khi lưu.',
            ]);
        }

        $oldValues = $customer->only(['name', 'tax_code', 'phone', 'email', 'status', 'credit_limit', 'debt_days']);

        $customer->update([
            ...$validated,
            'normalized_phone' => AppFormatter::normalizePhone($validated['phone'] ?? null),
            'normalized_email' => AppFormatter::normalizeEmail($validated['email'] ?? null),
            'updated_by' => $request->user()->id,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$customer->code, $validated['name'], $validated['short_name'] ?? null, $validated['tax_code'] ?? null, $validated['phone'] ?? null, $validated['email'] ?? null]))
            ),
            'version' => $customer->version + 1,
        ]);

        $this->auditLogger->log(
            action: 'customer.updated',
            entity: $customer,
            oldValues: $oldValues,
            newValues: $customer->only(['name', 'tax_code', 'phone', 'email', 'status', 'credit_limit', 'debt_days']),
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('customers.show', $customer)->with('status', "Đã cập nhật Khách hàng {$customer->code}.");
    }

    public function storeAddress(Request $request, Customer $customer): RedirectResponse
    {
        $this->dataScope->authorizeRecord($request->user(), $customer);

        $validated = $request->validate([
            'address_type' => ['required', 'in:headquarters,shipping,billing,office,factory,warehouse,other'],
            'label' => ['nullable', 'string', 'max:120'],
            'address_line' => ['required', 'string', 'max:300'],
            'ward' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            $customer->addresses()->update(['is_default' => false]);
        }

        $address = $customer->addresses()->create([
            ...$validated,
            'is_default' => $isDefault,
        ]);

        $this->auditLogger->log(
            action: 'customer_address.added',
            entity: $customer,
            newValues: ['address_type' => $address->address_type, 'address_line' => $address->address_line],
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('customers.show', ['customer' => $customer, 'tab' => 'addresses'])
            ->with('status', 'Đã thêm địa chỉ mới cho khách hàng.');
    }

    public function storeNote(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        Note::query()->create([
            'notable_type' => Customer::class,
            'notable_id' => $customer->id,
            'content' => trim($validated['content']),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Đã lưu ghi chú.');
    }

    public function mergeForm(Request $request): View
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('ids', '')))));
        $selected = count($ids) >= 2
            ? Customer::query()->whereIn('id', $ids)->whereNull('merged_into_id')->get()
            : collect();

        $allCustomers = Customer::query()
            ->whereNull('merged_into_id')
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'code', 'name', 'tax_code', 'phone', 'email']);

        return view('crm.customers.merge', [
            'pageTitle' => 'Gộp Trùng Khách Hàng | CRM App',
            'selected' => $selected,
            'allCustomers' => $allCustomers,
        ]);
    }

    public function merge(Request $request, MergeCustomersAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'master_id' => ['required', 'exists:customers,id'],
            'secondary_ids' => ['required', 'array', 'min:1'],
            'secondary_ids.*' => ['integer', 'exists:customers,id'],
            'field_choices' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $master = Customer::query()->findOrFail((int) $validated['master_id']);
        /** @var User $actor */
        $actor = $request->user();

        $action->execute(
            $master,
            $validated['secondary_ids'],
            $validated['field_choices'] ?? [],
            $actor,
            $validated['notes'] ?? null,
        );

        return redirect()->route('customers.show', $master)
            ->with('status', "Đã gộp dữ liệu trùng vào Khách hàng chính {$master->code}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomer(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'short_name' => ['nullable', 'string', 'max:80'],
            'entity_kind' => ['required', 'in:individual,organization'],
            'customer_type_id' => ['nullable', 'exists:customer_types,id'],
            'customer_group_id' => ['nullable', 'exists:customer_groups,id'],
            'tax_code' => ['nullable', 'string', 'max:32'],
            'representative_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'string', 'max:200'],
            'industry' => ['nullable', 'string', 'max:120'],
            'company_size' => ['nullable', 'string', 'max:64'],
            'source_id' => ['nullable', 'exists:lead_sources,id'],
            'status' => ['required', 'in:new,active,needs_care,inactive,blacklisted'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'debt_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'payment_terms' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'address_line' => ['nullable', 'string', 'max:300'],
            'province' => ['nullable', 'string', 'max:120'],
        ]);
    }
}
