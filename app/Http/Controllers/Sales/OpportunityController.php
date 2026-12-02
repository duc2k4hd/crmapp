<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Sales\Actions\MoveOpportunityStageAction;
use App\Domains\Sales\Actions\ReopenOpportunityAction;
use App\Domains\Sales\Services\OpportunityForecastService;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Opportunity;
use App\Models\OpportunityStageHistory;
use App\Models\PipelineStage;
use App\Models\SalesPipeline;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpportunityController extends Controller
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly OpportunityForecastService $forecastService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $pipelineId = $request->integer('pipeline_id') ?: null;
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'name', 'official_value', 'weighted_value', 'expected_close_date', 'status'], true)) {
            $sortBy = 'id';
        }

        $query = Opportunity::query()->with(['customer', 'stage', 'pipeline', 'owner']);

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where('code', 'like', $safeLike)
                    ->orWhere('name', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($pipelineId !== null) {
            $query->where('pipeline_id', $pipelineId);
        }

        $opportunities = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        $openSummary = Opportunity::query()
            ->where('status', 'open')
            ->selectRaw('COUNT(*) as total_open, COALESCE(SUM(official_value), 0) as total_pipeline, COALESCE(SUM(weighted_value), 0) as total_forecast')
            ->first();

        return view('sales.opportunities.index', [
            'pageTitle' => config('crm.titles.opportunities'),
            'opportunities' => $opportunities,
            'pipelines' => SalesPipeline::query()->where('is_active', true)->orderByDesc('is_default')->get(),
            'openSummary' => $openSummary,
            'search' => $search,
            'status' => $status,
            'pipelineId' => $pipelineId,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function kanban(Request $request): View
    {
        $pipelines = SalesPipeline::query()->where('is_active', true)->orderByDesc('is_default')->get();
        $selectedPipelineId = $request->integer('pipeline_id') ?: ($pipelines->first()?->id ?? 0);

        $pipeline = SalesPipeline::query()
            ->with(['stages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->findOrFail($selectedPipelineId);

        $opportunities = Opportunity::query()
            ->with(['customer', 'owner'])
            ->where('pipeline_id', $pipeline->id)
            ->orderByDesc('updated_at')
            ->get()
            ->groupBy('stage_id');

        return view('sales.opportunities.kanban', [
            'pageTitle' => 'Kanban Cơ Hội Bán Hàng | CRM App',
            'pipelines' => $pipelines,
            'pipeline' => $pipeline,
            'opportunitiesByStage' => $opportunities,
        ]);
    }

    public function create(Request $request): View
    {
        $pipelines = SalesPipeline::query()->where('is_active', true)->with('stages')->orderByDesc('is_default')->get();
        $defaultPipeline = $pipelines->first();
        $firstStage = $defaultPipeline?->stages->firstWhere('forecast_category', 'open');

        return view('sales.opportunities.form', [
            'pageTitle' => 'Thêm Cơ Hội Bán Hàng | CRM App',
            'opportunity' => new Opportunity([
                'pipeline_id' => $defaultPipeline?->id,
                'stage_id' => $firstStage?->id,
                'official_value' => 0,
                'win_probability' => $firstStage?->default_probability ?? 10,
                'customer_id' => $request->integer('customer_id') ?: null,
            ]),
            'pipelines' => $pipelines,
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
            'contacts' => Contact::query()->orderBy('full_name')->get(['id', 'code', 'full_name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'customer_id' => ['required', 'exists:customers,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'pipeline_id' => ['required', 'exists:sales_pipelines,id'],
            'stage_id' => ['required', 'exists:pipeline_stages,id'],
            'official_value' => ['required', 'numeric', 'min:0'],
            'win_probability' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'expected_close_date' => ['nullable', 'date'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'need_summary' => ['nullable', 'string', 'max:2000'],
            'interested_products' => ['nullable', 'string', 'max:255'],
            'competitors_summary' => ['nullable', 'string', 'max:255'],
            'next_action' => ['nullable', 'string', 'max:255'],
            'next_care_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $stage = PipelineStage::query()
            ->where('pipeline_id', $validated['pipeline_id'])
            ->findOrFail($validated['stage_id']);

        /** @var User $actor */
        $actor = $request->user();
        $customer = Customer::query()->findOrFail($validated['customer_id']);
        $probability = isset($validated['win_probability']) && $validated['win_probability'] !== ''
            ? (string) $validated['win_probability']
            : (string) $stage->default_probability;

        $officialValue = (string) $validated['official_value'];
        $weighted = $this->forecastService->calculateWeightedValue($officialValue, $probability);

        $opportunity = Opportunity::query()->create([
            ...$validated,
            'code' => $this->sequenceGenerator->next('opportunity'),
            'expected_value' => $officialValue,
            'official_value' => $officialValue,
            'value_source' => 'manual',
            'win_probability' => $probability,
            'weighted_value' => $weighted,
            'status' => $stage->forecast_category === 'won' ? 'won' : ($stage->forecast_category === 'lost' ? 'lost' : 'open'),
            'stage_entered_at' => now(),
            'owner_id' => $actor->id,
            'assigned_to' => $actor->id,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
            'department_id' => $actor->department_id,
            'search_text_ascii' => AppFormatter::toAsciiSearchText($validated['name'].' '.$customer->name),
        ]);

        OpportunityStageHistory::query()->create([
            'opportunity_id' => $opportunity->id,
            'from_stage_id' => null,
            'to_stage_id' => $stage->id,
            'from_status' => null,
            'to_status' => $opportunity->status,
            'changed_by' => $actor->id,
            'changed_at' => now(),
            'duration_seconds_in_previous_stage' => 0,
            'value_at_change' => $opportunity->official_value,
            'reason' => 'Khởi tạo cơ hội mới',
        ]);

        $this->auditLogger->log(
            action: 'opportunity.created',
            entity: $opportunity,
            newValues: ['code' => $opportunity->code, 'name' => $opportunity->name, 'official_value' => $officialValue],
            actor: $actor,
            request: $request,
        );

        return redirect()->route('opportunities.show', $opportunity)->with('status', "Đã tạo Cơ hội {$opportunity->code}.");
    }

    public function show(Opportunity $opportunity): View
    {
        $opportunity->load([
            'customer',
            'contact',
            'sourceLead',
            'pipeline.stages',
            'stage',
            'owner',
            'stageHistories.fromStage',
            'stageHistories.toStage',
            'stageHistories.changer',
            'activities.assignee',
        ]);

        return view('sales.opportunities.show', [
            'pageTitle' => "{$opportunity->name} | Cơ Hội | CRM App",
            'opportunity' => $opportunity,
        ]);
    }

    public function moveStage(
        Request $request,
        Opportunity $opportunity,
        MoveOpportunityStageAction $action,
    ): RedirectResponse|JsonResponse {
        $validated = $request->validate([
            'stage_id' => ['required', 'exists:pipeline_stages,id'],
            'reason' => ['nullable', 'string', 'max:255'],
            'close_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetStage = PipelineStage::query()->findOrFail((int) $validated['stage_id']);
        /** @var User $actor */
        $actor = $request->user();

        $updated = $action->execute(
            $opportunity,
            $targetStage,
            $actor,
            $validated['reason'] ?? null,
            $validated['close_note'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $updated->id,
                'stage_id' => $updated->stage_id,
                'status' => $updated->status,
                'weighted_value' => AppFormatter::money($updated->weighted_value),
            ]);
        }

        return back()->with('status', "Đã chuyển cơ hội {$updated->code} sang giai đoạn \"{$targetStage->name}\".");
    }

    public function reopen(
        Request $request,
        Opportunity $opportunity,
        ReopenOpportunityAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'stage_id' => ['nullable', 'exists:pipeline_stages,id'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $action->execute(
            $opportunity,
            $validated['reason'],
            $actor,
            isset($validated['stage_id']) ? (int) $validated['stage_id'] : null,
        );

        return back()->with('status', "Đã mở lại cơ hội {$opportunity->code}.");
    }
}
