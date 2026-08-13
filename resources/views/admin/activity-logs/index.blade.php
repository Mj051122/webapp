@extends('admin.layout')
@section('page-title', 'Activity Logs')

@section('content')
<section class="history-filter-panel" aria-label="Activity log filters">
  <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="history-filters">
    <label class="history-search">
      <i class="fas fa-magnifying-glass"></i>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search action or description">
    </label>
    <label>
      <span>User</span>
      <select name="user">
        <option value="all">All Users</option>
        @foreach($users as $user)
          <option value="{{ $user->id }}" @selected((string) $userId === (string) $user->id)>{{ $user->name }}</option>
        @endforeach
      </select>
    </label>
    <label>
      <span>Action</span>
      <select name="action">
        <option value="all">All Actions</option>
        @foreach($actions as $actionOption)
          <option value="{{ $actionOption }}" @selected($action === $actionOption)>{{ $actionOption }}</option>
        @endforeach
      </select>
    </label>
    <label>
      <span>Date</span>
      <input type="date" name="date" value="{{ $date }}">
    </label>
    <button type="submit" class="history-primary-button"><i class="fas fa-filter"></i> Apply</button>
    <a href="{{ route('admin.activity-logs.index') }}" class="history-secondary-button">Reset</a>
  </form>
</section>

<div class="products-table-wrap">
  <table class="data-table">
    <thead><tr><th>Date</th><th>User</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
    <tbody>
      @forelse($logs as $log)
        <tr>
          <td>{{ $log->created_at->format('M j, Y g:ia') }}</td>
          <td>{{ $log->user?->name ?? 'System' }}</td>
          <td><span class="badge badge-blue">{{ $log->action }}</span></td>
          <td>{{ $log->description }}</td>
          <td>{{ $log->ip_address ?? '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="5" style="text-align:center;padding:40px;color:#bbb">No activity logs found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="history-pagination">{{ $logs->links() }}</div>
@endsection
