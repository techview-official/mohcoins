@extends('layout.app')

@push('style')
<link rel="stylesheet" href="css/task/history.css">
@endpush

@section('title', 'Task History')

@section('content')

<div class="container">
    <div class="page-header">
        <h2>Completed Tasks</h2>
        <p>Your successfully finished tasks.</p>
    </div>

    @if($completedTasks->isEmpty())
    <div class="empty-state">No Completed tasks yet.</div>
    @else
    <div class="history-list">
        @foreach($completedTasks as $record)
        @php $task = $record->task; @endphp
        <div class="history-item">
            <div class="history-info">
                <h4>{{ $task->title }}</h4>
                <span class="task-type-badge">
                    @if($task->type == 'offerwall') Offerwall
                    @elseif($task->type == 'video') Video
                    @elseif($task->type == 'click') Click
                    @else Survey
                    @endif
                </span>
                <span class="reward-badge">+{{ number_format($record->reward_earned * config('app.coin_to_usd_rate', 100)) }} Coins</span>
                <small class="date">Completed: {{ $record->submitted_at->format('Y-m-d H:i') }}</small>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection