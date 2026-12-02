<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Integration\Services\CsvImportService;
use App\Domains\Integration\Services\SafeCsvExportService;
use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\Order;
use App\Models\Partner;
use App\Models\SalesProject;
use App\Models\WebhookEndpoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IntegrationAndDataController extends Controller
{
    public function __construct(
        private readonly SafeCsvExportService $exportService,
        private readonly CsvImportService $importService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(): View
    {
        return view('admin.integrations.index', [
            'pageTitle' => 'Dữ Liệu (Import/Export), Webhook & Mở Rộng | CRM App',
            'webhooks' => WebhookEndpoint::query()->withCount('deliveries')->orderByDesc('id')->get(),
            'importBatches' => ImportBatch::query()->orderByDesc('id')->limit(10)->get(),
            'projects' => SalesProject::query()->with('customer')->orderByDesc('id')->limit(20)->get(),
            'partners' => Partner::query()->orderByDesc('id')->limit(20)->get(),
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function exportCustomers(Request $request): Response
    {
        $rows = Customer::query()
            ->whereNull('merged_into_id')
            ->orderBy('code')
            ->get(['code', 'name', 'tax_code', 'phone', 'email', 'status'])
            ->map(fn (Customer $c): array => [$c->code, $c->name, $c->tax_code, $c->phone, $c->email, $c->status]);

        $this->auditLogger->log(
            action: 'dlp.csv_exported',
            entity: $request->user(),
            oldValues: null,
            newValues: ['dataset' => 'customers', 'row_count' => $rows->count()],
            actor: $request->user(),
            request: $request,
        );

        $csv = $this->exportService->buildCsv(['Mã KH', 'Tên Khách Hàng', 'MST', 'Điện Thoại', 'Email', 'Trạng Thái'], $rows);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="crmapp-customers-'.now()->format('Ymd').'.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportOrders(Request $request): Response
    {
        $rows = Order::query()
            ->orderByDesc('id')
            ->get(['code', 'order_date', 'customer_name_snapshot', 'grand_total', 'order_status', 'payment_status'])
            ->map(fn (Order $o): array => [$o->code, $o->order_date?->toDateString(), $o->customer_name_snapshot, $o->grand_total, $o->order_status, $o->payment_status]);

        $this->auditLogger->log(
            action: 'dlp.csv_exported',
            entity: $request->user(),
            oldValues: null,
            newValues: ['dataset' => 'orders', 'row_count' => $rows->count()],
            actor: $request->user(),
            request: $request,
        );

        $csv = $this->exportService->buildCsv(['Mã Đơn', 'Ngày Đặt', 'Khách Hàng', 'Tổng Tiền', 'TT Đơn', 'TT Thanh Toán'], $rows);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="crmapp-orders-'.now()->format('Ymd').'.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function importCustomers(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'csv_text' => ['required', 'string', 'max:200000'],
        ]);

        $batch = $this->importService->importCustomersCsv($validated['csv_text'], 'manual-paste.csv', $request->user());

        return back()->with('status', "Hoàn tất Import {$batch->code}: nhập {$batch->imported_rows}/{$batch->total_rows} khách hàng (bỏ qua trùng: {$batch->skipped_rows}).");
    }

    public function storeWebhook(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'target_url' => ['required', 'url', 'max:500'],
            'event' => ['required', 'string', 'max:80'],
        ]);

        WebhookEndpoint::query()->create([
            'name' => trim($validated['name']),
            'target_url' => trim($validated['target_url']),
            'secret_encrypted' => 'whsec_'.Str::random(32),
            'subscribed_events' => [$validated['event']],
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Đã đăng ký Webhook Endpoint mới (đã sinh bí mật ký HMAC-SHA256).');
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'customer_id' => ['required', 'exists:customers,id'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        SalesProject::query()->create([
            'code' => 'DA-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(5)),
            'name' => trim($validated['name']),
            'customer_id' => (int) $validated['customer_id'],
            'estimated_budget' => number_format((float) ($validated['estimated_budget'] ?? 0), 2, '.', ''),
            'status' => 'active',
            'owner_id' => $request->user()->id,
        ]);

        return back()->with('status', 'Đã tạo Dự án bán hàng mới.');
    }

    public function storePartner(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'partner_type' => ['required', 'in:supplier,distributor,partner,competitor'],
            'name' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        Partner::query()->create([
            'code' => 'DT-'.strtoupper(Str::random(6)),
            'partner_type' => $validated['partner_type'],
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Đã thêm Đối tác / Nhà cung cấp.');
    }
}
