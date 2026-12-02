<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Finance\Services\ReceivableService;
use App\Http\Controllers\Controller;
use App\Models\Receivable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceivableController extends Controller
{
    public function __construct(
        private readonly ReceivableService $receivableService,
    ) {}

    public function index(Request $request): View
    {
        $customerId = $request->integer('customer_id') ?: null;

        $receivables = Receivable::query()
            ->with(['customer', 'source'])
            ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $aging = $this->receivableService->agingSummary($customerId);

        return view('finance.receivables.index', [
            'pageTitle' => 'Quản Lý Công Nợ & Tuổi Nợ | CRM App',
            'receivables' => $receivables,
            'aging' => $aging,
        ]);
    }

    public function adjust(Request $request, Receivable $receivable): RedirectResponse
    {
        $validated = $request->validate([
            'adjustment_type' => ['required', 'in:increase,decrease,return_offset,writeoff'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->receivableService->adjust(
            $receivable,
            $validated['adjustment_type'],
            (string) $validated['amount'],
            $validated['reason'],
            $request->user(),
        );

        return back()->with('status', "Đã ghi nhận điều chỉnh công nợ cho {$receivable->code}.");
    }
}
