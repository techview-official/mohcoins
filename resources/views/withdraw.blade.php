<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @include('partials.global-assets')

    <link rel="stylesheet" href="{{ asset('css/withdrawal.css') }}">

    <title>Withdrawal Request | MOHCoins</title>
</head>

<body>

<div class="container">

    {{-- Balance --}}
    <div class="balance-card">
        <span>Your Available Balance</span>

        <h2>
            {{ number_format($balanceInUsd ?? 0, 2) }}

            <small style="font-size: 12px; margin-left: 4px; color: #facc15;">
                USDT
            </small>
        </h2>
    </div>


    {{-- Alert --}}
    <div id="alert-box" class="naqdino-model"></div>


    {{-- Withdrawal Form --}}
    <form id="withdraw-form" class="withdraw-form">
        @csrf

        {{-- Currency --}}
        <div class="input-group">
            <label for="currency">Currency</label>

            <select name="currency" id="currency" required>
                <option value="USDT" selected>
                    USDT (Tether)
                </option>
            </select>
        </div>


        {{-- Network --}}
        <div class="input-group">
            <label for="network">Network</label>

            <select name="network" id="network" required>
                <option value="" selected disabled>
                    Select network
                </option>

                <option value="BEP20">
                    BEP20 (Binance Smart Chain)
                </option>

                <option value="POLYGON">
                    Polygon
                </option>

                <option value="TRC20">
                    TRC20 (Tron)
                </option>
            </select>
        </div>


        {{-- Wallet Address --}}
        <div class="input-group">
            <label for="wallet_address">
                Wallet Address
            </label>

            <input
                type="text"
                name="wallet_address"
                id="wallet_address"
                placeholder="Wallet address"
                required
                maxlength="255"
                autocomplete="off"
            >
        </div>


        {{-- Amount --}}
        <div class="input-group">
            <label for="amount">
                Amount (USDT)
            </label>

            <input
                type="number"
                name="amount"
                id="amount"
                step="0.01"
                min="10"
                placeholder="10.00"
                required
                inputmode="decimal"
            >
        </div>


        {{-- Device Fingerprint --}}
        <input
            type="hidden"
            name="device_fingerprint"
            id="device_fingerprint"
        >


        {{-- Submit --}}
        <button
            type="submit"
            id="btn-submit"
            class="submit-btn"
        >
            Request

            <span
                id="btn-spinner"
                class="spinner d-none"
            ></span>
        </button>

    </form>


    {{-- Information --}}
    <div class="info-box">
        <i class="fas fa-info-circle"></i>

        Withdrawal requests are processed within 12-24 hours.
        Minimum withdrawal: 10 USDT.
    </div>


    <div class="background"></div>

</div>


@include('partials.notification-popup')
@include('layout.bottom-menu')


{{-- =========================================================
     ThumbmarkJS
========================================================= --}}

<script src="{{ asset('js/thumbmark.js') }}"></script>

<script>
    let fingerprint = null;

    async function generateFingerprint() {

        try {

            if (typeof ThumbmarkJS === 'undefined') {
                throw new Error('ThumbmarkJS not available');
            }

            fingerprint = await ThumbmarkJS.getFingerprint();

            if (!fingerprint) {
                throw new Error('Empty fingerprint');
            }

        } catch (error) {

            /*
             * Fallback fingerprint
             *
             * این فقط برای ثبت اطلاعات دستگاه است.
             * فعلاً برای جلوگیری از چند حساب استفاده نمی‌شود.
             */
            fingerprint = [
                navigator.userAgent.replace(/\s+/g, ''),
                screen.width + 'x' + screen.height,
                new Date().getTimezoneOffset()
            ].join('_');

            console.warn(
                'ThumbmarkJS fingerprint failed. Using fallback.'
            );
        }

        document.getElementById('device_fingerprint').value =
            fingerprint;
    }

    generateFingerprint();
</script>


{{-- =========================================================
     jQuery
========================================================= --}}

<script src="{{ asset('js/jquery-4.0.0.min.js') }}"></script>


{{-- =========================================================
     AJAX Withdrawal
========================================================= --}}

<script>
$(document).ready(function () {

    $('#withdraw-form').on('submit', function (e) {

        e.preventDefault();

        const form = $(this);
        const btn = $('#btn-submit');
        const spinner = $('#btn-spinner');
        const alertBox = $('#alert-box');

        /*
         * Fingerprint باید قبل از ارسال آماده شده باشد.
         */
        const fingerprint =
            $('#device_fingerprint').val();

        if (!fingerprint) {

            alertBox
                .removeClass('modal-success')
                .addClass('modal-error')
                .text('Please wait a moment and try again.')
                .fadeIn(300);

            return;
        }


        /*
         * جلوگیری از ارسال چندباره
         */
        btn.prop('disabled', true);
        spinner.removeClass('d-none');


        /*
         * پاک کردن Alert قبلی
         */
        alertBox
            .hide()
            .removeClass('modal-success modal-error')
            .css({
                'background-color': '',
                'color': '',
                'border': ''
            });


        $.ajax({

            url: "{{ route('withdraw.store') }}",

            type: "POST",

            data: form.serialize(),

            headers: {
                'Accept': 'application/json'
            },


            success: function (response) {

                /*
                 * فعال کردن دوباره دکمه
                 */
                btn.prop('disabled', false);
                spinner.addClass('d-none');


                /*
                 * نمایش موفقیت
                 */
                alertBox
                    .removeClass('modal-error')
                    .addClass('modal-success')
                    .text(
                        response.message ||
                        'Your withdrawal request has been submitted.'
                    )
                    .fadeIn(400);


                /*
                 * پاک کردن اطلاعات فرم
                 */
                $('#wallet_address').val('');
                $('#amount').val('');

                $('#network')
                    .prop('selectedIndex', 0);


                /*
                 * مخفی کردن پیام
                 */
                setTimeout(function () {

                    alertBox.fadeOut(600);

                }, 3000);
            },


            error: function (xhr) {

                btn.prop('disabled', false);
                spinner.addClass('d-none');


                alertBox
                    .removeClass('modal-success')
                    .addClass('modal-error');


                /*
                 * Rate Limit
                 */
                if (xhr.status === 429) {

                    alertBox.text(
                        'Please wait a moment before sending another request.'
                    );
                }


                /*
                 * Validation Errors
                 */
                else if (
                    xhr.responseJSON &&
                    xhr.responseJSON.errors
                ) {

                    const messages =
                        Object.values(
                            xhr.responseJSON.errors
                        )
                        .flat()
                        .join(' ');

                    alertBox.text(messages);
                }


                /*
                 * Server Message
                 */
                else if (
                    xhr.responseJSON &&
                    xhr.responseJSON.message
                ) {

                    alertBox.text(
                        xhr.responseJSON.message
                    );
                }


                /*
                 * Unknown Error
                 */
                else {

                    alertBox.text(
                        'An error occurred. Please try again.'
                    );
                }


                alertBox.fadeIn(400);


                setTimeout(function () {

                    alertBox.fadeOut(600);

                }, 5000);
            }

        });

    });

});
</script>

</body>
</html>