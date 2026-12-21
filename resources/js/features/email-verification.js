const resendButton = document.querySelector('[data-verification-resend]');

if (resendButton) {
    const cooldown = document.querySelector('[data-verification-cooldown]');
    const secondsLabel = document.querySelector('[data-verification-seconds]');
    const remaining = Number(resendButton.dataset.seconds || 0);

    if (remaining > 0 && cooldown && secondsLabel) {
        const availableAt = Date.now() + remaining * 1000;
        resendButton.disabled = true;

        const update = () => {
            const seconds = Math.max(0, Math.ceil((availableAt - Date.now()) / 1000));
            secondsLabel.textContent = String(seconds);
            cooldown.hidden = seconds === 0;
            resendButton.disabled = seconds > 0;
            return seconds;
        };

        const timer = window.setInterval(() => {
            if (update() === 0) window.clearInterval(timer);
        }, 1000);
    }
}
