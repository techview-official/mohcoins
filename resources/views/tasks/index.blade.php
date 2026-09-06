@extends('layout.app')

@section('title', 'Tasks')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/task/index.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="page-header">
        <h2>📋 All Tasks</h2>
        <p>Complete tasks, earn coins, and boost your wallet.</p>
    </div>

    @if($tasks->isEmpty())
        <div class="empty-state">No active tasks. Check back later.</div>
    @else
        <div class="task-grid">
            @foreach($tasks as $task)
                @php
                    $userTask = $task->taskUsers->first();
                    $isCompleted = $userTask && $userTask->status === 'completed';
                    $isStarted = $userTask && $userTask->status === 'started';
                @endphp
                <div class="task-card {{ $isCompleted ? 'completed' : '' }}">
                    <div class="task-card-body">
                        <h3 class="task-title">{{ $task->title }}</h3>
                        <p class="task-desc">{{ Str::limit($task->description, 100) }}</p>

                        {{-- نوع تسک --}}
                        <span class="task-type">
                            @if($task->type == 'video')
                                🎥 Video
                            @elseif($task->type == 'click')
                                👆 Click
                            @elseif($task->type == 'survey')
                                📝 Survey
                            @elseif($task->type == 'offerwall')
                                🌐 Offerwall
                            @else
                                📌 {{ $task->type }}
                            @endif
                        </span>

                        <div class="task-reward">
                            <span class="reward-amount">{{ number_format($task->reward_amount * config('app.coin_to_usd_rate', 100)) }}</span>
                            <span class="reward-unit">Coins</span>
                        </div>

                        @if($task->total_limit)
                            <div class="task-stats">
                                <span>{{ $task->completed_count }} / {{ $task->total_limit }} completed</span>
                            </div>
                        @endif
                    </div>

                    <div class="task-action">
                        @if($isCompleted)
                            <button class="btn btn-completed" disabled>✔ Completed</button>
                        @elseif($isStarted && $task->type !== 'offerwall')
                            <a href="{{ route('tasks.show', $task) }}" class="btn btn-primary">Continue</a>
                        @elseif($task->type === 'offerwall')
                            {{-- برای آفروال، مستقیماً فرم redirect به آفروال --}}
                            <form method="POST" action="{{ route('tasks.offerwall.redirect', $task) }}" class="offerwall-form">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-start">
                                    Start Offer
                                    <span class="spinner d-none"></span>
                                </button>
                            </form>
                        @else
                            {{-- تسک عادی تازه --}}
                            <form method="POST" action="{{ route('tasks.start', $task) }}" class="task-start-form">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-start">
                                    Start Task
                                    <span class="spinner d-none"></span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- اسکریپت‌های جلوگیری از کلیک مجدد --}}
<script>
    <script>
    // تابع اصلی برای مدیریت ارسال فرم‌ها
    document.querySelectorAll('.task-start-form, .offerwall-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const btn = this.querySelector('.btn-start');
            
            if (btn.disabled) {
                e.preventDefault();
                return;
            }
            
            btn.disabled = true;
            btn.classList.add('loading');
            
            // ذخیره متن اصلی دکمه برای بازیابی‌های بعدی
            if (!btn.getAttribute('data-original-text')) {
                btn.setAttribute('data-original-text', btn.innerText.trim());
            }
            
            // تغییر متن دکمه به حالت در حال لودینگ
            if (btn.childNodes[0]) {
                btn.childNodes[0].textContent = 'Starting... ';
            }
        });
    });

    // 🔄 بخش کلیدی: ریست کردن دکمه‌ها در صورت استفاده کاربر از دکمه Back مرورگر
    window.addEventListener('pageshow', function(event) {
        // persisited مشخص می‌کند که آیا صفحه از کش مرورگر (Back Button) لود شده است یا خیر
        if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
            document.querySelectorAll('.btn-start').forEach(btn => {
                // اگر دکمه از قبل کامل شده (disabled واقعی دیتابیس) نیست، آن را آزاد کن
                if (!btn.classList.contains('btn-completed') && btn.hasAttribute('disabled')) {
                    btn.disabled = false;
                    btn.classList.remove('loading');
                    
                    // بازگرداندن متن اصلی دکمه (مثلا Start Task یا Start Offer)
                    const originalText = btn.getAttribute('data-original-text');
                    if (originalText && btn.childNodes[0]) {
                        btn.childNodes[0].textContent = originalText + ' ';
                    }
                }
            });
        }
    });
</script>

</script>
@endsection