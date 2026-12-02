<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\PageTitleHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $actionFilter = trim((string) $request->query('action', ''));
        $memberId = $request->query('user_id');

        $query = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($user->is_admin) {
            if ($memberId !== null && $memberId !== '') {
                $query->where('user_id', (int) $memberId);
            }
        } else {
            $query->where('user_id', (int) $user->id);
        }

        if ($actionFilter !== '') {
            $query->where('action', 'like', '%'.$actionFilter.'%');
        }

        $logs = $query->paginate(30)->withQueryString();
        $members = $user->is_admin ? User::orderBy('name')->get(['id', 'name', 'email']) : collect();

        return view('audit_logs.index', [
            'pageTitle' => PageTitleHelper::format('Nhật Ký Hệ Thống'),
            'logs' => $logs,
            'actionFilter' => $actionFilter,
            'selectedMemberId' => $memberId,
            'members' => $members,
        ]);
    }
}
