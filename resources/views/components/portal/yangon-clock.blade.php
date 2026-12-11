@php($yangonNow = now('Asia/Yangon'))

<div class="portal-yangon-clock" data-yangon-clock role="group" aria-label="Current time in Yangon">
    <x-admin.icon name="clock" size="18" />
    <span class="portal-yangon-clock__values">
        <time class="portal-yangon-clock__time" data-yangon-clock-time datetime="{{ $yangonNow->toAtomString() }}">{{ $yangonNow->format('h:i A') }}</time>
        <span class="portal-yangon-clock__date-line">
            <time class="portal-yangon-clock__date" data-yangon-clock-date datetime="{{ $yangonNow->format('Y-m-d') }}">{{ $yangonNow->format('d M Y') }}</time>
            <span aria-hidden="true"> · MMT</span>
        </span>
    </span>
</div>
