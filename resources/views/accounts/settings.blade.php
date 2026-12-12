@if(isset($confirmEmail))
<section class="content-panel">
    <h2>{{ $copy['email_confirm_title'] }}</h2>
    <p>{{ $copy['email_change_target'] }} <strong class="account-email">{{ $member->pending_email }}</strong></p>
    <form method="post" action="{{ $confirmEmail }}" class="account-links">@csrf<button>{{ $copy['confirm_email_change'] }}</button>
        <a href="{{ $accountBase }}/settings">{{ $copy['cancel'] }}</a>
    </form>
</section>
@else
<section class="content-panel">
    <h2>{{ $copy['profile'] }}</h2>
    <form class="staff-form account-form" method="post" action="{{ $accountBase }}/settings/profile">
        @csrf
        <div class="account-field">
            <label for="settings-name">{{ $copy['name'] }}</label>
            <input id="settings-name" name="name" maxlength="150" autocomplete="name" value="{{ old('name', $member->name) }}" required
                @error('name') aria-invalid="true" aria-describedby="settings-name-error" @enderror>
            @error('name')<p class="field-error" id="settings-name-error">{{ $message }}</p>@enderror
        </div>
        <button>{{ $copy['save_changes'] }}</button>
    </form>
</section>
<section class="content-panel" id="account-email-settings">
    <h2>{{ $copy['email_settings'] }}</h2>
    <p class="account-email">{{ $member->email }}</p>
    <p>{{ $copy[$member->hasVerifiedEmail() ? 'verified' : 'verify_help'] }}</p>
    @if($member->pending_email)<p class="field-hint">{{ $copy['email_pending'] }} <strong class="account-email">{{ $member->pending_email }}</strong></p>@endif
    @unless($member->hasVerifiedEmail())
    <form class="account-links" method="post" action="{{ $accountBase }}/verify">@csrf<input type="hidden" name="from" value="settings"><button class="secondary">{{ $copy['resend'] }}</button></form>
    @endunless
    <details id="change-email" @if(session('settings_form') === 'email') open @endif>
        <summary>{{ $copy['change_email'] }}</summary>
        <p>{{ $copy['email_change_help'] }}</p>
        <form class="staff-form account-form" method="post" action="{{ $accountBase }}/settings/email">
            @csrf
            <label for="new-email">{{ $copy['new_email'] }}</label>
            <input id="new-email" type="email" name="email" maxlength="254" autocomplete="email" value="{{ old('email') }}" required>
            @include('accounts.password-field', ['field' => 'current_password', 'fieldId' => 'email-current-password', 'fieldLabel' => $copy['delete_current']])
            <button>{{ $copy['send_email_change'] }}</button>
        </form>
    </details>
</section>
<section class="content-panel">
    <h2>{{ $copy['security'] }}</h2>
    <details id="change-password" @if(session('settings_form') === 'password') open @endif>
        <summary>{{ $copy['change_password'] }}</summary>
        <p>{{ $copy['change_password_help'] }}</p>
        <form class="staff-form account-form" method="post" action="{{ $accountBase }}/settings/password">
            @csrf
            <input name="email" type="text" value="{{ $member->email }}" autocomplete="username" hidden readonly>
            @include('accounts.password-field', ['field' => 'current_password', 'fieldId' => 'settings-current-password', 'fieldLabel' => $copy['delete_current']])
            @include('accounts.password-field', ['field' => 'password', 'fieldId' => 'settings-new-password', 'fieldLabel' => $copy['new_password'], 'newPassword' => true])
            @include('accounts.password-field', ['field' => 'password_confirmation', 'fieldId' => 'settings-confirm-password', 'fieldLabel' => $copy['confirm_password'], 'newPassword' => true, 'confirmation' => true])
            <button>{{ $copy['change_password'] }}</button>
        </form>
    </details>
</section>
<section class="content-panel">
    <h2>{{ $copy['account_privacy'] }}</h2>
    <p>{{ $copy['preferences_private'] }}</p>
    <div class="account-links">
        <a href="{{ $accountBase }}/preferences">{{ $copy['access_preferences'] }}</a>
        <a href="{{ $accountBase }}/saved-services">{{ $copy['saved'] }}</a>
        <a href="/{{ $locale }}/information/privacy">{{ $copy['privacy'] }}</a>
    </div>
</section>
<section class="content-panel account-danger">
    <h2>{{ $copy['delete_title'] }}</h2>
    <a class="secondary button-link" href="{{ $accountBase }}/delete">{{ $copy['delete_title'] }}</a>
</section>
@endif
