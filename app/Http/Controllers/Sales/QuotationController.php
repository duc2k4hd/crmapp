<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Sales\Actions\SaveQuotationAction;
use App\Domains\Sales\Services\QuotationLifecycleService;
use App\Domains\Sales\Services\QuotationRevisionDiffService;
use App\Domains\System\Services\AppSettingsService;
use App\Domains\System\Services\DataScopeService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Opportunity;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationRevision;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function __construct(
        private readonly SaveQuotationAction $saveAction,
        private readonly QuotationLifecycleService $lifecycleService,
        private readonly QuotationRevisionDiffService $diffService,
        private readonly AppSettingsService $settingsService,
        private readonly DataScopeService $dataScope,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'quotation_date', 'valid_until', 'grand_total', 'lifecycle_status'], true)) {
            $sortBy = 'id';
        }

        $query = $this->dataScope->applyScope(
            Quotation::query()->with(['customer', 'owner']),
            $request->user()
        );

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($b) use ($safeLike, $asciiLike): void {
                $b->where('code', 'like', $safeLike)
                    ->orWhere('title', 'like', $safeLike)
                    ->orWhere('customer_name_snapshot', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($status !== '') {
            $query->where('lifecycle_status', $status);
        }

        $quotations = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('sales.quotations.index', [
            'pageTitle' => config('crm.titles.quotations'),
            'quotations' => $quotations,
            'search' => $search,
            'status' => $status,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function create(Request $request): View
    {
        $validDays = (int) $this->settingsService->get('sales', 'quotation_valid_days', 15);
        $today = now(config('crm.business_timezone'));

        $customerId = $request->integer('customer_id') ?: null;
        $opportunityId = $request->integer('opportunity_id') ?: null;

        if ($opportunityId && ! $customerId) {
            $opp = Opportunity::query()->find($opportunityId);
            $customerId = $opp?->customer_id;
        }

        return view('sales.quotations.form', [
            'pageTitle' => 'Lập Báo Giá Mới | CRM App',
            'quotation' => new Quotation([
                'customer_id' => $customerId,
                'opportunity_id' => $opportunityId,
                'quotation_date' => $today->toDateString(),
                'valid_until' => $today->copy()->addDays($validDays)->toDateString(),
                'currency_code' => 'VND',
                'exchange_rate' => '1',
                'tax_inclusive' => false,
                'order_discount_type' => 'fixed',
                'order_discount_value' => 0,
                'shipping_fee' => 0,
            ]),
            'initialLines' => [],
            'customers' => Customer::query()->whereNull('merged_into_id')->with('contacts')->orderBy('name')->get(['id', 'code', 'name']),
            'opportunities' => Opportunity::query()->where('status', 'open')->orderByDesc('id')->limit(100)->get(['id', 'code', 'name', 'customer_id']),
            'products' => Product::query()->with(['baseUnit', 'brand'])->where('status', 'active')->orderBy('name')->limit(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRequest($request);
        /** @var User $actor */
        $actor = $request->user();

        $quotation = $this->saveAction->execute($validated['header'], $validated['lines'], $actor);

        return redirect()->route('quotations.show', $quotation)
            ->with('status', "Đã tạo Báo giá {$quotation->code} (Phiên bản {$quotation->revision_number}).");
    }

    public function show(Request $request, Quotation $quotation): View
    {
        $this->dataScope->authorizeRecord($request->user(), $quotation);

        $quotation->load([
            'customer',
            'contact',
            'opportunity',
            'owner',
            'approver',
            'currentLines',
            'revisions.creator',
        ]);

        $diff = null;
        $compareFromId = $request->integer('compare_from');
        $compareToId = $request->integer('compare_to');

        if ($compareFromId && $compareToId) {
            $revFrom = QuotationRevision::query()->where('quotation_id', $quotation->id)->find($compareFromId);
            $revTo = QuotationRevision::query()->where('quotation_id', $quotation->id)->find($compareToId);
            if ($revFrom && $revTo) {
                $diff = $this->diffService->compare($revFrom, $revTo);
            }
        }

        return view('sales.quotations.show', [
            'pageTitle' => "{$quotation->code} | Báo Giá | CRM App",
            'quotation' => $quotation,
            'diff' => $diff,
            'shareUrl' => session('generated_share_url'),
        ]);
    }

    public function edit(Request $request, Quotation $quotation): View
    {
        $this->dataScope->authorizeRecord($request->user(), $quotation);

        $quotation->load(['currentLines']);

        $initialLines = $quotation->currentLines->map(fn ($line): array => [
            'product_id' => $line->product_id,
            'product_sku_snapshot' => $line->product_sku_snapshot,
            'product_name_snapshot' => $line->product_name_snapshot,
            'unit_id' => $line->unit_id,
            'unit_name_snapshot' => $line->unit_name_snapshot,
            'quantity' => (string) (float) $line->quantity,
            'unit_price' => (string) (float) $line->unit_price,
            'discount_type' => $line->discount_type,
            'discount_value' => (string) (float) $line->discount_value,
            'tax_type' => $line->tax_type,
            'tax_rate' => (string) (float) $line->tax_rate,
            'is_gift' => $line->is_gift,
            'delivery_time' => $line->delivery_time,
            'note' => $line->note,
        ])->values()->all();

        return view('sales.quotations.form', [
            'pageTitle' => "Chỉnh Sửa {$quotation->code} | CRM App",
            'quotation' => $quotation,
            'initialLines' => $initialLines,
            'customers' => Customer::query()->whereNull('merged_into_id')->with('contacts')->orderBy('name')->get(['id', 'code', 'name']),
            'opportunities' => Opportunity::query()->orderByDesc('id')->limit(100)->get(['id', 'code', 'name', 'customer_id']),
            'products' => Product::query()->with(['baseUnit', 'brand'])->where('status', 'active')->orderBy('name')->limit(100)->get(),
        ]);
    }

    public function update(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->dataScope->authorizeRecord($request->user(), $quotation);

        $validated = $this->validateRequest($request);
        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->saveAction->execute(
            $validated['header'],
            $validated['lines'],
            $actor,
            $quotation,
            (string) $request->input('revision_reason', '') ?: null,
        );

        return redirect()->route('quotations.show', $updated)
            ->with('status', "Đã lưu Báo giá {$updated->code} (Phiên bản hiện hành: v{$updated->revision_number}).");
    }

    public function submitApproval(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->lifecycleService->submitApproval($quotation, $request->user());

        return back()->with('status', 'Đã gửi phê duyệt báo giá.');
    }

    public function approve(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->lifecycleService->approve($quotation, $request->user());

        return back()->with('status', 'Đã phê duyệt báo giá.');
    }

    public function rejectApproval(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->lifecycleService->rejectApproval($quotation, $validated['reason'], $request->user());

        return back()->with('status', 'Đã từ chối phê duyệt báo giá.');
    }

    public function send(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->lifecycleService->markSent($quotation, $request->user());

        return back()->with('status', 'Đã đánh dấu gửi báo giá cho khách hàng.');
    }

    public function accept(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->lifecycleService->markAccepted($quotation, $request->user());

        return back()->with('status', 'Đã xác nhận khách hàng chấp nhận báo giá.');
    }

    public function rejectCustomer(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->lifecycleService->markCustomerRejected($quotation, $request->input('reason'), $request->user());

        return back()->with('status', 'Đã ghi nhận khách hàng từ chối báo giá.');
    }

    public function createShareLink(Request $request, Quotation $quotation): RedirectResponse
    {
        $token = $this->lifecycleService->generateShareLink($quotation, $request->user());

        return back()
            ->with('generated_share_url', route('quotations.public', ['token' => $token]))
            ->with('status', 'Đã tạo liên kết xem báo giá bảo mật.');
    }

    public function revokeShareLink(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->lifecycleService->revokeShareLink($quotation, $request->user());

        return back()->with('status', 'Đã thu hồi liên kết chia sẻ báo giá.');
    }

    public function print(Quotation $quotation): View
    {
        $quotation->load(['customer', 'contact', 'owner', 'currentLines']);

        return view('sales.quotations.print', [
            'pageTitle' => "In Báo Giá {$quotation->code} | CRM App",
            'quotation' => $quotation,
            'company' => $this->settingsService->getGroup('company'),
        ]);
    }

    /**
     * @return array{header: array<string, mixed>, lines: list<array<string, mixed>>}
     */
    private function validateRequest(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'customer_id' => ['required', 'exists:customers,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:quotation_date'],
            'currency_code' => ['required', 'string', 'in:VND,USD'],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'order_discount_type' => ['nullable', 'in:fixed,percent'],
            'order_discount_value' => ['nullable', 'numeric', 'min:0'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'billing_address_snapshot' => ['nullable', 'string', 'max:500'],
            'shipping_address_snapshot' => ['nullable', 'string', 'max:500'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'delivery_terms' => ['nullable', 'string', 'max:1000'],
            'delivery_lead_time' => ['nullable', 'string', 'max:120'],
            'warranty_terms' => ['nullable', 'string', 'max:1000'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['nullable', 'exists:products,id'],
            'lines.*.product_name_snapshot' => ['required', 'string', 'max:200'],
            'lines.*.product_sku_snapshot' => ['nullable', 'string', 'max:64'],
            'lines.*.unit_id' => ['nullable', 'exists:product_units,id'],
            'lines.*.unit_name_snapshot' => ['nullable', 'string', 'max:64'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.discount_type' => ['nullable', 'in:percent,fixed'],
            'lines.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'lines.*.tax_type' => ['nullable', 'in:taxable,exempt,non_taxable'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.is_gift' => ['nullable', 'boolean'],
            'lines.*.delivery_time' => ['nullable', 'string', 'max:100'],
            'lines.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        $lines = $validated['lines'];
        unset($validated['lines']);
        $validated['tax_inclusive'] = $request->boolean('tax_inclusive');

        return [
            'header' => $validated,
            'lines' => array_values($lines),
        ];
    }
}
