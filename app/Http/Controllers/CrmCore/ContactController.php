<?php

namespace App\Http\Controllers\CrmCore;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'full_name', 'status', 'created_at'], true)) {
            $sortBy = 'id';
        }

        $query = Contact::query()->with(['customers', 'owner']);

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('full_name', 'like', $safeLike)
                    ->orWhere('phone', 'like', $safeLike)
                    ->orWhere('work_email', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $contacts = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('crm.contacts.index', [
            'pageTitle' => config('crm.titles.contacts'),
            'contacts' => $contacts,
            'search' => $search,
            'status' => $status,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function create(Request $request): View
    {
        $customers = Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']);

        return view('crm.contacts.form', [
            'pageTitle' => 'Thêm Liên Hệ | CRM App',
            'contact' => new Contact(['status' => 'active']),
            'customers' => $customers,
            'preselectedCustomerId' => $request->integer('customer_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'salutation' => ['nullable', 'string', 'max:32'],
            'full_name' => ['required', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'department_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'work_email' => ['nullable', 'email', 'max:150'],
            'personal_email' => ['nullable', 'email', 'max:150'],
            'decision_role' => ['nullable', 'string', 'max:64'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'is_representative' => ['nullable', 'boolean'],
            'is_invoice_recipient' => ['nullable', 'boolean'],
            'is_delivery_recipient' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $contact = Contact::query()->create([
            'code' => $this->sequenceGenerator->next('contact'),
            'salutation' => $validated['salutation'] ?? null,
            'full_name' => trim($validated['full_name']),
            'job_title' => $validated['job_title'] ?? null,
            'department_name' => $validated['department_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'normalized_phone' => AppFormatter::normalizePhone($validated['phone'] ?? null),
            'work_email' => $validated['work_email'] ?? null,
            'normalized_work_email' => AppFormatter::normalizeEmail($validated['work_email'] ?? null),
            'personal_email' => $validated['personal_email'] ?? null,
            'normalized_personal_email' => AppFormatter::normalizeEmail($validated['personal_email'] ?? null),
            'decision_role' => $validated['decision_role'] ?? null,
            'owner_id' => $actor->id,
            'assigned_to' => $actor->id,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
            'department_id' => $actor->department_id,
            'status' => 'active',
            'notes' => $validated['notes'] ?? null,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$validated['full_name'], $validated['phone'] ?? null, $validated['work_email'] ?? null]))
            ),
        ]);

        if (! empty($validated['customer_id'])) {
            $contact->customers()->attach((int) $validated['customer_id'], [
                'is_primary' => true,
                'is_representative' => $request->boolean('is_representative'),
                'is_invoice_recipient' => $request->boolean('is_invoice_recipient'),
                'is_delivery_recipient' => $request->boolean('is_delivery_recipient'),
                'employment_status' => 'active',
            ]);
        }

        $this->auditLogger->log(
            action: 'contact.created',
            entity: $contact,
            newValues: ['code' => $contact->code, 'full_name' => $contact->full_name],
            actor: $actor,
            request: $request,
        );

        return redirect()->route('contacts.show', $contact)->with('status', "Đã tạo Liên hệ {$contact->code}.");
    }

    public function show(Contact $contact): View
    {
        $contact->load(['customers', 'owner']);

        return view('crm.contacts.show', [
            'pageTitle' => "{$contact->full_name} | Liên Hệ | CRM App",
            'contact' => $contact,
        ]);
    }

    public function markResigned(Request $request, Contact $contact, Customer $customer): RedirectResponse
    {
        $contact->customers()->updateExistingPivot($customer->id, [
            'employment_status' => 'resigned',
            'ended_at' => now(config('crm.business_timezone'))->toDateString(),
            'is_primary' => false,
        ]);

        $this->auditLogger->log(
            action: 'contact.marked_resigned',
            entity: $contact,
            newValues: ['customer_id' => $customer->id, 'employment_status' => 'resigned'],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã ghi nhận {$contact->full_name} nghỉ việc tại {$customer->name} (giữ nguyên lịch sử).");
    }
}
