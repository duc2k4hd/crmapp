<?php

namespace App\Http\Controllers\Marketing;

use App\Domains\Marketing\Services\CampaignService;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignMember;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function __construct(
        private readonly CampaignService $campaignService,
    ) {}

    public function index(): View
    {
        $campaigns = Campaign::query()
            ->withCount(['members', 'attributions'])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('marketing.campaigns.index', [
            'pageTitle' => 'Chiến Dịch Marketing & Attribution | CRM App',
            'campaigns' => $campaigns,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'campaign_type' => ['required', 'in:email,ads,webinar,event,telemarketing,website,facebook,zalo,retention'],
            'objective' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'actual_cost' => ['nullable', 'numeric', 'min:0'],
            'attribution_model' => ['nullable', 'in:first_touch,last_touch'],
        ]);

        $campaign = $this->campaignService->create($validated, $request->user());

        return redirect()->route('campaigns.show', $campaign)
            ->with('status', "Đã tạo Chiến dịch {$campaign->code}.");
    }

    public function show(Campaign $campaign): View
    {
        $campaign->load(['members', 'attributions.order']);

        return view('marketing.campaigns.show', [
            'pageTitle' => "{$campaign->code} | Chiến Dịch Marketing | CRM App",
            'campaign' => $campaign,
            'metrics' => $this->campaignService->calculateMetrics($campaign),
            'leads' => Lead::query()->orderByDesc('id')->limit(50)->get(['id', 'code', 'full_name']),
            'customers' => Customer::query()->whereNull('merged_into_id')->orderByDesc('id')->limit(50)->get(['id', 'code', 'name']),
            'orders' => Order::query()->where('order_status', '!=', 'cancelled')->orderByDesc('id')->limit(50)->get(['id', 'code', 'title', 'pre_tax_total']),
        ]);
    }

    public function addMember(Request $request, Campaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'member_type' => ['required', 'in:lead,customer'],
            'member_id' => ['required', 'integer'],
        ]);

        $this->campaignService->addMember($campaign, $validated['member_type'], (int) $validated['member_id']);

        return back()->with('status', 'Đã thêm thành viên vào chiến dịch.');
    }

    public function unsubscribe(CampaignMember $member): RedirectResponse
    {
        $this->campaignService->unsubscribe($member);

        return back()->with('status', 'Đã ghi nhận hủy đăng ký nhận tin (unsubscribed).');
    }

    public function attributeOrder(Request $request, Campaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'attribution_weight' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ]);

        $order = Order::query()->findOrFail((int) $validated['order_id']);
        $this->campaignService->attributeOrder($campaign, $order, (string) $validated['attribution_weight'], $request->user());

        return back()->with('status', "Đã ghi nhận phân bổ doanh số từ Đơn hàng {$order->code} cho chiến dịch.");
    }
}
