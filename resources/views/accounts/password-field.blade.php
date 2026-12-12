@php
$hint = ($newPassword ?? false) && !($confirmation ?? false);
$fieldErrors = $errors->has($field);
$description = trim(($hint ? $fieldId.'-hint ' : '').($fieldErrors ? $fieldId.'-error' : ''));
$show = ($confirmation ?? false) ? $copy['show_confirmation'] : $copy['show_password'];
$hide = ($confirmation ?? false) ? $copy['hide_confirmation'] : $copy['hide_password'];
@endphp
<div class="account-field">
    <label for="{{ $fieldId }}">{{ $fieldLabel }}</label>
    <div class="password-control">
        <input id="{{ $fieldId }}" name="{{ $field }}" type="password" autocomplete="{{ ($newPassword ?? false) ? 'new-password' : 'current-password' }}"
            @if($hint || ($confirmation ?? false)) minlength="12" @endif
            @if($description) aria-describedby="{{ $description }}" @endif
            @if($fieldErrors) aria-invalid="true" @endif required>
        <button type="button" hidden class="secondary password-toggle" aria-controls="{{ $fieldId }}" aria-label="{{ $show }}" data-password-toggle data-show="{{ $show }}" data-hide="{{ $hide }}">
            <span data-eye>@include('components.icon', ['name' => 'eye'])</span>
            <span data-eye-off hidden>@include('components.icon', ['name' => 'eye-off'])</span>
        </button>
    </div>
    @if($hint)<p class="field-hint" id="{{ $fieldId }}-hint">{{ $copy['password_hint'] }}</p>@endif
    @error($field)<p class="field-error" id="{{ $fieldId }}-error">{{ $message }}</p>@enderror
</div>
