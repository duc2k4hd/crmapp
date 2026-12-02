<?php

namespace App\Http\Controllers\CrmCore;

use App\Domains\CrmCore\Actions\ConvertLeadAction;
use App\Domains\CrmCore\Services\DuplicateDetectionService;
use App\Domains\CrmCore\Services\LeadScoringService;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\Note;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly LeadScoringService $scoringService,
        private readonly DuplicateDetectionService $duplicateDetection,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $rating = trim((string) $request->query('rating', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'full_name', 'score', 'status', 'created_at'], true)) {
            $sortBy = 'id';
        }

        $query = Lead::query()->with(['source', 'owner']);

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('full_name', 'like', $safeLike)
                    ->orWhere('company_name', 'like', $safeLike)
                    ->orWhere('phone', 'like', $safeLike)
                    ->orWhere('email', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($rating !== '') {
            $query->where('rating', $rating);
        }

        $leads = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('crm.leads.index', [
            'pageTitle' => config('crm.titles.leads'),
            'leads' => $leads,
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('name')->get(),
            'search' => $search,
            'status' => $status,
            'rating' => $rating,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function create(): View
    {
        return view('crm.leads.form', [
            'pageTitle' => 'Thêm Tiềm Năng | CRM App',
            'lead' => new Lead(['entity_type' => 'individual', 'status' => 'uncontacted']),
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLead($request);
        /** @var User $actor */
        $actor = $request->user();

        $lead = Lead::query()->create([
            ...$validated,
            'code' => $this->sequenceGenerator->next('lead'),
            'normalized_phone' => AppFormatter::normalizePhone($validated['phone'] ?? null),
            'normalized_email' => AppFormatter::normalizeEmail($validated['email'] ?? null),
            'owner_id' => $actor->id,
            'assigned_to' => $actor->id,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
            'department_id' => $actor->department_id,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$validated['full_name'], $validated['company_name'] ?? null, $validated['phone'] ?? null, $validated['email'] ?? null]))
            ),
        ]);

        $eval = $this->scoringService->evaluate($lead);
        $lead->update([
            'score' => $eval['score'],
            'rating' => $eval['rating'],
            'score_breakdown' => $eval['breakdown'],
        ]);

        $this->auditLogger->log(
            action: 'lead.created',
            entity: $lead,
            newValues: ['code' => $lead->code, 'full_name' => $lead->full_name, 'score' => $lead->score],
            actor: $actor,
            request: $request,
        );

        return redirect()->route('leads.show', $lead)->with('status', "Đã tạo Tiềm năng {$lead->code}.");
    }

    public function show(Lead $lead): View
    {
        $lead->load(['source', 'sourceLeadPool', 'owner', 'conversion.customer', 'conversion.contact', 'noteEntries.creator']);

        $duplicates = $this->duplicateDetection->checkLead($lead->full_name, $lead->phone, $lead->email, $lead->id);

        return view('crm.leads.show', [
            'pageTitle' => "{$lead->full_name} | Tiềm Năng | CRM App",
            'lead' => $lead,
            'duplicates' => $duplicates,
        ]);
    }

    public function edit(Lead $lead): View
    {
        if ($lead->status === 'converted') {
            abort(403, 'Tiềm năng đã chuyển đổi không thể chỉnh sửa.');
        }

        return view('crm.leads.form', [
            'pageTitle' => "Chỉnh Sửa {$lead->code} | CRM App",
            'lead' => $lead,
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        if ($lead->status === 'converted') {
            return back()->withErrors(['status' => 'Tiềm năng đã chuyển đổi, không thể sửa đổi.']);
        }

        $validated = $this->validateLead($request);
        $oldValues = $lead->only(['full_name', 'phone', 'email', 'status', 'expected_budget']);

        $lead->update([
            ...$validated,
            'normalized_phone' => AppFormatter::normalizePhone($validated['phone'] ?? null),
            'normalized_email' => AppFormatter::normalizeEmail($validated['email'] ?? null),
            'updated_by' => $request->user()->id,
            'last_care_at' => $validated['status'] !== $lead->status ? now() : $lead->last_care_at,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$validated['full_name'], $validated['company_name'] ?? null, $validated['phone'] ?? null, $validated['email'] ?? null]))
            ),
            'version' => $lead->version + 1,
        ]);

        $eval = $this->scoringService->evaluate($lead);
        $lead->update([
            'score' => $eval['score'],
            'rating' => $eval['rating'],
            'score_breakdown' => $eval['breakdown'],
        ]);

        $this->auditLogger->log(
            action: 'lead.updated',
            entity: $lead,
            oldValues: $oldValues,
            newValues: $lead->only(['full_name', 'phone', 'email', 'status', 'expected_budget', 'score']),
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('leads.show', $lead)->with('status', "Đã cập nhật Tiềm năng {$lead->code}.");
    }

    public function convertForm(Lead $lead): View|RedirectResponse
    {
        if ($lead->status === 'converted' && $lead->conversion !== null) {
            return redirect()->route('customers.show', $lead->conversion->target_customer_id)
                ->with('status', 'Tiềm năng này đã được chuyển đổi trước đó.');
        }

        $customerDuplicates = $this->duplicateDetection->checkCustomer(
            $lead->company_name ?: $lead->full_name,
            null,
            $lead->phone,
            $lead->email,
        );

        $existingCustomers = Customer::query()
            ->whereNull('merged_into_id')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'code', 'name', 'tax_code', 'phone']);

        $matchingContacts = $this->duplicateDetection->findMatchingContacts($lead->phone, $lead->email);

        return view('crm.leads.convert', [
            'pageTitle' => "Chuyển Đổi {$lead->code} | CRM App",
            'lead' => $lead,
            'customerDuplicates' => $customerDuplicates,
            'existingCustomers' => $existingCustomers,
            'matchingContacts' => $matchingContacts,
        ]);
    }

    public function convert(Request $request, Lead $lead, ConvertLeadAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'conversion_mode' => ['required', 'in:new_customer,existing_customer'],
            'existing_customer_id' => ['nullable', 'required_if:conversion_mode,existing_customer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:200'],
            'entity_kind' => ['nullable', 'in:individual,organization'],
            'tax_code' => ['nullable', 'string', 'max:32'],
            'create_contact' => ['nullable', 'boolean'],
            'existing_contact_id' => ['nullable', 'exists:contacts,id'],
            'contact_full_name' => ['nullable', 'string', 'max:150'],
            'create_opportunity' => ['nullable', 'boolean'],
            'opportunity_name' => ['nullable', 'string', 'max:200'],
            'opportunity_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['create_contact'] = $request->boolean('create_contact');
        $validated['create_opportunity'] = $request->boolean('create_opportunity');

        /** @var User $actor */
        $actor = $request->user();
        $conversion = $action->execute($lead, $validated, $actor);

        return redirect()->route('customers.show', $conversion->target_customer_id)
            ->with('status', "Đã chuyển đổi Tiềm năng {$lead->code} thành Khách hàng thành công.");
    }

    public function storeNote(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        Note::query()->create([
            'notable_type' => Lead::class,
            'notable_id' => $lead->id,
            'content' => trim($validated['content']),
            'created_by' => $request->user()->id,
        ]);

        $lead->update(['last_care_at' => now()]);

        return back()->with('status', 'Đã lưu ghi chú chăm sóc.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLead(Request $request): array
    {
        return $request->validate([
            'salutation' => ['nullable', 'string', 'max:32'],
            'full_name' => ['required', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'entity_type' => ['required', 'in:individual,organization'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:150', 'required_without:phone'],
            'website' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:300'],
            'industry' => ['nullable', 'string', 'max:120'],
            'need' => ['nullable', 'string', 'max:2000'],
            'interested_products' => ['nullable', 'string', 'max:255'],
            'expected_budget' => ['nullable', 'numeric', 'min:0'],
            'source_id' => ['nullable', 'exists:lead_sources,id'],
            'status' => ['required', 'in:uncontacted,contacting,contacted,qualified_need,consulting,qualified,no_need,unqualified'],
            'unqualified_reason' => ['nullable', 'required_if:status,unqualified', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
