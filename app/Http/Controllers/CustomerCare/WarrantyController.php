<?php

namespace App\Http\Controllers\CustomerCare;

use App\Domains\CustomerCare\Services\CustomerCareService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarrantyController extends Controller
{
    public function __construct(
        private readonly CustomerCareService $careService,
    ) {}

    public function index(Request $request): View
    {
        $serial = trim((string) $request->query('serial', ''));

        $warranties = Warranty::query()
            ->with(['customer', 'product', 'order'])
            ->when($serial !== '', fn ($q) => $q->where('serial_number', 'like', '%'.addcslashes($serial, '%_\\').'%'))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('care.warranties.index', [
            'pageTitle' => 'Quản Lý Bảo Hành & Serial | CRM App',
            'warranties' => $warranties,
            'serial' => $serial,
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
            'products' => Product::query()->where('status', 'active')->orderBy('name')->get(['id', 'sku', 'name', 'warranty_months']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'product_id' => ['required', 'exists:products,id'],
            'serial_number' => ['required', 'string', 'max:100'],
            'delivery_date' => ['required', 'date'],
            'warranty_months' => ['required', 'integer', 'min:1', 'max:120'],
            'policy_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $warranty = $this->careService->issueWarranty($validated, $request->user());

        return redirect()->route('warranties.show', $warranty)
            ->with('status', "Đã cấp Phiếu bảo hành {$warranty->code} (Serial: {$warranty->serial_number}).");
    }

    public function show(Warranty $warranty): View
    {
        $warranty->load(['customer', 'product', 'order', 'claims.handler']);

        return view('care.warranties.show', [
            'pageTitle' => "{$warranty->code} | Bảo Hành | CRM App",
            'warranty' => $warranty,
        ]);
    }

    public function storeClaim(Request $request, Warranty $warranty): RedirectResponse
    {
        $validated = $request->validate(['issue_description' => ['required', 'string', 'max:1000']]);
        $this->careService->createWarrantyClaim($warranty, $validated['issue_description'], $request->user());

        return back()->with('status', 'Đã tiếp nhận yêu cầu bảo hành.');
    }

    public function completeClaim(Request $request, WarrantyClaim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'handling_action' => ['required', 'in:repair,replace,send_supplier,reject'],
            'inspection_result' => ['nullable', 'string', 'max:1000'],
            'replacement_serial_number' => ['nullable', 'string', 'max:100'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->careService->completeWarrantyClaim($claim, $validated, $request->user());

        return back()->with('status', "Đã hoàn tất xử lý yêu cầu bảo hành {$claim->code}.");
    }
}
