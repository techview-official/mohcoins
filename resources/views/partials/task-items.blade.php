@foreach($tasks as $task)


@php

$isCompleted = auth()->user()->tasks()->where('task_id', $task->id)->wherePivot('status', 'completed')->exists();
$taskDuration = $task->min_watch_seconds > 0 ? $task->min_watch_seconds : ($task->estimate_seconds ?? 0);

@endphp

<div class="task-card">
    <div class="task-right">
        @if(Str::startsWith($task->type, 'youtube'))
        <i class="fab fa-youtube icon-yt"></i>
        @elseif(Str::startsWith($task->type, 'instagram'))
        <i class="fab fa-instagram"></i>
        @elseif(Str::startsWith($task->type, 'telegram'))
        <i class="fab fa-telegram"></i>
        @endif
        <div class="task-info">
            <h4 class="task-title">{{ $task->title }}</h4>
            <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                <span><i class="fas fa-users"></i>مانده {{ $task->remainingSlots() ?? '-:-' }}</span> |
                <span><i class="fas fa-clock"></i>زمان {{ $task->estimate_seconds ?? $task->min_watch_seconds }} ثانیه</span>
            </div>
            <span class="reward-badge">{{ number_format($task->reward_amount) }}</span>
        </div>
    </div>
    
    @if($isCompleted)
        <button class="btn-action" style="background-color: #22c55e!important;" disabled>انجام شده</button>
    @else
    <button class="btn-action" id="task-btn-{{ $task->id }}" onclick="startSecureTask('{{ $task->id }}', '{{ $task->link }}', '{{ $taskDuration }}')">
    شروع 
    </button>
    @endif
</div>
@endforeach