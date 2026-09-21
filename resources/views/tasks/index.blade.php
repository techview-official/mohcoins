@extends('layout.app')

@section('title', 'Tasks')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/task/index.css') }}">
@endpush

@section('content')
<div class="container">

    <div class="page-header">
        <h2>
            <svg class="fa-svg" aria-hidden="true" viewBox="0 0 512 512">
                <path d="M256 0C114.6 0 0 114.6 0 256s114.6 256 256 256 256-114.6 256-256S397.4 0 256 0zM48 256c0-29.7 6.7-57.8 18.7-82.9h73.8c-4.1 26.4-6.5 54.1-6.5 82.9s2.3 56.5 6.5 82.9H66.7C54.7 313.8 48 285.7 48 256zm208 208c-36.1 0-77.1-53.5-94.1-125.1h188.2C333.1 402.5 292.1 464 256 464zm-100.1-173.1c-4.7-22.3-7.4-46.2-7.4-70.9s2.7-48.6 7.4-70.9h200.2c4.7 22.3 7.4 46.2 7.4 70.9s-2.7 48.6-7.4 70.9H155.9zM371.5 338.9h73.8c12 25.1 18.7 53.2 18.7 82.9 0 29.7-6.7 57.8-18.7 82.9h-73.8c4.1-26.4 6.5-54.1 6.5-82.9s-2.3-56.5-6.5-82.9zM371.5 173.1c-4.1-26.4-6.5-54.1-6.5-82.9s2.4-57.8 6.5-82.9h73.8C457.3 32.2 464 60.3 464 90c0 29.7-6.7 57.8-18.7 82.9h-73.8zM256 48c36.1 0 77.1 53.5 94.1 125.1H161.9C178.9 101.5 219.9 48 256 48zM82.7 338.9h73.8c-4.1 26.4-6.5 54.1-6.5 82.9s2.3 56.5 6.5 82.9H82.7C70.7 479.6 64 451.5 64 421.8c0-29.7 6.7-57.8 18.7-82.9z"/>
            </svg>
            Earn Coins
        </h2>

        <p>Complete offers below and earn coins automatically.</p>
    </div>

    @if($offerwallUrl)

        <div class="offerwall-container">

            <div class="offerwall-header">

                <h3>
                    <svg class="fa-svg" aria-hidden="true" viewBox="0 0 512 512">
                        <path d="M256 0C114.6 0 0 114.6 0 256s114.6 256 256 256 256-114.6 256-256S397.4 0 256 0zM256 48c36.1 0 77.1 53.5 94.1 125.1H161.9C178.9 101.5 219.9 48 256 48zM66.7 173.1h73.8c-4.1 26.4-6.5 54.1-6.5 82.9s2.3 56.5 6.5 82.9H66.7C54.7 313.8 48 285.7 48 256s6.7-57.8 18.7-82.9zM161.9 338.9h188.2C333.1 410.5 292.1 464 256 464s-77.1-53.5-94.1-125.1zM371.5 338.9h73.8c12 25.1 18.7 53.2 18.7 82.9s-6.7 57.8-18.7 82.9h-73.8c4.1-26.4 6.5-54.1 6.5-82.9s-2.4-56.5-6.5-82.9zM371.5 173.1c-4.1-26.4-6.5-54.1-6.5-82.9s-2.4-56.5-6.5-82.9h73.8C457.3 32.2 464 60.3 464 90s-6.7 57.8-18.7 82.9h-73.8zM155.9 173.1h200.2c4.7 22.3 7.4 46.2 7.4 70.9s-2.7 48.6-7.4 70.9H155.9c-4.7-22.3-7.4-46.2-7.4-70.9s2.7-48.6 7.4-70.9z"/>
                    </svg>
                    CPAlead Offers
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
                    sandbox="allow-popups allow-same-origin allow-scripts allow-forms allow-top-navigation-by-user-activation allow-popups-to-escape-sandbox"
                    referrerpolicy="no-referrer"
                ></iframe>

            </div>

        </div>

    @else

        <div class="offerwall-error">

            <p>
                The offerwall is temporarily unavailable.
                Please try again later.
            </p>

        </div>

    @endif

</div>
@endsection