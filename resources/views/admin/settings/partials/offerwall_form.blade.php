<div class="partial-section">

    @php
        $isEdit = !empty($code);

        $network = $code ?: 'monlix';

        $networkName = match ($network) {
            'cpalead' => 'CPAlead',
            'monlix' => 'Monlix',
            default => ucfirst($network),
        };

        $config = $config ?? [];
    @endphp

    <!-- هدر فرم -->
    <div class="settings-header settings-header-flex">
        <div class="header-text">
            <h2>{{ $isEdit ? 'Edit Offerwall Network' : 'Add Offerwall Network' }}</h2>
            <p>
                {{ $isEdit
                    ? 'Update the configuration of your offerwall network'
                    : 'Add a new offerwall network'
                }}
            </p>
        </div>
    </div>

    <form
        action="{{ route('admin.settings.offerwalls.save') }}"
        method="POST"
        id="offerwall-form"
    >
        @csrf

        <!-- Network Code -->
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
                    <option value="monlix">Monlix</option>
                    <option value="cpalead">CPAlead</option>
                </select>

            @endif

        </div>

        <!-- Monlix App ID -->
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
        </div>

        <!-- CPAlead Slug -->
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
        </div>

        <!-- Secret -->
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
                    Leave blank to keep the current secret.
                </small>
            @endif

        </div>

        <!-- Allowed IPs -->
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

        <!-- Active -->
        <div class="form-group">

            <label class="checkbox-label">

                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    {{ old('is_active', $config['is_active'] ?? false) ? 'checked' : '' }}
                >

                <span>
                    Active
                </span>

            </label>

        </div>

        <!-- عملیات -->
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

<script>
document.addEventListener('DOMContentLoaded', function () {

    const networkSelect = document.getElementById('offerwall-code');

    const monlixField = document.getElementById('monlix-app-id-field');
    const cpaleadField = document.getElementById('cpalead-slug-field');

    const monlixInput = document.getElementById('monlix-app-id');
    const cpaleadInput = document.getElementById('cpalead-slug');

    if (!networkSelect) {
        return;
    }

    function updateNetworkFields() {

        const network = networkSelect.value;

        if (network === 'cpalead') {

            cpaleadField.style.display = '';
            monlixField.style.display = 'none';

            cpaleadInput.required = true;
            monlixInput.required = false;

        } else {

            monlixField.style.display = '';
            cpaleadField.style.display = 'none';

            monlixInput.required = true;
            cpaleadInput.required = false;
        }
    }

    networkSelect.addEventListener('change', updateNetworkFields);

    updateNetworkFields();
});
</script>