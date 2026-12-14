document.addEventListener('click', (event) => {
    const edit = event.target.closest?.('[data-profile-edit-button]');
    if (edit) {
        const profile = edit.closest('[data-customer-profile]');
        profile.querySelector('[data-profile-view]').hidden = true;
        profile.querySelector('[data-profile-form]').hidden = false;
        edit.hidden = true;
        profile.querySelector('[name="first_name"]')?.focus();
        return;
    }

    const cancel = event.target.closest?.('[data-profile-cancel]');
    if (cancel) window.location.assign(cancel.closest('[data-customer-profile]').dataset.profileCancelUrl);
});
