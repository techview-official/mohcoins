@extends('admin.layouts.master')

@section('title', 'Setting')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/setting.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin/settings/settings-style.css') }}">
{{-- <link rel="stylesheet" href="{{ asset('css/admin/settings/offerwall-style.css') }}"> --}}
@endpush

@section('content')

<div class="settings-container">

    {{-- =========================================================
         SETTINGS NAVIGATION
    ========================================================== --}}

    <div class="settings-nav">

        <button class="nav-item active"
                type="button"
                data-tab="commission"
                data-url="{{ route('admin.settings.load', 'commission') }}">

            <i class="fa-solid fa-sliders"></i>
            <span>Commissions</span>

        </button>


        <button class="nav-item"
                type="button"
                data-tab="offerwalls"
                data-url="{{ route('admin.settings.load', 'offerwalls') }}">

            <i class="fa-solid fa-layer-group"></i>
            <span>Offerwalls</span>

        </button>


        <button class="nav-item"
                type="button"
                data-tab="gateway"
                data-url="{{ route('admin.settings.load', 'gateway') }}">

            <i class="fa-solid fa-credit-card"></i>
            <span>Gateways</span>

        </button>


        <button class="nav-item"
                type="button"
                data-tab="telegram"
                data-url="{{ route('admin.settings.load', 'telegram') }}">

            <i class="fa-solid fa-paper-plane"></i>
            <span>Telegram</span>

        </button>


        <button class="nav-item"
                type="button"
                data-tab="resend"
                data-url="{{ route('admin.settings.load', 'resend') }}">

            <i class="fa-solid fa-envelope"></i>
            <span>Resend</span>

        </button>

    </div>


    {{-- =========================================================
         DYNAMIC SETTINGS CONTENT
    ========================================================== --}}

    <div class="settings-content" id="settings-dynamic-content">

        @include('admin.settings.partials.commission')

    </div>

</div>


@push('script')
<script src="{{ asset('js/admin/setting/autoload-file.js') }}"></script>
@endpush

@endsection