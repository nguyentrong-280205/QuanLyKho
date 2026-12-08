'use strict';

function openWorkflowDialog(dialog, trigger) {
    if (typeof setupPlanningForm === 'function') setupPlanningForm(dialog);
    if (typeof setupMaterialIssue === 'function') setupMaterialIssue(dialog);
    refreshWorkflowPicks(dialog);
    /* Form mở lại (sửa / báo lỗi): ô tự điền hiển thị tên theo lựa chọn đang chọn thay cho ID nội bộ. */
    for (const select of dialog.querySelectorAll('select[data-workflow-pick]')) {
        if (select.value && select.selectedOptions?.[0]?.dataset.copyLabels) applyWorkflowCopy(select);
        else showQcSummary(select);
    }
    const form = dialog.querySelector('[data-workflow-fields]');
    if (form) refreshAutoExpiry(form);
    if (form) fillCompletedQuantity(form);
    dialog.removeAttribute('open');
    dialog.showModal();
    function close() {
        if (!trigger) {
            location.replace(dialog.dataset.workflowReturn);
            return;
        }
        dialog.close();
        dialog.remove();
        trigger.focus();
    }
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        close();
    });
    dialog.addEventListener('click', event => {
        if (event.target === dialog || event.target.closest('[data-workflow-close]')) {
            event.preventDefault();
            close();
        }
    });
}

/* Ô cùng cấp (cùng dòng) với control: thay đoạn tên cuối, thử cả body[...] và ui[...]. */
function workflowSibling(control, key) {
    const form = control.form;
    if (!form || !control.name) return null;
    const base = control.name.replace(/\[[^\]]*\](\[\])?$/, '[' + key + ']');
    return form.elements.namedItem(base)
        ?? form.elements.namedItem(base.replace(/^ui\[/, 'body['))
        ?? form.elements.namedItem(base.replace(/^body\[/, 'ui['));
}

/* Ô cấp gốc theo tên trường; null nếu ô cha không có trong biểu mẫu. */
function workflowRootField(form, key) {
    return form.elements.namedItem('body[' + key + ']')
        ?? form.elements.namedItem('ui[' + key + ']')
        ?? form.querySelector('[data-root-field="' + CSS.escape(key) + '"]');
}

function workflowValue(control) {
    if (!control) return '';
    if (control instanceof RadioNodeList) return control.value;
    return control.value ?? '';
}

function workflowGroups(value) {
    return String(value ?? '').split(' ').filter(Boolean);
}

function refreshWorkflowPicks(root) {
    for (const select of root.querySelectorAll('select[data-workflow-pick]')) {
        const form = select.form;
        if (!form) continue;
        const { alternate, parent, rowParent } = select.dataset;
        const parentControl = parent ? workflowRootField(form, parent) : null;
        const rowControl = rowParent ? workflowSibling(select, rowParent) : null;
        const rework = alternate ? workflowValue(workflowRootField(form, alternate)) : '';
        const source = rework || workflowValue(parentControl);
        const rowValue = workflowValue(rowControl);
        const qcControl = select.hasAttribute('data-material-rule') ? workflowSibling(select, 'qcLineId') : null;
        const materialId = qcControl?.selectedOptions?.[0]?.dataset.itemId ?? '';
        const packaging = select.dataset.packaging;
        const productValue = packaging !== undefined
            ? workflowValue(packaging ? workflowSibling(select, packaging) : null) : '';
        const unitValue = packaging !== undefined ? workflowValue(workflowSibling(select, 'unitId')) : '';
        const previous = select.value;
        let next = '';
        let available = 0;
        for (const option of select.options) {
            if (!option.value) continue;
            let allowed = true;
            if (parent && parentControl) {
                allowed = workflowGroups(option.dataset.group).includes(source)
                    && (!alternate || (option.dataset.rework === 'true') === Boolean(rework));
            }
            if (allowed && rowParent && rowControl) {
                allowed = workflowGroups(option.dataset.rowGroup).includes(rowValue);
            }
            if (allowed && materialId && option.dataset.allowedMaterials !== undefined) {
                allowed = workflowGroups(option.dataset.allowedMaterials).includes(materialId);
            }
            if (allowed && packaging !== undefined) {
                allowed = (!productValue || option.dataset.product === productValue) && (!unitValue || option.dataset.unit === unitValue);
            }
            if (option.hasAttribute('data-historical') && option.value === previous) allowed = true;
            option.hidden = option.disabled = !allowed;
            option.selected = allowed && option.value === previous;
            if (option.selected) next = option.value;
            if (allowed) available++;
        }
        if (!next) select.value = '';
        const placeholder = select.options[0];
        if (placeholder && !placeholder.value && select.dataset.emptyLabel) {
            placeholder.textContent = available ? (select.dataset.placeholder || placeholder.textContent) : select.dataset.emptyLabel;
        }
        if ((rowParent || parent) && !select.value && available === 1 && select.required) {
            const only = [...select.options].find(option => option.value && !option.disabled);
            select.value = only.value;
            applyWorkflowCopy(select);
        }
    }
    for (const fieldset of root.querySelectorAll('[data-workflow-multi]')) {
        const parent = fieldset.dataset.parent;
        const form = fieldset.closest('form');
        const control = parent && form ? workflowRootField(form, parent) : null;
        if (!control) continue;
        const value = workflowValue(control);
        let shown = 0;
        for (const label of fieldset.querySelectorAll('label[data-group]')) {
            const allowed = workflowGroups(label.dataset.group).includes(value);
            label.hidden = !allowed;
            const box = label.querySelector('input');
            if (!allowed && box) box.checked = false;
            if (allowed) shown++;
        }
        const note = fieldset.querySelector('[data-empty-note]');
        if (note) note.hidden = shown > 0;
    }
}

/* copy: chọn option thì điền các ô đích cùng cấp (data-copy='{"đích":"giá trị"}'). */
/* Dòng tóm tắt kết quả QC (lượng kiểm · đạt · không đạt · còn chờ) ngay dưới ô chọn "Kết quả QC đã xác nhận". */
function showQcSummary(select) {
    if (!select.querySelector('option[data-qc-summary]')) return;
    let box = select.closest('label')?.querySelector('[data-qc-summary-box]');
    if (!box) {
        box = document.createElement('span');
        box.className = 'wms-qc-summary text-sm font-normal text-slate-700 whitespace-normal';
        box.setAttribute('data-qc-summary-box', '');
        box.setAttribute('aria-live', 'polite');
        select.insertAdjacentElement('afterend', box);
    }
    const option = select.selectedOptions?.[0];
    box.textContent = option?.value ? (option.dataset.qcSummary ?? '') : '';
    box.hidden = box.textContent === '';
}

function applyWorkflowCopy(select) {
    const option = select.selectedOptions?.[0];
    showQcSummary(select);
    if (!option?.dataset.copy) return;
    let copy;
    let labels = {};
    try {
        copy = JSON.parse(option.dataset.copy);
        if (option.dataset.copyLabels) labels = JSON.parse(option.dataset.copyLabels);
    } catch {
        return;
    }
    const scope = select.closest('[data-row]') ?? select.form;
    for (const [target, value] of Object.entries(copy)) {
        const control = workflowSibling(select, target);
        if (control && !(control instanceof RadioNodeList)) {
            control.value = value ?? '';
            control.dispatchEvent(new Event('change', { bubbles: true }));
        }
        for (const display of scope.querySelectorAll('[data-copy-display="' + CSS.escape(target) + '"]')) {
            const sameRow = (display.closest('[data-row]') ?? select.form) === scope;
            if (!sameRow) continue;
            if (labels[target] !== undefined) {
                display.value = labels[target];
            } else if (control?.tagName === 'SELECT') {
                display.value = control.selectedOptions[0]?.textContent.trim() ?? '';
            } else {
                display.value = value ? String(value) : '';
            }
        }
    }
}

/* Lô thành phẩm: hạn mặc định = NSX + hạn dùng (ngày) của thành phẩm; vẫn cho sửa. */
function refreshAutoExpiry(form) {
    const expires = form.elements.namedItem('body[expiresOn]');
    const item = form.elements.namedItem('body[itemId]');
    const made = form.elements.namedItem('body[manufacturedOn]');
    if (!expires || !item || !made || !form.querySelector('[data-auto-expiry-note]')) return;
    expires.min = made.value;
    const days = Number(item.selectedOptions?.[0]?.dataset.shelfLife);
    if (!/^\d{4}-\d\d-\d\d$/.test(made.value) || !Number.isSafeInteger(days) || days < 1) return;
    if (expires.value && expires.value !== expires.dataset.autoValue) return;
    const date = new Date(made.value + 'T00:00:00.000Z');
    date.setUTCDate(date.getUTCDate() + days);
    expires.value = date.toISOString().slice(0, 10);
    expires.dataset.autoValue = expires.value;
}

if (typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function') {
    const initial = document.querySelector('.workflow-dialog');
    if (initial) openWorkflowDialog(initial);
    document.addEventListener('click', async event => {
        const trigger = event.target.closest('a[data-workflow-open]');
        if (!trigger || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (trigger.getAttribute('aria-busy') === 'true') return;
        trigger.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(trigger.href);
            const content = new DOMParser().parseFromString(await response.text(), 'text/html');
            const dialog = content.querySelector('.workflow-dialog');
            if (!response.ok || response.redirected || !dialog) {
                location.assign(trigger.href);
                return;
            }
            document.body.append(dialog);
            openWorkflowDialog(dialog, trigger);
        } catch {
            location.assign(trigger.href);
        } finally {
            trigger.removeAttribute('aria-busy');
        }
    });
} else {
    const initial = document.querySelector('.workflow-dialog');
    if (initial) {
        refreshWorkflowPicks(initial);
        for (const select of initial.querySelectorAll('select[data-workflow-pick]')) showQcSummary(select);
        const form = initial.querySelector('[data-workflow-fields]');
        if (form) refreshAutoExpiry(form);
        if (form) fillCompletedQuantity(form);
    }
}

document.addEventListener('click', (event) => {
    const add = event.target.closest('[data-add]');
    if (add) {
        const group = add.closest('[data-array]');
        const rows = group.querySelector(':scope > [data-rows]');
        if (rows.children.length >= Number(group.dataset.max)) return;
        const template = group.querySelector(':scope > template');
        const row = document.createElement('template');
        row.innerHTML = template.innerHTML.replaceAll(group.dataset.token, group.dataset.next);
        rows.append(row.content);
        group.dataset.next = String(Number(group.dataset.next) + 1);
        refreshWorkflowPicks(group);
        fillCompletedQuantity(group.closest('form'));
        return;
    }
    const remove = event.target.closest('[data-remove]');
    if (remove) remove.closest('[data-row]').remove();
});

/* Hiện đầy đủ nội dung lựa chọn đang chọn (ô chọn chật nên chữ dài bị cắt): đặt dưới ô chọn, tự xuống dòng. */
function showFullOption(select) {
    const box = select.closest('label')?.querySelector('[data-full-text]');
    if (!box) return;
    const option = select.selectedOptions?.[0];
    box.textContent = option?.value ? option.textContent.trim().replace(/\s+/g, ' ') : '';
    box.hidden = box.textContent === '';
}

document.addEventListener('change', (event) => {
    const select = event.target;
    if (select.matches?.('select[data-auto-submit]')) {
        select.form?.requestSubmit();
        return;
    }
    if (select.matches?.('select[data-show-full]')) showFullOption(select);
    if (select.matches('[data-material-request-picker]')) {
        const dialog = select.closest('dialog') ?? document;
        const form = dialog.querySelector('[data-material-request-form]');
        const details = form.querySelector('[data-material-request-details]');
        const source = [...form.querySelectorAll('[data-material-request-source]')]
            .find(template => template.dataset.materialRequestSource === select.value);
        form.querySelector('[data-material-request-value]').value = select.value;
        details.replaceChildren();
        if (source) details.append(source.content.cloneNode(true));
        details.hidden = !source;
        form.querySelector('[data-material-request-save]').disabled =
            details.firstElementChild?.dataset.materialRequestPreview !== 'ready';
        return;
    }
    if (!select.form?.matches('[data-workflow-fields]')) return;
    if (select.matches('select[data-workflow-pick]')) applyWorkflowCopy(select);
    /* Tiếp nhận hàng lỗi: Loại QC nguồn tự điền theo kết quả QC đã chọn. */
    const loaiQc = select.selectedOptions?.[0]?.dataset.sourceQcType;
    if (loaiQc && /\[qcLineId\]$/.test(select.name)) {
        const rootType = select.form.elements.namedItem('body[sourceQcType]');
        if (rootType && !(rootType instanceof RadioNodeList)) rootType.value = loaiQc;
    }
    if (select.dataset?.baseUnit !== undefined || select.selectedOptions?.[0]?.dataset.baseUnit !== undefined) {
        const option = select.selectedOptions[0];
        const unit = workflowSibling(select, 'unitId');
        if (unit?.matches?.('[data-fixed-unit="material-base-unit"]')) {
            unit.value = option?.dataset.baseUnit ?? '';
            const display = unit.closest('label')?.querySelector('[data-fixed-unit-display]');
            if (display) display.value = option?.dataset.baseUnitName ?? '';
        }
    }
    if (select.value && ['body[sourceId]', 'body[reworkBatchId]'].includes(select.name)
        && select.form.querySelector('[data-alternate="reworkBatchId"]')) {
        const counterpart = select.name === 'body[sourceId]' ? 'body[reworkBatchId]' : 'body[sourceId]';
        const control = select.form.elements.namedItem(counterpart);
        if (control) control.value = '';
    }
    if (['body[itemId]', 'body[manufacturedOn]'].includes(select.name)) refreshAutoExpiry(select.form);
    refreshWorkflowPicks(select.form);
});

document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.matches?.('[data-material-request-load]')) return;
    const picker = form.querySelector('[data-material-request-picker]');
    if (picker && document.querySelector('[data-material-request-form]')) {
        event.preventDefault();
        picker.dispatchEvent(new Event('change', { bubbles: true }));
    }
});

for (const button of document.querySelectorAll('[data-material-request-load-button]')) button.hidden = true;

document.addEventListener('formdata', event => {
    if (!event.target.matches('[data-workflow-fields]')) return;
    for (const input of event.target.querySelectorAll('[data-workflow-decimal], [data-workflow-datetime]')) {
        if (!input.value || input.disabled) continue;
        const value = input.hasAttribute('data-workflow-decimal')
            ? input.value.replaceAll('.', '').replace(',', '.')
            : input.value + '+07:00';
        event.formData.set(input.name, value);
    }
});

/*
 * Phiếu QC (nguyên liệu, thành phẩm, hàng trả): ràng buộc ngay trên form, trùng quy tắc backend (QC_SOURCE_QUOTA, QC_SUM_INVALID).
 * - Tổng lượng kiểm của các dòng cùng một dòng nguồn ≤ lượng còn kiểm của dòng nguồn (data-remaining trên lựa chọn).
 * - Lượng đạt ≤ lượng kiểm, lượng không đạt ≤ lượng kiểm, và đạt + không đạt = lượng kiểm.
 * Số nhập theo kiểu Việt Nam: "." phân tách hàng nghìn, "," phần thập phân; so sánh theo phần triệu để tránh sai số dấu phẩy động.
 */
function qcAmount(input) {
    const raw = String(input?.value ?? '').trim();
    if (raw === '') return null;
    const number = Number(raw.replaceAll('.', '').replace(',', '.'));
    return Number.isFinite(number) ? Math.round(number * 1e6) : null;
}

function qcText(micro) {
    return (micro / 1e6).toLocaleString('vi-VN', { maximumFractionDigits: 6 });
}

/* Yêu cầu nhập thành phẩm: tự điền "Sản lượng hoàn thành" = sản lượng còn lại của phân công (data-remaining-completed),
   trừ phần người dùng đã tự nhập ở các dòng khác. Ô vẫn sửa được; đã sửa tay thì không bị ghi đè. */
function fillCompletedQuantity(form, resetAuto = false) {
    const plan = form?.elements?.namedItem('body[planLineId]');
    if (!plan || plan instanceof RadioNodeList || !plan.selectedOptions) return;
    const inputs = [...form.querySelectorAll('input[name$="[quantityCompletedBase]"]')];
    if (inputs.length === 0) return;
    const remainingRaw = plan.selectedOptions[0]?.dataset.remainingCompleted;
    const remaining = remainingRaw === undefined || !plan.value ? null : Math.round(Number(remainingRaw) * 1e6);
    if (resetAuto) {
        for (const input of inputs) if (input.dataset.autoFilled === 'true') input.value = '';
    }
    let used = 0;
    for (const input of inputs) {
        if (input.dataset.autoFilled !== 'true') used += qcAmount(input) ?? 0;
    }
    for (const input of inputs) {
        const manual = input.dataset.autoFilled !== 'true' && input.value.trim() !== '';
        if (manual) continue;
        const left = remaining === null || !Number.isFinite(remaining) ? 0 : Math.max(remaining - used, 0);
        input.value = left > 0 ? qcText(left) : '';
        input.dataset.autoFilled = left > 0 ? 'true' : '';
        if (left > 0) input.title = 'Tự điền theo sản lượng còn lại của phân công; có thể sửa.';
        used += left;
    }
}

/* Yêu cầu nhập thành phẩm: khung "Sản lượng phân công / Đã lập yêu cầu / Còn lại" theo KHSX đang chọn,
   và chặn tổng Sản lượng hoàn thành vượt phần còn lại (server vẫn kiểm lại). */
function refreshCompletedSummary(form) {
    const box = form?.querySelector('[data-completed-summary]');
    const plan = form?.elements?.namedItem('body[planLineId]');
    if (!box || !plan || plan instanceof RadioNodeList || !plan.selectedOptions) return;
    const option = plan.value ? plan.selectedOptions[0] : null;
    const micro = raw => (raw === undefined || raw === '' ? null : Math.round(Number(raw) * 1e6));
    const planned = micro(option?.dataset.plannedCompleted);
    const remaining = micro(option?.dataset.remainingCompleted);
    box.hidden = planned === null || remaining === null;
    if (!box.hidden) {
        box.querySelector('[data-completed-planned]').textContent = qcText(planned);
        box.querySelector('[data-completed-requested]').textContent = qcText(Math.max(planned - remaining, 0));
        box.querySelector('[data-completed-remaining]').textContent = qcText(remaining);
        for (const unit of box.querySelectorAll('[data-completed-unit]')) unit.textContent = option.dataset.unitName ?? '';
    }
    const inputs = [...form.querySelectorAll('input[name$="[quantityCompletedBase]"]')];
    const total = inputs.reduce((sum, input) => sum + (qcAmount(input) ?? 0), 0);
    const error = remaining !== null && total > remaining
        ? 'Tổng sản lượng hoàn thành (' + qcText(total) + ') vượt phần còn lại của phân công (' + qcText(remaining) + ').' : '';
    for (const input of inputs) input.setCustomValidity(error);
}

/* Yêu cầu trả hàng: khung "Số lượng đã nhận / Đã yêu cầu trả / Còn có thể trả" theo dòng giao đang chọn ở từng dòng,
   và chặn tổng lượng trả của cùng một dòng giao vượt phần còn có thể trả (server vẫn kiểm lại). */
function refreshReturnSummary(form) {
    const used = new Map();
    for (const box of form?.querySelectorAll('[data-return-summary]') ?? []) {
        const row = box.closest('[data-row]') ?? box.parentElement;
        const line = row?.querySelector('select[name$="[originalDeliveryLineId]"]');
        const amount = row?.querySelector('input[name$="[quantityBase]"]');
        const option = line?.value ? line.selectedOptions?.[0] : null;
        const micro = raw => (raw === undefined || raw === '' ? null : Math.round(Number(raw) * 1e6));
        const delivered = micro(option?.dataset.delivered);
        const requested = micro(option?.dataset.returnRequested) ?? 0;
        box.hidden = delivered === null;
        if (delivered === null) {
            amount?.setCustomValidity('');
            continue;
        }
        const left = Math.max(delivered - requested, 0);
        box.querySelector('[data-return-delivered]').textContent = qcText(delivered);
        box.querySelector('[data-return-requested]').textContent = qcText(requested);
        box.querySelector('[data-return-left]').textContent = qcText(left);
        if (!amount) continue;
        const total = (used.get(line.value) ?? 0) + (qcAmount(amount) ?? 0);
        used.set(line.value, total);
        amount.setCustomValidity(total > left ? 'Lượng trả vượt số lượng còn có thể trả của dòng giao này (' + qcText(left) + ').' : '');
        amount.title = 'Còn có thể trả tối đa ' + qcText(left);
    }
}

function refreshQcLimits(form) {
    const rows = [...form.querySelectorAll('[data-row]')]
        .filter(row => row.querySelector('[name$="[quantityInspectedBase]"]') && row.querySelector('[name$="[acceptedBase]"]'));
    if (rows.length === 0) return;
    const used = new Map();
    for (const row of rows) {
        const field = key => row.querySelector('[name$="[' + key + ']"]');
        const inspectedInput = field('quantityInspectedBase');
        const acceptedInput = field('acceptedBase');
        const rejectedInput = field('rejectedBase');
        const line = field('sourceLineId');
        const lot = field('lotId');
        const remainingRaw = line?.selectedOptions?.[0]?.dataset.remaining ?? lot?.selectedOptions?.[0]?.dataset.remaining;
        const remaining = remainingRaw !== undefined && remainingRaw !== '' ? Math.round(Number(remainingRaw) * 1e6) : null;
        const inspected = qcAmount(inspectedInput);
        const accepted = qcAmount(acceptedInput);
        const rejected = qcAmount(rejectedInput);

        let inspectedError = '';
        if (inspected !== null && remaining !== null && line?.value) {
            const total = (used.get(line.value) ?? 0) + inspected;
            used.set(line.value, total);
            if (inspected > remaining) {
                inspectedError = 'Lượng kiểm không được lớn hơn lượng còn kiểm của dòng nguồn (' + qcText(remaining) + ').';
            } else if (total > remaining) {
                inspectedError = 'Tổng lượng kiểm của các dòng cùng dòng nguồn vượt lượng còn kiểm (' + qcText(remaining) + ').';
            }
        }
        inspectedInput.setCustomValidity(inspectedError);

        let acceptedError = '';
        if (accepted !== null && inspected !== null && accepted > inspected) {
            acceptedError = 'Lượng đạt không được lớn hơn lượng kiểm (' + qcText(inspected) + ').';
        } else if (accepted !== null && remaining !== null && accepted > remaining) {
            acceptedError = 'Lượng đạt không được lớn hơn lượng còn kiểm của dòng nguồn (' + qcText(remaining) + ').';
        }
        acceptedInput.setCustomValidity(acceptedError);

        if (rejectedInput) {
            let rejectedError = '';
            if (rejected !== null && inspected !== null && rejected > inspected) {
                rejectedError = 'Lượng không đạt không được lớn hơn lượng kiểm (' + qcText(inspected) + ').';
            } else if (rejected !== null && accepted !== null && inspected !== null && accepted + rejected !== inspected) {
                rejectedError = 'Lượng đạt + lượng không đạt phải bằng lượng kiểm (' + qcText(inspected) + ').';
            }
            rejectedInput.setCustomValidity(rejectedError);
        }
        if (inspectedInput && remaining !== null) inspectedInput.title = 'Còn kiểm tối đa ' + qcText(remaining);
    }
}

for (const type of ['input', 'change']) {
    document.addEventListener(type, event => {
        const form = event.target.form;
        if (!form?.matches?.('[data-workflow-fields]')) return;
        if (event.target.matches?.('input[name$="[quantityCompletedBase]"]')) delete event.target.dataset.autoFilled; // người dùng tự sửa
        if (type === 'change' && event.target.name === 'body[planLineId]') fillCompletedQuantity(form, true);
        refreshCompletedSummary(form);
        refreshReturnSummary(form);
        refreshQcLimits(form);
        /* Báo ngay khi rời ô (change), không bật thông báo theo từng phím gõ. */
        if (type === 'change' && event.target.validationMessage && event.target.matches('input')) event.target.reportValidity();
    });
}

/* Pha capture: lấy form trước khi dòng bị xóa khỏi DOM, rồi tính lại sau khi xóa xong. */
document.addEventListener('click', event => {
    const form = event.target.closest('[data-remove]') ? event.target.closest('form') : null;
    if (form?.matches?.('[data-workflow-fields]')) setTimeout(() => { refreshCompletedSummary(form); refreshReturnSummary(form); refreshQcLimits(form); });
}, true);

document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.matches?.('[data-workflow-fields]')) return;
    refreshQcLimits(form);
    if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
    }
}, true);

// Hộp chọn nhân viên trong danh sách phiếu xưởng: nút Hủy đóng lại và trả về lựa chọn ban đầu; Esc cũng hủy.
const huyChonNhanVien = picker => {
    const select = picker.querySelector('select');
    if (select) Array.from(select.options).forEach(o => { o.selected = o.defaultSelected; });
    picker.open = false;
};
document.addEventListener('click', event => {
    const cancel = event.target.closest('[data-picker-cancel]');
    if (cancel) huyChonNhanVien(cancel.closest('details'));
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const picker = event.target.closest?.('.wms-staff-picker');
    if (picker) huyChonNhanVien(picker);
});
