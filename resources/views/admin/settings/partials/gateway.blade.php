<div class="partial-section">

    @php
        $gateway = $gateways[0] ?? null;
        $config = $gateway['config'] ?? [];

        $code = 'nowpayments';
        $isActive = (bool) ($config['is_active'] ?? false);

        $apiKey = $config['api_key'] ?? '';
        $apiSecret = $config['api_secret'] ?? '';
        $uid = $config['additional_config']['uid'] ?? '';
    @endphp


    {{--==========================================================
         NOWPAYMENTS SETTINGS
        ========================================================== --}}

    <div class="settings-card nowpayments-settings-card">

        {{-- Header --}}
        <div class="settings-header settings-header-flex">

            <div class="header-icon">
                <i class="fa-solid fa-building-columns"></i>
            </div>

            <div class="header-text">
                <h2>Payment Gateway</h2>
                <p>Manage your NOWPayments crypto payout gateway.</p>
            </div>

        </div>


        {{-- =====================================================
             GATEWAY CARD
        ====================================================== --}}

        <div class="settings-grid nowpayments-settings-grid">

            <div
                class="grid-card gateway-card {{ $isActive ? 'active-border' : 'inactive-border' }}"
                data-gateway-card
                data-code="nowpayments"
            >

                {{-- Display Mode --}}
                <div class="gateway-display">

                    <div class="card-status-badge-gateway {{ $isActive ? 'status-active' : 'status-inactive' }}">
                        {{ $isActive ? 'Active' : 'Inactive' }}
                    </div>


                    {{-- Gateway Information --}}
                    <div class="card-main-info">

                        <i class="fa-solid fa-building-columns card-avatar-icon"></i>

                        <div>
                            <h3>NOWPAYMENTS</h3>

                            <small class="gateway-name">
                                NOWPayments Crypto Payout Gateway
                            </small>
                        </div>

                    </div>


                    {{-- Details --}}
                    <div class="card-details">

                        <div class="detail-item">
                            <span>Gateway:</span>
                            <strong>NOWPayments</strong>
                        </div>

                        <div class="detail-item">
                            <span>API Endpoint:</span>
                            <strong>
                                https://api.nowpayments.io/v1/payout
                            </strong>
                        </div>

                        <div class="detail-item">
                            <span>API Key:</span>
                            <strong>
                                {{ $apiKey ? '••••••••' : 'Not configured' }}
                            </strong>
                        </div>

                        <div class="detail-item">
                            <span>API Secret:</span>
                            <strong>
                                {{ $apiSecret ? '••••••••' : 'Not configured' }}
                            </strong>
                        </div>

                        <div class="detail-item">
                            <span>Merchant UID:</span>
                            <strong>
                                {{ $uid ?: 'N/A' }}
                            </strong>
                        </div>

                    </div>


                    {{-- Actions --}}
                    <div class="card-actions-area">

                        <button
                            type="button"
                            class="action-btn edit-btn gateway-edit-btn"
                        >
                            <i class="fas fa-edit"></i>
                            Edit
                        </button>


                        {{-- Delete Gateway --}}
                        <form
                            action="{{ route('admin.settings.gateways.delete', 'nowpayments') }}"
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


                {{-- =================================================
                     EDIT MODE
                ================================================== --}}

                <div class="gateway-edit-form" style="display: none;">

                    <div class="gateway-edit-header">
                        <h3>Edit NOWPayments</h3>
                        <small>Update your payout gateway configuration.</small>
                    </div>


                    <form
                        action="{{ route('admin.settings.gateways.save') }}"
                        method="POST"
                        class="gateway-update-form"
                    >
                        @csrf

                        {{-- Gateway --}}
                        <input
                            type="hidden"
                            name="code"
                            value="nowpayments"
                        >


                        {{-- Gateway Name --}}
                        <div class="form-group">

                            <label>Gateway</label>

                            <input
                                type="text"
                                value="NOWPayments"
                                readonly
                            >

                        </div>


                        {{-- API Endpoint --}}
                        <div class="form-group">

                            <label>API Endpoint</label>

                            <input
                                type="text"
                                value="https://api.nowpayments.io/v1/payout"
                                readonly
                            >

                        </div>


                        {{-- API Key --}}
                        <div class="form-group">

                            <label>API Key</label>

                            <input
                                type="password"
                                name="api_key"
                                autocomplete="new-password"
                                placeholder="Leave blank to keep the current API Key"
                                required
                            >

                        </div>


                        {{-- NOWPayments Account Email --}}
                        <div class="form-group">
                            <label>NOWPayments Account Email</label>

                            <input 
                                type="email"
                                name="account_email"
                                value="{{ $config['account_email'] ?? '' }}"
                                placeholder="Your NOWPayments login email"
                                required
                            >

                        </div>

                        {{-- NOWPayments Account password --}}
                        <div class="form-group">
                            <label>NOWPayments Account Password</label>

                            <input 
                                type="password"
                                name="account_password"
                                autocomplete="new-password"
                                placeholder="Enter account password"
                            >

                        </div>

                        {{-- API Secret --}}
                        <div class="form-group">

                            <label>API Secret</label>

                            <input
                                type="password"
                                name="api_secret"
                                autocomplete="new-password"
                                placeholder="Leave blank to keep the current API Secret"
                            >

                        </div>


                        {{-- Merchant UID --}}
                        <div class="form-group">

                            <label>Merchant UID</label>

                            <input
                                type="text"
                                name="uid"
                                value="{{ $uid }}"
                            >

                        </div>


                        {{-- Active Status --}}
                        <div class="form-group toggle-group">

                            <label class="checkbox-container">

                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    {{ $isActive ? 'checked' : '' }}
                                >

                                Active Gateway

                            </label>

                        </div>


                        {{-- Form Actions --}}
                        <div class="form-actions-row">

                            <button
                                type="submit"
                                class="btn-submit"
                            >
                                <i class="fas fa-save"></i>
                                Save Changes
                            </button>

                            <button
                                type="button"
                                class="action-btn edit-btn gateway-cancel-btn"
                            >
                                Cancel
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>