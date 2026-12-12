<button type="button" hidden class="secondary save-service" data-save-service="{{ $item->id }}" aria-pressed="false"
    data-removed-label="{{ $bn ? 'সংরক্ষিত তালিকা থেকে সরানো হয়েছে।' : 'Removed from saved services.' }}"
    data-saved-label="{{ $bn ? 'এই ব্রাউজারে সেবাটি সংরক্ষিত হয়েছে।' : 'Saved in this browser.' }}"
    data-save-error="{{ $bn ? 'এই ব্রাউজারে সেবাটি সংরক্ষণ করা যায়নি।' : 'This browser could not save the service.' }}"
    data-save-full="{{ $bn ? '৫০টি সেবা সংরক্ষিত আছে। নতুন সেবা রাখার আগে একটি সরান।' : 'You have 50 saved services. Remove one before saving another.' }}">
    {{ $bn ? 'সেবা সংরক্ষণ করুন' : 'Save service' }}
</button>
<p class="action-status" role="status" data-save-message></p>
