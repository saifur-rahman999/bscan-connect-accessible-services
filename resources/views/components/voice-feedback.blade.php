<div class="voice-utilities">
    <p id="speech-privacy" class="field-hint voice-message" hidden>{{ $bn ? 'কথা থেকে লেখা তৈরির জন্য ব্রাউজার তার সেবা প্রদানকারীর কাছে অডিও পাঠাতে পারে।' : 'Your browser may send audio to its speech recognition provider.' }}</p>
    <button id="cancel-speech" type="button" class="text-button" data-cancelled="{{ $bn ? 'কথা রেকর্ড করা বাতিল হয়েছে।' : 'Voice input cancelled.' }}" hidden>{{ $bn ? 'কথা রেকর্ড বাতিল করুন' : 'Cancel voice input' }}</button>
</div>
<p class="field-hint voice-status" id="speech-status" role="status" data-unsupported="{{ $bn ? 'এই ব্রাউজারে কথা বলে খোঁজা যায় না। লিখে খুঁজুন।' : 'Voice search is unavailable in this browser. You can type your request.' }}"></p>
