@extends('layout.app')

@section('title', 'Tasks')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/task/index.css') }}">

<style>
    .offerwall-container {
        width: 100%;
        margin-top: 25px;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
    }

    .offerwall-header {
        padding: 18px 20px;
        border-bottom: 1px solid #eee;
    }

    .offerwall-header h3 {
        margin: 0 0 6px;
    }

    .offerwall-header p {
        margin: 0;
        color: #666;
    }

    .offerwall-frame-wrapper {
        width: 100%;
        min-height: 700px;
        position: relative;
    }

    .offerwall-frame {
        display: block;
        width: 100%;
        min-height: 700px;
        border: 0;
    }

    .offerwall-error {
        padding: 30px 20px;
        text-align: center;
        color: #666;
    }

    @media (max-width: 768px) {
        .offerwall-frame-wrapper,
        .offerwall-frame {
            min-height: 650px;
        }
    }
</style>
@endpush

@section('content')

<div class="container">

    <div class="page-header">
        <h2>📋 All Tasks</h2>
        <p>Complete tasks, earn coins, and boost your wallet.</p>
    </div>

    @if($tasks->isEmpty())

        <div class="empty-state">
            No active tasks. Check back later.
        </div>

    @else

        <div class="task-grid">

            @foreach($tasks as $task)

                @php
                    $userTask = $task->type === 'offerwall'
                        ? null
                        : $task->taskUsers->first();

                    $isCompleted =
                        $userTask &&
                        $userTask->status === 'completed';

                    $isStarted =
                        $userTask &&
                        $userTask->status === 'started';
                @endphp

                <div class="task-card {{ $isCompleted ? 'completed' : '' }}">

                    <div class="task-card-body">

                        <h3 class="task-title">
                            {{ $task->title }}
                        </h3>

                        <p class="task-desc">
                            {{ Str::limit($task->description, 100) }}
                        </p>

                        {{-- نوع Task --}}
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


                        {{-- پاداش --}}
                        @if($task->type === 'offerwall')

                            <div class="task-reward">

                                <span class="reward-amount">
                                    Earn
                                </span>

                                <span class="reward-unit">
                                    Coins
                                </span>

                            </div>

                        @else

                            <div class="task-reward">

                                <span class="reward-amount">

                                    {{ number_format(
                                        $task->reward_amount *
                                        config(
                                            'app.coin_to_usd_rate',
                                            100
                                        )
                                    ) }}

                                </span>

                                <span class="reward-unit">
                                    Coins
                                </span>

                            </div>

                        @endif


                        {{-- محدودیت کلی --}}
                        @if($task->total_limit)

                            <div class="task-stats">

                                <span>

                                    {{ $task->completed_count }}
                                    /
                                    {{ $task->total_limit }}
                                    completed

                                </span>

                            </div>

                        @endif

                    </div>


                    <div class="task-action">

                        @if($isCompleted)

                            <button
                                class="btn btn-completed"
                                disabled
                            >
                                ✔ Completed
                            </button>


                        @elseif(
                            $isStarted &&
                            $task->type !== 'offerwall'
                        )

                            <a
                                href="{{ route('tasks.show', $task) }}"
                                class="btn btn-primary"
                            >
                                Continue
                            </a>


                        @elseif($task->type === 'offerwall')

                            {{-- 
                                Offerwall مستقیماً پایین صفحه نمایش داده می‌شود.
                                دیگر نیازی به Start Offer نیست.
                            --}}

                            <span class="btn btn-primary">
                                🌐 Offers Available
                            </span>


                        @else

                            {{-- Task عادی --}}

                            <form
                                method="POST"
                                action="{{ route('tasks.start', $task) }}"
                                class="task-start-form"
                            >

                                @csrf

                                <button
                                    type="submit"
                                    class="btn btn-primary btn-start"
                                >
                                    Start Task

                                    <span class="spinner d-none"></span>
                                </button>

                            </form>

                        @endif

                    </div>

                </div>

            @endforeach

        </div>


        {{-- ============================================================
             CPAlead Offerwall
             ============================================================ --}}

        @if($offerwallUrl)

            <div class="offerwall-container">

                <div class="offerwall-header">

                    <h3>
                        🌐 Earn Coins
                    </h3>

                    <p>
                        Complete offers below and earn coins automatically.
                    </p>

                </div>


                <div class="offerwall-frame-wrapper">

                    <iframe
                        src="{{ $offerwallUrl }}"
                        class="offerwall-frame"
                        title="CPAlead Offerwall"
                        loading="eager"
                        allow="fullscreen"
                    ></iframe>

                </div>

            </div>

        @else

            {{-- 
                فقط زمانی نمایش داده می‌شود که Task از نوع Offerwall
                وجود داشته باشد ولی شبکه فعال/قابل استفاده نباشد.
            --}}

            @if($tasks->contains('type', 'offerwall'))

                <div class="offerwall-error">

                    <p>
                        The offerwall is temporarily unavailable.
                        Please try again later.
                    </p>

                </div>

            @endif

        @endif

    @endif

</div>


<script>
    /*
     * جلوگیری از ارسال چندباره Taskهای معمولی
     */
    document.querySelectorAll('.task-start-form').forEach(form => {

        form.addEventListener('submit', function(e) {

            const btn = this.querySelector('.btn-start');

            if (!btn) {
                return;
            }

            if (btn.disabled) {
                e.preventDefault();
                return;
            }

            btn.disabled = true;
            btn.classList.add('loading');

            if (!btn.getAttribute('data-original-text')) {

                btn.setAttribute(
                    'data-original-text',
                    btn.innerText.trim()
                );

            }

            if (btn.childNodes[0]) {

                btn.childNodes[0].textContent =
                    'Starting... ';

            }

        });

    });


    /*
     * ریست کردن دکمه هنگام برگشت با Back مرورگر
     */
    window.addEventListener('pageshow', function(event) {

        if (
            event.persisted ||
            (
                window.performance &&
                window.performance.navigation.type === 2
            )
        ) {

            document.querySelectorAll('.btn-start').forEach(btn => {

                if (
                    !btn.classList.contains('btn-completed') &&
                    btn.hasAttribute('disabled')
                ) {

                    btn.disabled = false;

                    btn.classList.remove('loading');

                    const originalText =
                        btn.getAttribute('data-original-text');

                    if (
                        originalText &&
                        btn.childNodes[0]
                    ) {

                        btn.childNodes[0].textContent =
                            originalText + ' ';

                    }

                }

            });

        }

    });
</script>

@endsection