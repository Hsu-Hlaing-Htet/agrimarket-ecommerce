@forelse($agents as $agent)
    <div class="admin-dashboard-agent"><span class="admin-dashboard-agent__avatar"><x-portal.avatar :user="$agent" /><span class="admin-dashboard-agent__dot" aria-label="{{ __('Online or busy') }}"></span></span><span class="admin-dashboard-agent__name">{{ $agent->full_name }}</span></div>
@empty
    <p class="admin-dashboard-empty">{{ __('No agents online right now.') }}</p>
@endforelse
