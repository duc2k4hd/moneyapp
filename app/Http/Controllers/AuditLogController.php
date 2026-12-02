<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\PageTitleHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $actionFilter = trim((string) $request->query('action', ''));

        $query = AuditLog::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($actionFilter !== '') {
            $query->where('action', 'like', '%'.$actionFilter.'%');
        }

        $logs = $query->paginate(30)->withQueryString();

        return view('audit_logs.index', [
            'pageTitle' => PageTitleHelper::format('Nhật Ký Hệ Thống'),
            'logs' => $logs,
            'actionFilter' => $actionFilter,
        ]);
    }
}
