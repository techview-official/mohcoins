@if ($errors->any() || session('success') || session('message'))
@php 
$isSuccess = session()->has('success') || session()->has('message');
$messages = $isSuccess ? [session('success') ?? session('message')] : $errors->all();
@endphp
<div class="notification-popup-overlay" id="notificationPopupOverlay">
    <div class="notification-popup {{ $isSuccess ? 'popup-success' : 'popup-error' }}">
        <button class="close-btn" onclick="closeNotificationPopup()">X</button>
        <div class="popup-icon">
            {{ $isSuccess ? '✅' : '⚠' }}    
        </div>
        @foreach($messages as $msg)
        <p>{{ $msg }}</p>
        @endforeach
        <div class="timer-bar">
            <div class="timer-bar-fill" id="timerBarFill"></div>
        </div>
    </div>
</div>

<script>
function closeNotificationPopup() {
    const overlay = document.getElementById('notificationPopupOverlay');
    if(overlay) overlay.style.display = 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('notificationPopupOverlay');
    if(overlay) {
        setTimeout(() => {
            if(overlay) overlay.style.display = 'none';
        }, 15000);
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) closeNotificationPopup();
        });
    }
});

</script>
@endif