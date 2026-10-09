<div class="partial-section telegram-settings">

    {{-- Telegram Settings Card --}}
    <div class="settings-card telegram-settings-card">

        {{-- Header --}}
        <div class="settings-header settings-header-flex telegram-settings-header">

            <div class="header-text">
                <h2>Telegram Bot</h2>
                <p>Manage your Telegram bot integration</p>
            </div>

            <div class="status-badge {{ $webhookStatus === 'active' ? 'status-active' : 'status-inactive' }}">
                <span class="telegram-status-dot"></span>
                {{ $webhookStatus === 'active' ? 'Connected' : 'Not Connected' }}
            </div>

        </div>

        {{-- Form --}}
        <form
            action="{{ route('admin.settings.telegram.save') }}"
            method="POST"
            class="settings-form telegram-settings-form"
        >
            @csrf

            <div class="form-group">
                <label for="telegram_bot_token">Bot Token</label>

                <div class="input-wrapper">
                    <input
                        type="text"
                        id="telegram_bot_token"
                        name="bot_token"
                        value="{{ old('bot_token', $telegramConfig['bot_token'] ?? '') }}"
                        required
                        placeholder="123456:ABC-DEF..."
                    >
                </div>

                <span class="form-hint">
                    <i class="fas fa-info-circle"></i>
                    Get it from
                    <a href="https://t.me/BotFather" target="_blank" rel="noopener noreferrer">@BotFather</a>
                </span>
            </div>


            <div class="form-group">
                <label for="telegram_bot_username">Bot Username</label>

                <div class="input-wrapper">
                    <input
                        type="text"
                        id="telegram_bot_username"
                        name="bot_username"
                        value="{{ old('bot_username', $telegramConfig['bot_username'] ?? '') }}"
                        required
                        placeholder="my_bot"
                    >
                </div>
            </div>


            <div class="form-group">
                <label for="telegram_admin_chat_id">Admin Chat ID</label>

                <div class="input-wrapper">
                    <input
                        type="text"
                        id="telegram_admin_chat_id"
                        name="admin_chat_id"
                        value="{{ old('admin_chat_id', $telegramConfig['admin_chat_id'] ?? '') }}"
                        required
                        placeholder="123456789"
                    >
                </div>

                <span class="form-hint">
                    <i class="fas fa-info-circle"></i>
                    Your numeric Telegram ID (get it from
                    <a href="https://t.me/userinfobot" target="_blank" rel="noopener noreferrer">@userinfobot</a>)
                </span>
            </div>


            <div class="form-group">
                <label for="telegram_support_username">Support Username</label>

                <div class="input-wrapper">
                    <input
                        type="text"
                        id="telegram_support_username"
                        name="support_username"
                        value="{{ old('support_username', $telegramConfig['support_username'] ?? '') }}"
                        required
                        placeholder="@Mohsen0728"
                    >
                </div>

                <span class="form-hint">
                    <i class="fas fa-info-circle"></i>
                    Telegram username used for the Support button.
                </span>
            </div>


            <div class="form-group">
                <label for="telegram_channel_username">Official Channel Username</label>

                <div class="input-wrapper">
                    <input
                        type="text"
                        id="telegram_channel_username"
                        name="channel_username"
                        value="{{ old('channel_username', $telegramConfig['channel_username'] ?? '') }}"
                        required
                        placeholder="@MOHCoins"
                    >
                </div>

                <span class="form-hint">
                    <i class="fas fa-info-circle"></i>
                    Telegram username used for the Official Channel button.
                </span>
            </div>


            {{-- Active Bot --}}
            <div class="form-group toggle-group telegram-toggle-group">
                <label class="checkbox-container">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $telegramConfig['is_active'] ?? true) ? 'checked' : '' }}
                    >
                    <span>Active Bot</span>
                </label>
            </div>


            {{-- Actions --}}
            <div class="form-actions-row telegram-form-actions">

                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i>
                    Save Telegram Settings
                </button>

                <button
                    type="submit"
                    form="telegram-delete-form"
                    class="btn-delete"
                >
                    <i class="fas fa-trash"></i>
                    Delete Bot
                </button>

            </div>

        </form>

    </div>


    {{-- Hidden Delete Form --}}
    <form
        action="{{ route('admin.settings.telegram.delete') }}"
        method="POST"
        id="telegram-delete-form"
        class="delete-ajax-form"
        onsubmit="return confirm('Are you sure?');"
        style="display: none;"
    >
        @csrf
        @method('DELETE')
    </form>

</div>