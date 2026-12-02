<?php

namespace App\Http\Controllers\Sales;

use App\Domains\System\Services\AppSettingsService;
use App\Http\Controllers\Controller;
use App\Models\Quotation;
use Illuminate\View\View;

class PublicQuotationShareController extends Controller
{
    public function __construct(private readonly AppSettingsService $settingsService) {}

    public function show(string $token): View
    {
        $hash = hash('sha256', $token);

        $quotation = Quotation::query()
            ->with(['currentLines', 'owner'])
            ->where('share_token_hash', $hash)
            ->first();

        if (
            $quotation === null
            || ($quotation->share_expires_at !== null && $quotation->share_expires_at->isPast())
        ) {
            abort(404);
        }

        return view('sales.quotations.print', [
            'pageTitle' => "Báo Giá {$quotation->code} | CRM App",
            'quotation' => $quotation,
            'company' => $this->settingsService->getGroup('company'),
            'isPublicShare' => true,
        ]);
    }
}
