<button type="button" hidden class="secondary save-service" data-save-service="{{ $item->id }}" aria-pressed="false"
    data-save-label="{{ $bn ? 'সেবা সংরক্ষণ করুন' : 'Save service' }}"
    data-saved-label="{{ $bn ? 'সেবা সংরক্ষিত' : 'Service saved' }}"
    data-save-error="{{ $bn ? 'এই ব্রাউজারে সেবাটি সংরক্ষণ করা যায়নি।' : 'This browser could not save the service.' }}"
    data-save-full="{{ $bn ? '৫০টি সেবা সংরক্ষিত আছে। নতুন সেবা রাখার আগে একটি সরান।' : 'You have 50 saved services. Remove one before saving another.' }}">
    {{ $bn ? 'সেবা সংরক্ষণ করুন' : 'Save service' }}
</button>
<p class="action-status" role="status" data-save-message></p>
