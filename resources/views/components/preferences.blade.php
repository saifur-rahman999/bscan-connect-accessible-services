<details class="preferences" id="access-preferences" hidden>
    <summary>@include('components.icon', ['name' => 'filter']) {{ $bn ? 'প্রদর্শন' : 'Display' }} <span class="visually-hidden">{{ $bn ? 'ও প্রবেশগম্যতার পছন্দ' : 'and accessibility preferences' }}</span></summary>
    <form class="preferences-panel" aria-label="{{ $bn ? 'প্রদর্শনের পছন্দ' : 'Display preferences' }}">
        <fieldset>
            <legend>{{ $bn ? 'লেখার আকার' : 'Text size' }}</legend>
            <div class="preferences-size">
                <button type="button" class="secondary" data-text-size="-1" aria-label="{{ $bn ? 'লেখা ছোট করুন' : 'Decrease text size' }}">A−</button>
                <output id="text-size-value" aria-live="polite">100%</output>
                <button type="button" class="secondary" data-text-size="1" aria-label="{{ $bn ? 'লেখা বড় করুন' : 'Increase text size' }}">A+</button>
            </div>
            <button type="button" class="text-button" data-reset-size>{{ $bn ? 'লেখার আকার আগের মতো করুন' : 'Reset text size' }}</button>
        </fieldset>
        <label class="choice"><input type="checkbox" name="contrast">{{ $bn ? 'রঙের বৈপরীত্য বাড়ান' : 'High contrast' }}</label>
        <label class="choice"><input type="checkbox" name="motion">{{ $bn ? 'নড়াচড়া কমান' : 'Reduce motion' }}</label>
        <label class="choice"><input type="checkbox" name="underline">{{ $bn ? 'লিংকে দাগ স্পষ্ট করুন' : 'Underline links' }}</label>
        <button type="reset" class="text-button">{{ $bn ? 'সব পছন্দ আগের মতো করুন' : 'Reset all display preferences' }}</button>
    </form>
</details>
