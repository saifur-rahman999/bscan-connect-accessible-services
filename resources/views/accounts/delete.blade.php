<section class="content-panel account-danger">
    <p>{{ $copy['delete_help'] }}</p>
    <p class="field-hint">{{ $copy['retained_staff_records'] }}</p>
    <form class="staff-form account-form" method="post" action="{{ $accountBase }}/delete" data-account-submit>
        @csrf
        @include('accounts.password-field', ['field' => 'password', 'fieldId' => 'delete-password', 'fieldLabel' => $copy['delete_current']])
        <div class="account-links">
            <button class="danger-button">{{ $copy['delete_confirm'] }}</button>
            <a class="secondary button-link" href="{{ $accountBase }}/settings">{{ $copy['cancel'] }}</a>
        </div>
        <p class="field-hint" role="status" data-submit-status="{{ $copy['submitting'] }}"></p>
    </form>
</section>
