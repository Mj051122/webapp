<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $userId = (string) $request->query('user', 'all');
        $action = (string) $request->query('action', 'all');
        $date = $request->query('date');

        $logs = ActivityLog::query()
            ->with('user')
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('description', 'like', '%' . $search . '%')
                        ->orWhere('action', 'like', '%' . $search . '%');
                });
            })
            ->when($userId !== 'all', fn (Builder $query) => $query->where('user_id', $userId))
            ->when($action !== 'all', fn (Builder $query) => $query->where('action', $action))
            ->when($date, fn (Builder $query) => $query->whereDate('created_at', $date))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $users = User::orderBy('name')->get();
        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.activity-logs.index', compact('logs', 'users', 'actions', 'search', 'userId', 'action', 'date'));
    }
}
