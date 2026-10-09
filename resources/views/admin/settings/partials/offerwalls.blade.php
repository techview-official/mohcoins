<div class="partial-section offerwall-settings">

    @php
        $networkCount = isset($networks) ? count($networks) : 0;
    @endphp

    {{-- =========================================================
         HEADER
    ========================================================== --}}

    <div class="settings-card offerwall-settings-card">

        <div class="settings-header settings-header-flex offerwall-settings-header">

            <div class="header-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>

            <div class="header-text">
                <h2>Offerwall Networks</h2>
                <p>Manage your integrated offerwall systems.</p>
            </div>

            <button
                type="button"
                class="btn-submit"
                id="btn-show-add-form"
                data-url="{{ route('admin.settings.load', 'offerwall_form') }}"
            >
                <i class="fas fa-plus"></i>
                Add Network
            </button>

        </div>


        {{-- =====================================================
             EMPTY STATE
        ====================================================== --}}

        @if(empty($networks) || $networkCount === 0)

            <div class="settings-card text-center-muted offerwall-empty-state">

                <i class="fa-solid fa-folder-open card-avatar-icon"></i>

                <h3>No Offerwall Networks</h3>

                <p>
                    No offerwall networks have been configured yet.
                    Add a network to get started.
                </p>

            </div>

        @else

            {{-- =================================================
                 NETWORK CARDS
            ================================================== --}}

            <div class="settings-grid offerwall-settings-grid">

                @foreach($networks as $network)

                    @php
                        $config = $network['config'] ?? [];

                        $code = $network['code'] ?? '';

                        $isActive = (bool) ($config['is_active'] ?? false);

                        $secret = $config['secret'] ?? '';

                        $maskedSecret = $secret !== ''
                            ? str_repeat('*', min(strlen($secret), 12))
                            : 'N/A';

                        $networkName = match ($code) {
                            'cpalead' => 'CPAlead',
                            'monlix' => 'Monlix',
                            'gg' => 'Offerwall.GG',
                            default => strtoupper($code),
                        };
                    @endphp

                    <div
                        class="grid-card offerwall-network-card {{ $isActive ? 'active-border' : 'inactive-border' }}"
                    >

                        {{-- Status --}}
                        <div class="card-status-badge {{ $isActive ? 'status-active' : 'status-inactive' }}">
                            {{ $isActive ? 'Active' : 'Inactive' }}
                        </div>


                        {{-- Main Information --}}
                        <div class="card-main-info">

                            <i class="fa-solid fa-layer-group card-avatar-icon"></i>

                            <div class="offerwall-network-heading">

                                <h3>{{ $networkName }}</h3>

                                <small class="gateway-name">
                                    Offerwall Network
                                </small>

                            </div>

                        </div>


                        {{-- Network Details --}}
                        <div class="card-details">

                            <div class="detail-item">
                                <span>Network Code:</span>

                                <strong>{{ $code ?: 'N/A' }}</strong>
                            </div>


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

                                <strong>{{ $maskedSecret }}</strong>
                            </div>


                            <div class="detail-item">
                                <span>Status:</span>

                                <strong>
                                    {{ $isActive ? 'Enabled' : 'Disabled' }}
                                </strong>
                            </div>

                        </div>


                        {{-- Actions --}}
                        <div class="card-actions-area">

                            <button
                                type="button"
                                class="action-btn edit-btn btn-show-edit-form"
                                data-url="{{ route('admin.settings.load', [
                                    'tab' => 'offerwall_form',
                                    'code' => $code
                                ]) }}"
                            >
                                <i class="fas fa-edit"></i>
                                Edit
                            </button>


                            <form
                                action="{{ route('admin.settings.offerwalls.delete', $code) }}"
                                method="POST"
                                class="delete-ajax-form"
                            >
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="action-btn delete-btn"
                                >
                                    <i class="fas fa-trash"></i>
                                    Delete
                                </button>

                            </form>

                        </div>

                    </div>

                @endforeach

            </div>

        @endif

    </div>

</div>