<?php

namespace App\Http\Controllers\CrmCore;

use App\Domains\CrmCore\Actions\ClaimLeadPoolAction;
use App\Domains\CrmCore\Services\DuplicateDetectionService;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\LeadPool;
use App\Models\LeadSource;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadPoolController extends Controller
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly DuplicateDetectionService $duplicateDetection,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'full_name', 'received_at', 'priority', 'status'], true)) {
            $sortBy = 'id';
        }

        $query = LeadPool::query()->with(['source', 'assignee']);

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('full_name', 'like', $safeLike)
                    ->orWhere('company_name', 'like', $safeLike)
                    ->orWhere('phone', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $pools = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('crm.lead-pools.index', [
            'pageTitle' => config('crm.titles.lead_pools'),
            'pools' => $pools,
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('name')->get(),
            'search' => $search,
            'status' => $status,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:150', 'required_without:phone'],
            'need_description' => ['nullable', 'string', 'max:2000'],
            'interested_products' => ['nullable', 'string', 'max:255'],
            'source_id' => ['nullable', 'exists:lead_sources,id'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $pool = LeadPool::query()->create([
            'code' => $this->sequenceGenerator->next('lead_pool'),
            'full_name' => trim($validated['full_name']),
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'normalized_phone' => AppFormatter::normalizePhone($validated['phone'] ?? null),
            'email' => $validated['email'] ?? null,
            'normalized_email' => AppFormatter::normalizeEmail($validated['email'] ?? null),
            'need_description' => $validated['need_description'] ?? null,
            'interested_products' => $validated['interested_products'] ?? null,
            'source_id' => $validated['source_id'] ?? null,
            'source_channel' => 'manual',
            'received_at' => now(),
            'owner_id' => $actor->id,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
            'department_id' => $actor->department_id,
            'priority' => $validated['priority'],
            'status' => 'new',
            'notes' => $validated['notes'] ?? null,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$validated['full_name'], $validated['company_name'] ?? null, $validated['phone'] ?? null, $validated['email'] ?? null]))
            ),
        ]);

        $this->auditLogger->log(
            action: 'lead_pool.created',
            entity: $pool,
            newValues: ['code' => $pool->code, 'full_name' => $pool->full_name],
            actor: $actor,
            request: $request,
        );

        return redirect()->route('lead-pools.index')->with('status', "Đã tiếp nhận Ao cơ hội {$pool->code}.");
    }

    public function claim(Request $request, LeadPool $leadPool, ClaimLeadPoolAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $lead = $action->claimToLead($leadPool, $actor);

        return redirect()->route('leads.show', $lead)
            ->with('status', "Đã nhận xử lý {$leadPool->code} và chuyển thành Tiềm năng {$lead->code}.");
    }

    public function cancel(Request $request, LeadPool $leadPool): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:255'],
        ]);

        if (in_array($leadPool->status, ['converted', 'cancelled'], true)) {
            return back()->withErrors(['status' => 'Không thể hủy bản ghi đã chuyển đổi hoặc đã hủy.']);
        }

        $oldStatus = $leadPool->status;
        $leadPool->update([
            'status' => 'cancelled',
            'cancel_reason' => trim($validated['cancel_reason']),
            'updated_by' => $request->user()->id,
            'version' => $leadPool->version + 1,
        ]);

        $this->auditLogger->log(
            action: 'lead_pool.cancelled',
            entity: $leadPool,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'cancelled', 'cancel_reason' => $leadPool->cancel_reason],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã hủy Ao cơ hội {$leadPool->code}.");
    }

    public function ingest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:150', 'required_without:phone'],
            'need_description' => ['nullable', 'string', 'max:2000'],
            'source_channel' => ['nullable', 'string', 'max:64'],
            'campaign_name' => ['nullable', 'string', 'max:150'],
            'idempotency_key' => ['required', 'string', 'max:128'],
        ]);

        $existing = LeadPool::query()->where('idempotency_key', $validated['idempotency_key'])->first();
        if ($existing !== null) {
            return response()->json([
                'idempotent' => true,
                'code' => $existing->code,
                'id' => $existing->id,
            ], 200);
        }

        $pool = LeadPool::query()->create([
            'code' => $this->sequenceGenerator->next('lead_pool'),
            'full_name' => trim($validated['full_name']),
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'normalized_phone' => AppFormatter::normalizePhone($validated['phone'] ?? null),
            'email' => $validated['email'] ?? null,
            'normalized_email' => AppFormatter::normalizeEmail($validated['email'] ?? null),
            'need_description' => $validated['need_description'] ?? null,
            'source_channel' => $validated['source_channel'] ?? 'api',
            'campaign_name' => $validated['campaign_name'] ?? null,
            'received_at' => now(),
            'status' => 'new',
            'priority' => 'normal',
            'idempotency_key' => $validated['idempotency_key'],
            'source_payload' => $validated,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$validated['full_name'], $validated['company_name'] ?? null, $validated['phone'] ?? null, $validated['email'] ?? null]))
            ),
        ]);

        $duplicates = $this->duplicateDetection->checkCustomer(
            $pool->company_name ?? $pool->full_name,
            null,
            $pool->phone,
            $pool->email,
        );

        return response()->json([
            'idempotent' => false,
            'id' => $pool->id,
            'code' => $pool->code,
            'possible_customer_duplicates' => count($duplicates['definite']),
        ], 201);
    }
}
