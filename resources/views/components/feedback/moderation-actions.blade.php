@props(['feedback'])
<div class="flex items-center gap-2" data-no-row-dialog>
    @foreach(['approve' => ['Approve', 'user-check', 'APPROVED'], 'reject' => ['Reject', 'user-minus', 'REJECTED'], 'hide' => ['Hide', 'eye', 'HIDDEN']] as $action => [$label, $icon, $status])
        @if($feedback->status !== $status)
            <button type="button" class="admin-table-action" title="{{ $label }} feedback" aria-label="{{ $label }} feedback {{ $feedback->id }}" data-dialog-open="feedback-{{ $feedback->id }}-{{ $action }}"><x-admin.icon :name="$icon" size="18" /></button>
            <x-modal :id="'feedback-'.$feedback->id.'-'.$action" :title="$label.' Feedback'" :description="$label.' this customer feedback?'">
                <p>Customer wording and public consent will remain unchanged.</p>
                <form class="admin-user-modal-actions" method="POST" action="{{ route('admin.feedback.moderate', $feedback) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="{{ $action }}">
                    <input type="hidden" name="revision" value="{{ $feedback->revision() }}">
                    <x-button type="button" variant="quiet" data-dialog-close>Cancel</x-button>
                    <x-button type="submit">{{ $label }}</x-button>
                </form>
            </x-modal>
        @endif
    @endforeach
</div>
