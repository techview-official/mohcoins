<div class="partial-section">
    <!-- هدر بخش درگاه‌ها با کلاس فلکس یکپارچه سیستم جهت چیدمان دکمه در مقابل عنوان -->
    <div class="settings-header settings-header-flex">
        <div class="header-text">
            <h2>Payment Gateways</h2>
            <p>Manage your integrated payment service providers</p>
        </div>
        <!-- 💡 هماهنگ شده با آیدی دکمه آژاکس اصلی شما برای باز کردن فرم افزودن -->
        <button type="button" class="btn-submit" id="btn-show-add-form" data-url="{{ route('admin.settings.load', 'gateway_form') }}">
            <i class="fas fa-plus"></i> Add Gateway
        </button>
    </div>

    {{-- بررسی وجود یا عدم وجود درگاه‌ها --}}
    @if(empty($gateways) || count($gateways) == 0)
        <div class="settings-card text-center-muted">
            <i class="fa-solid fa-credit-card card-avatar-icon"></i>
            <p>No payment gateways defined.</p>
        </div>
    @else
        <!-- استفاده از شبکه گرید عمومی و منسجم شده پلتفرم -->
        <div class="settings-grid">
            @foreach($gateways as $gateway)
                @php
                    $config = $gateway['config'] ?? [];
                    $isActive = $config['is_active'] ?? false;
                @endphp
                
                <!-- کارت اختصاصی درگاه با کلاس منسجم grid-card -->
                <div class="grid-card {{ $isActive ? 'active-border' : 'inactive-border' }}">
                    <div class="card-status-badge {{ $isActive ? 'status-active' : 'status-inactive' }}">
                        {{ $isActive ? 'Active' : 'Inactive' }}
                    </div>
                    
                    <div class="card-main-info">
                        <i class="fa-solid fa-building-columns card-avatar-icon"></i>
                        <h3>{{ strtoupper($gateway['code']) }}</h3>
                    </div>

                    <div class="card-details">
                        <div class="detail-item">
                            <span>Name:</span>
                            <strong>{{ $config['name'] ?? 'N/A' }}</strong>
                        </div>
                        <div class="detail-item">
                            <span>Endpoint:</span>
                            <strong>{{ Str::limit($config['api_endpoint'] ?? '', 20) }}</strong>
                        </div>
                    </div>

                    <div class="card-actions-area">
                        <!-- 💡 هماهنگ شده با کلاس دکمه آژاکس اصلی شما برای باز کردن فرم ویرایش -->
                        <button type="button" class="action-btn edit-btn btn-show-edit-form" data-url="{{ route('admin.settings.load', ['tab' => 'gateway_form', 'code' => $gateway['code']]) }}">
                            <i class="fas fa-edit"></i> Edit
                        </button>

                        <form action="{{ route('admin.settings.gateways.delete', $gateway['code']) }}" method="POST" class="delete-ajax-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="action-btn delete-btn">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
