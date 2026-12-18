    @php
        $isSuccess = session()->has('success') || session()->has('message');

        $messages = $isSuccess
            ? [session('success') ?? session('message')]
            : $errors->all();
    @endphp

    <div
        class="notification-popup-overlay"
        id="notificationPopupOverlay"
        style="{{ empty($messages) ? 'display: none;' : '' }}"
    >
        <div
            class="notification-popup {{ $isSuccess ? 'popup-success' : 'popup-error' }}"
            role="alert"
            aria-live="polite"
        >

            {{-- Close --}}
            <button
                type="button"
                class="close-btn"
                onclick="closeNotificationPopup()"
                aria-label="Close notification"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>

            {{-- Animated Icon --}}
            <div class="popup-icon" aria-hidden="true">
                <div class="popup-icon-circle">
                    @if($isSuccess)
                        <i class="fa-solid fa-check popup-check-icon"></i>
                    @else
                        <i class="fa-solid fa-xmark popup-error-icon"></i>
                    @endif
                </div>
            </div>

            {{-- Messages --}}
            <div class="popup-messages">
                @foreach($messages as $msg)
                    <p>{{ $msg }}</p>
                @endforeach
            </div>

            {{-- Timer --}}
            <div class="timer-bar" aria-hidden="true">
                <div
                    class="timer-bar-fill"
                    id="timerBarFill"
                ></div>
            </div>

        </div>
    </div>

    <script>
        function closeNotificationPopup() {
            const overlay = document.getElementById('notificationPopupOverlay');

            if (!overlay) {
                return;
            }

            overlay.classList.add('notification-closing');

            setTimeout(function () {
                overlay.style.display = 'none';
                overlay.classList.remove('notification-closeing');
            }, 300);
        }

        document.addEventListener('DOMContentLoaded', function () {
            const overlay = document.getElementById('notificationPopupOverlay');

            if (!overlay) {
                return;
            }

            setTimeout(function () {
                closeNotificationPopup();
            }, 15000);

            overlay.addEventListener('click', function (event) {
                if (event.target === overlay) {
                    closeNotificationPopup();
                }
            });
        });
        
function showNotification(message, type = 'success') {
    const overlay = document.getElementById('notificationPopupOverlay');

    if (!overlay) return;

    const popup = overlay.querySelector('.notification-popup');
    const messages = overlay.querySelector('.popup-messages');

    if (!popup || !messages) return;

    popup.classList.remove('popup-success', 'popup-error');
    popup.classList.add(type === 'error' ? 'popup-error' : 'popup-success');

    messages.innerHTML = '';

    const paragraph = document.createElement('p');
    paragraph.textContent = message;
    messages.appendChild(paragraph);

    overlay.style.display = '';
    overlay.classList.remove('notification-closing');

    clearTimeout(window.notificationPopupTimer);

    window.notificationPopupTimer = setTimeout(function () {
        closeNotificationPopup();
    }, 15000);
}
    </script>
