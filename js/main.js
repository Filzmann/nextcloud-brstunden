(function() {
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const format = window.BRStunden.format;
    const overviewRenderer = window.BRStunden.overview;
    const { HourRepository } = window.BRStunden.repositories;
    const { Notice, byId } = window.OCA.BrStunden.Shared.ui;
    const repository = new HourRepository(window.BRStunden.api);
    const noticeBox = new Notice('brs-notice', {
        baseClass: 'brs-notice',
        typeClassPrefix: 'brs-notice-'
    });
    const state = {
        currentUser: null,
        months: [],
        years: [],
        year: new Date().getFullYear(),
        currentYear: new Date().getFullYear(),
        currentMonth: new Date().getMonth() + 1,
        overview: null,
        selectedEntry: null,
        permissions: {}
    };

    function notice(message, type = 'info') {
        noticeBox.show(message, type);
    }

    function errorNotice(error, fallback) {
        const code = error && error.data && typeof error.data.code === 'string' ? error.data.code : null;
        if (code === 'BR_GROUPS_NOT_CONFIGURED') {
            const message = (error && error.message) ? error.message : fallback;
            const adminUrl = (window.OC && typeof window.OC.generateUrl === 'function')
                ? window.OC.generateUrl('/settings/admin/brstunden')
                : '/settings/admin/brstunden';
            noticeBox.showWithLink(message, adminUrl, translate('brstunden', 'Zum Adminbereich'), 'error');
            return;
        }
        noticeBox.error(error, fallback);
    }

    async function init() {
        try {
            window.BRStunden.persistentHorizontalScroll.bind(byId('brstunden-app'));
            const data = await repository.state();
            state.currentUser = data.currentUser;
            state.months = data.months || [];
            state.year = data.defaultYear;
            state.currentYear = data.currentYear || data.defaultYear;
            state.currentMonth = data.currentMonth || data.defaultMonth;
            state.permissions = data.permissions || {};
            const reminders = byId('brs-reminders');
            if (reminders) reminders.hidden = !state.permissions['hours.reminders.read'];
            const addressField = byId('brs-address');
            if (addressField) addressField.value = (data.currentUser && data.currentUser.address) || '';
            renderYearOptions(data.years);
            renderMonthOptions(data.defaultMonth);
            bindEvents();
            await loadYear();
        } catch (e) {
            errorNotice(e, translate('brstunden', 'BR-Stunden konnten nicht geladen werden.'));
        }
    }

    function bindEvents() {
        byId('brs-year').addEventListener('change', loadYear);
        byId('brs-entry-month').addEventListener('change', loadReleasedHours);
        byId('brs-entry-form').addEventListener('submit', saveEntry);
        byId('brs-address-form').addEventListener('submit', saveAddress);
        byId('brs-delete-entry').addEventListener('click', deleteEntry);
        byId('brs-download-payroll').addEventListener('click', downloadPayrollPdf);
        bindSignature();
        byId('brs-overview').addEventListener('click', fillFormFromTable);
        byId('brs-load-reminders').addEventListener('click', loadReminderPreview);
        bindTabs();
    }

    // Tabs: BR-Stunden / Einstellungen (ARIA-Tabellenmuster mit Pfeiltasten)
    function bindTabs() {
        if (typeof document.querySelectorAll !== 'function') return;
        const tabs = Array.from(document.querySelectorAll('#brs-tabs [role="tab"]'));
        if (!tabs.length) return;
        const activateTab = (tab, focus) => {
            tabs.forEach(other => {
                const selected = other === tab;
                other.setAttribute('aria-selected', selected ? 'true' : 'false');
                other.tabIndex = selected ? 0 : -1;
                const panel = document.getElementById(other.getAttribute('aria-controls'));
                if (panel) panel.hidden = !selected;
            });
            if (focus) tab.focus();
        };
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(tab, false));
            tab.addEventListener('keydown', event => {
                let target = null;
                if (event.key === 'ArrowRight') target = tabs[(index + 1) % tabs.length];
                else if (event.key === 'ArrowLeft') target = tabs[(index - 1 + tabs.length) % tabs.length];
                else if (event.key === 'Home') target = tabs[0];
                else if (event.key === 'End') target = tabs[tabs.length - 1];
                if (target) {
                    event.preventDefault();
                    activateTab(target, true);
                }
            });
        });
    }

    function selectedYear() {
        return Number(byId('brs-year').value || state.year);
    }

    function renderYearOptions(years) {
        const select = byId('brs-year');
        const list = (Array.isArray(years) && years.length ? years : [state.currentYear])
            .map(Number)
            .filter((year) => Number.isInteger(year));
        state.years = [...new Set(list)].sort((a, b) => b - a);
        if (!state.years.includes(state.year)) {
            state.year = state.years[0];
        }
        select.innerHTML = state.years.map((year) => {
            const selected = year === state.year ? ' selected' : '';

            return `<${'option value'}="${year}"${selected}>${year}</option>`;
        }).join('');
        select.value = state.year;
    }

    function canEditMonth(year, month) {
        if (year < state.currentYear) {
            return true;
        }

        if (year > state.currentYear) {
            return false;
        }

        return month <= state.currentMonth;
    }

    function renderMonthOptions(preferredMonth) {
        const year = selectedYear();
        const select = byId('brs-entry-month');
        const requestedMonth = Number(preferredMonth || select.value || state.currentMonth);
        let fallbackMonth = null;

        for (const month of state.months) {
            if (canEditMonth(year, month.number)) {
                fallbackMonth = month.number;
            }
        }

        const selectedMonth = canEditMonth(year, requestedMonth) ? requestedMonth : fallbackMonth;
        select.innerHTML = state.months.map((month) => {
            const disabled = !canEditMonth(year, month.number);
            const selected = month.number === selectedMonth;

            return `<${'option value'}="${format.esc(month.number)}"${selected ? ' selected' : ''}${disabled ? ' disabled' : ''}>${format.esc(month.label)}</option>`;
        }).join('');
        select.disabled = selectedMonth === null;
        byId('brs-save-entry').disabled = selectedMonth === null;
        if (!state.selectedEntry || state.selectedEntry.year !== year || state.selectedEntry.month !== selectedMonth) {
            setSelectedEntry(null);
        }
    }

    function loadReleasedHours()
    {
        const uid = state.selectedEntry?.userId ?? state.currentUser.uid;
        const month = Number(byId('brs-entry-month').value || state.currentMonth);
        const row = state.overview?.rows?.find((item) => item.member.uid === uid);
        byId('brs-entry-released-hours').value = String(row?.months?.[month]?.releasedHours ?? '');
    }

    async function loadYear()
    {
        const year = Number(byId('brs-year').value || state.year);
        state.year = year;
        state.overview = null;
        byId('brs-entry-released-hours').value = '';
        setSelectedEntry(null);
        renderMonthOptions();
        notice('');
        try {
            const overview = await repository.yearOverview(year);
            if (selectedYear() !== year)
            {
                return;
            }
            state.overview = overview;
            loadReleasedHours();
            renderOverview();
        } catch (e) {
            errorNotice(e, translate('brstunden', 'Jahresübersicht konnte nicht geladen werden.'));
        }
    }

    async function saveEntry(event) {
        event.preventDefault();
        const month = Number(byId('brs-entry-month').value);
        if (!month) {
            notice(translate('brstunden', 'Für dieses Jahr ist noch kein Monat speicherbar.'), 'error');
            return;
        }

        const payload = {
            year: Number(byId('brs-year').value || state.year),
            month,
            hours: byId('brs-entry-hours').value,
            releasedHours: byId('brs-entry-released-hours').value,
            fobiHours: byId('brs-entry-fobi-hours').value,
            note: byId('brs-entry-note').value,
            userId: state.selectedEntry?.userId || state.currentUser.uid
        };

        try {
            state.overview = await repository.saveEntry(payload);
            notice(translate('brstunden', 'BR-Stunden gespeichert.'), 'success');
            setSelectedEntry({
                year: payload.year,
                month: payload.month,
                userId: payload.userId,
                exists: true,
                canEdit: true,
                canExport: payload.userId === state.currentUser.uid
                    ? Boolean(state.permissions['hours.payroll.export-own'])
                    : Boolean(state.permissions['hours.payroll.export-foreign'])
            });
            renderOverview();
        } catch (e) {
            errorNotice(e, translate('brstunden', 'Eintrag konnte nicht gespeichert werden.'));
        }
    }

    async function saveAddress(event) {
        event.preventDefault();
        try {
            const data = await repository.saveAddress(byId('brs-address').value);
            state.currentUser.address = data.address;
            state.currentUser.place = data.place;
            notice(translate('brstunden', 'Adresse gespeichert.'), 'success');
        } catch (e) {
            errorNotice(e, translate('brstunden', 'Die Adresse konnten nicht gespeichert werden.'));
        }
    }

    async function deleteEntry() {
        if (!state.selectedEntry || !state.selectedEntry.exists) {
            return;
        }

        const year = Number(byId('brs-year').value || state.year);
        const month = Number(byId('brs-entry-month').value);

        try {
            state.overview = await repository.deleteEntry(year, month, state.selectedEntry.userId);
            notice(translate('brstunden', 'Eintrag gelöscht.'), 'success');
            byId('brs-entry-hours').value = '';
            byId('brs-entry-released-hours').value = '';
            byId('brs-entry-fobi-hours').value = '0';
            byId('brs-entry-note').value = '';
            setSelectedEntry({year, month, userId: state.selectedEntry.userId, exists: false, canEdit: true, canExport: false});
            renderOverview();
        } catch (e) {
            errorNotice(e, translate('brstunden', 'Eintrag konnte nicht geloescht werden.'));
        }
    }

    // Grafische Unterschrift: Datei oder Touch-Zeichnung, nur im Speicher (nie serverseitig persistiert).
    const signature = { blob: null };

    function bindSignature() {
        const file = byId('brs-signature-file');
        const pad = byId('brs-signature-pad');
        const clear = byId('brs-signature-clear');
        if (!file || !pad || !clear) {
            return;
        }
        const ctx = pad.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, pad.width, pad.height);
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        let drawing = false;

        const pos = (event) => {
            const rect = pad.getBoundingClientRect();
            return [event.clientX - rect.left, event.clientY - rect.top];
        };
        pad.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            drawing = true;
            pad.setPointerCapture(event.pointerId);
            const [x, y] = pos(event);
            ctx.beginPath();
            ctx.moveTo(x, y);
        });
        pad.addEventListener('pointermove', (event) => {
            if (!drawing) {
                return;
            }
            const [x, y] = pos(event);
            ctx.lineTo(x, y);
            ctx.stroke();
            exportPad();
        });
        pad.addEventListener('pointerup', () => {
            drawing = false;
            exportPad();
        });
        file.addEventListener('change', () => {
            const imageFile = file.files && file.files[0];
            if (!imageFile) {
                return;
            }
            const image = new Image();
            const url = URL.createObjectURL(imageFile);
            image.onload = () => {
                URL.revokeObjectURL(url);
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, pad.width, pad.height);
                ctx.drawImage(image, 0, 0, pad.width, pad.height);
                exportPad();
            };
            image.onerror = () => {
                URL.revokeObjectURL(url);
                notice(translate('brstunden', 'Die Bilddatei konnte nicht gelesen werden.'), 'error');
            };
            image.src = url;
        });
        clear.addEventListener('click', () => {
            signature.blob = null;
            file.value = '';
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, pad.width, pad.height);
        });

        function exportPad() {
            pad.toBlob((blob) => {
                if (blob) {
                    signature.blob = blob;
                }
            }, 'image/jpeg', 0.9);
        }
    }

    async function downloadPayrollPdf() {
        if (!state.selectedEntry || !state.selectedEntry.exists) {
            notice(translate('brstunden', 'Bitte zuerst einen gespeicherten Eintrag auswählen.'), 'error');
            return;
        }

        const year = Number(byId('brs-year').value || state.year);
        const month = Number(byId('brs-entry-month').value);
        if (!signature.blob) {
            window.location.href = repository.payrollPdfUrl(year, month, state.selectedEntry.userId);
            return;
        }

        // Signierte Variante: POST mit JPEG im Speicher; die Antwort ist die fertige PDF.
        try {
            const query = state.selectedEntry.userId ? '?userId=' + encodeURIComponent(state.selectedEntry.userId) : '';
            const form = new FormData();
            form.append('signature', signature.blob, 'unterschrift.jpg');
            const response = await fetch(OC.generateUrl('/apps/brstunden/api/entries/' + year + '/' + month + '/payroll.pdf' + query), {
                method: 'POST',
                headers: { requesttoken: OC.requestToken },
                body: form
            });
            if (!response.ok) {
                let message = translate('brstunden', 'Die Abrechnung konnte nicht erzeugt werden.');
                try {
                    const data = await response.json();
                    if (data && typeof data.message === 'string' && data.message) {
                        message = data.message;
                    }
                } catch (e) { /* JSON-Fehler ignorieren, Fallback-Meldung nutzen */ }
                notice(message, 'error');
                return;
            }
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'br-stunden-abrechnung-' + year + '-' + String(month).padStart(2, '0') + '.pdf';
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        } catch (e) {
            errorNotice(e, translate('brstunden', 'Die Abrechnung konnte nicht erzeugt werden.'));
        }
    }

    function fillFormFromTable(event) {
        const button = event.target.closest('.brs-cell-button');
        if (!button) {
            return;
        }

        const year = Number(button.dataset.year || state.year);
        const month = Number(button.dataset.month);
        byId('brs-year').value = year;
        state.year = year;
        renderMonthOptions(month);
        byId('brs-entry-month').value = String(month);
        byId('brs-entry-hours').value = button.dataset.brHours || '';
        byId('brs-entry-released-hours').value = button.dataset.releasedHours ?? '';
        byId('brs-entry-fobi-hours').value = button.dataset.fobiHours || '0';
        byId('brs-entry-note').value = button.dataset.note || '';
        setSelectedEntry({
            year,
            month,
            userId: button.dataset.userId || state.currentUser.uid,
            exists: button.dataset.exists === '1',
            canEdit: button.dataset.canEdit === '1',
            canDelete: button.dataset.canDelete === '1',
            canExport: button.dataset.canExport === '1'
        });
        if (button.dataset.canEdit === '1') byId('brs-entry-hours').focus();
    }

    function setSelectedEntry(entry) {
        state.selectedEntry = entry;
        // Ohne Zell-Auswahl bearbeiten wir den eigenen Eintrag des gewählten Monats.
        // Ob eigene Einträge bearbeitbar sind, entscheidet serverseitig allein die
        // Berechtigung hours.entry.manage-own (BR-Mitgliedschaft), nicht die UI.
        const isOwn = !entry || entry.userId === state.currentUser?.uid;
        const canEdit = isOwn
            ? Boolean(state.permissions['hours.entry.manage-own'])
            : Boolean(entry && entry.canEdit !== false);
        // Löschen ist eine eigene Berechtigung und unabhängig vom Bearbeiten.
        const canDelete = isOwn
            ? Boolean(state.permissions['hours.entry.delete-own'])
            : Boolean(entry && entry.canDelete !== false);
        byId('brs-entry-hours').disabled = !canEdit;
        byId('brs-entry-released-hours').disabled = !canEdit;
        byId('brs-entry-fobi-hours').disabled = !canEdit;
        byId('brs-entry-note').disabled = !canEdit;
        byId('brs-save-entry').disabled = !canEdit;
        byId('brs-delete-entry').disabled = !entry || !entry.exists || !canDelete;
        byId('brs-download-payroll').disabled = !entry || !entry.exists || entry.canExport === false;
    }

    function renderOverview() {
        const overview = state.overview;
        if (!overview) {
            return;
        }

        byId('brs-overview').innerHTML = overviewRenderer.render(overview);
    }

    async function loadReminderPreview() {
        try {
            const preview = await repository.reminderPreview();
            renderReminderPreview(preview);
        } catch (e) {
            errorNotice(e, translate('brstunden', 'Reminder-Vorschau konnte nicht geladen werden.'));
        }
    }

    function renderReminderPreview(preview) {
        const target = byId('brs-reminder-preview');
        const rows = (preview.members || []).filter((member) => member.missing.length || !member.hasEmail);

        if (rows.length === 0) {
            target.innerHTML = `<p class="brs-empty">${translate('brstunden', 'Alle Einträge bis')} ${format.esc(monthName(preview.untilMonth))} ${format.esc(preview.year)} ${translate('brstunden', 'sind vollständig.')}</p>`;
            return;
        }

        const body = rows.map((member) => {
            const missing = member.missing.map((month) => month.label).join(', ');
            const status = member.willSend ? 'E-Mail' : translate('brstunden', 'Keine E-Mail');

            return `
                <tr>
                    <th scope="row">${format.esc(member.displayName)}</th>
                    <td>${format.esc(missing || '-')}</td>
                    <td>${format.esc(status)}</td>
                </tr>
            `;
        }).join('');

        target.innerHTML = `
            <div class="brs-reminder-summary">
                <span>${format.esc(preview.summary.willSend)} E-Mail</span>
                <span>${format.esc(preview.summary.missingMonths)} fehlende Monate</span>
                <span>${preview.isLastDayOfMonth ? 'Monatsende' : translate('brstunden', 'Vorschau')}</span>
            </div>
            <div class="brs-table-wrap flz-table-wrap" data-persistent-horizontal-scroll>
                <table class="brs-table brs-reminder-table flz-table">
                    <thead><tr><th>BR-Mitglied</th><th>Fehlende Monate</th><th>Status</th></tr></thead>
                    <tbody>${body}</tbody>
                </table>
            </div>
        `;
    }

    function monthName(monthNumber) {
        const month = state.months.find((entry) => entry.number === Number(monthNumber));

        return month ? month.label : '';
    }

    document.addEventListener('DOMContentLoaded', init);
})();
