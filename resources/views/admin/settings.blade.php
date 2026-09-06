@extends('admin.layouts.master')

@section('title', 'Setting')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/setting.css')}}">
<link rel="stylesheet" href="{{ asset('css/admin/settings/settings-style.css') }}">
{{-- <link rel="stylesheet" href="{{ asset('css/admin/settings/offerwall-style.css')}}"> --}}
@endpush

@section('content')
 
<div class="settings-container">

    <div class="settings-nav">
        <button class="nav-item" data-tab="commission" data-url="{{ route('admin.settings.load', 'commission') }}">
            <i class="fas fa-solid fa-sliders"></i> Commissions
        </button>
        <button class="nav-item" data-tab="offerwalls" data-url="{{ route('admin.settings.load', 'offerwalls') }}">
            <i class="fa-solid fa-layer-group"></i> Offerwalls
        </button>    
        <button class="nav-item" data-tab="gateway" data-url="{{ route('admin.settings.load', 'gateway') }}">
            <i class="fa-solid fa-credit-card"></i> Gateways
        </button>    
        <button class="nav-item" data-tab="telegram" data-url="{{ route('admin.settings.load', 'telegram') }}">
            <i class="fa-solid fa-paper-plane"></i> Telegram Bot                                        
        </button>    
    </div>

    <div class="settings-content" id="settings-dynamic-content">
        @include('admin.settings.partials.commission')
    </div>


</div>


@push('script')
<script src="{{ asset('js/admin/setting/autoload-file.js') }}"></script>
@endpush

@endsection
