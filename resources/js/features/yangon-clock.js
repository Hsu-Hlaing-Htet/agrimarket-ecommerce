export const initializeYangonClock = () => {
    const clocks = [...document.querySelectorAll('[data-yangon-clock]')];
    if (!clocks.length) return;

    const timeFormatter = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Yangon',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    });
    const dateFormatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Yangon',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
    const isoDateFormatter = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Yangon',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    });

    const render = () => {
        const now = new Date();
        const isoDate = Object.fromEntries(
            isoDateFormatter.formatToParts(now).map(({ type, value }) => [type, value]),
        );

        clocks.forEach((clock) => {
            const time = clock.querySelector('[data-yangon-clock-time]');
            const date = clock.querySelector('[data-yangon-clock-date]');

            if (time) {
                time.textContent = timeFormatter.format(now);
                time.dateTime = now.toISOString();
            }

            if (date) {
                date.textContent = dateFormatter.format(now);
                date.dateTime = `${isoDate.year}-${isoDate.month}-${isoDate.day}`;
            }
        });

        window.setTimeout(render, 60_000 - (Date.now() % 60_000));
    };

    render();
};
