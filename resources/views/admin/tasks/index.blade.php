@extends('admin.layouts.master')

@section('title', 'Manage Tasks')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/task/index.css') }}">
@endpush

@section('content')
<div class="user-management-card">
    <div class="card-header-flex">
        <h2 class="page-title"><i class="fas fa-tasks"></i> Tasks</h2>
        <a href="{{ route('admin.tasks.create') }}" class="btn-create-task">+ New Task</a>
    </div>

    {{-- فرم فیلتر (بدون ارسال مستقیم) --}}
    <div class="admin-filter-form" id="filter-form">
        <div class="filter-input-group">
            <input type="text" class="filter-input" name="search" placeholder="Search title..." value="{{ request('search') }}">
        </div>
        <div class="filter-input-group">
            <select name="type" class="filter-select">
                <option value="">All Type</option>
                <option value="video" {{ request('type') == 'video' ? 'selected' : '' }}>Video</option>
                <option value="click" {{ request('type') == 'click' ? 'selected' : '' }}>Click</option>
                <option value="offerwall" {{ request('type') == 'offerwall' ? 'selected' : '' }}>Offerwall</option>
                <option value="survey" {{ request('type') == 'survey' ? 'selected' : '' }}>Survey</option>
            </select>
        </div>
        <div class="filter-input-group">
            <select name="status" class="filter-select">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <button type="button" class="btn-filter-submit" id="apply-filter">Filter</button>
    </div>

    {{-- محتوای داینامیک (جدول + pagination) --}}
    <div id="tasks-table-container">
        @include('admin.tasks.partials.table', ['tasks' => $tasks])
    </div>
</div>

{{-- اسکریپت AJAX --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    const applyBtn = document.getElementById('apply-filter');
    const container = document.getElementById('tasks-table-container');

    function fetchTasks(params = '') {
        fetch(`{{ route('admin.tasks.index') }}?${params}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.html) {
                container.innerHTML = data.html;
                // بروزرسانی URL بدون رفرش
                const newUrl = `${window.location.pathname}?${params}`;
                history.pushState({}, '', newUrl);
            }
        })
        .catch(err => console.error(err));
    }

    applyBtn.addEventListener('click', function() {
        const formData = new FormData(filterForm);
        const params = new URLSearchParams(formData).toString();
        fetchTasks(params);
    });

    // (اختیاری) پشتیبانی از دکمه Back/Forward مرورگر
    window.addEventListener('popstate', function() {
        fetchTasks(window.location.search.substring(1));
    });
});
</script>
@endsection