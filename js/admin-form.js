(function (root) {
    'use strict'
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)

    const FIELD_DEFAULTS = {
        member_name: {align: 'left', size: 12},
        member_address: {align: 'left', size: 11},
        month_label: {align: 'left', size: 12},
        issue_date: {align: 'left', size: 12},
        br_hours: {align: 'right', size: 12},
        fobi_hours: {align: 'right', size: 12},
        total_hours: {align: 'right', size: 12}
    }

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
            activeField: 'br_hours',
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
            status: doc.getElementById('brstunden-form-status')
        }
        if (!els.form) {
            return {init() {}, payload() { return undefined }}
        }

        const setStatus = (message) => { if (els.status) els.status.textContent = message }
        const setUploadStatus = (message) => { if (els.uploadStatus) els.uploadStatus.textContent = message }

        // true, wenn ein gerade beendeter Rahmen-Zug den nachfolgenden click-Event unterdrücken soll
        let suppressClick = false
        const DRAG_THRESHOLD_PX = 4

        function anchorRow(field) {
            return els.table ? els.table.querySelector(`tr[data-anchor-field="${field}"]`) : null
        }

        function readAnchorFromRow(field) {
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
            return {page: Math.max(1, Math.round(page)), x, y, size: Math.round(size), align}
        }

        function writeAnchorToRow(field, anchor) {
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
            const alignInput = row.querySelector('[name="anchor-align"]')
            if (alignInput) alignInput.value = anchor.align
            const remove = row.querySelector('.brs-anchor-remove')
            if (remove) remove.disabled = false
        }

        function setAnchor(field, anchor) {
            state.anchors[field] = anchor
            writeAnchorToRow(field, anchor)
            drawMarkers()
        }

        function removeAnchor(field) {
            delete state.anchors[field]
            const row = anchorRow(field)
            if (row) {
                const remove = row.querySelector('.brs-anchor-remove')
                if (remove) remove.disabled = true
            }
            drawMarkers()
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

        async function upload() {
            if (!els.file || !els.file.files || els.file.files.length === 0) {
                setUploadStatus(translate('brstunden', 'Bitte zuerst eine PDF-Datei auswählen.'))
                return
            }
            setUploadStatus(translate('brstunden', 'Das Formular wird hochgeladen …'))
            try {
                const body = new FormData()
                body.append('form', els.file.files[0])
                const response = await fetchImpl(oc.generateUrl('/apps/brstunden/api/document-settings/form'), {
                    method: 'POST',
                    headers: {requesttoken: oc.requestToken},
                    body
                })
                const result = await response.json()
                if (!response.ok) throw new Error(result.message || translate('brstunden', 'Das Formular konnte nicht hochgeladen werden.'))
                state.formFile = result.form.file
                state.pages = result.form.pages || []
                state.mode = 'custom-pdf'
                syncModeRadios()
                setUploadStatus(translate('brstunden', 'Formular hochgeladen:') + ' ' + result.form.pages.length + ' ' + translate('brstunden', 'Seite(n), SHA-256:') + ' ' + String(result.form.sha256).slice(0, 12) + '…')
                await renderPreview()
            } catch (error) {
                setUploadStatus(error instanceof Error ? error.message : translate('brstunden', 'Das Formular konnte nicht hochgeladen werden.'))
            }
        }

        function syncModeRadios() {
            for (const radio of els.form.querySelectorAll('[name="formMode"]')) {
                radio.checked = radio.value === state.mode
            }
            if (els.preview) els.preview.hidden = state.mode !== 'custom-pdf'
        }

        async function renderPreview() {
            if (!els.pages) return
            if (state.mode !== 'custom-pdf' || !state.formFile) return
            els.pages.textContent = ''
            state.pdfDoc = null
            state.viewports = []
            try {
                const response = await fetchImpl(oc.generateUrl('/apps/brstunden/api/document-settings/form'), {
                    headers: {requesttoken: oc.requestToken}
                })
                if (!response.ok) throw new Error(translate('brstunden', 'Die Vorschau konnte nicht geladen werden.'))
                const buffer = await response.arrayBuffer()
                const pdfjs = await deps.pdfjsLoader(oc)
                state.pdfDoc = await pdfjs.getDocument({
                    data: buffer,
                    isEvalSupported: false,
                    enableScripting: false,
                    disableFontFace: false
                }).promise
                const pageCount = Math.min(state.pdfDoc.numPages, state.pages.length > 0 ? state.pages.length : state.pdfDoc.numPages)
                for (let pageNum = 1; pageNum <= pageCount; pageNum++) {
                    const page = await state.pdfDoc.getPage(pageNum)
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
                    canvas.setAttribute('aria-label', translate('brstunden', 'Formular-Seite %s', [String(pageNum)]))
                    wrapper.appendChild(canvas)
                    const markerLayer = doc.createElement('div')
                    markerLayer.className = 'brs-form-markers'
                    wrapper.appendChild(markerLayer)
                    els.pages.appendChild(wrapper)
                    bindPagePointer(wrapper, pageNum, viewport, markerLayer)
                    wrapper.addEventListener('click', (event) => {
                        if (suppressClick) {
                            suppressClick = false
                            return
                        }
                        const rect = wrapper.getBoundingClientRect()
                        const point = viewport.convertToPdfPoint(event.clientX - rect.left, event.clientY - rect.top)
                        const field = els.activeField ? String(els.activeField.value) : state.activeField
                        setAnchorForPoint(field, pageNum, point)
                        setStatus(translate('brstunden', 'Markierung gesetzt:') + ' ' + field + ' @ ' + pageNum)
                    })
                    await page.render({canvasContext: canvas.getContext('2d'), viewport}).promise
                }
                drawMarkers()
            } catch (error) {
                setStatus(error instanceof Error ? error.message : translate('brstunden', 'Die Vorschau konnte nicht geladen werden.'))
            }
        }

        function drawMarkers() {
            if (!els.pages) return
            for (const wrapper of els.pages.querySelectorAll('.brs-form-page')) {
                const pageNum = Number(wrapper.dataset.page)
                const viewport = state.viewports[pageNum]
                const layer = wrapper.querySelector('.brs-form-markers')
                if (!layer || !viewport) continue
                layer.textContent = ''
                for (const [field, anchor] of Object.entries(state.anchors)) {
                    if (anchor.page !== pageNum) continue
                    const point = viewport.convertToViewportPoint(anchor.x, anchor.y)
                    const marker = doc.createElement('span')
                    marker.className = 'brs-form-marker'
                    marker.dataset.field = field
                    marker.textContent = field
                    marker.style.left = point[0] + 'px'
                    marker.style.top = point[1] + 'px'
                    layer.appendChild(marker)
                }
            }
        }

        function setAnchorForPoint(field, pageNum, point) {
            const defaults = FIELD_DEFAULTS[field] || {align: 'left', size: 12}
            const row = anchorRow(field)
            const sizeInput = row ? row.querySelector('[name="anchor-size"]') : null
            const alignInput = row ? row.querySelector('[name="anchor-align"]') : null
            setAnchor(field, {
                page: pageNum,
                x: Math.round(point[0] * 10) / 10,
                y: Math.round(point[1] * 10) / 10,
                size: sizeInput && Number.isFinite(Number(sizeInput.value)) ? Number(sizeInput.value) : defaults.size,
                align: alignInput ? String(alignInput.value) : defaults.align
            })
        }

        function closeFieldPicker() {
            if (!els.pages) return
            for (const wrapper of els.pages.querySelectorAll('.brs-form-page')) {
                for (const selector of ['.brs-form-picker', '.brs-form-rect']) {
                    for (const el of wrapper.querySelectorAll(selector)) {
                        if (el.parentNode) el.parentNode.removeChild(el)
                    }
                }
            }
        }

        // Optische Feldzuordnung: Rahmen um die Eintragsstelle ziehen, danach
        // auswählen, welcher Wert dort eingetragen werden soll (Elster/Lexware-artig).
        function showFieldPicker(wrapper, pageNum, point) {
            closeFieldPicker()
            const picker = doc.createElement('div')
            picker.className = 'brs-form-picker'
            picker.setAttribute('role', 'group')
            picker.setAttribute('aria-label', translate('brstunden', 'Wert für die markierte Stelle wählen'))
            const label = doc.createElement('label')
            label.textContent = translate('brstunden', 'Welcher Wert soll an dieser Stelle eingetragen werden?')
            const select = doc.createElement('select')
            for (const field of Object.keys(FIELD_DEFAULTS)) {
                const option = doc.createElement('option')
                option.value = field
                option.textContent = field
                select.appendChild(option)
            }
            select.value = els.activeField ? String(els.activeField.value) : state.activeField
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
            if (typeof select.focus === 'function') select.focus()
            apply.addEventListener('click', () => {
                const field = String(select.value)
                setAnchorForPoint(field, pageNum, point)
                setStatus(translate('brstunden', 'Markierung gesetzt:') + ' ' + field + ' @ ' + pageNum)
                closeFieldPicker()
            })
            cancel.addEventListener('click', () => closeFieldPicker())
        }

        function bindPagePointer(wrapper, pageNum, viewport, markerLayer) {
            let drag = null
            wrapper.addEventListener('pointerdown', (event) => {
                if (event.button !== undefined && event.button !== 0) return
                const rect = wrapper.getBoundingClientRect()
                drag = {
                    startX: event.clientX - rect.left,
                    startY: event.clientY - rect.top,
                    currentX: event.clientX - rect.left,
                    currentY: event.clientY - rect.top,
                    moved: false,
                    rectEl: null,
                }
            })
            wrapper.addEventListener('pointermove', (event) => {
                if (!drag) return
                const rect = wrapper.getBoundingClientRect()
                drag.currentX = event.clientX - rect.left
                drag.currentY = event.clientY - rect.top
                const left = Math.min(drag.startX, drag.currentX)
                const top = Math.min(drag.startY, drag.currentY)
                const width = Math.abs(drag.currentX - drag.startX)
                const height = Math.abs(drag.currentY - drag.startY)
                if (width < DRAG_THRESHOLD_PX && height < DRAG_THRESHOLD_PX) return
                drag.moved = true
                if (!drag.rectEl) {
                    drag.rectEl = doc.createElement('div')
                    drag.rectEl.className = 'brs-form-rect'
                    markerLayer.appendChild(drag.rectEl)
                }
                drag.rectEl.style.left = left + 'px'
                drag.rectEl.style.top = top + 'px'
                drag.rectEl.style.width = width + 'px'
                drag.rectEl.style.height = height + 'px'
            })
            wrapper.addEventListener('pointerup', (event) => {
                if (!drag) return
                const rect = wrapper.getBoundingClientRect()
                const startX = drag.startX
                const startY = drag.startY
                const endX = event.clientX - rect.left
                const endY = event.clientY - rect.top
                const moved = drag.moved || Math.abs(endX - startX) >= DRAG_THRESHOLD_PX || Math.abs(endY - startY) >= DRAG_THRESHOLD_PX
                const rectEl = drag.rectEl
                drag = null
                if (!moved) return
                suppressClick = true
                if (rectEl && rectEl.parentNode) rectEl.parentNode.removeChild(rectEl)
                // Linke untere Ecke des gezogenen Rahmens in PDF-Punkte (Ursprung links unten).
                const point = viewport.convertToPdfPoint(Math.min(startX, endX), Math.max(startY, endY))
                showFieldPicker(wrapper, pageNum, point)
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
                    })
                }
                const remove = row.querySelector('.brs-anchor-remove')
                if (remove) {
                    remove.addEventListener('click', () => {
                        removeAnchor(field)
                        const fresh = readAnchorFromRow(field)
                        if (fresh) writeAnchorToRow(field, fresh)
                    })
                }
            }
        }

        function applyServerState(serverState) {
            if (!serverState || !serverState.form) return
            const form = serverState.form
            state.mode = form.mode === 'custom-pdf' ? 'custom-pdf' : 'builtin'
            state.formFile = typeof form.file === 'string' ? form.file : null
            state.pages = Array.isArray(form.pages) ? form.pages : []
            state.anchors = Object.assign({}, form.anchors || {})
            for (const field of Object.keys(state.anchors)) {
                writeAnchorToRow(field, state.anchors[field])
            }
            syncModeRadios()
            if (state.mode === 'custom-pdf' && state.formFile) {
                renderPreview()
            }
        }

        function init() {
            syncModeRadios()
            bindRowEvents()
            for (const radio of els.form.querySelectorAll('[name="formMode"]')) {
                radio.addEventListener('change', () => {
                    state.mode = radio.value === 'custom-pdf' ? 'custom-pdf' : 'builtin'
                    syncModeRadios()
                    if (state.mode === 'custom-pdf' && state.formFile) renderPreview()
                })
            }
            if (els.uploadButton) els.uploadButton.addEventListener('click', upload)
            if (els.activeField) {
                els.activeField.addEventListener('change', () => { state.activeField = String(els.activeField.value) })
            }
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

    document.addEventListener('DOMContentLoaded', () => {
        if (!document.getElementById('brstunden-form-settings')) return
        const stateScript = document.getElementById('brstunden-form-state')
        let initialState = {}
        try {
            initialState = JSON.parse((stateScript && stateScript.textContent) || '{}')
        } catch (error) {
            initialState = {}
        }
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
