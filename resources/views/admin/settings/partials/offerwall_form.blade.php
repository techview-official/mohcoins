<div class="partial-section offerwall-form-settings">

    @php
        $isEdit = !empty($code);

        $network = $code ?: 'monlix';

        $networkName = match ($network) {
            'cpalead' => 'CPAlead',
            'monlix' => 'Monlix',
            'gg' => 'Offerwall.GG',
            default => ucfirst($network),
        };

        $config = $config ?? [];
    @endphp


    {{-- =========================================================
         OFFERWALL FORM CARD
    ========================================================== --}}

    <div class="settings-card offerwall-form-card">

        {{-- Header --}}
        <div class="settings-header settings-header-flex offerwall-form-header">

            <div class="header-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>

            <div class="header-text">

                <h2>
                    {{ $isEdit ? 'Edit Offerwall Network' : 'Add Offerwall Network' }}
                </h2>

                <p>
                    {{ $isEdit
                        ? 'Update the configuration of your offerwall network.'
                        : 'Configure a new offerwall network for your application.'
                    }}
                </p>

            </div>

        </div>


        {{-- =====================================================
             FORM
        ====================================================== --}}

        <form
            action="{{ route('admin.settings.offerwalls.save') }}"
            method="POST"
            id="offerwall-form"
            class="settings-form offerwall-form"
        >
            @csrf


            {{-- Network Code --}}
            <div class="form-group">

                <label for="offerwall-code">
                    Network
                </label>

                @if($isEdit)

                    <input
                        type="text"
                        id="offerwall-code"
                        name="code"
                        value="{{ $network }}"
                        readonly
                    >

                @else

                    <select
                        id="offerwall-code"
                        name="code"
                        required
                    >
                        <option value="monlix" {{ old('code', $network) === 'monlix' ? 'selected' : '' }}>
                            Monlix
                        </option>

                        <option value="cpalead" {{ old('code', $network) === 'cpalead' ? 'selected' : '' }}>
                            CPAlead
                        </option>

                        <option value="gg" {{ old('code', $network) === 'gg' ? 'selected' : '' }}>
                            Offerwall.GG
                        </option>
                    </select>

                @endif

                <small class="form-help">
                    Select the offerwall provider you want to configure.
                </small>

            </div>


            {{-- Monlix App ID --}}
            <div
                class="form-group network-field"
                id="monlix-app-id-field"
                style="{{ $network === 'monlix' ? '' : 'display:none;' }}"
            >

                <label for="monlix-app-id">
                    Monlix App ID
                </label>

                <input
                    type="text"
                    id="monlix-app-id"
                    name="app_id"
                    value="{{ old('app_id', $config['app_id'] ?? '') }}"
                    maxlength="255"
                    placeholder="Enter Monlix App ID"
                    {{ $network === 'monlix' ? 'required' : '' }}
                >

                <small class="form-help">
                    Enter the application ID provided by Monlix.
                </small>

            </div>


            {{-- CPAlead Slug --}}
            <div
                class="form-group network-field"
                id="cpalead-slug-field"
                style="{{ $network === 'cpalead' ? '' : 'display:none;' }}"
            >

                <label for="cpalead-slug">
                    CPAlead Wall Slug
                </label>

                <input
                    type="text"
                    id="cpalead-slug"
                    name="slug"
                    value="{{ old('slug', $config['slug'] ?? '') }}"
                    maxlength="255"
                    placeholder="Enter CPAlead Wall Slug"
                    {{ $network === 'cpalead' ? 'required' : '' }}
                >

                <small class="form-help">
                    Enter the wall slug associated with your CPAlead account.
                </small>

            </div>


            {{-- Offerwall.GG Public Key --}}
            <div
                class="form-group network-field"
                id="gg-public-key-field"
                style="{{ $network === 'gg' ? '' : 'display:none;' }}"
            >

                <label for="gg-public-key">
                    Offerwall.GG Public Key
                </label>

                <input
                    type="text"
                    id="gg-public-key"
                    name="public_key"
                    value="{{ old('public_key', $config['public_key'] ?? '') }}"
                    maxlength="255"
                    placeholder="Enter Offerwall.GG Public Key"
                    {{ $network === 'gg' ? 'required' : '' }}
                >

                <small class="form-help">
                    Enter the public key provided by Offerwall.GG.
                </small>

            </div>


            {{-- Secret --}}
            <div class="form-group">

                <label for="offerwall-secret">
                    Secret Key / Password
                </label>

                <input
                    type="password"
                    id="offerwall-secret"
                    name="secret"
                    maxlength="255"
                    placeholder="{{ $isEdit ? 'Leave blank to keep current secret' : 'Enter secret key / password' }}"
                    autocomplete="new-password"
                    {{ !$isEdit ? 'required' : '' }}
                >

                @if($isEdit)

                    <small class="form-help">
                        <i class="fas fa-info-circle"></i>
                        Leave blank to keep the current secret.
                    </small>

                @else

                    <small class="form-help">
                        Enter the secret key or password required by this provider.
                    </small>

                @endif

            </div>


            {{-- Allowed IPs --}}
            <div class="form-group">

                <label for="offerwall-ips">
                    Allowed IP Addresses
                </label>

                <input
                    type="text"
                    id="offerwall-ips"
                    name="ips"
                    value="{{ old('ips', isset($config['ips']) && is_array($config['ips']) ? implode(', ', $config['ips']) : '') }}"
                    placeholder="IP1, IP2, IP3"
                >

                <small class="form-help">
                    Optional. Separate multiple IP addresses with commas.
                </small>

            </div>


            {{-- Active --}}
            <div class="form-group offerwall-active-group">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $config['is_active'] ?? false) ? 'checked' : '' }}
                    >

                    <span>Active</span>

                </label>

                <small class="form-help">
                    Enable or disable this offerwall network.
                </small>

            </div>


            {{-- Actions --}}
            <div class="form-actions">

                <button
                    type="submit"
                    class="btn-submit"
                >
                    <i class="fas fa-save"></i>

                    {{ $isEdit ? 'Update Network' : 'Save Network' }}
                </button>

                <button
                    type="button"
                    class="btn-cancel"
                    id="btn-cancel-offerwall-form"
                >
                    <i class="fas fa-times"></i>
                    Cancel
                </button>

            </div>

        </form>

    </div>

</div>