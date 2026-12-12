/* Original PDF Archive PRO v1.4.3 document-editor behaviour, Free feature subset. */
(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        const i18n = window.PASSAdmin || {};
        initPdfPicker(i18n);
        initManualCoverPicker(i18n);
        initCoverPreviewSync(i18n);
        initCategoryPanel(i18n);
        initDocumentEditorSync();
        initDuplicateWarning(i18n);
    });

    function initDocumentEditorSync() {
        const workspace = document.querySelector('.pass-document-workspace');
        if (!workspace || typeof wp === 'undefined' || !wp.data || typeof wp.data.dispatch !== 'function') {
            return;
        }

        const editor = wp.data.dispatch('core/editor');
        const editorState = typeof wp.data.select === 'function' ? wp.data.select('core/editor') : null;
        if (!editor || typeof editor.editPost !== 'function') {
            return;
        }

        const syncMetaField = function (target) {
            let key = '';
            let value;

            if (target.matches('#pass_issue_number')) {
                key = '_pass_issue_number';
                value = String(target.value || '');
            } else if (target.matches('#pass_issue_date')) {
                key = '_pass_issue_date';
                value = String(target.value || '');
            } else if (target.matches('#pass_keywords')) {
                key = '_pass_keywords';
                value = String(target.value || '');
            } else if (target.matches('#pass_pdf_attachment_id')) {
                key = '_pass_pdf_attachment_id';
                value = parseInt(target.value || '0', 10) || 0;
            } else if (target.matches('input[name="pass_download_enabled"]')) {
                key = '_pass_download_enabled';
                value = !!target.checked;
            }

            if (!key) {
                return false;
            }

            const currentMeta = editorState && typeof editorState.getEditedPostAttribute === 'function'
                ? (editorState.getEditedPostAttribute('meta') || {})
                : {};

            editor.editPost({ meta: { ...currentMeta, [key]: value } });
            return true;
        };

        const categoryCheckboxes = function () {
            return Array.from(workspace.querySelectorAll('input[name="pass_issue_categories[]"]'));
        };

        const syncCategories = function () {
            const ids = categoryCheckboxes()
                .filter(function (input) { return input.checked; })
                .map(function (input) { return parseInt(input.value || '0', 10) || 0; })
                .filter(function (id) { return id > 0; });

            // The block editor's REST-backed post state owns taxonomy assignments.
            // User changes in the original PRO workspace update that one state.
            editor.editPost({ pass_category: ids });
        };

        // The native Gutenberg category sidebar edits the same taxonomy. Keep the
        // existing PRO workspace checkboxes visually in sync, without dispatching
        // change events or producing another write into Gutenberg's data store.
        // This avoids two conflicting views of the same document categories.
        let previousCategorySignature = null;
        const reflectCategoriesFromEditor = function () {
            if (!wp.data.select || typeof wp.data.select !== 'function') {
                return;
            }
            const store = wp.data.select('core/editor');
            if (!store || typeof store.getEditedPostAttribute !== 'function') {
                return;
            }
            const ids = store.getEditedPostAttribute('pass_category');
            if (!Array.isArray(ids)) {
                return;
            }
            const selected = new Set(ids.map(function (id) { return parseInt(id, 10) || 0; }).filter(function (id) { return id > 0; }));
            const signature = Array.from(selected).sort(function (a, b) { return a - b; }).join(',');
            if (signature === previousCategorySignature) {
                return;
            }
            previousCategorySignature = signature;
            categoryCheckboxes().forEach(function (checkbox) {
                checkbox.checked = selected.has(parseInt(checkbox.value || '0', 10) || 0);
            });
        };

        if (typeof wp.data.subscribe === 'function') {
            wp.data.subscribe(reflectCategoriesFromEditor);
        }
        reflectCategoriesFromEditor();

        const handleChange = function (event) {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }

            if (target.matches('input[name="pass_issue_categories[]"]')) {
                syncCategories();
                return;
            }

            syncMetaField(target);
        };

        workspace.addEventListener('input', handleChange);
        workspace.addEventListener('change', handleChange);
    }

    function initDuplicateWarning(i18n) {
        const workspace = document.querySelector('.pass-document-workspace');
        const panel = workspace ? workspace.querySelector('[data-pass-duplicate-warning]') : null;
        const numberInput = workspace ? workspace.querySelector('#pass_issue_number') : null;
        const pdfInput = workspace ? workspace.querySelector('#pass_pdf_attachment_id') : null;

        if (!workspace || !panel || !numberInput || !pdfInput || !i18n.ajaxUrl || !i18n.duplicateCheckNonce) {
            return;
        }

        const title = panel.querySelector('[data-pass-duplicate-title]');
        const summary = panel.querySelector('[data-pass-duplicate-summary]');
        const list = panel.querySelector('[data-pass-duplicate-list]');
        let timer = 0;
        let controller = null;
        let requestSerial = 0;

        const currentPostId = function () {
            const legacyInput = document.getElementById('post_ID');
            if (legacyInput) {
                return parseInt(legacyInput.value || '0', 10) || 0;
            }

            if (typeof wp !== 'undefined' && wp.data && typeof wp.data.select === 'function') {
                const store = wp.data.select('core/editor');
                if (store && typeof store.getCurrentPostId === 'function') {
                    return parseInt(store.getCurrentPostId() || '0', 10) || 0;
                }
            }

            return 0;
        };

        const hide = function () {
            panel.hidden = true;
            if (list) {
                list.replaceChildren();
            }
        };

        const matchLabel = function (match) {
            if (match.sameNumber && match.samePdf) {
                return String(i18n.duplicateSameBoth || 'same document number and PDF file');
            }
            if (match.sameNumber) {
                return String(i18n.duplicateSameNumber || 'same document number');
            }
            return String(i18n.duplicateSamePdf || 'same PDF file');
        };

        const render = function (payload) {
            const matches = payload && Array.isArray(payload.matches) ? payload.matches : [];
            if (!matches.length || !list) {
                hide();
                return;
            }

            list.replaceChildren();
            matches.forEach(function (match) {
                const item = document.createElement('li');
                const link = document.createElement('a');
                const reason = document.createElement('span');

                link.textContent = String(match.title || '');
                link.href = String(match.editUrl || '#');
                link.target = '_blank';
                link.rel = 'noopener noreferrer';

                reason.className = 'pass-duplicate-warning__reason';
                reason.textContent = matchLabel(match);

                item.append(link, reason);
                if (match.status) {
                    const status = document.createElement('span');
                    status.className = 'pass-duplicate-warning__status';
                    status.textContent = String(match.status);
                    item.append(status);
                }
                list.appendChild(item);
            });

            const total = parseInt(payload.total || '0', 10) || matches.length;
            if (total > matches.length) {
                const more = document.createElement('li');
                const template = String(i18n.duplicateMoreMatches || '%d additional potential matches are not shown.');
                more.className = 'pass-duplicate-warning__more';
                more.textContent = template.replace('%d', String(total - matches.length));
                list.appendChild(more);
            }

            if (title) {
                title.hidden = false;
            }
            if (summary) {
                summary.hidden = false;
            }
            panel.hidden = false;
        };

        const check = async function () {
            const number = String(numberInput.value || '').trim();
            const pdfId = parseInt(pdfInput.value || '0', 10) || 0;

            if (!number && !pdfId) {
                hide();
                return;
            }

            if (controller) {
                controller.abort();
            }
            controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const serial = ++requestSerial;

            const body = new URLSearchParams();
            body.set('action', 'studio_digital_pdfarchive_free_check_issue_duplicates');
            body.set('nonce', String(i18n.duplicateCheckNonce));
            body.set('post_id', String(currentPostId()));
            body.set('number', number);
            body.set('pdf_id', String(pdfId));

            try {
                const response = await fetch(String(i18n.ajaxUrl), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString(),
                    signal: controller ? controller.signal : undefined
                });
                const result = await response.json();
                if (serial !== requestSerial) {
                    return;
                }
                if (!result || !result.success || !result.data) {
                    hide();
                    return;
                }
                render(result.data);
            } catch (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }
                if (serial === requestSerial) {
                    hide();
                }
            }
        };

        const schedule = function (delay) {
            window.clearTimeout(timer);
            timer = window.setTimeout(check, typeof delay === 'number' ? delay : 420);
        };

        numberInput.addEventListener('input', function () { schedule(420); });
        numberInput.addEventListener('change', function () { schedule(80); });
        pdfInput.addEventListener('change', function () { schedule(80); });

        schedule(80);
    }

    function initPdfPicker(i18n) {
        const selectButton = document.getElementById('pass-select-pdf');
        const removeButton = document.getElementById('pass-remove-pdf');
        const idInput = document.getElementById('pass_pdf_attachment_id');
        const nameOutput = document.getElementById('pass-pdf-name');
        const metaOutput = document.getElementById('pass-pdf-meta');
        const openLink = document.getElementById('pass-pdf-open');
        const selection = document.getElementById('pass-pdf-selection');
        if (!selectButton || !removeButton || !idInput || !nameOutput || typeof wp === 'undefined' || !wp.media) {
            return;
        }

        const setSelectionState = function (attachment) {
            const hasPdf = attachment && attachment.id;
            idInput.value = hasPdf ? attachment.id : '';
            idInput.dispatchEvent(new Event('change', { bubbles: true }));
            nameOutput.textContent = hasPdf
                ? (attachment.filename || i18n.pdfSelected || 'PDF selected.')
                : (i18n.noPdfSelected || 'No PDF selected.');

            if (metaOutput) {
                if (hasPdf) {
                    const size = attachment.filesizeHumanReadable || attachment.filesize || '';
                    metaOutput.textContent = size
                        ? ((i18n.pdfMetaPrefix || 'PDF · %s').replace('%s', size))
                        : (i18n.pdfReady || 'PDF document ready');
                } else {
                    metaOutput.textContent = i18n.pdfPickerHelp || 'Choose a PDF from the Media Library or upload a new one.';
                }
            }

            if (openLink) {
                if (hasPdf && attachment.url) {
                    openLink.href = attachment.url;
                    openLink.hidden = false;
                } else {
                    openLink.removeAttribute('href');
                    openLink.hidden = true;
                }
            }

            if (selection) {
                selection.classList.toggle('is-selected', !!hasPdf);
                selection.classList.toggle('is-empty', !hasPdf);
            }

            removeButton.hidden = !hasPdf;
            selectButton.textContent = hasPdf
                ? (i18n.replacePdf || 'Replace PDF')
                : (i18n.selectPdf || 'Select PDF');


            document.dispatchEvent(new CustomEvent('pass:pdf-selection-changed', {
                detail: { attachment: hasPdf ? attachment : null }
            }));
        };

        let frame;

        selectButton.addEventListener('click', function (event) {
            event.preventDefault();


            if (frame) {
                frame.open();
                return;
            }

            frame = wp.media({
                title: i18n.selectPdfTitle || 'Select PDF document',
                button: { text: i18n.usePdf || 'Use this PDF' },
                library: { type: 'application/pdf' },
                multiple: false
            });

            // Keep a stable reference for event callbacks. WordPress may dispatch
            // close/select events in a different order depending on the media view;
            // never invalidate the frame before the selected attachment is read.
            const mediaFrame = frame;

            mediaFrame.on('select', function () {
                const selected = mediaFrame.state().get('selection').first();
                if (!selected) {
                    return;
                }
                setSelectionState(selected.toJSON());
            });


            mediaFrame.open();
        });

        removeButton.addEventListener('click', function (event) {
            event.preventDefault();
            setSelectionState(null);
        });
    }

    function initManualCoverPicker(i18n) {
        const root = document.querySelector('[data-pass-cover-panel]');
        const control = root ? root.querySelector('[data-pass-manual-cover-control]') : null;
        const selectButton = control ? control.querySelector('[data-pass-select-manual-cover]') : null;
        const removeButton = control ? control.querySelector('[data-pass-remove-manual-cover]') : null;

        if (!root || !control || !selectButton || !removeButton || typeof wp === 'undefined' || !wp.media || !wp.data || typeof wp.data.dispatch !== 'function') {
            return;
        }

        const editor = wp.data.dispatch('core/editor');
        if (!editor || typeof editor.editPost !== 'function') {
            return;
        }

        let frame = null;
        let manualCoverId = parseInt(root.dataset.manualCoverId || '0', 10) || 0;

        const setActionState = function (attachmentId) {
            manualCoverId = parseInt(attachmentId || '0', 10) || 0;
            root.dataset.manualCoverId = String(manualCoverId);
            selectButton.textContent = manualCoverId
                ? String(i18n.changeManualCover || 'Change cover image')
                : String(i18n.setManualCover || 'Set cover image');
            removeButton.hidden = manualCoverId === 0;
        };

        const attachmentPreviewUrl = function (data) {
            const sizes = data && data.sizes ? data.sizes : {};
            return (sizes.medium && sizes.medium.url)
                || (sizes.thumbnail && sizes.thumbnail.url)
                || (data && data.url)
                || '';
        };

        selectButton.addEventListener('click', function (event) {
            event.preventDefault();

            if (!frame) {
                frame = wp.media({
                    title: String(i18n.selectManualCoverTitle || 'Cover image'),
                    button: { text: String(i18n.useManualCover || 'Use as cover image') },
                    library: { type: 'image' },
                    multiple: false
                });

                frame.on('select', function () {
                    const selected = frame.state().get('selection').first();
                    if (!selected) return;

                    const data = selected.toJSON();
                    const attachmentId = parseInt(data.id || '0', 10) || 0;
                    if (!attachmentId) return;

                    editor.editPost({ featured_media: attachmentId });
                    setActionState(attachmentId);
                    document.dispatchEvent(new CustomEvent('pass:manual-cover-changed', {
                        detail: { id: attachmentId, url: attachmentPreviewUrl(data) }
                    }));
                });
            }

            frame.open();
        });

        removeButton.addEventListener('click', function (event) {
            event.preventDefault();
            if (!manualCoverId) return;

            editor.editPost({ featured_media: 0 });
            setActionState(0);
            document.dispatchEvent(new CustomEvent('pass:manual-cover-changed', {
                detail: { id: 0, url: '' }
            }));
        });

        setActionState(manualCoverId);
    }

    function initCoverPreviewSync(i18n) {
        const root = document.querySelector('[data-pass-cover-panel]');
        if (!root || typeof wp === 'undefined' || !wp.data || typeof wp.data.subscribe !== 'function' || typeof wp.data.select !== 'function') {
            return;
        }

        const preview = root.querySelector('[data-pass-manual-cover-preview]');
        const previewImage = preview ? preview.querySelector('img') : null;
        const previewIcon = preview ? preview.querySelector('.dashicons') : null;
        const title = root.querySelector('[data-pass-manual-cover-title]');
        const message = root.querySelector('[data-pass-manual-cover-message]');
        let manualCoverId = parseInt(root.dataset.manualCoverId || '0', 10) || 0;
        let requestToken = 0;

        const setPreview = function (url) {
            const hasImage = !!url;
            if (previewImage) {
                if (hasImage) {
                    previewImage.src = url;
                    previewImage.hidden = false;
                } else {
                    previewImage.removeAttribute('src');
                    previewImage.hidden = true;
                }
            }
            if (previewIcon) previewIcon.hidden = hasImage;
            if (preview) {
                preview.classList.toggle('has-image', hasImage);
                preview.classList.toggle('is-empty', !hasImage);
            }
        };

        const setStatus = function (heading, copy) {
            if (title && heading) title.textContent = heading;
            if (message && copy) message.textContent = copy;
        };

        const resetManualCover = function () {
            setPreview('');
            setStatus(
                i18n.coverManualEmptyTitle || 'No manual cover image selected',
                i18n.coverManualEmptyMessage || 'Select a WordPress featured image to display a custom cover.'
            );
        };

        const showManualCover = async function (attachmentId) {
            const token = ++requestToken;
            if (!attachmentId) {
                resetManualCover();
                return;
            }

            setStatus(
                i18n.coverManualActive || 'Manual cover image active',
                i18n.coverManualMessage || 'The selected WordPress featured image is used as the document cover.'
            );

            try {
                if (!wp.media || typeof wp.media.attachment !== 'function') return;
                const attachment = wp.media.attachment(attachmentId);
                if (attachment && typeof attachment.fetch === 'function') {
                    await Promise.resolve(attachment.fetch());
                }
                if (token !== requestToken || !attachment) return;

                const data = typeof attachment.toJSON === 'function' ? attachment.toJSON() : {};
                const sizes = data && data.sizes ? data.sizes : {};
                const url = (sizes.medium && sizes.medium.url)
                    || (sizes.thumbnail && sizes.thumbnail.url)
                    || data.url
                    || '';
                if (url) setPreview(String(url));
            } catch (error) {
                // The featured image itself is already stored by WordPress. If its
                // preview request fails, keep the current panel image and allow the
                // next editor state change/reload to reconcile it.
                console.warn('PDF Archive cover preview sync:', error);
            }
        };

        const syncFromEditor = function () {
            const editorStore = wp.data.select('core/editor');
            if (!editorStore || typeof editorStore.getEditedPostAttribute !== 'function') return;
            const nextManual = parseInt(editorStore.getEditedPostAttribute('featured_media') || '0', 10) || 0;
            if (nextManual === manualCoverId) return;

            manualCoverId = nextManual;
            root.dataset.manualCoverId = String(nextManual);
            showManualCover(nextManual);
        };

        document.addEventListener('pass:manual-cover-changed', function (event) {
            const detail = event && event.detail ? event.detail : {};
            const nextManual = parseInt(detail.id || '0', 10) || 0;
            manualCoverId = nextManual;
            root.dataset.manualCoverId = String(nextManual);

            if (nextManual) {
                setStatus(
                    i18n.coverManualActive || 'Manual cover image active',
                    i18n.coverManualMessage || 'The selected WordPress featured image is used as the document cover.'
                );
                if (detail.url) setPreview(String(detail.url));
            } else {
                resetManualCover();
            }
        });

        wp.data.subscribe(syncFromEditor);

    }

    function initCategoryPanel(i18n) {
        const toggle = document.getElementById('pass-category-add-toggle');
        const panel = document.getElementById('pass-category-add');
        const addButton = document.getElementById('pass-category-add-button');
        const nameInput = document.getElementById('pass_new_category_name');
        const parentSelect = document.getElementById('pass_new_category_parent');
        const list = document.getElementById('pass-category-list');
        const spinner = document.getElementById('pass-category-spinner');
        const message = document.getElementById('pass-category-add-message');

        if (!toggle || !panel || !addButton || !nameInput || !parentSelect || !list) {
            return;
        }

        toggle.addEventListener('click', function () {
            const opening = panel.hidden;
            panel.hidden = !opening;
            toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
            if (opening) {
                nameInput.focus();
            }
        });

        const submitCategory = async function () {
            const name = nameInput.value.trim();
            if (!name || !i18n.ajaxUrl || !i18n.categoryNonce) {
                nameInput.focus();
                return;
            }

            addButton.disabled = true;
            nameInput.disabled = true;
            parentSelect.disabled = true;
            if (spinner) {
                spinner.classList.add('is-active');
            }
            if (message) {
                message.textContent = i18n.addingCategory || 'Adding category…';
                message.classList.remove('is-error', 'is-success');
            }

            try {
                const body = new URLSearchParams();
                body.set('action', 'studio_digital_pdfarchive_free_add_issue_category');
                body.set('nonce', i18n.categoryNonce);
                body.set('name', name);
                body.set('parent', parentSelect.value || '0');

                const response = await fetch(i18n.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: body.toString()
                });

                const payload = await response.json();
                if (!response.ok || !payload || !payload.success || !payload.data) {
                    const errorText = payload && payload.data && payload.data.message
                        ? payload.data.message
                        : (i18n.categoryError || 'The category could not be added.');
                    throw new Error(errorText);
                }

                addCategoryOption(payload.data, list, parentSelect);
                nameInput.value = '';
                parentSelect.value = '0';
                if (message) {
                    message.textContent = i18n.categoryAdded || 'Category added and selected.';
                    message.classList.add('is-success');
                }
            } catch (error) {
                if (message) {
                    message.textContent = error && error.message ? error.message : (i18n.categoryError || 'The category could not be added.');
                    message.classList.add('is-error');
                }
            } finally {
                addButton.disabled = false;
                nameInput.disabled = false;
                parentSelect.disabled = false;
                if (spinner) {
                    spinner.classList.remove('is-active');
                }
            }
        };

        addButton.addEventListener('click', submitCategory);
        nameInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                submitCategory();
            }
        });
    }

    function addCategoryOption(term, list, parentSelect) {
        const termId = String(term.id || '');
        if (!termId) {
            return;
        }

        const existing = list.querySelector(`[data-term-id="${CSS.escape(termId)}"]`);
        if (existing) {
            const checkbox = existing.querySelector('input[type="checkbox"]');
            if (checkbox) {
                checkbox.checked = true;
                checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            }
            return;
        }

        const empty = document.getElementById('pass-category-empty');
        if (empty) {
            empty.remove();
        }

        const parentId = String(term.parent || '0');
        let depth = 0;
        let insertionPoint = null;
        let targetGroup = null;

        if (parentId !== '0') {
            const parentOption = list.querySelector(`[data-term-id="${CSS.escape(parentId)}"]`);
            if (parentOption) {
                const parentDepth = parseInt(parentOption.style.getPropertyValue('--pass-category-depth') || '0', 10);
                depth = Number.isFinite(parentDepth) ? parentDepth + 1 : 1;
                insertionPoint = parentOption;
                targetGroup = parentOption.closest('.pass-category-group');

                let next = parentOption.nextElementSibling;
                while (next && next.matches('.pass-category-option')) {
                    const nextDepth = parseInt(next.style.getPropertyValue('--pass-category-depth') || '0', 10);
                    if (!Number.isFinite(nextDepth) || nextDepth <= parentDepth) {
                        break;
                    }
                    insertionPoint = next;
                    next = next.nextElementSibling;
                }
            }
        }

        const label = document.createElement('label');
        label.className = 'pass-category-option';
        label.dataset.termId = termId;
        label.style.setProperty('--pass-category-depth', String(depth));

        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'pass_issue_categories[]';
        checkbox.value = termId;
        checkbox.checked = true;

        const text = document.createElement('span');
        text.textContent = String(term.name || '');

        label.append(checkbox, text);

        if (insertionPoint) {
            insertionPoint.insertAdjacentElement('afterend', label);
        } else if (parentId === '0') {
            const group = document.createElement('div');
            group.className = 'pass-category-group';
            group.dataset.rootTermId = termId;
            group.appendChild(label);
            list.appendChild(group);
        } else if (targetGroup) {
            targetGroup.appendChild(label);
        } else {
            list.appendChild(label);
        }

        checkbox.dispatchEvent(new Event('change', { bubbles: true }));

        if (!Array.from(parentSelect.options).some((option) => option.value === termId)) {
            const option = document.createElement('option');
            option.value = termId;
            option.textContent = String(term.name || '');
            parentSelect.appendChild(option);
        }
    }
}());
