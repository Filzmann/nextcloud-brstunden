(function() {
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const format = window.BRStunden.format;
    const { HourEntry } = window.BRStunden.models;

    function entryFor(row, monthNumber) {
        return HourEntry.get(row.months[String(monthNumber)] || row.months[monthNumber] || null);
    }

    function isMissing(overview, monthNumber, entry) {
        return !entry && monthNumber <= Number(overview.editableUntilMonth || 0);
    }

    function hoursContent(entry) {
        const brHours = entry.brHours ?? entry.hours;
        const fobiHours = entry.fobiHours ?? 0;

        return `
            <span class="brs-hour-stack">
                <span>BR ${format.esc(format.hours(brHours))}</span>
                <span class="brs-hours-sub">FoBi ${format.esc(format.hours(fobiHours))}</span>
            </span>
        `;
    }

    function renderEntryCell(overview, row, month) {
        const entry = entryFor(row, month.number);
        const isCurrentUser = row.member.uid === overview.currentUser.uid;
        const permissions = overview.permissions || {};
        const editable = Boolean(isCurrentUser
            ? permissions['hours.entry.manage-own']
            : permissions['hours.entry.manage-foreign']) && month.number <= Number(overview.editableUntilMonth || 0);
        const deletable = Boolean(isCurrentUser
            ? permissions['hours.entry.delete-own']
            : permissions['hours.entry.delete-foreign']);
        const exportable = Boolean(entry && (isCurrentUser
            ? permissions['hours.payroll.export-own']
            : permissions['hours.payroll.export-foreign']));
        const actionable = editable || exportable;
        const missing = isMissing(overview, month.number, entry);
        const classes = ['brs-month-cell'];
        if (entry) {
            classes.push('is-filled');
        }
        if (missing) {
            classes.push('is-missing');
        }
        if (missing && isCurrentUser) {
            classes.push('is-own-missing');
        }
        if (actionable) {
            classes.push('has-action');
        }

        if (actionable) {
            const label = entry ? hoursContent(entry) : translate('brstunden', 'Fehlt');
            const note = entry ? entry.note : '';
            const noteMark = note ? '<span class="brs-note-mark" aria-label="Notiz vorhanden">*</span>' : '';

            return `
                <td class="${classes.join(' ')}">
                    <button
                        type="button"
                        class="brs-cell-button"
                        data-year="${format.esc(overview.year)}"
                        data-month="${format.esc(month.number)}"
                        data-user-id="${format.esc(row.member.uid)}"
                        data-exists="${entry ? '1' : '0'}"
                        data-can-edit="${editable ? '1' : '0'}"
                        data-can-delete="${deletable ? '1' : '0'}"
                        data-can-export="${exportable ? '1' : '0'}"
                        data-br-hours="${entry ? format.esc(entry.brHours ?? entry.hours) : ''}"
                        data-released-hours="${format.esc(entry?.releasedHours ?? '')}"
                        data-fobi-hours="${entry ? format.esc(entry.fobiHours ?? 0) : '0'}"
                        data-note="${format.esc(note)}"
                        title="${format.esc(note)}"
                    >${entry ? label : format.esc(label)}${noteMark}</button>
                </td>
            `;
        }

        if (!entry) {
            return `<td class="${classes.join(' ')}">-</td>`;
        }

        const noteMark = entry.note ? '<span class="brs-note-mark" aria-label="Notiz vorhanden">*</span>' : '';

        return `<td class="${classes.join(' ')}" title="${format.esc(entry.note)}">${hoursContent(entry)}${noteMark}</td>`;
    }

    function render(overview) {
        const header = [
            '<th>BR-Mitglied</th>',
            ...overview.months.map((month) => `<th title="${format.esc(month.label)}">${format.esc(month.label.substring(0, 3))}</th>`),
            '<th>BR</th>',
            '<th>FoBi</th>',
            '<th>Summe</th>'
        ].join('');

        const rows = (overview.rows || []).map((row) => {
            const monthCells = overview.months.map((month) => renderEntryCell(overview, row, month)).join('');

            return `
                <tr${row.member.uid === overview.currentUser.uid ? ' class="is-current-user"' : ''}>
                    <th scope="row">${format.esc(row.member.displayName)}</th>
                    ${monthCells}
                    <td class="brs-total">${format.esc(format.hours(row.brTotalHours ?? row.totalHours))}</td>
                    <td class="brs-total">${format.esc(format.hours(row.fobiTotalHours ?? 0))}</td>
                    <td class="brs-total">${format.esc(format.hours(row.totalHours))}</td>
                </tr>
            `;
        }).join('');

        const rowCount = (overview.rows || []).length;
        const hint = overview.ownRowOnly
            ? `<p class="brs-hint">${translate('brstunden', 'Sie sehen hier nur Ihre eigene Zeile. Mit der Berechtigung „Fremde Zeilen sehen“ werden alle BR-Mitglieder angezeigt.')}</p>`
            : rowCount === 0
                ? `<p class="brs-hint">${translate('brstunden', 'Für die Jahresübersicht fehlt Ihnen die Berechtigung „Eigene Zeile sehen“.')}</p>`
                : '';

        return `
            <h2>${translate('brstunden', 'Jahresübersicht')} ${format.esc(overview.year)}</h2>
            ${hint}
            <div class="brs-table-wrap flz-table-wrap" data-persistent-horizontal-scroll>
                <table class="brs-table flz-table">
                    <thead><tr>${header}</tr></thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>
        `;
    }

    window.BRStunden = window.BRStunden || {};
    window.BRStunden.overview = { render };
})();
