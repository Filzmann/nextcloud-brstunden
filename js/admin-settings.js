document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('brstunden-capability-settings');
    const status = document.getElementById('brstunden-capability-status');
    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const assignments = {};
        for (const fieldset of form.querySelectorAll('[data-capability]')) {
            const capability = String(fieldset.dataset.capability || '');
            assignments[capability] = Array.from(fieldset.querySelectorAll('input[type="checkbox"]:checked')).map((input) => String(input.value));
        }
        if (status) status.textContent = 'Berechtigungen werden gespeichert …';
        try {
            const response = await fetch(OC.generateUrl('/apps/brstunden/api/capability-settings'), {
                method: 'PUT',
                headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
                body: JSON.stringify({assignments}),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Die Berechtigungszuordnung konnte nicht gespeichert werden.');
            if (status) status.textContent = 'Die Berechtigungszuordnung wurde gespeichert.';
        } catch (error) {
            if (status) status.textContent = error instanceof Error ? error.message : 'Die Berechtigungszuordnung konnte nicht gespeichert werden.';
        }
    });

    const roleForm = document.getElementById('brstunden-role-settings');
    const roleStatus = document.getElementById('brstunden-role-status');
    if (roleForm) {
        roleForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const groups = {};
            for (const role of ['member', 'chair', 'deputy']) {
                groups[role] = String(roleForm.elements['role_' + role]?.value || '').trim();
            }
            if (roleStatus) roleStatus.textContent = 'BR-Rollen-Gruppen werden gespeichert …';
            try {
                const response = await fetch(OC.generateUrl('/apps/brstunden/api/role-settings'), {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
                    body: JSON.stringify({groups}),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Die BR-Rollen-Gruppen konnten nicht gespeichert werden.');
                if (roleStatus) roleStatus.textContent = 'Die BR-Rollen-Gruppen wurden gespeichert.';
            } catch (error) {
                if (roleStatus) roleStatus.textContent = error instanceof Error ? error.message : 'Die BR-Rollen-Gruppen konnten nicht gespeichert werden.';
            }
        });
    }

    const localeForm = document.getElementById('brstunden-locale-settings');
    const localeStatus = document.getElementById('brstunden-locale-status');
    if (localeForm) {
        localeForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const locale = String(localeForm.elements['output_locale']?.value || '');
            if (localeStatus) localeStatus.textContent = 'Ausgabelocale wird gespeichert …';
            try {
                const response = await fetch(OC.generateUrl('/apps/brstunden/api/locale-settings'), {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
                    body: JSON.stringify({locale}),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Die Ausgabelocale konnte nicht gespeichert werden.');
                if (localeStatus) localeStatus.textContent = 'Die Ausgabelocale wurde gespeichert (wirksam: ' + String(result.outputLocale || locale) + ').';
            } catch (error) {
                if (localeStatus) localeStatus.textContent = error instanceof Error ? error.message : 'Die Ausgabelocale konnte nicht gespeichert werden.';
            }
        });
    }

    const documentForm = document.getElementById('brstunden-document-settings');
    const documentStatus = document.getElementById('brstunden-document-status');
    const previewButton = document.getElementById('brstunden-document-preview');
    const approveButton = document.getElementById('brstunden-document-approve');
    if (!documentForm) return;

    const documentValues = () => Object.fromEntries(
        ['organizationName', 'organizationAddress', 'issuePlace', 'introText', 'footerText']
            .map((name) => [name, String(documentForm.elements[name]?.value || '')]),
    );
    const resolvePreview = (text, values) => {
        const examples = {
            organization_name: values.organizationName,
            organization_address: values.organizationAddress.replace(/\n/g, ', '),
            issue_place: values.issuePlace,
            issue_date: '03.07.2026',
            month_label: 'Juli 2026',
            member_name: 'Beispielmitglied',
            member_address: 'Musterweg 2, 12345 Beispielstadt',
            template_version: 'Entwurf',
            output_locale: (typeof OC !== 'undefined' && OC.getLocale ? OC.getLocale() : 'de_DE').replace('_', '-'),
        };
        return text.replace(/\{\{([a-z_]+)\}\}/g, (placeholder, name) => examples[name] ?? placeholder);
    };
    const updatePreview = () => {
        const values = documentValues();
        document.getElementById('brstunden-preview-organization').textContent = values.organizationName;
        document.getElementById('brstunden-preview-address').textContent = values.organizationAddress;
        document.getElementById('brstunden-preview-intro').textContent = resolvePreview(values.introText, values);
        document.getElementById('brstunden-preview-issue').textContent = `${values.issuePlace}, 03.07.2026`;
        document.getElementById('brstunden-preview-footer').textContent = resolvePreview(values.footerText, values);
    };
    const request = async (url, method, body = undefined) => {
        const response = await fetch(OC.generateUrl(url), {
            method,
            headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
            body: body === undefined ? undefined : JSON.stringify(body),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Die Dokumentkonfiguration konnte nicht verarbeitet werden.');
        return result;
    };

    previewButton?.addEventListener('click', updatePreview);
    const root = typeof window !== 'undefined' ? window : globalThis;
    const formPayload = () => {
        const instance = root.OCA?.BrStunden?.AdminForm?.instance;
        return instance && typeof instance.payload === 'function' ? instance.payload() : undefined;
    };
    const publishState = (state) => {
        document.dispatchEvent(new CustomEvent('brstunden-document-state', {detail: state}));
    };
    documentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (documentStatus) documentStatus.textContent = 'Entwurf wird gespeichert …';
        try {
            const payload = formPayload();
            const result = await request('/apps/brstunden/api/document-settings', 'PUT', payload ? {document: documentValues(), form: payload} : {document: documentValues()});
            if (documentStatus) documentStatus.textContent = 'Der validierte Entwurf wurde gespeichert und ist noch nicht freigegeben.';
            if (approveButton) approveButton.disabled = false;
            updatePreview();
            publishState(result.state);
        } catch (error) {
            if (documentStatus) documentStatus.textContent = error instanceof Error ? error.message : 'Der Entwurf konnte nicht gespeichert werden.';
        }
    });
    approveButton?.addEventListener('click', async () => {
        if (documentStatus) documentStatus.textContent = 'Entwurf wird freigegeben …';
        try {
            const result = await request('/apps/brstunden/api/document-settings/approve', 'POST');
            const version = result.state?.approved?.version;
            if (documentStatus) documentStatus.textContent = `Vorlage v${version || ''} wurde freigegeben.`;
            approveButton.disabled = true;
            publishState(result.state);
        } catch (error) {
            if (documentStatus) documentStatus.textContent = error instanceof Error ? error.message : 'Der Entwurf konnte nicht freigegeben werden.';
        }
    });
    updatePreview();
});
