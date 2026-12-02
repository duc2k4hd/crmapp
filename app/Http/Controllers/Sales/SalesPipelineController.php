<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\PipelineStage;
use App\Models\SalesPipeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesPipelineController extends Controller
{
    public function index(): View
    {
        $pipelines = SalesPipeline::query()
            ->with(['stages' => fn ($q) => $q->orderBy('sort_order')])
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('sales.pipelines.index', [
            'pageTitle' => 'Quy Trình Bán Hàng | CRM App',
            'pipelines' => $pipelines,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:sales_pipelines,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        SalesPipeline::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_default' => false,
            'is_active' => true,
        ]);

        return back()->with('status', 'Đã tạo quy trình bán hàng mới.');
    }

    public function storeStage(Request $request, SalesPipeline $pipeline): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:99'],
            'color' => ['nullable', 'string', 'max:16'],
            'default_probability' => ['required', 'numeric', 'min:0', 'max:100'],
            'forecast_category' => ['required', 'in:open,won,lost'],
            'max_days_in_stage' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        PipelineStage::query()->create([
            'pipeline_id' => $pipeline->id,
            'name' => trim($validated['name']),
            'sort_order' => (int) $validated['sort_order'],
            'color' => $validated['color'] ?: '#2563EB',
            'default_probability' => $validated['default_probability'],
            'forecast_category' => $validated['forecast_category'],
            'max_days_in_stage' => $validated['max_days_in_stage'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Đã thêm giai đoạn vào quy trình '.$pipeline->name.'.');
    }
}
