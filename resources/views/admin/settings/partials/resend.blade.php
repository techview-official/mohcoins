<div class="partial-section resend-settings">

    @php
        $config = $resendConfig ?? [];

        $isConfigured = !empty($config['api_key']);
        $isActive = (bool) ($config['is_active'] ?? false);

        $fromAddress = $config['from_address'] ?? '';
        $fromName = $config['from_name'] ?? '';
    @endphp


    {{-- =========================================================
         RESEND SETTINGS CARD
    ========================================================== --}}

    <div class="settings-card resend-configured-card">

        {{-- Header --}}
        <div class="settings-header resend-settings-header">

            <div class="header-icon">
                <i class="fas fa-envelope"></i>
            </div>

            <div class="header-text">
                <h2>Email / Resend</h2>
                <p>Manage your Resend email delivery service.</p>
            </div>

            <span class="status-badge {{ $isConfigured && $isActive ? 'status-active' : 'status-inactive' }}">
                <span class="resend-status-dot"></span>

                @if(!$isConfigured)
                    Not Configured
                @else
                    {{ $isActive ? 'Active' : 'Inactive' }}
                @endif
            </span>

        </div>


        {{-- =====================================================
             CONFIGURED RESEND
        ====================================================== --}}

        @if($isConfigured)

            <div class="grid-card gateway-card {{ $isActive ? 'active-border' : 'inactive-border' }}"
                 data-resend-card>

                {{-- Display --}}
                <div class="resend-display">

                    <div class="card-main-info">

                        <i class="fa-solid fa-envelope card-avatar-icon"></i>

                        <div>
                            <h3>RESEND</h3>

                            <small class="gateway-name">
                                Email Delivery Service
                            </small>
                        </div>

                    </div>


                    {{-- Service Details --}}
                    <div class="card-details">

                        <div class="detail-item">
                            <span>Service:</span>
                            <strong>Resend</strong>
                        </div>

                        <div class="detail-item">
                            <span>API Key:</span>
                            <strong>••••••••</strong>
                        </div>

                        <div class="detail-item">
                            <span>From Address:</span>
                            <strong>{{ $fromAddress ?: 'Not configured' }}</strong>
                        </div>

                        <div class="detail-item">
                            <span>From Name:</span>
                            <strong>{{ $fromName ?: 'Not configured' }}</strong>
                        </div>

                        <div class="detail-item">
                            <span>Status:</span>
                            <strong>{{ $isActive ? 'Enabled' : 'Disabled' }}</strong>
                        </div>

                    </div>


                    {{-- Actions --}}
                    <div class="card-actions-area">

                        <button
                            type="button"
                            class="action-btn edit-btn resend-edit-btn"
                        >
                            <i class="fas fa-edit"></i>
                            Edit
                        </button>

                        <form
                            action="{{ route('admin.settings.resend.delete') }}"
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
                     EDIT RESEND FORM
                ================================================== --}}

                <div class="resend-edit-form" style="display: none;">

                    <div class="gateway-edit-header">

                        <div>
                            <h3>Edit Resend</h3>

                            <small>
                                Update your email delivery configuration.
                            </small>
                        </div>

                    </div>


                    <form
                        action="{{ route('admin.settings.resend.save') }}"
                        method="POST"
                        class="settings-form"
                    >
                        @csrf

                        {{-- API Key --}}
                        <div class="form-group">

                            <label for="resend_api_key">
                                API Key
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="password"
                                    id="resend_api_key"
                                    name="api_key"
                                    value=""
                                    autocomplete="new-password"
                                    placeholder="re_xxxxxxxxxxxxxxxxx"
                                >

                            </div>

                            <span class="form-hint">
                                <i class="fas fa-info-circle"></i>
                                Leave empty to keep the current API key.
                            </span>

                        </div>


                        {{-- From Address --}}
                        <div class="form-group">

                            <label for="resend_from_address">
                                From Address
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="email"
                                    id="resend_from_address"
                                    name="from_address"
                                    value="{{ old('from_address', $fromAddress) }}"
                                    required
                                    placeholder="noreply@example.com"
                                >

                            </div>

                            <span class="form-hint">
                                <i class="fas fa-info-circle"></i>
                                Email address used as the sender.
                            </span>

                        </div>


                        {{-- From Name --}}
                        <div class="form-group">

                            <label for="resend_from_name">
                                From Name
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="text"
                                    id="resend_from_name"
                                    name="from_name"
                                    value="{{ old('from_name', $fromName) }}"
                                    required
                                    placeholder="MOHCoins"
                                >

                            </div>

                            <span class="form-hint">
                                <i class="fas fa-info-circle"></i>
                                Name displayed to email recipients.
                            </span>

                        </div>


                        {{-- Active --}}
                        <div class="form-group toggle-group">

                            <label class="checkbox-container">

                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    {{ old('is_active', $isActive) ? 'checked' : '' }}
                                >

                                Active Resend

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
                                class="action-btn edit-btn resend-cancel-btn"
                            >
                                Cancel
                            </button>

                        </div>

                    </form>

                </div>

            </div>


        @else

            {{-- =================================================
                 INITIAL RESEND CONFIGURATION
            ================================================== --}}

            <div class="resend-setup-card">

                <div class="card-main-info">

                    <i class="fa-solid fa-envelope card-avatar-icon"></i>

                    <div>
                        <h3>Configure Resend</h3>

                        <small class="gateway-name">
                            Connect Resend to send real emails from your application.
                        </small>
                    </div>

                </div>


                <form
                    action="{{ route('admin.settings.resend.save') }}"
                    method="POST"
                    class="settings-form"
                >
                    @csrf

                    {{-- API Key --}}
                    <div class="form-group">

                        <label for="resend_api_key">
                            API Key
                        </label>

                        <div class="input-wrapper">

                            <input
                                type="password"
                                id="resend_api_key"
                                name="api_key"
                                autocomplete="new-password"
                                required
                                placeholder="re_xxxxxxxxxxxxxxxxx"
                            >

                        </div>

                        <span class="form-hint">
                            <i class="fas fa-info-circle"></i>
                            Your Resend API key.
                        </span>

                    </div>


                    {{-- From Address --}}
                    <div class="form-group">

                        <label for="resend_from_address">
                            From Address
                        </label>

                        <div class="input-wrapper">

                            <input
                                type="email"
                                id="resend_from_address"
                                name="from_address"
                                value="{{ old('from_address') }}"
                                required
                                placeholder="noreply@example.com"
                            >

                        </div>

                        <span class="form-hint">
                            <i class="fas fa-info-circle"></i>
                            Email address used as the sender.
                        </span>

                    </div>


                    {{-- From Name --}}
                    <div class="form-group">

                        <label for="resend_from_name">
                            From Name
                        </label>

                        <div class="input-wrapper">

                            <input
                                type="text"
                                id="resend_from_name"
                                name="from_name"
                                value="{{ old('from_name', config('app.name')) }}"
                                required
                                placeholder="MOHCoins"
                            >

                        </div>

                        <span class="form-hint">
                            <i class="fas fa-info-circle"></i>
                            Name displayed to email recipients.
                        </span>

                    </div>


                    {{-- Active --}}
                    <div class="form-group toggle-group">

                        <label class="checkbox-container">

                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                {{ old('is_active', true) ? 'checked' : '' }}
                            >

                            Active Resend

                        </label>

                    </div>


                    {{-- Submit --}}
                    <div class="form-actions-row">

                        <button
                            type="submit"
                            class="btn-submit"
                        >
                            <i class="fas fa-save"></i>
                            Configure Resend
                        </button>

                    </div>

                </form>

            </div>

        @endif

    </div>

</div>