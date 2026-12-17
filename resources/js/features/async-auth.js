// A normal GET lets Laravel restore its usual login redirect and intended URL.
export const restoreAuthentication = response => {
    if (response.status !== 401 && response.status !== 419) return false;
    window.location.assign(window.location.href);
    return true;
};
