<?php

namespace App\Http\Controllers\CustomerCare;

use App\Domains\CustomerCare\Services\CustomerCareService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function __construct(
        private readonly CustomerCareService $careService,
    ) {}

    public function index(): View
    {
        return view('care.tickets.index', [
            'pageTitle' => 'Hỗ Trợ Khách Hàng (Ticket & SLA) | CRM App',
            'tickets' => SupportTicket::query()->with(['customer', 'assignee'])->orderByDesc('id')->paginate(25),
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'ticket_type' => ['nullable', 'string', 'max:32'],
            'serial_number' => ['nullable', 'string', 'max:100'],
        ]);

        $ticket = $this->careService->createTicket($validated, $request->user());

        return redirect()->route('support-tickets.show', $ticket)
            ->with('status', "Đã tiếp nhận Ticket {$ticket->code}.");
    }

    public function show(SupportTicket $supportTicket): View
    {
        $supportTicket->load(['customer', 'assignee', 'messages.sender']);

        return view('care.tickets.show', [
            'pageTitle' => "{$supportTicket->code} | Hỗ Trợ | CRM App",
            'ticket' => $supportTicket,
        ]);
    }

    public function reply(Request $request, SupportTicket $supportTicket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'is_internal_note' => ['nullable', 'boolean'],
        ]);

        $this->careService->replyTicket(
            $supportTicket,
            $validated['body'],
            $request->boolean('is_internal_note'),
            $request->user(),
        );

        return back()->with('status', 'Đã gửi phản hồi trên ticket.');
    }

    public function resolve(Request $request, SupportTicket $supportTicket): RedirectResponse
    {
        $validated = $request->validate(['resolution_summary' => ['required', 'string', 'max:1000']]);
        $this->careService->resolveTicket($supportTicket, $validated['resolution_summary'], $request->user());

        return back()->with('status', "Đã giải quyết Ticket {$supportTicket->code}.");
    }

    public function reopen(Request $request, SupportTicket $supportTicket): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->careService->reopenTicket($supportTicket, $validated['reason'], $request->user());

        return back()->with('status', "Đã mở lại Ticket {$supportTicket->code}.");
    }
}
