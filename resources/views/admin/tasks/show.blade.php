@extends('admin.layouts.master')

@section('title', 'Task Details')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/task/show.css') }}">
@endpush

@section('content')
<div class="user-management-card">
    <div class="card-header-flex">
        <h2 class="page-title">{{ $task->title }}</h2>
        <a href="{{ route('admin.tasks.edit', $task) }}" class="btn-create-task">Edit Task</a>
    </div>

    <div class="task-detail-grid">
        <div class="detail-item">
            <span class="detail-label">Type</span>
            <span class="detail-value">{{ ucfirst($task->type) }}</span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Reward</span>
            <span class="detail-value">${{ number_format($task->reward_amount, 2) }}</span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Status</span>
            <span class="detail-value">{{ $task->status }}</span>
        </div>
        <div class="detail-item">
            <span class="detail-label">Completions</span>
            <span class="detail-value">{{ $task->completed_count }} / {{ $task->total_limit ?? '∞' }}</span>
        </div>
        <div class="detail-item" style="grid-column: span 2;">
            <span class="detail-label">Description</span>
            <p class="detail-text">{{ $task->description ?? 'No description.' }}</p>
        </div>
    </div>

    <h3 class="section-subtitle">Submissions</h3>
    @if($submissions->isEmpty())
        <div class="empty-state-box">No submissions yet.</div>
    @else
        <table class="users-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Status</th>
                    <th>Reward Earned</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                @foreach($submissions as $sub)
                <tr>
                    <td>{{ $sub->user->name ?? 'N/A' }}</td>
                    <td>{{ $sub->status }}</td>
                    <td>${{ number_format($sub->reward_earned, 2) }}</td>
                    <td>{{ $sub->submitted_at?->format('Y-m-d H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $submissions->links() }}
    @endif
</div>
@endsection