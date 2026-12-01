'use strict';

function setupMaterialIssue(dialog) {
    if (!dialog.querySelector('[data-material-issue-panel]')) return;
    let pending;
    const panel = () => dialog.querySelector('[data-material-issue-panel]');
    const postForm = () => panel().querySelector('[data-issue-submit]');
    const positiveQuantity = input => {
        const value = input.value.trim();
        if (!/^(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,6})?$/.test(value)) return '';
        const amount = value.replaceAll('.', '').replace(',', '.');
        return /^\d{1,14}(?:\.\d{1,6})?$/.test(amount) && /[1-9]/.test(amount) ? amount : '';
    };

    function syncLine(row, materialChanged) {
        const material = row.querySelector('[data-issue-material]').selectedOptions[0];
        const balances = row.querySelector('[data-issue-balance]');
        for (const option of balances.options) {
            if (option.value) option.hidden = option.disabled = option.dataset.materialId !== material.dataset.materialId;
        }
        if (materialChanged || balances.selectedOptions[0]?.disabled) balances.value = '';
        const balance = balances.selectedOptions[0];
        row.querySelector('[data-issue-lot-id]').value = balance?.dataset.lotId ?? '';
        row.querySelector('[data-issue-location-id]').value = balance?.dataset.locationId ?? '';
        row.querySelector('[data-issue-unit-id]').value = material.dataset.unitId ?? '';
        row.querySelector('[data-issue-unit]').value = material.dataset.unitName ?? '';
        if (materialChanged) row.querySelector('[data-issue-quantity]').value = '';
    }

    function updateSave() {
        const current = panel();
        for (const button of current.querySelectorAll('[data-issue-preview-button]')) button.hidden = true;
        for (const button of current.querySelectorAll('[data-issue-reload]')) button.hidden = false;
        const form = postForm();
        if (!form) return;
        const rows = [...form.querySelectorAll('[data-issue-line]')];
        const staffRequired = form.querySelector('[name="body[assignment][expectedVersion]"]');
        const staffSelected = form.querySelector('[data-issue-staff] input:checked');
        const complete = rows.every(row => row.querySelector('[data-issue-material]').value
            && row.querySelector('[data-issue-balance]').value && positiveQuantity(row.querySelector('[data-issue-quantity]')));
        form.querySelector('[data-issue-save]').disabled = Boolean(pending) || rows.length === 0 || !complete
            || (staffRequired !== null && staffSelected === null);
    }

    async function loadPreview(form, changingSource, preserveStaff = false) {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        const url = new URL(form.action);
        const query = new URLSearchParams(new FormData(form));
        if (changingSource) query.delete('warehouseId');
        url.search = query.toString();
        const oldPanel = panel();
        const staff = preserveStaff ? [...oldPanel.querySelectorAll('[data-issue-staff] input:checked')].map(input => input.value) : [];
        const status = oldPanel.querySelector('[data-issue-loading]');
        status.textContent = 'Đang tải gợi ý lô và vị trí…';
        status.hidden = false;
        oldPanel.setAttribute('aria-busy', 'true');
        updateSave();
        try {
            const response = await fetch(url, { signal: controller.signal, cache: 'no-store' });
            if (response.redirected) {
                location.assign(response.url);
                return;
            }
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = html.querySelector('[data-material-issue-panel]');
            if (!response.ok || !next) throw new Error('Không tải được gợi ý.');
            if (!dialog.isConnected || controller.signal.aborted) return;
            oldPanel.replaceWith(next);
            if (preserveStaff && staff.length) {
                for (const input of next.querySelectorAll('[data-issue-staff] input[type="checkbox"]')) {
                    input.checked = staff.includes(input.value);
                }
            }
            const focusTarget = changingSource ? '[name="sourceId"]' : '[name="warehouseId"]:not([disabled])';
            next.querySelector(focusTarget)?.focus({ preventScroll: true });
        } catch {
            if (controller.signal.aborted) return;
            status.textContent = 'Không tải được gợi ý. Đang mở lại biểu mẫu để thử lại.';
            location.assign(url);
        } finally {
            if (pending === controller) {
                pending = undefined;
                oldPanel.removeAttribute('aria-busy');
                updateSave();
            }
        }
    }

    dialog.addEventListener('change', event => {
        const field = event.target;
        if (field.matches('[data-issue-preview] select')) {
            void loadPreview(field.form, field.name === 'sourceId');
            return;
        }
        if (field.matches('[data-issue-material], [data-issue-balance]')) {
            syncLine(field.closest('[data-issue-line]'), field.matches('[data-issue-material]'));
        }
        updateSave();
    });
    dialog.addEventListener('input', event => {
        if (event.target.matches('[data-issue-quantity]')) updateSave();
    });
    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-issue-reload]')) {
            void loadPreview(panel().querySelector('[data-issue-preview]'), false, true);
        } else if (event.target.closest('[data-issue-add]')) {
            const form = postForm();
            const rows = form.querySelector('[data-issue-lines]');
            const row = document.createElement('template');
            row.innerHTML = form.querySelector('[data-issue-line-template]').innerHTML.replaceAll('__line__', rows.dataset.next++);
            rows.append(row.content);
            rows.lastElementChild.querySelector('[data-issue-material]').focus();
        } else if (event.target.closest('[data-issue-remove]')) {
            event.target.closest('[data-issue-line]').remove();
        } else return;
        updateSave();
    });
    dialog.addEventListener('submit', event => {
        if (event.target.matches('[data-issue-preview]')) {
            event.preventDefault();
            void loadPreview(event.target, false);
        } else if (event.target.matches('[data-issue-submit]')) {
            updateSave();
            if (event.target.querySelector('[data-issue-save]').disabled) event.preventDefault();
        }
    });
    dialog.addEventListener('formdata', event => {
        if (!event.target.matches('[data-issue-submit]')) return;
        for (const input of event.target.querySelectorAll('[data-issue-quantity]')) {
            event.formData.set(input.name, positiveQuantity(input));
        }
    });
    updateSave();
}

document.querySelector('.wms-material-issue-status select')?.addEventListener('change', event => {
    event.target.form.requestSubmit();
});
