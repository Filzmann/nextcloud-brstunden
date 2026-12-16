(function (root) {
    'use strict'
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)

    // Der pdfjs-Loader kommt aus dem zentralen Kategorie-A-Bundle
    // (js/shared/pdfjs-loader.js -> window.OCA.BrStunden.Shared.pdfjs) und lädt
    // die app-lokale pdfjs-Kopie samt Worker-/Font-/CMap-Konfiguration.
    async function defaultPdfjsLoader() {
        return window.OCA.BrStunden.Shared.pdfjs.load()
    }

    function create(deps) {
        const doc = deps.document
        const fetchImpl = deps.fetch
        const oc = deps.oc
        const initial = deps.initialState || {}
        const state = {
            mode: initial.mode === 'custom-pdf' ? 'custom-pdf' : 'builtin',
            formFile: typeof initial.file === 'string' ? initial.file : null,
            pages: Array.isArray(initial.pages) ? initial.pages : [],
            anchors: Object.assign({}, initial.anchors || {}),
            selectedField: null,
            pdfDoc: null,
            viewports: []
        }

        const els = {
            form: doc.getElementById('brstunden-form-settings'),
            file: doc.getElementById('brstunden-form-file'),
            uploadButton: doc.getElementById('brstunden-form-upload'),
            uploadStatus: doc.getElementById('brstunden-form-upload-status'),
            preview: doc.getElementById('brstunden-form-preview'),
            pages: doc.getElementById('brstunden-form-pages'),
            activeField: doc.getElementById('brstunden-form-active-field'),
            table: doc.getElementById('brstunden-anchor-table'),
            status: doc.getElementById('brstunden-form-status'),
            sidepanel: doc.getElementById('brstunden-form-sidepanel'),
            sidepanelField: doc.getElementById('brstunden-form-sidepanel-field'),
            markerFont: doc.getElementById('brstunden-marker-font'),
            markerSize: doc.getElementById('brstunden-marker-size'),
            markerRemove: doc.getElementById('brstunden-marker-remove')
        }
        if (!els.form) {
            return {init() {}, payload() { return undefined }}
        }

        // GET /form resolves only a saved draft or an approved template.
        let uploadedFile = null
        let previewGeneration = 0

        const setStatus = (message) => { if (els.status) els.status.textContent = message }
        const setUploadStatus = (message) => { if (els.uploadStatus) els.uploadStatus.textContent = message }

        // Formular-Aenderungen (Upload, Modus, Markierungen) werden verzögert
        // persistent im Entwurf gespeichert, damit nichts verloren geht.
        let formSaveTimer = null
        function scheduleFormSave()
        {
            if (!els.form) return
            clearTimeout(formSaveTimer)
            formSaveTimer = setTimeout(() => { void saveFormNow() }, 300)
        }
        async function saveFormNow()
        {
            if (!els.form) return
            try
            {
                const response = await fetchImpl(oc.generateUrl('/apps/brstunden/api/document-settings/form'), {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json', requesttoken: oc.requestToken},
                    body: JSON.stringify({form: payload()})
                })
                const result = await response.json()
                if (!response.ok) throw new Error(result.message || translate('brstunden', 'Die Markierungen konnten nicht gespeichert werden.'))
                setStatus(translate('brstunden', 'Markierungen wurden gespeichert.'))
            }
            catch (error)
            {
                setStatus(error instanceof Error ? error.message : translate('brstunden', 'Die Markierungen konnten nicht gespeichert werden.'))
            }
        }

        const fieldLabels = new Map(Array.from(els.activeField.options, option => [option.value, option.textContent]))
        const fieldLabel = field => (fieldLabels.get(field) || field).replace(/\s*\*$/, '')
        const DRAG_THRESHOLD_PX = 4

        // Synthetische Beispieltexte, die die Rahmen in der Vorschau ausfüllen.
        const SAMPLE_TEXTS = {
            member_last_name: translate('brstunden', 'Mustermann'),
            member_first_name: translate('brstunden', 'Max'),
            member_name: translate('brstunden', 'Max Mustermann'),
            member_address: translate('brstunden', 'Musterstraße 1, 12345 Musterstadt'),
            month_label: translate('brstunden', 'Januar 2026'),
            issue_place: translate('brstunden', 'Musterstadt'),
            issue_date: translate('brstunden', '31.01.2026'),
            organization_name: translate('brstunden', 'Beispiel Organisation e.V.'),
            organization_address: translate('brstunden', 'Musterweg 4, 12345 Musterstadt'),
            br_hours: translate('brstunden', '6,0'),
            released_hours: translate('brstunden', '2,0'),
            fobi_hours: translate('brstunden', '2,0'),
            total_hours: translate('brstunden', '8,0')
        }
        const sampleText = field => SAMPLE_TEXTS[field] || fieldLabel(field)
        // CSS-Pendant der PDF-Standardschriften für die Vorschau.
        const FONT_CSS = {
            'Helvetica': 'Helvetica, Arial, sans-serif',
            'Times-Roman': '"Times New Roman", Times, serif',
            'Courier': '"Courier New", Courier, monospace'
        }

        function anchorRow(field) {
            return els.table ? els.table.querySelector(`tr[data-anchor-field="${field}"]`) : null
        }

        function readAnchorFromRow(field)
        {
            const row = anchorRow(field)
            if (!row) return null
            const num = (name) => {
                const input = row.querySelector(`[name="${name}"]`)
                const value = input ? Number(input.value) : NaN
                return Number.isFinite(value) ? value : null
            }
            const page = num('anchor-page')
            const x = num('anchor-x')
            const y = num('anchor-y')
            const size = num('anchor-size')
            const alignInput = row.querySelector('[name="anchor-align"]')
            const align = alignInput ? String(alignInput.value) : null
            if (page === null || x === null || y === null || size === null || !align) return null
            const font = row.querySelector('[name="anchor-font"]').value
            const width = row.querySelector('[name="anchor-width"]').value
            const height = row.querySelector('[name="anchor-height"]').value
            const anchor = {page, x, y, size, align, font}
            if (width || height)
            {
                anchor.width = Number(width)
                anchor.height = Number(height)
            }
            return anchor
        }

        function writeAnchorToRow(field, anchor)
        {
            const row = anchorRow(field)
            if (!row) return
            const set = (name, value) => {
                const input = row.querySelector(`[name="${name}"]`)
                if (input) input.value = String(value)
            }
            set('anchor-page', anchor.page)
            set('anchor-x', anchor.x)
            set('anchor-y', anchor.y)
            set('anchor-size', anchor.size)
            set('anchor-align', anchor.align)
            set('anchor-width', anchor.width ?? '')
            set('anchor-height', anchor.height ?? '')
            const fonts = row.querySelector('[name="anchor-font"]')
            fonts.value = anchor.font || fonts.options[0].value
            const remove = row.querySelector('.brs-anchor-remove')
            if (remove) remove.disabled = false
        }

        function setAnchor(field, anchor) {
            state.anchors[field] = anchor
            writeAnchorToRow(field, anchor)
            drawMarkers()
            if (field === state.selectedField) fillSidepanel()
            scheduleFormSave()
        }

        function clearFrame(field)
        {
            const row = anchorRow(field)
            if (!row) return
            row.querySelector('.brs-anchor-remove').disabled = true
            row.querySelector('[name="anchor-width"]').value = ''
            row.querySelector('[name="anchor-height"]').value = ''
        }

        function removeAnchor(field)
        {
            delete state.anchors[field]
            clearFrame(field)
            if (field === state.selectedField)
            {
                state.selectedField = null
                hideSidepanel()
            }
            drawMarkers()
            scheduleFormSave()
        }

        function payload() {
            if (state.mode !== 'custom-pdf') {
                return {formMode: 'builtin'}
            }
            const anchors = {}
            for (const field of Object.keys(state.anchors)) {
                anchors[field] = state.anchors[field]
            }
            return {formMode: 'custom-pdf', formFile: state.formFile, anchors}
        }

        async function upload()
        {
            if (!els.file || !els.file.files || els.file.files.length === 0)
            {
                setUploadStatus(translate('brstunden', 'Bitte zuerst eine PDF-Datei auswählen.'))
                return
            }
            const file = els.file.files[0]
            els.uploadButton.disabled = true
            setUploadStatus(translate('brstunden', 'Das Formular wird hochgeladen …'))
            try
            {
                const body = new FormData()
                body.append('form', file)
                const response = await fetchImpl(oc.generateUrl('/apps/brstunden/api/document-settings/form'), {
                    method: 'POST',
                    headers: {requesttoken: oc.requestToken},
                    body
                })
                const result = await response.json()
                if (!response.ok) throw new Error(result.message || translate('brstunden', 'Das Formular konnte nicht hochgeladen werden.'))
                uploadedFile = file
                if (state.formFile !== result.form.file)
                {
                    // Neue Datei: bisherige Markierungen gehoeren zum alten Formular.
                    state.anchors = {}
                    for (const field of fieldLabels.keys()) clearFrame(field)
                }
                state.formFile = result.form.file
                state.pages = result.form.pages || []
                state.mode = 'custom-pdf'
                syncModeRadios()
                setUploadStatus(translate('brstunden', 'Formular hochgeladen:') + ' ' + result.form.pages.length + ' ' + translate('brstunden', 'Seite(n), SHA-256:') + ' ' + String(result.form.sha256).slice(0, 12) + '…')
                await renderPreview()
                scheduleFormSave()
            }
            catch (error)
            {
                setUploadStatus(error instanceof Error ? error.message : translate('brstunden', 'Das Formular konnte nicht hochgeladen werden.'))
            }
            finally
            {
                els.uploadButton.disabled = false
            }
        }

        function syncModeRadios() {
            for (const radio of els.form.querySelectorAll('[name="formMode"]')) {
                radio.checked = radio.value === state.mode
            }
            if (els.preview) els.preview.hidden = state.mode !== 'custom-pdf'
        }

        async function renderPreview()
        {
            if (!els.pages) return
            const generation = ++previewGeneration
            els.pages.textContent = ''
            state.viewports = []
            const previous = state.pdfDoc
            state.pdfDoc = null
            let failure = translate('brstunden', 'Die Vorschau konnte nicht geladen werden.')
            try
            {
                await previous?.destroy?.()
                if (generation !== previewGeneration || state.mode !== 'custom-pdf' || !state.formFile) return
                setStatus(translate('brstunden', 'Vorschau wird geladen …'))
                const source = uploadedFile || await fetchImpl(oc.generateUrl('/apps/brstunden/api/document-settings/form'), {
                    headers: {requesttoken: oc.requestToken}
                })
                if (generation !== previewGeneration) return
                if (source.ok === false)
                {
                    setStatus(failure)
                    return
                }
                const buffer = await source.arrayBuffer()
                failure = translate('brstunden', 'Die PDF-Datei konnte nicht angezeigt werden.')
                const pdfjs = await deps.pdfjsLoader(oc)
                if (generation !== previewGeneration) return
                const pdf = await pdfjs.getDocument({
                    data: buffer,
                    isEvalSupported: false,
                    enableScripting: false,
                    disableFontFace: false
                }).promise
                if (generation !== previewGeneration)
                {
                    await pdf.destroy?.()
                    return
                }
                state.pdfDoc = pdf
                const pageCount = Math.min(pdf.numPages, state.pages.length || pdf.numPages)
                for (let pageNum = 1; pageNum <= pageCount; pageNum++)
                {
                    const page = await pdf.getPage(pageNum)
                    if (generation !== previewGeneration) return
                    const baseViewport = page.getViewport({scale: 1})
                    const scale = Math.min(2, Math.max(0.5, 640 / baseViewport.width))
                    const viewport = page.getViewport({scale})
                    state.viewports[pageNum] = viewport
                    const wrapper = doc.createElement('div')
                    wrapper.className = 'brs-form-page'
                    wrapper.dataset.page = String(pageNum)
                    const canvas = doc.createElement('canvas')
                    canvas.width = Math.ceil(viewport.width)
                    canvas.height = Math.ceil(viewport.height)
                    canvas.setAttribute('role', 'img')
                    canvas.setAttribute('aria-label', translate('brstunden', 'Formularseite {page}', {page: pageNum}))
                    wrapper.appendChild(canvas)
                    const markerLayer = doc.createElement('div')
                    markerLayer.className = 'brs-form-markers'
                    wrapper.appendChild(markerLayer)
                    bindPagePointer(wrapper, canvas, pageNum)
                    await page.render({canvasContext: canvas.getContext('2d'), viewport}).promise
                    if (generation !== previewGeneration) return
                    els.pages.appendChild(wrapper)
                }
                drawMarkers()
                setStatus('')
            }
            catch (error)
            {
                if (generation !== previewGeneration) return
                els.pages.textContent = ''
                setStatus(failure)
            }
        }

        const percent = fraction => (fraction * 100) + '%'
        const clamp = (value, min, max) => Math.min(max, Math.max(min, value))
        const round = value => Math.round(value * 10) / 10
        const floor = value => Math.floor(value * 10) / 10
        const offset = align => align === 'right' ? 1 : align === 'center' ? 0.5 : 0

        // Die Unterkante ist die Textbasislinie. Für bisherige Punktmarken
        // existiert der Hilfsrahmen nur in der Vorschau, bis man ihn aufzieht.
        function frameFor(anchor)
        {
            const page = state.pages[anchor.page - 1]
            const width = Math.min(anchor.width || 100, floor(page.width))
            const height = Math.min(anchor.height || 22, floor(page.height))
            return {
                left: clamp(anchor.x - offset(anchor.align) * width, 0, floor(page.width) - width),
                bottom: clamp(anchor.y, 0, floor(page.height) - height),
                width,
                height
            }
        }

        function positionMarker(marker, frame, viewport)
        {
            const start = viewport.convertToViewportPoint(frame.left, frame.bottom + frame.height)
            const end = viewport.convertToViewportPoint(frame.left + frame.width, frame.bottom)
            Object.assign(marker.style, {
                left: percent(start[0] / viewport.width),
                top: percent(start[1] / viewport.height),
                width: percent((end[0] - start[0]) / viewport.width),
                height: percent((end[1] - start[1]) / viewport.height)
            })
        }

        function drawMarkers()
        {
            if (!els.pages) return
            closeFieldPicker()
            for (const wrapper of els.pages.querySelectorAll('.brs-form-page'))
            {
                const pageNum = Number(wrapper.dataset.page)
                const viewport = state.viewports[pageNum]
                const layer = wrapper.querySelector('.brs-form-markers')
                if (!layer || !viewport || !state.pages[pageNum - 1]) continue
                layer.textContent = ''
                for (const [field, anchor] of Object.entries(state.anchors))
                {
                    if (anchor.page !== pageNum) continue
                    const marker = doc.createElement('button')
                    marker.type = 'button'
                    marker.className = 'brs-form-marker'
                    if (field === state.selectedField) marker.classList.add('brs-form-marker-selected')
                    marker.dataset.field = field
                    marker.dataset.align = anchor.align
                    marker.ariaPressed = field === state.selectedField ? 'true' : 'false'
                    marker.title = translate('brstunden', 'Markierung für {field} bearbeiten', {field: fieldLabel(field)})
                    marker.setAttribute('aria-label', marker.title)
                    const sample = doc.createElement('span')
                    sample.className = 'brs-form-sample'
                    sample.textContent = sampleText(field)
                    const font = anchor.font || 'Helvetica'
                    sample.style.fontFamily = FONT_CSS[font] || FONT_CSS['Helvetica']
                    const scale = viewport.width / state.pages[pageNum - 1].width
                    sample.style.fontSize = (anchor.size * scale) + 'px'
                    const handle = doc.createElement('span')
                    handle.className = 'brs-form-resize'
                    handle.setAttribute('aria-hidden', 'true')
                    marker.appendChild(sample)
                    marker.appendChild(handle)
                    positionMarker(marker, frameFor(anchor), viewport)
                    bindMarker(wrapper, marker, handle, field, anchor, viewport)
                    layer.appendChild(marker)
                }
            }
        }

        function pdfPoint(canvas, viewport, event)
        {
            const rect = canvas.getBoundingClientRect()
            return viewport.convertToPdfPoint(
                (event.clientX - rect.left) / rect.width * viewport.width,
                (event.clientY - rect.top) / rect.height * viewport.height
            )
        }

        function bindMarker(wrapper, marker, handle, field, anchor, viewport)
        {
            const canvas = wrapper.querySelector('canvas')
            const page = state.pages[anchor.page - 1]
            const frame = frameFor(anchor)
            let drag = null
            let moved = false

            function preview(event)
            {
                if (!moved && Math.max(Math.abs(event.clientX - drag.x), Math.abs(event.clientY - drag.y)) < DRAG_THRESHOLD_PX) return null
                moved = true
                const point = pdfPoint(canvas, viewport, event)
                const dx = round(point[0] - drag.start[0])
                const dy = round(point[1] - drag.start[1])
                const next = {...anchor}
                if (drag.resize)
                {
                    const top = round(frame.bottom + frame.height)
                    next.width = clamp(round(frame.width + dx), 1, floor(page.width - frame.left))
                    next.height = clamp(round(frame.height - dy), 1, top)
                    next.x = frame.left + next.width * offset(anchor.align)
                    next.y = round(top - next.height)
                }
                else
                {
                    const left = offset(anchor.align) * (anchor.width || 0)
                    const right = (anchor.width || 0) - left
                    next.x = clamp(anchor.x + dx, left, floor(page.width) - right)
                    next.y = clamp(round(anchor.y + dy), 0, floor(page.height) - (anchor.height || 0))
                }
                positionMarker(marker, frameFor(next), viewport)
                return next
            }

            marker.addEventListener('pointerdown', event =>
            {
                if (event.button !== 0 || event.isPrimary === false) return
                closeFieldPicker()
                moved = false
                marker.setPointerCapture?.(event.pointerId)
                drag = {
                    id: event.pointerId,
                    x: event.clientX,
                    y: event.clientY,
                    start: pdfPoint(canvas, viewport, event),
                    resize: event.target === handle
                }
            })
            marker.addEventListener('pointermove', event =>
            {
                if (drag && drag.id === event.pointerId) preview(event)
            })
            marker.addEventListener('pointercancel', event =>
            {
                if (!drag || drag.id !== event.pointerId) return
                drag = null
                positionMarker(marker, frame, viewport)
            })
            marker.addEventListener('pointerup', event =>
            {
                if (!drag || drag.id !== event.pointerId) return
                const next = preview(event)
                drag = null
                if (next) setAnchor(field, next)
            })
            marker.addEventListener('click', event =>
            {
                if (moved && event.detail) return
                selectMarker(field)
            })
        }

        // Die Optionen der ausgewählten Markierung liegen in der Menüspalte
        // rechts vom Dokument und wirken sofort auf den Anker.
        function fillSidepanel()
        {
            const field = state.selectedField
            const anchor = field ? state.anchors[field] : null
            if (!els.sidepanel) return
            els.sidepanel.hidden = !anchor
            if (!anchor) return
            if (els.sidepanelField) els.sidepanelField.textContent = fieldLabel(field)
            if (els.markerFont) els.markerFont.value = anchor.font || 'Helvetica'
            if (els.markerSize) els.markerSize.value = String(anchor.size)
        }

        function hideSidepanel()
        {
            state.selectedField = null
            if (els.sidepanel) els.sidepanel.hidden = true
            drawMarkers()
        }

        function selectMarker(field)
        {
            closeFieldPicker()
            state.selectedField = field
            drawMarkers()
            fillSidepanel()
            els.markerFont?.focus()
        }

        function focusMarker(field)
        {
            if (!els.pages || !field) return
            for (const wrapper of els.pages.querySelectorAll('.brs-form-page'))
            {
                const layer = wrapper.querySelector('.brs-form-markers')
                const marker = layer ? Array.from(layer.children).find(el => el.dataset.field === field) : null
                if (marker)
                {
                    marker.focus({preventScroll: true})
                    return
                }
            }
        }

        function bindSidepanel()
        {
            if (!els.sidepanel) return
            els.markerFont?.addEventListener('change', () =>
            {
                const field = state.selectedField
                const anchor = field ? state.anchors[field] : null
                if (anchor) setAnchor(field, {...anchor, font: els.markerFont.value})
            })
            els.markerSize?.addEventListener('change', () =>
            {
                if (!els.markerSize.reportValidity()) return
                const field = state.selectedField
                const anchor = field ? state.anchors[field] : null
                if (anchor) setAnchor(field, {...anchor, size: Number(els.markerSize.value)})
            })
            els.markerRemove?.addEventListener('click', () =>
            {
                const field = state.selectedField
                if (!field) return
                removeAnchor(field)
                els.activeField.value = field
                els.activeField.focus()
            })
            els.sidepanel.addEventListener('keydown', event =>
            {
                if (event.key === 'Escape')
                {
                    event.preventDefault?.()
                    const field = state.selectedField
                    hideSidepanel()
                    focusMarker(field)
                }
            })
        }

        function assignField(field, pageNum, box)
        {
            const row = anchorRow(field)
            const align = row.querySelector('[name="anchor-align"]').value
            const size = Number(row.querySelector('[name="anchor-size"]').value)
            const font = row.querySelector('[name="anchor-font"]').value
            const viewport = state.viewports[pageNum]
            const page = state.pages[pageNum - 1]
            const start = viewport.convertToPdfPoint(box.left * viewport.width, box.bottom * viewport.height)
            const end = viewport.convertToPdfPoint(box.right * viewport.width, (box.top ?? box.bottom) * viewport.height)
            const left = clamp(round(start[0]), 0, floor(page.width))
            const right = clamp(round(end[0]), 0, floor(page.width))
            const y = clamp(round(start[1]), 0, floor(page.height))
            const top = clamp(round(end[1]), 0, floor(page.height))
            const x = left + (right - left) * offset(align)
            const anchor = {page: pageNum, x, y, size, align, font}
            if (right > left && top > y)
            {
                anchor.width = round(right - left)
                anchor.height = round(top - y)
            }
            setAnchor(field, anchor)
            setStatus(translate('brstunden', 'Markierung für {field} auf Seite {page} gesetzt.', {
                field: fieldLabel(field),
                page: pageNum
            }))
        }

        function closeFieldPicker()
        {
            if (!els.pages) return
            for (const wrapper of els.pages.querySelectorAll('.brs-form-page'))
            {
                for (const selector of ['.brs-form-picker', '.brs-form-rect'])
                {
                    for (const el of wrapper.querySelectorAll(selector))
                    {
                        if (el.parentNode) el.parentNode.removeChild(el)
                    }
                }
            }
        }

        function showFieldPicker(wrapper, pageNum, box)
        {
            const picker = doc.createElement('div')
            picker.className = 'brs-form-picker'
            if (box.bottom <= 0.6)
            {
                picker.style.top = percent(box.bottom)
            }
            else
            {
                picker.style.bottom = percent(1 - box.top)
            }
            picker.setAttribute('role', 'group')
            picker.setAttribute('aria-label', translate('brstunden', 'Wert für die markierte Stelle wählen'))
            const label = doc.createElement('label')
            label.textContent = translate('brstunden', 'Welcher Wert soll an dieser Stelle eingetragen werden?')
            const select = doc.createElement('select')
            select.id = 'brstunden-form-picker-field'
            label.htmlFor = select.id
            for (const [field, text] of fieldLabels)
            {
                const option = doc.createElement('option')
                option.value = field
                option.textContent = text
                select.appendChild(option)
            }
            select.value = els.activeField.value
            const apply = doc.createElement('button')
            apply.type = 'button'
            apply.className = 'primary'
            apply.textContent = translate('brstunden', 'Übernehmen')
            const cancel = doc.createElement('button')
            cancel.type = 'button'
            cancel.textContent = translate('brstunden', 'Verwerfen')
            picker.appendChild(label)
            picker.appendChild(select)
            picker.appendChild(apply)
            picker.appendChild(cancel)
            wrapper.appendChild(picker)
            select.focus()
            const dismiss = () =>
            {
                closeFieldPicker()
                wrapper.tabIndex = -1
                wrapper.focus({preventScroll: true})
            }
            apply.addEventListener('click', () =>
            {
                assignField(select.value, pageNum, box)
                dismiss()
            })
            cancel.addEventListener('click', dismiss)
            picker.addEventListener('keydown', event =>
            {
                if (event.key === 'Escape') dismiss()
            })
        }

        // Nur das Canvas empfängt Zeichenereignisse. Klicks im Feldwähler dürfen
        // keine weiteren Markierungen setzen, auch wenn der Wähler entfernt wird.
        function bindPagePointer(wrapper, canvas, pageNum)
        {
            let drag = null
            let suppressClick = false
            function position(event)
            {
                const rect = canvas.getBoundingClientRect()
                return {
                    x: Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width)),
                    y: Math.max(0, Math.min(1, (event.clientY - rect.top) / rect.height))
                }
            }

            function drawBox(event)
            {
                const end = position(event)
                const box = {
                    left: Math.min(drag.start.x, end.x),
                    top: Math.min(drag.start.y, end.y),
                    right: Math.max(drag.start.x, end.x),
                    bottom: Math.max(drag.start.y, end.y)
                }
                if (!drag.rect)
                {
                    if (Math.max(Math.abs(event.clientX - drag.x), Math.abs(event.clientY - drag.y)) < DRAG_THRESHOLD_PX) return null
                    drag.rect = doc.createElement('div')
                    drag.rect.className = 'brs-form-rect'
                    wrapper.appendChild(drag.rect)
                }
                Object.assign(drag.rect.style, {
                    left: percent(box.left),
                    top: percent(box.top),
                    width: percent(box.right - box.left),
                    height: percent(box.bottom - box.top)
                })
                return box
            }

            canvas.addEventListener('pointerdown', event =>
            {
                if (event.button !== 0 || event.isPrimary === false) return
                closeFieldPicker()
                suppressClick = false
                canvas.setPointerCapture?.(event.pointerId)
                drag = {
                    pointerId: event.pointerId,
                    start: position(event),
                    x: event.clientX,
                    y: event.clientY,
                    rect: null
                }
            })
            canvas.addEventListener('pointermove', event =>
            {
                if (drag && drag.pointerId === event.pointerId) drawBox(event)
            })
            canvas.addEventListener('pointercancel', () =>
            {
                drag = null
                closeFieldPicker()
            })
            canvas.addEventListener('pointerup', event =>
            {
                if (!drag || drag.pointerId !== event.pointerId) return
                const box = drawBox(event)
                drag = null
                if (!box) return
                suppressClick = true
                showFieldPicker(wrapper, pageNum, box)
            })
            canvas.addEventListener('click', event =>
            {
                if (suppressClick)
                {
                    suppressClick = false
                    return
                }
                const point = position(event)
                assignField(els.activeField.value, pageNum, {left: point.x, right: point.x, bottom: point.y})
            })
        }

        function bindRowEvents() {
            if (!els.table) return
            for (const row of els.table.querySelectorAll('tr[data-anchor-field]')) {
                const field = String(row.dataset.anchorField)
                for (const input of row.querySelectorAll('input, select')) {
                    input.addEventListener('change', () => {
                        const anchor = readAnchorFromRow(field)
                        if (anchor) {
                            state.anchors[field] = anchor
                            const remove = row.querySelector('.brs-anchor-remove')
                            if (remove) remove.disabled = false
                        }
                        drawMarkers()
                        if (field === state.selectedField) fillSidepanel()
                        scheduleFormSave()
                    })
                }
                const remove = row.querySelector('.brs-anchor-remove')
                if (remove) remove.addEventListener('click', () => removeAnchor(field))
            }
        }

        function applyServerState(serverState)
        {
            if (!serverState || !serverState.form) return
            const form = serverState.form
            uploadedFile = null
            state.mode = form.mode === 'custom-pdf' ? 'custom-pdf' : 'builtin'
            state.formFile = typeof form.file === 'string' ? form.file : null
            state.pages = Array.isArray(form.pages) ? form.pages : []
            state.anchors = Object.assign({}, form.anchors || {})
            for (const field of fieldLabels.keys())
            {
                if (state.anchors[field]) writeAnchorToRow(field, state.anchors[field])
                else clearFrame(field)
            }
            syncModeRadios()
            renderPreview()
        }

        function init() {
            syncModeRadios()
            bindRowEvents()
            bindSidepanel()
            for (const radio of els.form.querySelectorAll('[name="formMode"]')) {
                radio.addEventListener('change', () => {
                    state.mode = radio.value === 'custom-pdf' ? 'custom-pdf' : 'builtin'
                    syncModeRadios()
                    renderPreview()
                    scheduleFormSave()
                })
            }
            if (els.uploadButton) els.uploadButton.addEventListener('click', upload)
            doc.addEventListener('brstunden-document-state', (event) => {
                applyServerState(event.detail)
            })
            for (const field of Object.keys(state.anchors)) {
                writeAnchorToRow(field, state.anchors[field])
            }
            if (state.mode === 'custom-pdf' && state.formFile) {
                renderPreview()
            }
        }

        return {init, payload, setAnchor, removeAnchor, applyServerState, state}
    }

    root.OCA = root.OCA || {}
    root.OCA.BrStunden = root.OCA.BrStunden || {}
    root.OCA.BrStunden.AdminForm = {
        create,
        instance: null
    }

    document.addEventListener('DOMContentLoaded', () =>
    {
        if (!document.getElementById('brstunden-form-settings')) return
        const stateElement = document.getElementById('brstunden-form-state')
        const initialState = JSON.parse(stateElement.dataset.formState)
        const instance = create({
            document,
            fetch: (...args) => fetch(...args),
            oc: root.OC,
            pdfjsLoader: defaultPdfjsLoader,
            initialState
        })
        root.OCA.BrStunden.AdminForm.instance = instance
        instance.init()
    })
})(window)
