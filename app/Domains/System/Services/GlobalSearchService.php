<?php

namespace App\Domains\System\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use App\Support\AppFormatter;

class GlobalSearchService
{
    /**
     * @return array<string, list<array{id: string, title: string, subtitle: string, url: string, badge: string}>>
     */
    public function search(string $query, User $user): array
    {
        $trimmed = trim($query);
        if (mb_strlen($trimmed) < 2) {
            return [];
        }

        $safeLike = '%'.addcslashes($trimmed, '%_\\').'%';
        $asciiKeyword = AppFormatter::toAsciiSearchText($trimmed);

        $groups = [];

        $shortcuts = $this->searchModuleShortcuts($asciiKeyword);
        if ($shortcuts !== []) {
            $groups['Phân Hệ & Chức Năng'] = $shortcuts;
        }

        $users = User::query()
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('name', 'like', $safeLike)
                    ->orWhere('email', 'like', $safeLike)
                    ->orWhere('code', 'like', $safeLike);
            })
            ->limit(5)
            ->get(['id', 'code', 'name', 'email', 'role']);

        if ($users->isNotEmpty()) {
            $groups['Nhân Sự'] = $users->map(fn (User $item): array => [
                'id' => 'user-'.$item->id,
                'title' => $item->name,
                'subtitle' => trim(($item->code ?? '').' · '.$item->email, ' ·'),
                'url' => route('security.index'),
                'badge' => $item->role,
            ])->all();
        }

        $departments = Department::query()
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('name', 'like', $safeLike)
                    ->orWhere('code', 'like', $safeLike);
            })
            ->limit(5)
            ->get(['id', 'code', 'name']);

        if ($departments->isNotEmpty()) {
            $groups['Phòng Ban'] = $departments->map(fn (Department $dept): array => [
                'id' => 'dept-'.$dept->id,
                'title' => $dept->name,
                'subtitle' => $dept->code,
                'url' => route('settings.index', ['group' => 'crm']),
                'badge' => 'Phòng ban',
            ])->all();
        }

        $audits = AuditLog::query()
            ->where(function ($builder) use ($safeLike): void {
                $builder->where('action', 'like', $safeLike)
                    ->orWhere('correlation_id', 'like', $safeLike);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'action', 'source', 'created_at']);

        if ($audits->isNotEmpty()) {
            $groups['Nhật Ký Hệ Thống'] = $audits->map(fn (AuditLog $log): array => [
                'id' => 'audit-'.$log->id,
                'title' => $log->action,
                'subtitle' => AppFormatter::datetime($log->created_at).' · '.$log->source,
                'url' => route('audit-logs.index', ['search' => $log->action]),
                'badge' => 'Audit',
            ])->all();
        }

        return $groups;
    }

    /**
     * @return list<array{id: string, title: string, subtitle: string, url: string, badge: string}>
     */
    private function searchModuleShortcuts(string $asciiKeyword): array
    {
        $catalog = [
            ['title' => 'Tổng Quan Kinh Doanh', 'keywords' => 'tong quan dashboard kpi', 'url' => route('dashboard'), 'badge' => 'Bàn làm việc'],
            ['title' => 'Cài Đặt Hệ Thống', 'keywords' => 'cai dat settings doanh nghiep ma chung tu', 'url' => route('settings.index'), 'badge' => 'Quản trị'],
            ['title' => 'Bảo Mật Tài Khoản & 2FA', 'keywords' => 'bao mat 2fa mat khau phien dang nhap security', 'url' => route('security.index'), 'badge' => 'Bảo mật'],
            ['title' => 'Nhật Ký Hệ Thống', 'keywords' => 'nhat ky audit log lich su', 'url' => route('audit-logs.index'), 'badge' => 'Quản trị'],
            ['title' => 'Trung Tâm Thông Báo', 'keywords' => 'thong bao notifications', 'url' => route('notifications.index'), 'badge' => 'Hệ thống'],
        ];

        $matches = [];
        foreach ($catalog as $index => $item) {
            $titleAscii = AppFormatter::toAsciiSearchText($item['title']);
            if (str_contains($titleAscii, $asciiKeyword) || str_contains($item['keywords'], $asciiKeyword)) {
                $matches[] = [
                    'id' => 'shortcut-'.$index,
                    'title' => $item['title'],
                    'subtitle' => 'Đi tới màn hình '.$item['title'],
                    'url' => $item['url'],
                    'badge' => $item['badge'],
                ];
            }
        }

        return array_slice($matches, 0, 5);
    }
}
