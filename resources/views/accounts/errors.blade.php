@if($errors->any())
<div class="errors account-errors" role="alert" tabindex="-1" data-account-errors>
    <strong>{{ $copy['fixed_fields'] }}</strong>
    <ul>
        @foreach($errors->messages() as $fieldName => $messages)
            @foreach($messages as $message)
            <li>@if(isset($errorFields[$fieldName]))<a href="#{{ $errorFields[$fieldName] }}">{{ $message }}</a>@else{{ $message }}@endif</li>
            @endforeach
        @endforeach
    </ul>
</div>
@endif
