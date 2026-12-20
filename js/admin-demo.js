document.addEventListener('DOMContentLoaded', () => {
    const translate = typeof window !== 'undefined' && typeof window.translate === 'function'
        ? (app, text) => window.translate(app, text)
        : (typeof globalThis.translate === 'function' ? globalThis.translate : (_app, text) => text);
    const confirmation = document.getElementById('brstunden-demo-confirm');
    const button = document.getElementById('brstunden-demo-install');
    const notice = document.getElementById('brstunden-demo-notice');
    if (!confirmation || !button || !notice) return;
    const cleanupConfirmation = document.getElementById('brstunden-demo-cleanup-confirm');
    const cleanupButton = document.getElementById('brstunden-demo-cleanup');
    const status = document.getElementById('brstunden-demo-status');

    function setStatus(text) {
        if (status) status.textContent = text;
    }

    async function post(path) {
        const response = await fetch(OC.generateUrl(path), {
            method: 'POST',
            headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
            body: JSON.stringify({confirmed: true}),
        });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.error || payload.message || 'Fehler');
        return payload;
    }

    function wireAction(confirmBox, actionButton, path, pendingText, successText, failureText, onSuccess) {
        if (!confirmBox || !actionButton) return;
        confirmBox.addEventListener('change', () => { actionButton.disabled = !confirmBox.checked; });
        actionButton.addEventListener('click', async () => {
            if (!confirmBox.checked || actionButton.disabled) return;
            actionButton.disabled = true;
            notice.hidden = false;
            notice.className = 'brs-admin-notice';
            notice.textContent = pendingText;
            try {
                const response = await post(path);
                notice.classList.add('is-success');
                notice.textContent = successText(response);
                confirmBox.checked = false;
                if (onSuccess) onSuccess(response);
            } catch (error) {
                notice.classList.add('is-error');
                notice.textContent = error.message || failureText;
                actionButton.disabled = false;
            }
        });
    }

    wireAction(
        confirmation,
        button,
        '/apps/brstunden/api/admin/demo-pack/install',
        translate('brstunden', 'Demo-Pack wird installiert …'),
        (response) => `${response.result.entries} ${translate('brstunden', 'synthetische Demo-Zeiteinträge wurden angelegt.')}`,
        translate('brstunden', 'Das Demo-Pack konnte nicht installiert werden.'),
        () => setStatus(translate('brstunden', 'Demo-Pack ist aktiv.'))
    );
    wireAction(
        cleanupConfirmation,
        cleanupButton,
        '/apps/brstunden/api/admin/demo-pack/cleanup',
        translate('brstunden', 'Demo-Pack wird entfernt …'),
        (response) => `${response.result.deletedEntries} ${translate('brstunden', 'synthetische Demo-Zeiteinträge wurden entfernt.')}`,
        translate('brstunden', 'Das Demo-Pack konnte nicht entfernt werden.'),
        () => setStatus(translate('brstunden', 'Demo-Pack ist nicht aktiv.'))
    );
});
