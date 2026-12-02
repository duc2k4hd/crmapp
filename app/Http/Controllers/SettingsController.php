<?php

namespace App\Http\Controllers;

use App\Domains\System\Services\AppSettingsService;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\NumberSequence;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const GROUPS = [
        'company' => 'Thông Tin Doanh Nghiệp',
        'branding' => 'Nhận Diện & Thương Hiệu',
        'sales' => 'Bán Hàng & Tài Chính',
        'crm' => 'Quy Trình CRM',
        'sequences' => 'Quy Tắc Sinh Mã',
        'system' => 'Hệ Thống',
        'ui' => 'Giao Diện Cá Nhân',
    ];

    public function __construct(
        private readonly AppSettingsService $settingsService,
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request, string $group = 'company'): View
    {
        $activeGroup = array_key_exists($group, self::GROUPS) ? $group : 'company';
        /** @var User $user */
        $user = $request->user();

        $values = $activeGroup === 'ui'
            ? $this->getUserUiSettings($user)
            : ($activeGroup === 'sequences' ? [] : $this->settingsService->getGroup($activeGroup));

        $sequences = $activeGroup === 'sequences'
            ? NumberSequence::query()
                ->orderBy('scope_key')
                ->get()
                ->map(function (NumberSequence $sequence): array {
                    return [
                        'model' => $sequence,
                        'preview' => $this->sequenceGenerator->preview($sequence),
                    ];
                })
            : collect();

        return view('settings.index', [
            'pageTitle' => config('crm.titles.settings'),
            'groups' => self::GROUPS,
            'activeGroup' => $activeGroup,
            'values' => $values,
            'sequences' => $sequences,
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        if (! array_key_exists($group, self::GROUPS)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();

        if ($group === 'ui') {
            $validated = $request->validate([
                'compact_mode' => ['nullable', 'boolean'],
                'sidebar_collapsed' => ['nullable', 'boolean'],
                'default_page' => ['required', 'string', 'in:dashboard,audit-logs,settings,security'],
            ]);

            $userSetting = UserSetting::query()->firstOrCreate(['user_id' => $user->id]);
            $oldValues = $userSetting->only(['compact_mode', 'sidebar_collapsed', 'default_page']);

            $userSetting->update([
                'compact_mode' => $request->boolean('compact_mode'),
                'sidebar_collapsed' => $request->boolean('sidebar_collapsed'),
                'default_page' => $validated['default_page'],
            ]);

            $this->auditLogger->log(
                action: 'user_settings.updated',
                entity: $userSetting,
                oldValues: $oldValues,
                newValues: $userSetting->only(['compact_mode', 'sidebar_collapsed', 'default_page']),
                actor: $user,
                request: $request,
            );

            return back()->with('status', 'Đã lưu cài đặt giao diện cá nhân.');
        }

        $payload = match ($group) {
            'company' => $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'short_name' => ['nullable', 'string', 'max:30'],
                'tax_code' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:300'],
                'hotline' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:120'],
                'website' => ['nullable', 'url', 'max:200'],
                'representative' => ['nullable', 'string', 'max:120'],
            ]),
            'branding' => $this->validateAndStoreBrandingSettings($request),
            'sales' => $this->validateSalesSettings($request),
            'crm' => $request->validate([
                'business_timezone' => ['required', 'string', 'timezone:all'],
                'date_format' => ['required', 'string', 'in:d/m/Y,Y-m-d'],
                'week_starts_on' => ['required', 'string', 'in:monday,sunday'],
            ]),
            'system' => $request->validate([
                'audit_retention_days' => ['required', 'integer', 'min:30', 'max:3650'],
                'backup_retention_days' => ['required', 'integer', 'min:7', 'max:3650'],
            ]),
            default => [],
        };

        $this->settingsService->updateGroup($group, $payload, $user);

        return back()->with('status', 'Đã cập nhật cấu hình nhóm '.self::GROUPS[$group].'.');
    }

    public function updateSequence(Request $request, NumberSequence $sequence): RedirectResponse
    {
        $validated = $request->validate([
            'prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/i'],
            'padding' => ['required', 'integer', 'min:3', 'max:10'],
            'include_year' => ['nullable', 'boolean'],
        ]);

        $oldValues = $sequence->only(['prefix', 'padding', 'include_year']);

        $sequence->update([
            'prefix' => strtoupper(trim($validated['prefix'])),
            'padding' => (int) $validated['padding'],
            'include_year' => $request->boolean('include_year'),
        ]);

        $this->auditLogger->log(
            action: 'number_sequence.updated',
            entity: $sequence,
            oldValues: $oldValues,
            newValues: $sequence->only(['prefix', 'padding', 'include_year']),
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã cập nhật quy tắc sinh mã {$sequence->scope_key}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAndStoreBrandingSettings(Request $request): array
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:80'],
            'site_title' => ['required', 'string', 'max:160'],
            'login_subtitle' => ['nullable', 'string', 'max:160'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'print_footer_note' => ['nullable', 'string', 'max:300'],
            'system_announcement' => ['nullable', 'string', 'max:300'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,ico,svg,webp,jpg,jpeg', 'max:2048'],
            'logo_file' => ['nullable', 'file', 'mimes:png,svg,webp,jpg,jpeg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $current = $this->settingsService->getGroup('branding');
        $brandingDir = public_path('assets/branding');
        if (! is_dir($brandingDir)) {
            mkdir($brandingDir, 0755, true);
        }

        $faviconPath = (string) ($current['favicon_path'] ?? 'assets/branding/favicon.png');
        if ($request->hasFile('favicon_file')) {
            $file = $request->file('favicon_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'favicon-'.time().'.'.$ext;
            $file->move($brandingDir, $filename);
            $faviconPath = 'assets/branding/'.$filename;
        }

        $logoPath = (string) ($current['logo_path'] ?? '');
        if ($request->boolean('remove_logo')) {
            $logoPath = '';
        } elseif ($request->hasFile('logo_file')) {
            $file = $request->file('logo_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'logo-'.time().'.'.$ext;
            $file->move($brandingDir, $filename);
            $logoPath = 'assets/branding/'.$filename;
        }

        return [
            'app_name' => trim($validated['app_name']),
            'site_title' => trim($validated['site_title']),
            'login_subtitle' => trim((string) ($validated['login_subtitle'] ?? '')),
            'primary_color' => strtoupper($validated['primary_color']),
            'print_footer_note' => trim((string) ($validated['print_footer_note'] ?? '')),
            'system_announcement' => trim((string) ($validated['system_announcement'] ?? '')),
            'favicon_path' => $faviconPath,
            'logo_path' => $logoPath,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSalesSettings(Request $request): array
    {
        $validated = $request->validate([
            'default_currency' => ['required', 'string', 'in:VND,USD'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'quotation_valid_days' => ['required', 'integer', 'min:1', 'max:365'],
            'sales_recognition_basis' => ['required', 'string', 'in:pre_tax,post_tax'],
            'receivable_recognition_mode' => ['required', 'string', 'in:on_confirmed_order,on_issued_invoice'],
            'default_credit_limit' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['require_approved_quotation_for_order'] = $request->boolean('require_approved_quotation_for_order');

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function getUserUiSettings(User $user): array
    {
        $setting = UserSetting::query()->firstOrCreate(['user_id' => $user->id]);

        return [
            'compact_mode' => $setting->compact_mode,
            'sidebar_collapsed' => $setting->sidebar_collapsed,
            'default_page' => $setting->default_page,
        ];
    }
}
