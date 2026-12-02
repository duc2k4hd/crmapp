<?php

namespace App\Http\Controllers\CustomerCare;

use App\Domains\CustomerCare\Services\CustomerCareService;
use App\Http\Controllers\Controller;
use App\Models\CareCard;
use App\Models\ConsultationCard;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CareCardController extends Controller
{
    public function __construct(
        private readonly CustomerCareService $careService,
    ) {}

    public function index(): View
    {
        return view('care.care-cards.index', [
            'pageTitle' => 'Chăm Sóc Khách Hàng & Tư Vấn | CRM App',
            'careCards' => CareCard::query()->with(['customer', 'assignee'])->orderByDesc('id')->paginate(20),
            'consultations' => ConsultationCard::query()->with(['customer', 'careCard'])->orderByDesc('id')->limit(20)->get(),
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function storeCareCard(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'care_type' => ['required', 'in:post_purchase,periodic,vip,inactive,warranty_expiring,other'],
            'objective' => ['required', 'string', 'max:255'],
            'next_care_date' => ['nullable', 'date'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'trigger_event_key' => ['nullable', 'string', 'max:120'],
        ]);

        $this->careService->createCareCard($validated, $request->user());

        return back()->with('status', 'Đã tạo Thẻ chăm sóc khách hàng.');
    }

    public function completeCareCard(Request $request, CareCard $careCard): RedirectResponse
    {
        $validated = $request->validate(['outcome' => ['required', 'string', 'max:500']]);
        $this->careService->completeCareCard($careCard, $validated['outcome'], $request->user());

        return back()->with('status', "Đã hoàn tất Thẻ chăm sóc {$careCard->code}.");
    }

    public function storeConsultation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'care_card_id' => ['nullable', 'exists:care_cards,id'],
            'consultation_type' => ['nullable', 'string', 'max:32'],
            'subject' => ['required', 'string', 'max:200'],
            'requirements' => ['nullable', 'string', 'max:1000'],
            'solution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->careService->createConsultationCard($validated, $request->user());

        return back()->with('status', 'Đã tạo Phiếu tư vấn khách hàng.');
    }
}
