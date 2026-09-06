@extends('layout.app')

@section('title', $task->title)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/task/show-style.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="task-show-header">
        <h2>{{ $task->title }}</h2>
        <p>{{ $task->description }}</p>
        <div class="task-meta">
            <span class="task-type-badge">
                @if($task->type == 'video') 🎥 Video
                @elseif($task->type == 'click') 👆 Click
                @elseif($task->type == 'survey') 📝 Survey
                @else 📌 {{ $task->type }}
                @endif
            </span>
            <span class="task-reward-badge">
                {{ number_format($task->reward_amount * config('app.coin_to_usd_rate', 100)) }} Coins
            </span>
        </div>
    </div>

    {{-- نمایش محتوا بر اساس نوع تسک --}}
    <div class="task-content">
        @if($task->type == 'video')
            <div class="video-wrapper">
                <video id="task-video" controls playsinline>
                    <source src="{{ $task->link }}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <div class="video-status">
                    <span id="watch-timer">0</span> / {{ $task->min_watch_seconds }} sec watched
                </div>
            </div>
        @elseif($task->type == 'click')
            <div class="click-area">
                <p>Click the button below to visit the target page. After completing the action, return here and submit.</p>
                <a href="{{ $task->link }}" target="_blank" class="btn btn-outline" id="external-link">Open Link</a>
                <div class="click-confirm">
                    <label>
                        <input type="checkbox" id="link-visited" disabled> I have completed the required action.
                    </label>
                </div>
            </div>
        @else
            <div class="generic-task">
                <p>Follow the instructions below to complete this task:</p>
                <div class="instruction-box">
                    {!! nl2br(e($task->description)) !!}
                </div>
                @if($task->link)
                    <a href="{{ $task->link }}" target="_blank" class="btn btn-outline">Open Link</a>
                @endif
            </div>
        @endif
    </div>

    {{-- بخش ارسال مدرک (در صورت نیاز) --}}
    @if($task->requires_proof)
        <div class="proof-section">
            <h3>Submit Proof</h3>
            @if($task->proof_guide)
                <p class="proof-guide">{{ $task->proof_guide }}</p>
            @endif
            <textarea id="proof-data" rows="3" placeholder="Paste your screenshot link or description..."></textarea>
        </div>
    @endif

    {{-- دکمه تحویل --}}
    <div class="submit-area">
        <form id="submit-task-form">
            @csrf
            <input type="hidden" name="watch_seconds" id="watch-seconds-input" value="0">
            <input type="hidden" name="device_fingerprint" id="device_fingerprint">
            <button type="submit" id="btn-submit" class="btn btn-primary btn-lg" disabled>
                <span id="btn-text">Complete Task & Earn Coins</span>
                <span class="spinner d-none" id="btn-spinner"></span>
            </button>
        </form>
        <small id="submit-hint" class="text-muted">Please fulfill the requirements before submitting.</small>
    </div>
</div>

@include('partials.notification-popup')
@endsection

@push('scripts')
<script src="{{ asset('js/thumbmark.js') }}"></script>
<script>
    const minWatchSeconds = {{ $task->min_watch_seconds ?? 0 }};
    const taskType = '{{ $task->type }}';
    let watchSeconds = 0;
    let videoInterval = null;
    const submitBtn = document.getElementById('btn-submit');
    const btnText = document.getElementById('btn-text');
    const btnSpinner = document.getElementById('btn-spinner');
    const watchTimerDisplay = document.getElementById('watch-timer');
    const watchSecondsInput = document.getElementById('watch-seconds-input');

    // فعال‌سازی دکمه ارسال
    function enableSubmit() {
        submitBtn.disabled = false;
        document.getElementById('submit-hint').style.display = 'none';
    }

    // ================== Video Logic ==================
    if (taskType === 'video') {
        const video = document.getElementById('task-video');
        if (video) {
            video.addEventListener('play', function() {
                if (minWatchSeconds > 0 && !videoInterval) {
                    videoInterval = setInterval(() => {
                        if (!video.paused) {
                            watchSeconds++;
                            watchTimerDisplay.textContent = watchSeconds;
                            if (watchSeconds >= minWatchSeconds) {
                                enableSubmit();
                                clearInterval(videoInterval);
                            }
                        }
                    }, 1000);
                }
            });
            video.addEventListener('pause', () => {
                if (videoInterval) {
                    clearInterval(videoInterval);
                    videoInterval = null;
                }
            });
            video.addEventListener('ended', () => {
                if (videoInterval) clearInterval(videoInterval);
                enableSubmit();
            });
        }
        if (minWatchSeconds === 0) {
            enableSubmit();
        }
    }

    // ================== Click Logic ==================
    if (taskType === 'click') {
        const linkBtn = document.getElementById('external-link');
        const linkVisited = document.getElementById('link-visited');
        if (linkBtn && linkVisited) {
            linkBtn.addEventListener('click', function() {
                linkVisited.checked = true;
                linkVisited.disabled = false;
                enableSubmit();
            });
        }
    }

    // ================== Survey / Generic ==================
    if (taskType === 'survey' || taskType === 'offerwall') {
        @if($task->requires_proof)
            document.getElementById('proof-data')?.addEventListener('input', function() {
                if (this.value.trim() !== '') enableSubmit();
            });
        @else
            enableSubmit();
        @endif
    }

    // ================== Prevent Double Submit ==================
    document.getElementById('submit-task-form').addEventListener('submit', function(e) {
        e.preventDefault();
        if (submitBtn.disabled) return;

        watchSecondsInput.value = watchSeconds;

        submitBtn.disabled = true;
        btnText.textContent = 'Submitting...';
        btnSpinner.classList.remove('d-none');

        const formData = new FormData(this);
        @if($task->requires_proof)
            formData.append('proof_data', document.getElementById('proof-data')?.value || '');
        @endif

        fetch('{{ route('tasks.submit', $session->id ?? 0) }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                window.location.href = '{{ route('task.list') }}';
            } else {
                alert(data.message || 'An error occurred.');
            }
        })
        .catch(error => {
            alert('Network error. Please try again.');
        })
        .finally(() => {
            submitBtn.disabled = false;
            btnText.textContent = 'Complete Task & Earn Coins';
            btnSpinner.classList.add('d-none');
        });
    });

    // device fingerprint
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof ThumbmarkJS !== 'undefined') {
            ThumbmarkJS.getFingerprint().then(function(fp) {
                var el = document.getElementById('device_fingerprint');
                if (el) {
                    el.value = fp;
                }
            });
        }
    });
</script>
@endpush