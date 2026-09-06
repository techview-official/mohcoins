<div class="partial-section">
    <div class="settings-header">
        <div class="header-icon">
            <i class="fa-solid fa-layer-group"></i>
        </div>
        <div class="header-text">
            <h2>{{ $code ? 'Edit Offerwall' : 'Add New Offerwall' }}</h2>
            <p>Enter your network configurations</p>
        </div>
    </div>

    <form action="{{ route('admin.settings.offerwalls.save') }}" method="POST" class="settings-form">
        @csrf

        <!-- فیلد کد یکتای شبکه آفر وال -->
        <div class="form-group">
            <label for="offerwall_code">Code (Unique Key)</label>
            <div class="input-wrapper">
                <input type="text"
                       id="offerwall_code"
                       name="code"
                       value="{{ old('code', $code ?? '') }}"
                       required
                       placeholder="e.g., adgem"
                       pattern="[a-z0-9_]+"
                       {{ $code ? 'readonly' : '' }}>
                <small>Used in webhook (network=...). No spaces or special chars.</small>
            </div>
        </div>

        <!-- فیلد کلید امنیتی -->
        <div class="form-group">
            <label for="offerwall_secret">Secret Key</label>
            <div class="input-wrapper">
                <input type="text"
                       id="offerwall_secret"
                       name="secret"
                       value="{{ old('secret', $config['secret'] ?? '') }}"
                       required
                       placeholder="Enter Secret Key">
            </div>
        </div>

        <!-- فیلد آی‌پی‌های مجاز -->
        <div class="form-group">
            <label for="offerwall_ips">Allowed IPs (comma separated)</label>
            <div class="input-wrapper">
                <input type="text"
                       id="offerwall_ips"
                       name="ips"
                       value="{{ old('ips', is_array($config['ips'] ?? null) ? implode(', ', $config['ips']) : '') }}"
                       placeholder="1.2.3.4, 5.6.7.8">
            </div>
        </div>

        <!-- تیتر بخش پارامترها با کلاس منسجم شده سیستم -->
        <h5 class="section-subtitle">Parameter Mapping</h5>

        <!-- چیدمان گرید ۵ ستونه یکپارچه پلتفرم -->
        <div class="form-row">
            <div class="form-group">
                <label>Sub ID</label>
                <input type="text" name="sub_id" value="{{ old('sub_id', $config['parameter_mapping']['sub_id'] ?? '') }}" required placeholder="subId">
            </div>
            <div class="form-group">
                <label>Payout</label>
                <input type="text" name="payout" value="{{ old('payout', $config['parameter_mapping']['payout'] ?? '') }}" required placeholder="payout">
            </div>
            <div class="form-group">
                <label>Signature</label>
                <input type="text" name="signature" value="{{ old('signature', $config['parameter_mapping']['signature'] ?? '') }}" required placeholder="signature">
            </div>
            <div class="form-group">
                <label>Transaction ID</label>
                <input type="text" name="transaction_id" value="{{ old('transaction_id', $config['parameter_mapping']['transaction_id'] ?? '') }}" required placeholder="transaction_id">
            </div>
            <div class="form-group">
                <label>Offer ID</label>
                <input type="text" name="offer_id" value="{{ old('offer_id', $config['parameter_mapping']['offer_id'] ?? '') }}" required placeholder="offer_id">
            </div>
        </div>

        <!-- وضعیت فعال بودن شبکه -->
        <div class="form-group">
            <label>
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $config['is_active'] ?? true) ? 'checked' : '' }}>
                Active Network
            </label>
        </div>

        <!-- بخش دکمه‌ها با ساختار جدید و کلاس‌های عمومی پلتفرم -->
        <div class="form-actions">
            <button type="button" class="action-btn edit-btn" id="btn-cancel-form" data-url="{{ route('admin.settings.load', 'offerwalls') }}">Cancel</button>
            <button type="submit" class="btn-submit">Save Network</button>
        </div>
    </form>
</div>