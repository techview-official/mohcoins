@extends('admin.layouts.master')

@section('title', 'Edit Task')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/task/edit.css') }}">
@endpush

@section('content')
<div class="user-management-card">
    <h2 class="page-title">Edit Task</h2>

    <form action="{{ route('admin.tasks.update', $task) }}" method="POST" class="admin-form">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" name="title" id="title" value="{{ old('title', $task->title) }}" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea name="description" id="description" rows="3">{{ old('description', $task->description) }}</textarea>
        </div>

        <div class="form-group">
            <label for="type">Type</label>
            <select name="type" id="type" required>
                <option value="video" {{ old('type', $task->type) == 'video' ? 'selected' : '' }}>Video</option>
                <option value="click" {{ old('type', $task->type) == 'click' ? 'selected' : '' }}>Click</option>
                <option value="offerwall" {{ old('type', $task->type) == 'offerwall' ? 'selected' : '' }}>Offerwall</option>
                <option value="survey" {{ old('type', $task->type) == 'survey' ? 'selected' : '' }}>Survey</option>
            </select>
        </div>

        <div class="form-group">
            <label for="link">Link</label>
            <input type="text" name="link" id="link" value="{{ old('link', $task->link) }}" required>
        </div>

        <div class="form-group">
            <label for="reward_amount">Reward Amount (USD)</label>
            <input type="number" name="reward_amount" id="reward_amount" step="0.01" min="0.01" value="{{ old('reward_amount', $task->reward_amount) }}" required>
        </div>

        <div class="form-group">
            <label for="max_per_user">Max Per User</label>
            <input type="number" name="max_per_user" id="max_per_user" value="{{ old('max_per_user', $task->max_per_user) }}" required>
        </div>

        <div class="form-group">
            <label for="daily_limit">Daily Limit</label>
            <input type="number" name="daily_limit" id="daily_limit" value="{{ old('daily_limit', $task->daily_limit) }}">
        </div>

        <div class="form-group">
            <label for="total_limit">Total Limit</label>
            <input type="number" name="total_limit" id="total_limit" value="{{ old('total_limit', $task->total_limit) }}">
        </div>

        <div class="form-group">
            <label for="min_watch_seconds">Min Watch Seconds</label>
            <input type="number" name="min_watch_seconds" id="min_watch_seconds" value="{{ old('min_watch_seconds', $task->min_watch_seconds) }}" required>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="requires_proof" value="1" {{ old('requires_proof', $task->requires_proof) ? 'checked' : '' }}>
                Requires Proof
            </label>
        </div>

        <div class="form-group">
            <label for="proof_guide">Proof Guide</label>
            <input type="text" name="proof_guide" id="proof_guide" value="{{ old('proof_guide', $task->proof_guide) }}">
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select name="status" id="status" required>
                <option value="active" {{ old('status', $task->status) == 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ old('status', $task->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>

        <button type="submit" class="btn-create-task">Update Task</button>
    </form>
</div>
@endsection