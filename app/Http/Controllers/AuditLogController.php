<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $source = trim((string) $request->query('source', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($perPage, config('crm.ui.allowed_per_page', [15, 25, 50, 100]), true)) {
            $perPage = 25;
        }

        if (! in_array($sortBy, ['id', 'action', 'source', 'created_at'], true)) {
            $sortBy = 'id';
        }

        $query = AuditLog::query()->with('actor');

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($builder) use ($safeLike): void {
                $builder->where('action', 'like', $safeLike)
                    ->orWhere('entity_type', 'like', $safeLike)
                    ->orWhere('correlation_id', 'like', $safeLike)
                    ->orWhere('ip_address', 'like', $safeLike);
            });
        }

        if ($source !== '') {
            $query->where('source', $source);
        }

        $logs = $query
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        return view('audit-logs.index', [
            'pageTitle' => config('crm.titles.audit_logs'),
            'logs' => $logs,
            'search' => $search,
            'source' => $source,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }
}
