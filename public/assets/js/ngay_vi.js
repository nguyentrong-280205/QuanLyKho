/* Ô ngày hiển thị và nhập theo dd/mm/yyyy (không phụ thuộc ngôn ngữ trình duyệt), vẫn gửi lên máy chủ dạng yyyy-mm-dd.
   Ô <input type="date"> gốc được giữ lại (ẩn, giữ nguyên name/min/max/value) để các script khác đọc và ghi value như cũ. */
(() => {
    const ISO = /^(\d{4})-(\d{2})-(\d{2})$/;
    const valueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    const hienThi = iso => { const m = ISO.exec(iso || ''); return m ? `${m[3]}/${m[2]}/${m[1]}` : ''; };
    const phanTich = text => {
        const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(text.trim());
        if (!m) return null;
        const d = Number(m[1]), mo = Number(m[2]), y = Number(m[3]);
        const date = new Date(Date.UTC(y, mo - 1, d));
        return date.getUTCFullYear() === y && date.getUTCMonth() === mo - 1 && date.getUTCDate() === d ? `${m[3]}-${m[2]}-${m[1]}` : null;
    };

    function capNhatNgayQuyCach(group) {
        if (!group) return;
        const getField = (row, name) => row.querySelector(`[name$="[${name}]"]`);
        const rows = [...group.querySelectorAll('[data-rows] > [data-row]')].map(row => ({
            unit: getField(row, 'unitCode').value,
            revision: getField(row, 'revision').value,
            date: getField(row, 'effectiveFrom'),
        }));
        const stored = JSON.parse(group.dataset.packagingDates);
        const today = group.dataset.packagingToday;
        for (const {unit, revision, date} of rows) {
            const saved = stored[unit]?.[revision];
            date.min = saved || today;
            date.max = saved || '';
            if (saved || !unit || !/^\d+$/.test(revision)) continue;

            const versions = {...stored[unit]};
            for (const other of rows) {
                if (other.unit === unit && other.date !== date && ISO.test(other.date.value)) {
                    versions[other.revision] ??= other.date.value;
                }
            }
            for (const [otherRevision, effective] of Object.entries(versions)) {
                if (!/^\d+$/.test(otherRevision)) continue;
                if (BigInt(otherRevision) < BigInt(revision) && effective > date.min) date.min = effective;
                if (BigInt(otherRevision) > BigInt(revision) && (!date.max || effective < date.max)) date.max = effective;
            }
        }
    }

    document.addEventListener('input', event => {
        capNhatNgayQuyCach(event.target.closest?.('[data-packaging-dates]'));
    });

    function nangCap(input) {
        if (input.dataset.viDate || input.dataset.viPicker || input.closest('template')) return;
        input.dataset.viDate = '1';
        if (input.hasAttribute('data-native-date-picker')) {
            const group = input.closest('[data-packaging-dates]');
            capNhatNgayQuyCach(group);
            input.addEventListener('click', () => {
                capNhatNgayQuyCach(group);
                if (!input.disabled && !input.readOnly) input.showPicker?.();
            });
            return;
        }
        const text = document.createElement('input');
        text.type = 'text';
        text.className = (input.className + ' wms-date-text').trim();
        text.inputMode = 'numeric';
        text.placeholder = 'dd/mm/yyyy';
        text.maxLength = 10;
        text.autocomplete = 'off';
        text.required = input.required;
        text.disabled = input.disabled;
        text.readOnly = input.readOnly;
        if (input.id) { text.id = input.id; input.removeAttribute('id'); }
        for (const attr of ['aria-label', 'aria-describedby', 'title']) if (input.hasAttribute(attr)) text.setAttribute(attr, input.getAttribute(attr));
        const picker = document.createElement('input');
        picker.type = 'date';
        picker.tabIndex = -1;
        picker.setAttribute('aria-hidden', 'true');
        picker.dataset.viPicker = '1';
        picker.style.cssText = 'position:absolute;opacity:0;width:0;height:0;border:0;padding:0;margin:0;pointer-events:none';

        const iso0 = valueDesc.get.call(input);
        input.type = 'hidden';
        input.before(text);
        input.after(picker);
        text.value = hienThi(iso0);

        const kiemTra = () => {
            const v = text.value.trim();
            let loi = '';
            if (v) {
                const iso = phanTich(v);
                const min = input.getAttribute('min') || '', max = input.getAttribute('max') || '';
                if (!iso) loi = 'Nhập ngày đúng dạng dd/mm/yyyy.';
                else if (ISO.test(min) && iso < min) loi = `Ngày không được trước ${hienThi(min)}.`;
                else if (ISO.test(max) && iso > max) loi = `Ngày không được sau ${hienThi(max)}.`;
            }
            text.setCustomValidity(loi);
        };
        const dongBo = phatSuKien => {
            const next = phanTich(text.value) || '';
            if (valueDesc.get.call(input) !== next) {
                valueDesc.set.call(input, next);
                if (phatSuKien) {
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
            kiemTra();
        };
        // Script khác gán input.value = 'yyyy-mm-dd' thì ô hiển thị cũng cập nhật theo.
        Object.defineProperty(input, 'value', {
            configurable: true,
            get() { return valueDesc.get.call(this); },
            set(v) { valueDesc.set.call(this, v); text.value = hienThi(v); kiemTra(); },
        });

        text.addEventListener('input', () => {
            const digits = text.value.replace(/\D/g, '').slice(0, 8);
            const parts = [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4, 8)].filter(Boolean);
            text.value = parts.join('/');
            dongBo(true);
        });
        text.addEventListener('blur', kiemTra);
        text.addEventListener('click', event => {
            const r = text.getBoundingClientRect();
            if (text.disabled || text.readOnly || event.clientX < r.right - 40) return;
            picker.value = valueDesc.get.call(input);
            picker.min = input.getAttribute('min') || '';
            picker.max = input.getAttribute('max') || '';
            try { picker.showPicker(); } catch { picker.focus(); }
        });
        picker.addEventListener('change', () => { text.value = hienThi(picker.value); dongBo(true); });
        kiemTra();
    }

    const quet = goc => {
        if (goc.nodeType !== 1) return;
        if (goc.matches?.('input[type="date"]')) nangCap(goc);
        goc.querySelectorAll?.('input[type="date"]').forEach(nangCap);
    };
    quet(document.documentElement);
    new MutationObserver(records => {
        for (const record of records) {
            record.addedNodes.forEach(quet);
            if (record.removedNodes.length) capNhatNgayQuyCach(record.target.closest?.('[data-packaging-dates]'));
        }
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
