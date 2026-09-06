@extends('admin.layouts.master')

@section('title', 'Create New Task')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/task/create-task.css') }}">
@endpush

@section('content')
<div class="admin-container">
    <h2 style="margin-bottom: 20px; color: #2c3e50;">➕ Create New Task</h2>

    <form action="{{ route('admin.tasks.store') }}" method="POST" class="task-form">
        @csrf

        {{-- نمایش خطاها --}}
        @if ($errors->any())
            <div class="error-box">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- عنوان تسک --}}
        <div class="form-group">
            <label for="title">Title *</label>
            <input type="text" name="title" id="title" value="{{ old('title') }}" required maxlength="255">
        </div>

        {{-- توضیحات --}}
        <div class="form-group">
            <label for="description">Description</label>
            <textarea name="description" id="description" rows="4" maxlength="2000">{{ old('description') }}</textarea>
        </div>

        {{-- نوع تسک --}}
        <div class="form-group">
            <label for="type">Type *</label>
            <select name="type" id="type" required>
                <option value="video" {{ old('type') == 'video' ? 'selected' : '' }}>🎥 Video</option>
                <option value="click" {{ old('type') == 'click' ? 'selected' : '' }}>👆 Click</option>
                <option value="survey" {{ old('type') == 'survey' ? 'selected' : '' }}>📝 Survey</option>
                <option value="offerwall" {{ old('type') == 'offerwall' ? 'selected' : '' }}>🌐 Offerwall</option>
            </select>
        </div>

        {{-- لینک --}}
        <div class="form-group">
            <label for="link">Link (URL) *</label>
            <input type="url" name="link" id="link" value="{{ old('link') }}" required maxlength="500" placeholder="https://example.com">
        </div>

        {{-- پاداش (دلار) --}}
        <div class="form-group">
            <label for="reward_amount">Reward Amount (USD) *</label>
            <input type="number" name="reward_amount" id="reward_amount" value="{{ old('reward_amount') }}" required step="0.01" min="0.01" placeholder="0.00">
            <small>Equivalent: <span id="coin-preview">0</span> Coins</small>
        </div>

        {{-- حداکثر انجام به ازای هر کاربر --}}
        <div class="form-group">
            <label for="max_per_user">Max Per User *</label>
            <input type="number" name="max_per_user" id="max_per_user" value="{{ old('max_per_user', 1) }}" required min="1">
        </div>

        {{-- محدودیت روزانه --}}
        <div class="form-group">
            <label for="daily_limit">Daily Limit (optional)</label>
            <input type="number" name="daily_limit" id="daily_limit" value="{{ old('daily_limit') }}" min="1" placeholder="Leave empty for no limit">
        </div>

        {{-- محدودیت کل --}}
        <div class="form-group">
            <label for="total_limit">Total Limit (optional)</label>
            <input type="number" name="total_limit" id="total_limit" value="{{ old('total_limit') }}" min="1" placeholder="Leave empty for no limit">
        </div>

        {{-- حداقل زمان تماشا (برای ویدیو) --}}
        <div class="form-group" id="watch-seconds-group" style="{{ old('type') == 'video' ? '' : 'display:none;' }}">
            <label for="min_watch_seconds">Min Watch Seconds</label>
            <input type="number" name="min_watch_seconds" id="min_watch_seconds" value="{{ old('min_watch_seconds', 0) }}" min="0">
        </div>

        {{-- نیاز به مدرک --}}
        <div class="form-group">
            <label>
                <input type="checkbox" name="requires_proof" value="1" {{ old('requires_proof') ? 'checked' : '' }}>
                Requires Proof
            </label>
        </div>

        {{-- راهنمای مدرک --}}
        <div class="form-group" id="proof-guide-group" style="{{ old('requires_proof') ? '' : 'display:none;' }}">
            <label for="proof_guide">Proof Guide</label>
            <input type="text" name="proof_guide" id="proof_guide" value="{{ old('proof_guide') }}" maxlength="1000" placeholder="e.g., Upload a screenshot of the completed offer.">
        </div>

        {{-- دکمه ذخیره --}}
        <button type="submit" class="btn btn-primary btn-block">
            Create Task
            <span class="spinner d-none" id="btn-spinner"></span>
        </button>
    </form>
</div>

{{-- اسکریپت‌های کمکی --}}
<script>
    // نمایش / مخفی کردن فیلدهای وابسته
    const typeSelect = document.getElementById('type');
    const watchGroup = document.getElementById('watch-seconds-group');
    const requiresProof = document.querySelector('[name="requires_proof"]');
    const proofGuideGroup = document.getElementById('proof-guide-group');
    const rewardInput = document.getElementById('reward_amount');
    const coinPreview = document.getElementById('coin-preview');

    typeSelect.addEventListener('change', function() {
        watchGroup.style.display = this.value === 'video' ? '' : 'none';
    });

    requiresProof.addEventListener('change', function() {
        proofGuideGroup.style.display = this.checked ? '' : 'none';
    });

    // پیش‌نمایش سکه
    const coinRate = {{ config('app.coin_to_usd_rate', 100) }};
    rewardInput.addEventListener('input', function() {
        const usd = parseFloat(this.value) || 0;
        coinPreview.textContent = Math.round(usd * coinRate);
    });

    // جلوگیری از کلیک مجدد
    document.querySelector('.task-form').addEventListener('submit', function() {
        const btn = this.querySelector('.btn-block');
        btn.disabled = true;
        btn.querySelector('.spinner')?.classList.remove('d-none');
    });
</script>
@endsection