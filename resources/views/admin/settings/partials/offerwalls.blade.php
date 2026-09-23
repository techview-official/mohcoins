<div class="partial-section">

    <!-- هدر بخش آفر وال -->
    <div class="settings-header settings-header-flex">
        <div class="header-text">
            <h2>Offerwall Networks</h2>
            <p>Manage your integrated offerwall systems</p>
        </div>

        <button
            type="button"
            class="btn-submit"
            id="btn-show-add-form"
            data-url="{{ route('admin.settings.load', 'offerwall_form') }}"
        >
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

        <!-- گرید شبکه‌های Offerwall -->
        <div class="settings-grid">

            @foreach($networks as $network)

                @php
                    $config = $network['config'] ?? [];

                    $code = $network['code'] ?? '';

                    $isActive = $config['is_active'] ?? false;

                    $secret = $config['secret'] ?? '';

                    $maskedSecret = $secret !== ''
                        ? str_repeat('*', min(strlen($secret), 12))
                        : 'N/A';
                @endphp

                <div class="grid-card {{ $isActive ? 'active-border' : 'inactive-border' }}">

                    <!-- وضعیت شبکه -->
                    <div class="card-status-badge {{ $isActive ? 'status-active' : 'status-inactive' }}">
                        {{ $isActive ? 'Active' : 'Inactive' }}
                    </div>

                    <!-- اطلاعات اصلی -->
                    <div class="card-main-info">
                        <i class="fa-solid fa-layer-group card-avatar-icon"></i>

                        <h3>
                            {{ strtoupper($code) }}
                        </h3>
                    </div>

                    <!-- جزئیات -->
                    <div class="card-details">

                        @if($code === 'cpalead')

                            <div class="detail-item">
                                <span>Slug:</span>

                                <strong>
                                    {{ $config['slug'] ?? 'N/A' }}
                                </strong>
                            </div>

                        @elseif($code === 'monlix')

                            <div class="detail-item">
                                <span>App ID:</span>

                                <strong>
                                    {{ $config['app_id'] ?? 'N/A' }}
                                </strong>
                            </div>

                        @elseif($code === 'gg')

                            <div class="detail-item">
                                <span>Public Key:</span>

                                <strong>
                                    {{ $config['public_key'] ?? 'N/A' }}
                                </strong>
                            </div>

                        @endif

                        <div class="detail-item">
                            <span>Secret Key:</span>

                            <strong>
                                {{ $maskedSecret }}
                            </strong>
                        </div>

                    </div>

                    <!-- عملیات -->
                    <div class="card-actions-area">

                        <button
                            type="button"
                            class="action-btn edit-btn btn-show-edit-form"
                            data-url="{{ route('admin.settings.load', [
                                'tab' => 'offerwall_form',
                                'code' => $code
                            ]) }}"
                        >
                            <i class="fas fa-edit"></i> Edit
                        </button>

                        <form
                            action="{{ route(
                                'admin.settings.offerwalls.delete',
                                $code
                            ) }}"
                            method="POST"
                            class="delete-ajax-form"
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="action-btn delete-btn"
                            >
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>

                    </div>

                </div>

            @endforeach

        </div>

    @endif

</div>