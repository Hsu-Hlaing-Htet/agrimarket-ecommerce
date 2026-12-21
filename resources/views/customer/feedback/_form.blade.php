<form class="form-stack" method="POST" action="{{ isset($entry) ? route('customer.feedback.update', $entry) : route('customer.feedback.store') }}">
    @csrf
    @isset($entry)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ $entry->revision() }}">
    @endisset
    <x-form-errors />
    <x-feedback.rating-input legend="Rate your experience" aria-label="Rate your AgriMarket experience" :value="old('rating', $entry->rating ?? 0)" :error="$errors->first('rating')" />
    <div class="form-field">
        <label for="feedback-message">{{ __('Your feedback') }}</label>
        <textarea id="feedback-message" name="message" rows="5" maxlength="5000" required placeholder="{{ __('Tell us about your AgriMarket experience') }}" @error('message') aria-invalid="true" @enderror>{{ old('message', $entry->message ?? '') }}</textarea>
        @error('message')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <input type="hidden" name="public_consent" value="0">
        <label class="feedback-consent" for="feedback-consent">
            <input id="feedback-consent" class="accent-[var(--action)]" type="checkbox" name="public_consent" value="1" @checked(old('public_consent', $entry->public_consent ?? false))>
            <span>{{ __('Allow public display of my feedback, name and rating.') }}</span>
        </label>
    </div>
    <div class="feedback-form__actions">
        @isset($entry)<x-button variant="quiet" :href="route('customer.feedback.index')">{{ __('Cancel') }}</x-button>@endisset
        <x-button variant="quiet" type="submit" class="feedback-form__submit">{{ isset($entry) ? 'Save Changes' : 'Submit Feedback' }}</x-button>
    </div>
</form>
