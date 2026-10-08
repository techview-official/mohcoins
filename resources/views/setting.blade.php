{{-- =========================================================
    Email Dialog
========================================================= --}}

<dialog id="email-dialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>
                {{ $user->email ? 'Change email address' : 'Add email address' }}
            </h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="closeSettingsDialog('email-dialog')"
            >
                ×
            </button>

        </div>

        @if(!$user->password_set_at)

            <p class="settings-dialog-danger-text">
                For your account security, you must create a password
                before you can add or change your email address.
            </p>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="closeSettingsDialog('email-dialog')"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="setting-button setting-button-primary"
                    onclick="closeSettingsDialog('email-dialog'); openSettingsDialog('password-dialog')"
                >
                    Set password
                </button>

            </div>

        @else

            <form
                method="POST"
                action="{{ route('setting.email.update') }}"
            >
                @csrf

                <div class="settings-form-group">

                    <label for="settings-email">
                        Email address
                    </label>

                    <input
                        type="email"
                        id="settings-email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        maxlength="255"
                        autocomplete="email"
                        required
                    >

                </div>


                <div class="settings-form-group">

                    <label for="email-current-password">
                        Current password
                    </label>

                    <input
                        type="password"
                        id="email-current-password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >

                </div>


                @if($user->email)

                    <p class="settings-dialog-note">
                        Changing your email address will remove the current
                        verification. A new verification link will be sent
                        to the new address.
                    </p>

                @else

                    <p class="settings-dialog-note">
                        A verification link will be sent to this address
                        after you save it.
                    </p>

                @endif


                <div class="settings-dialog-actions">

                    <button
                        type="button"
                        class="setting-button"
                        onclick="closeSettingsDialog('email-dialog')"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="setting-button setting-button-primary"
                    >
                        {{ $user->email ? 'Change email' : 'Add email' }}
                    </button>

                </div>

            </form>

        @endif

    </div>

</dialog>