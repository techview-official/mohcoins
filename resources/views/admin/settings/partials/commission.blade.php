<div class="partial-section">
    <div class="settings-card">
        <div class="settings-header">
            <div class="header-icon">
                <i class="fas fa-solid fa-sliders"></i>
            </div>
            <div class="header-text">
                <h2>Commission Settings</h2>
                <p>Manage commission percent</p>
            </div>
        </div>
        
        <form action="{{ route('admin.settings.commissions.update') }}" method="POST" class="settings-form">
            @csrf
            
            <!-- فیلد کمیسیون وظایف کاربران -->
            <div class="form-group">
                <label for="user_task_commission_percent">
                    <i class="fa-solid fa-wallet label-icon"></i> User task Commission (%) 
                </label>
                <div class="input-wrapper">
                    <input type="number" 
                           id="user_task_commission_percent" 
                           name="user_task_commission_percent" 
                           step="0.01" 
                           value="{{ $userCommission }}" 
                           placeholder="0.00" 
                           required>
                    <span class="input-addon"><i class="fa-solid fa-percent"></i></span>
                </div>
            </div>
            
            <!-- فیلد کمیسیون زیرمجموعه‌ها -->
            <div class="form-group">
                <label for="referral_commission_percent">
                    <i class="fa-solid fa-users label-icon"></i> Referral Commission (%)
                </label>
                <div class="input-wrapper">
                    <input type="number" 
                           id="referral_commission_percent" 
                           name="referral_commission_percent" 
                           step="0.01" 
                           value="{{ $referralCommission }}" 
                           placeholder="0.00" 
                           required>
                    <span class="input-addon"><i class="fa-solid fa-percent"></i></span>
                </div>
            </div>
            
            <!-- بخش دکمه ثبت فرم -->
            <div class="form-actions">
                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-floppy-disk"></i> Save setting
                </button>
            </div>
        </form>
    </div>
</div>