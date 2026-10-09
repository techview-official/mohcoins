<div class="partial-section commission-settings">

    <div class="settings-card commission-settings-card">

        {{-- Header --}}
        <div class="settings-header commission-settings-header">

            <div class="header-icon">
                <i class="fa-solid fa-sliders"></i>
            </div>

            <div class="header-text">
                <h2>Commission Settings</h2>
                <p>
                    Configure task reward distribution and referral commissions.
                </p>
            </div>

        </div>


        {{-- Commission Form --}}
        <form
            action="{{ route('admin.settings.commissions.update') }}"
            method="POST"
            class="settings-form commission-settings-form"
        >
            @csrf

            {{-- User Task Reward Percentage --}}
            <div class="form-group">

                <label for="user_task_commission_percent">
                    <i class="fa-solid fa-wallet label-icon"></i>
                    User Task Reward (%)
                </label>

                <div class="input-wrapper">

                    <input
                        type="number"
                        id="user_task_commission_percent"
                        name="user_task_commission_percent"
                        step="0.01"
                        min="0"
                        max="100"
                        value="{{ old('user_task_commission_percent', $userCommission) }}"
                        placeholder="0.00"
                        required
                    >

                    <span class="input-addon">
                        <i class="fa-solid fa-percent"></i>
                    </span>

                </div>

                <small class="commission-help">
                    Percentage of the task reward paid to the user who completes the task.
                </small>

            </div>


            {{-- Referral Commission --}}
            <div class="form-group">

                <label for="referral_commission_percent">
                    <i class="fa-solid fa-users label-icon"></i>
                    Referral Commission (%)
                </label>

                <div class="input-wrapper">

                    <input
                        type="number"
                        id="referral_commission_percent"
                        name="referral_commission_percent"
                        step="0.01"
                        min="0"
                        max="100"
                        value="{{ old('referral_commission_percent', $referralCommission) }}"
                        placeholder="0.00"
                        required
                    >

                    <span class="input-addon">
                        <i class="fa-solid fa-percent"></i>
                    </span>

                </div>

                <small class="commission-help">
                    Percentage used to calculate commissions earned through referrals.
                </small>

            </div>


            {{-- Actions --}}
            <div class="form-actions">

                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Save Settings
                </button>

            </div>

        </form>

    </div>

</div>