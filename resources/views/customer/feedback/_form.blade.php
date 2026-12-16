<form class="form-stack" method="POST" action="{{ isset($entry) ? route('customer.feedback.update', $entry) : route('customer.feedback.store') }}">
    @csrf
    @isset($entry)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ $entry->revision() }}">
    @endisset
    <x-form-errors />
    <div class="form-field">
        <label id="feedback-rating-label" for="feedback-rating">Rating</label>
        <x-admin.dropdown-select id="feedback-rating" name="rating" label="Rate your AgriMarket experience" :required="true" :invalid="$errors->has('rating')" :value="old('rating', $entry->rating ?? '')" :options="[['value' => '', 'label' => 'Select a rating'], ...array_map(fn ($rating) => ['value' => (string)$rating, 'label' => $rating.' '.($rating === 1 ? 'star' : 'stars')], range(1, 5))]" />
        @error('rating')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-field">
        <label for="feedback-message">Your Feedback</label>
        <textarea id="feedback-message" name="message" rows="5" maxlength="5000" required aria-describedby="feedback-message-hint" @error('message') aria-invalid="true" @enderror>{{ old('message', $entry->message ?? '') }}</textarea>
        <p class="field-hint" id="feedback-message-hint">Tell us about your overall AgriMarket experience. Avoid sharing private contact or identity information.</p>
        @error('message')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <input type="hidden" name="public_consent" value="0">
        <label class="flex items-start gap-3" for="feedback-consent">
            <input id="feedback-consent" class="mt-1 accent-[var(--action)]" type="checkbox" name="public_consent" value="1" @checked(old('public_consent', $entry->public_consent ?? false)) aria-describedby="feedback-consent-hint">
            <span>I agree to display my name, rating, and feedback publicly on the AgriMarket landing page.</span>
        </label>
        <p class="field-hint mt-2" id="feedback-consent-hint">Optional. Without consent, your feedback stays private to you and authorized administrators. You can withdraw consent by editing this feedback.</p>
    </div>
    <p class="field-hint">Feedback is reviewed before public display. Editing submitted feedback requires moderation again.</p>
    <div class="flex flex-wrap justify-end gap-3">
        @isset($entry)<x-button variant="quiet" :href="route('customer.feedback.index')">Cancel</x-button>@endisset
        <x-button type="submit">{{ isset($entry) ? 'Save Changes' : 'Submit Feedback' }}</x-button>
    </div>
</form>
