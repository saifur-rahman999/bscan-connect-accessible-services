<button type="button" class="secondary {{ $compactVoice ? 'voice-icon' : '' }}" id="speak" hidden aria-describedby="speech-privacy"
    data-language="{{ $bn ? 'bn-BD' : 'en-US' }}"
    data-start="{{ $bn ? 'কথা বলুন' : 'Speak' }}"
    data-stop="{{ $bn ? 'মাইক্রোফোন বন্ধ করুন' : 'Stop listening' }}"
    data-wait="{{ $bn ? 'মাইক্রোফোন চালু হচ্ছে…' : 'Starting the microphone…' }}"
    data-listening="{{ $bn ? 'শোনা হচ্ছে…' : 'Listening…' }}"
    data-processing="{{ $bn ? 'কথা লেখায় রূপান্তর হচ্ছে…' : 'Transcribing…' }}"
    data-complete="{{ $bn ? 'লেখাটি দেখে প্রয়োজনে সম্পাদনা করুন।' : 'Review or edit the transcript before continuing.' }}"
    data-denied="{{ $bn ? 'মাইক্রোফোনের অনুমতি পাওয়া যায়নি। লিখে অনুসন্ধান চালাতে পারেন।' : 'Microphone access was denied. You can continue by typing.' }}"
    data-failed="{{ $bn ? 'কথা থেকে লেখা পাওয়া যায়নি। আবার চেষ্টা করুন বা লিখুন।' : 'Speech could not be transcribed. Try again or type your request.' }}">
    @include('components.icon', ['name' => 'microphone']) <span @class(['visually-hidden' => $compactVoice])>{{ $bn ? 'কথা বলুন' : 'Speak' }}</span>
</button>
