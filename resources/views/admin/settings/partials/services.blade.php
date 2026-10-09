<div class="partial-section gateway-settings">

    {{-- Header --}}
    <div class="settings-header settings-header-flex gateway-settings-header">

        <div class="header-icon">
            <i class="fa-solid fa-credit-card"></i>
        </div>

        <div class="header-text">
            <h2>Payment Gateways</h2>
            <p>Manage your integrated payment service providers.</p>
        </div>

        <button
            type="button"
            class="btn-submit"
            id="btn-show-add-form"
            data-url="{{ route('admin.settings.load', 'gateway_form') }}"
        >
            <i class="fa-solid fa-plus"></i>
            Add Gateway
        </button>

    </div>


    {{-- Gateway List --}}
    @if(empty($gateways) || count($gateways) === 0)

        <div class="settings-card gateway-empty-state">

            <div class="gateway-empty-icon">
                <i class="fa-solid fa-credit-card"></i>
            </div>

            <h3>No Payment Gateways</h3>

            <p>
                No payment gateways have been configured yet.
                Add a gateway to get started.
            </p>

            <button
                type="button"
                class="btn-submit"
                id="btn-show-add-form"
                data-url="{{ route('admin.settings.load', 'gateway_form') }}"
            >
                <i class="fa-solid fa-plus"></i>
                Add First Gateway
            </button>

        </div>

    @else

        <div class="settings-grid gateway-settings-grid">

            @foreach($gateways as $gateway)

                @php
                    $config = $gateway['config'] ?? [];
                    $code = $gateway['code'] ?? '';
                    $isActive = (bool) ($config['is_active'] ?? false);
                    $gatewayName = $config['name'] ?? 'N/A';
                    $endpoint = $config['api_endpoint'] ?? '';
                @endphp

                <div
                    class="grid-card gateway-card"
                    data-gateway-card
                >

                    {{-- Status --}}
                    <div class="card-status-badge {{ $isActive ? 'status-active' : 'status-inactive' }}">
                        <span class="gateway-status-dot"></span>
                        {{ $isActive ? 'Active' : 'Inactive' }}
                    </div>


                    {{-- Gateway Information --}}
                    <div class="card-main-info gateway-card-main">

                        <div class="gateway-avatar">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>

                        <div class="gateway-heading">
                            <h3>{{ strtoupper($code) }}</h3>
                            <span class="gateway-subtitle">
                                Payment Provider
                            </span>
                        </div>

                    </div>


                    {{-- Details --}}
                    <div class="card-details gateway-card-details">

                        <div class="detail-item">
                            <span>Name</span>
                            <strong title="{{ $gatewayName }}">
                                {{ $gatewayName }}
                            </strong>
                        </div>

                        <div class="detail-item">
                            <span>Endpoint</span>

                            <strong
                                title="{{ $endpoint ?: 'Not configured' }}"
                                class="gateway-endpoint"
                            >
                                {{ $endpoint ? \Illuminate\Support\Str::limit($endpoint, 35) : 'Not configured' }}
                            </strong>
                        </div>

                    </div>


                    {{-- Display Mode --}}
                    <div class="gateway-display">

                        <div class="card-actions-area gateway-card-actions">

                            <button
                                type="button"
                                class="action-btn edit-btn gateway-edit-btn"
                                aria-label="Edit {{ $code }}"
                            >
                                <i class="fa-solid fa-pen-to-square"></i>
                                Edit
                            </button>

                            <form
                                action="{{ route('admin.settings.gateways.delete', $code) }}"
                                method="POST"
                                class="delete-ajax-form"
                            >
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="action-btn delete-btn"
                                >
                                    <i class="fa-solid fa-trash"></i>
                                    Delete
                                </button>
                            </form>

                        </div>

                    </div>


                    {{-- Edit Mode: Loaded by the existing AJAX workflow --}}
                    <div class="gateway-edit-form" style="display: none;">

                        <div class="gateway-edit-placeholder">
                            <i class="fa-solid fa-circle-info"></i>
                            <span>
                                Edit mode is ready. Use the existing gateway
                                editing workflow to load the editable fields.
                            </span>
                        </div>

                        <button
                            type="button"
                            class="action-btn gateway-cancel-btn"
                        >
                            <i class="fa-solid fa-xmark"></i>
                            Cancel
                        </button>

                    </div>

                </div>

            @endforeach

        </div>

    @endif

</div>