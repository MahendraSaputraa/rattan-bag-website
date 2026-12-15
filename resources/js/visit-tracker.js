(function () {
    const pingMeta = document.querySelector('meta[name="visit-ping-url"]');
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');

    if (!pingMeta || !csrfMeta) {
        return;
    }

    const pingUrl = pingMeta.getAttribute('content');
    const csrfToken = csrfMeta.getAttribute('content');

    if (!pingUrl || !csrfToken) {
        return;
    }

    const sendFetchPing = () => {
        if (document.visibilityState !== 'visible') {
            return;
        }

        fetch(pingUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            keepalive: true,
        }).catch(() => {});
    };

    const sendBeaconPing = () => {
        if (!navigator.sendBeacon) {
            return;
        }

        const formData = new FormData();
        formData.append('_token', csrfToken);
        navigator.sendBeacon(pingUrl, formData);
    };

    setTimeout(sendFetchPing, 1500);
    setInterval(sendFetchPing, 15000);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            sendBeaconPing();
        }
    });

    window.addEventListener('pagehide', sendBeaconPing);
})();
