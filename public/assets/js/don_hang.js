'use strict';

const dialog = document.querySelector('.orders-dialog');
if (dialog && typeof dialog.showModal === 'function') {
    dialog.removeAttribute('open');
    dialog.showModal();
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        location.replace(dialog.dataset.return);
    });
    dialog.querySelector('[data-order-error]')?.focus();
} else {
    const id = location.hash.slice(1);
    if (/^(them-don-hang|(?:chi-tiet|xoa|xac-nhan)-\d+)$/.test(id)) document.getElementById(id)?.focus();
}

document.querySelector('[data-order-filter]')?.addEventListener('change', event => event.target.form.requestSubmit());
const lines = document.querySelector('[data-order-lines]');
const catalogNode = document.getElementById('order-packaging');
const catalog = catalogNode ? JSON.parse(catalogNode.textContent) : {};

function setOptions(select, placeholder, entries) {
    select.replaceChildren(new Option(placeholder, ''), ...entries.map(([value, label]) => new Option(label, value)));
}

function packLabel(pack) {
    return pack.unitName + ' × ' + String(pack.unitsPerPack).replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '') + ' ' + pack.baseName + ' — v' + pack.revision;
}

// Quy cách tự áp theo đơn vị: phiên bản mới nhất đã có hiệu lực, người dùng không phải chọn.
function fillPacks(row) {
    const packs = catalog[row.querySelector('[data-order-product]').value] ?? [];
    const unit = row.querySelector('[data-order-unit]').value;
    const today = new Date().toISOString().slice(0, 10);
    let chosen = null;
    for (const pack of packs.filter(item => String(item.unitId) === unit)) {
        if (pack.effectiveFrom && pack.effectiveFrom > today && chosen) continue;
        if (!chosen || Number(pack.revision) >= Number(chosen.revision)) chosen = pack;
    }
    row.querySelector('[data-order-pack]').value = chosen ? chosen.id : '';
    row.querySelector('[data-order-pack-label]').textContent = chosen ? packLabel(chosen) : 'Tự áp theo đơn vị đặt';
}

function scaled(value, digits) {
    const parts = String(value).match(/^([0-9]{1,20})(?:\.([0-9]{1,9}))?$/);
    if (!parts || (parts[2]?.length ?? 0) > digits) return null;
    return BigInt(parts[1] + (parts[2] ?? '').padEnd(digits, '0'));
}

function updateConversion(row) {
    const packs = catalog[row.querySelector('[data-order-product]').value] ?? [];
    const pack = packs.find(item => String(item.id) === row.querySelector('[data-order-pack]').value);
    const qty = scaled(row.querySelector('[data-order-quantity]').value, 6);
    const factor = pack && scaled(pack.unitsPerPack, 9);
    const base = 1000000000000000n;
    const total = qty && factor ? qty * factor : 0n;
    row.querySelector('[data-order-conversion]').textContent = total > 0n && total % base === 0n
        ? 'Số lượng quy đổi: ' + (total / base).toLocaleString('vi-VN') + ' ' + pack.baseName
        : 'Chọn đơn vị và nhập số lượng quy đổi ra chai/lon nguyên.';
}

function syncRemove() {
    for (const button of lines.querySelectorAll('[data-remove-order-line]')) button.disabled = lines.children.length <= 1;
}

if (lines) {
    syncRemove();
    for (const row of lines.children) updateConversion(row);
    lines.addEventListener('change', event => {
        const row = event.target.closest('[data-order-line]');
        if (event.target.matches('[data-order-product]')) {
            const packs = catalog[event.target.value] ?? [];
            const units = new Map(packs.map(pack => [String(pack.unitId), pack.unitName ?? pack.unitCode ?? pack.unitId]));
            setOptions(row.querySelector('[data-order-unit]'), 'Chọn đơn vị đặt', [...units]);
            fillPacks(row);
        } else if (event.target.matches('[data-order-unit]')) {
            fillPacks(row);
        }
        updateConversion(row);
    });
    lines.addEventListener('input', event => {
        if (event.target.matches('[data-order-quantity]')) updateConversion(event.target.closest('[data-order-line]'));
    });
    lines.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-order-line]');
        if (!remove || lines.children.length <= 1) return;
        const row = remove.closest('[data-order-line]');
        const next = row.nextElementSibling ?? row.previousElementSibling;
        row.remove();
        syncRemove();
        next?.querySelector('select')?.focus();
    });
    document.querySelector('[data-add-order-line]').addEventListener('click', () => {
        if (lines.children.length >= 100) return;
        const row = document.getElementById('order-line-template').content.cloneNode(true);
        for (const input of row.querySelectorAll('[name]')) input.name = input.name.replace('__INDEX__', lines.dataset.next);
        lines.append(row);
        lines.dataset.next = String(Number(lines.dataset.next) + 1);
        syncRemove();
        lines.lastElementChild.querySelector('select').focus();
    });
}
