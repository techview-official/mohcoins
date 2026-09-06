<div class="partial-section">
    <div class="section-header">
        <h4>Offerwall Networks</h4>
        <button type="button" class="btn btn-primary btn-add" onclick="toggleOfferwallForm()">
            <i class="fas fa-plus"></i> Add Network
        </button>
    </div>

    {{-- فرم افزودن/ویرایش شبکه (در حالت پیش‌فرض مخفی) --}}
    <div id="offerwall-form-container" style="display: none; margin-bottom: 20px;">
        <form method="POST" action="{{ route('admin.offerwalls.save') }}" class="admin-form">
            @csrf
            <input type="hidden" name="code" id="offerwall-code">

            <div class="form-row">
                <div class="form-group">
                    <label>Code (unique key)</label>
                    <input type="text" name="code" id="offerwall-code-display" required placeholder="e.g., adgem" pattern="[a-z0-9_]+">
                    <small>Used in webhook (network=...). No spaces or special chars.</small>
                </div>
                <div class="form-group">
                    <label>Secret Key</label>
                    <input type="text" name="secret" id="offerwall-secret" required>
                </div>
            </div>

            <div class="form-group">
                <label>Allowed IPs (comma separated)</label>
                <input type="text" name="ips" id="offerwall-ips" placeholder="1.2.3.4, 5.6.7.8">
            </div>

            <h5>Parameter Mapping</h5>
            <div class="form-row">
                <div class="form-group">
                    <label>Sub ID</label>
                    <input type="text" name="sub_id" id="offerwall-sub_id" required placeholder="subId">
                </div>
                <div class="form-group">
                    <label>Payout</label>
                    <input type="text" name="payout" id="offerwall-payout" required placeholder="payout">
                </div>
                <div class="form-group">
                    <label>Signature</label>
                    <input type="text" name="signature" id="offerwall-signature" required placeholder="signature">
                </div>
                <div class="form-group">
                    <label>Transaction ID</label>
                    <input type="text" name="transaction_id" id="offerwall-transaction_id" required placeholder="transaction_id">
                </div>
                <div class="form-group">
                    <label>Offer ID</label>
                    <input type="text" name="offer_id" id="offerwall-offer_id" required placeholder="offer_id">
                </div>
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_active" id="offerwall-is_active" checked> Active
                </label>
            </div>

            <button type="submit" class="btn btn-success">Save Network</button>
            <button type="button" class="btn btn-secondary" onclick="toggleOfferwallForm()">Cancel</button>
        </form>
    </div>

    {{-- جدول شبکه‌ها --}}
    @if(empty($networks))
        <div class="empty-state">No offerwall networks defined.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Secret</th>
                    <th>IPs</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($networks as $network)
                    <tr>
                        <td>{{ $network['code'] }}</td>
                        <td>{{ Str::limit($network['config']['secret'] ?? '', 20) }}</td>
                        <td>{{ is_array($network['config']['ips'] ?? null) ? implode(', ', $network['config']['ips']) : '' }}</td>
                        <td>
                            @if($network['config']['is_active'] ?? false)
                                <span class="badge badge-active">Active</span>
                            @else
                                <span class="badge badge-inactive">Inactive</span>
                            @endif
                        </td>
                        <td class="actions-cell">
                            <button type="button" class="btn btn-sm btn-edit"
                                    onclick="editOfferwall('{{ $network['code'] }}', @json($network['config']))">
                                Edit
                            </button>
                            <form action="{{ route('admin.offerwalls.delete', $network['code']) }}" method="POST" style="display: inline;" onsubmit="return confirm('Delete this network?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

<script>
    // تابع نمایش/مخفی کردن فرم
    function toggleOfferwallForm() {
        const formContainer = document.getElementById('offerwall-form-container');
        if (formContainer.style.display === 'none') {
            formContainer.style.display = 'block';
            // پاک کردن فرم برای ایجاد جدید
            document.getElementById('offerwall-code').value = '';
            document.getElementById('offerwall-code-display').value = '';
            document.getElementById('offerwall-secret').value = '';
            document.getElementById('offerwall-ips').value = '';
            document.getElementById('offerwall-sub_id').value = '';
            document.getElementById('offerwall-payout').value = '';
            document.getElementById('offerwall-signature').value = '';
            document.getElementById('offerwall-transaction_id').value = '';
            document.getElementById('offerwall-offer_id').value = '';
            document.getElementById('offerwall-is_active').checked = true;
            document.getElementById('offerwall-code-display').removeAttribute('readonly');
        } else {
            formContainer.style.display = 'none';
        }
    }

    // تابع ویرایش: پر کردن فرم با داده‌های یک شبکه
    function editOfferwall(code, config) {
        document.getElementById('offerwall-code').value = code;
        document.getElementById('offerwall-code-display').value = code;
        document.getElementById('offerwall-secret').value = config.secret || '';
        document.getElementById('offerwall-ips').value = config.ips ? config.ips.join(', ') : '';
        document.getElementById('offerwall-sub_id').value = config.parameter_mapping?.sub_id || '';
        document.getElementById('offerwall-payout').value = config.parameter_mapping?.payout || '';
        document.getElementById('offerwall-signature').value = config.parameter_mapping?.signature || '';
        document.getElementById('offerwall-transaction_id').value = config.parameter_mapping?.transaction_id || '';
        document.getElementById('offerwall-offer_id').value = config.parameter_mapping?.offer_id || '';
        document.getElementById('offerwall-is_active').checked = config.is_active || false;
        
        // در حالت ویرایش، کد را readonly می‌کنیم
        document.getElementById('offerwall-code-display').setAttribute('readonly', 'readonly');
        
        // نمایش فرم
        document.getElementById('offerwall-form-container').style.display = 'block';
    }
</script>