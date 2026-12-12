<section class="content-panel account-verification">
    <h2>@include('components.icon', ['name' => 'mail']) {{ $copy['verify_email'] }}</h2>
    <p>{{ $copy['verify_help'] }} {{ $copy['verify_inbox'] }}</p>
    @if(app()->environment('local') && config('mail.default') === 'log')<p class="field-hint">{{ $copy['local_mail'] }}</p>@endif
    <div class="account-links">
        <form method="post" action="{{ $accountBase }}/verify">@csrf<button class="secondary">{{ $copy['resend'] }}</button></form>
        <a href="{{ $accountBase }}/settings#account-email-settings">{{ $copy['email_settings'] }}</a>
    </div>
</section>
