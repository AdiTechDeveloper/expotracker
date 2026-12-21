<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $logs = ActivityLog::query()
            ->with('user:id,name,username,role')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', addcslashes((string) $request->input('action'), '%_\\').'%'))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest('id')
            ->paginate(50)->withQueryString();

        return view('admin.activity', [
            'logs' => $logs,
            'groups' => ActivityLog::query()->selectRaw("distinct action")->orderBy('action')->pluck('action')
                ->map(fn ($a) => explode('.', $a)[0])->unique()->values(),
            'users' => User::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
