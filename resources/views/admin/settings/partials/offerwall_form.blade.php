<div class="partial-section">

    <div class="settings-header">
        <div class="header-icon">
            <i class="fa-solid fa-layer-group"></i>
        </div>

        <div class="header-text">
            <h2>{{ $code ? 'Edit Monlix Offerwall' : 'Add Monlix Offerwall' }}</h2>
            <p>Configure your Monlix offerwall integration</p>
        </div>
    </div>

    <form
        action="{{ route('admin.settings.offerwalls.save') }}"
        method="POST"
        class="settings-form"
    >

        @csrf

        {{-- Offerwall Code --}}
        <div class="form-group">
            <label for="offerwall_code">
                Offerwall
            </label>

            <div class="input-wrapper">
                <input
                    type="text"
                    id="offerwall_code"
                    name="code"
                    value="monlix"
                    readonly
                >

                <small>
                    Monlix is the currently supported offerwall network.
                </small>
            </div>
        </div>

        {{-- Monlix App ID --}}
        <div class="form-group">
            <label for="offerwall_app_id">
                Monlix App ID
            </label>

            <div class="input-wrapper">
                <input
                    type="text"
                    id="offerwall_app_id"
                    name="app_id"
                    value="{{ old('app_id', $config['app_id'] ?? '') }}"
                    required
                    maxlength="255"
                    autocomplete="off"
                    placeholder="Enter your Monlix App ID"
                >

                <small>
                    Your App ID provided by Monlix.
                </small>
            </div>
        </div>

        {{-- Monlix Secret --}}
        <div class="form-group">
            <label for="offerwall_secret">
                Monlix Secret Key
            </label>

            <div class="input-wrapper">
                <input
                    type="password"
                    id="offerwall_secret"
                    name="secret"
                    value="{{ old('secret') }}"
                    maxlength="255"
                    autocomplete="new-password"
                    placeholder="{{ $code ? 'Leave empty to keep the existing secret' : 'Enter your Monlix Secret Key' }}"
                >

                <small>
                    Used to verify Monlix postback requests.
                    For security, the existing secret is not displayed when editing.
                    Leave empty when editing to keep the existing secret.
                </small>
            </div>
        </div>

        {{-- Allowed IPs --}}
        <div class="form-group">
            <label for="offerwall_ips">
                Allowed IPs
            </label>

            <div class="input-wrapper">
                <input
                    type="text"
                    id="offerwall_ips"
                    name="ips"
                    value="{{ old(
                        'ips',
                        is_array($config['ips'] ?? null)
                            ? implode(', ', $config['ips'])
                            : ''
                    ) }}"
                    autocomplete="off"
                    placeholder="1.2.3.4, 5.6.7.8"
                >

                <small>
                    Optional. Enter Monlix server IP addresses separated by commas.
                    Leave empty if IP filtering is not configured.
                </small>
            </div>
        </div>

        {{-- Active --}}
        <div class="form-group">
            <label>
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    {{ old(
                        'is_active',
                        $config['is_active'] ?? true
                    ) ? 'checked' : '' }}
                >

                Active Monlix Offerwall
            </label>
        </div>

        {{-- Actions --}}
        <div class="form-actions">

            <button
                type="button"
                class="action-btn edit-btn"
                id="btn-cancel-form"
                data-url="{{ route('admin.settings.load', 'offerwalls') }}"
            >
                Cancel
            </button>

            <button
                type="submit"
                class="btn-submit"
            >
                Save Monlix
            </button>

        </div>

    </form>

</div>