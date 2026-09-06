<div class="partial-section">
    <!-- هدر بخش آفر وال همراه با کلاس فلکس برای چیدمان دکمه در مقابل عنوان -->
    <div class="settings-header settings-header-flex">
        <div class="header-text">
            <h2>Offerwall Networks</h2>
            <p>Manage your integrated offerwall systems</p>
        </div>
        <button type="button" class="btn-submit" id="btn-show-add-form" data-url="{{ route('admin.settings.load', 'offerwall_form') }}">
            <i class="fas fa-plus"></i> Add Network
        </button>
    </div>

    {{-- بررسی وجود یا عدم وجود شبکه‌ها --}}
    @if(empty($networks) || count($networks) == 0)
        <div class="settings-card text-center-muted">
            <i class="fa-solid fa-folder-open card-avatar-icon"></i>
            <p>No offerwall networks defined.</p>
        </div>
    @else
        <!-- استفاده از ساختار شبکه گرید عمومی یکپارچه سیستم -->
        <div class="settings-grid">
            @foreach($networks as $network)
                @php
                    $config = $network['config'] ?? [];
                    $isActive = $config['is_active'] ?? false;
                @endphp
                
                <!-- کارت اختصاصی هر آفر وال با کلاس عمومی grid-card -->
                <div class="grid-card {{ $isActive ? 'active-border' : 'inactive-border' }}">
                    <div class="card-status-badge {{ $isActive ? 'status-active' : 'status-inactive' }}">
                        {{ $isActive ? 'Active' : 'Inactive' }}
                    </div>
                    
                    <div class="card-main-info">
                        <i class="fa-solid fa-layer-group card-avatar-icon"></i>
                        <h3>{{ strtoupper($network['code']) }}</h3>
                    </div>

                    <div class="card-details">
                        <div class="detail-item">
                            <span>Secret Key:</span>
                            <strong>{{ Str::limit($config['secret'] ?? 'N/A', 12) }}</strong>
                        </div>
                    </div>

                    <div class="card-actions-area">
                        <button type="button" class="action-btn edit-btn btn-show-edit-form" data-url="{{ route('admin.settings.load', ['tab' => 'offerwall_form', 'code' => $network['code']]) }}">
                            <i class="fas fa-edit"></i> Edit
                        </button>

                        <form action="{{ route('admin.settings.offerwalls.delete', $network['code']) }}" method="POST" class="delete-ajax-form">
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
