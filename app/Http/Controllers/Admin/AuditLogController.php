<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Journal des actions d'administration et des événements de sécurité (lecture seule). */
class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('view-audit');
        $filter = $request->query('filtre');

        $logs = AuditLog::query()->with('user')
            ->when($filter === 'securite', fn ($q) => $q->where('action', 'like', 'security.%')->orWhere('action', 'like', 'auth.%'))
            ->when($filter === 'contenus', fn ($q) => $q->where('action', 'like', 'content.%'))
            ->when($request->integer('utilisateur'), fn ($q, $id) => $q->where('user_id', $id))
            ->latest('created_at')->latest('id')
            ->paginate(\App\Support\Settings::perPage())->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filter' => $filter,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
