'use strict';

function setupPlanningForm(dialog) {
    const sourceForm = dialog.querySelector('[data-plan-source]');
    if (!sourceForm) return;
    const form = dialog.querySelector('#wms-planning-form');
    const order = sourceForm.elements.orderId;
    const start = sourceForm.elements.startDate;
    const end = sourceForm.elements.endDate;
    const today = sourceForm.dataset.today;
    order.addEventListener('change', () => {
        if (form) form.querySelector('[data-plan-save]').disabled = true;
        if (!order.value) return;
        start.value = start.value || today;
        const due = order.selectedOptions[0].dataset.due;
        end.value = due >= start.value ? due : start.value;
        sourceForm.requestSubmit();
    });
    if (!form) return;

    const { sources, materials } = JSON.parse(form.dataset.planContext);
    const list = form.querySelector('[data-plan-lines]');
    const save = form.querySelector('[data-plan-save]');
    const stockSummary = form.querySelector('[data-plan-stock-summary]');
    const materialStatus = dialog.querySelector('[data-plan-material-status]');
    const materialTitle = materialStatus.querySelector('[data-plan-material-title]');
    const scale = 1000000n;
    const number = value => {
        const match = /^(\d{1,14})(?:\.(\d{1,6}))?$/.exec(String(value ?? ''));
        return match ? BigInt(match[1]) * scale + BigInt((match[2] ?? '').padEnd(6, '0')) : 0n;
    };
    const decimal = value => {
        const fraction = String(value % scale).padStart(6, '0').replace(/0+$/, '');
        return String(value / scale) + (fraction ? '.' + fraction : '');
    };
    const format = value => {
        const [whole, fraction] = decimal(value).split('.');
        return whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (fraction ? ',' + fraction : '');
    };
    const readQuantity = input => {
        if (input.value === input.defaultValue) return number(input.dataset.baseQuantity);
        const value = input.value.trim();
        if (!/^(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,6})?$/.test(value)) return 0n;
        return number(value.replaceAll('.', '').replace(',', '.'));
    };
    const select = row => row.querySelector('[name$="[materialId]"]');
    const quantity = row => row.querySelector('[name$="[quantityBase]"]');
    const materialRows = row => [...row.querySelectorAll('[data-plan-material]')];
    const assignments = () => [...list.children];
    const bomFor = row => sources[row.dataset.planLine].boms.find(bom => String(bom.id) === row.querySelector('[data-plan-bom]').value);
    const needed = (output, input, batch, discrete) => {
        if (!batch) return 0n;
        const quantum = discrete ? scale : 1n;
        return (output * input + batch * quantum - 1n) / (batch * quantum) * quantum;
    };
    function fillMaterial(row) {
        const item = materials[select(row).value];
        row.querySelector('[name$="[unitId]"]').value = item?.unitId ?? '';
        row.querySelector('[data-plan-unit]').textContent = item?.unitName ?? '—';
        row.querySelector('[data-plan-stock]').textContent = item ? format(number(item.onHandBase)) : '—';
        row.querySelector('[data-plan-available]').textContent = item ? format(number(item.availableBase)) : '—';
    }
    function instantiate(template, token, index) {
        const copy = document.createElement('template');
        copy.innerHTML = template.innerHTML.replaceAll(token, String(index));
        return copy.content;
    }
    function addMaterial(row, id = '', amount = '1') {
        const template = row.querySelector('[data-plan-material-template]');
        const fragment = instantiate(template, '__material__', row.dataset.nextMaterial++);
        const itemRow = fragment.firstElementChild;
        select(itemRow).value = id;
        quantity(itemRow).value = format(number(amount));
        fillMaterial(itemRow);
        row.querySelector('[data-plan-materials]').append(fragment);
    }
    function loadBom(row) {
        const bom = bomFor(row);
        const output = readQuantity(quantity(row));
        row.querySelector('[data-plan-materials]').replaceChildren();
        for (const item of bom?.materials ?? []) {
            if (!item.unitValid || !materials[item.materialId]) continue;
            addMaterial(row, item.materialId, decimal(needed(output, number(item.quantityPerOutputBase),
                number(bom.outputQuantityBase), item.discrete)));
        }
        row.dataset.previousQuantity = decimal(output);
    }
    function updateStockSummary(required, complete) {
        let hasShortage = false;
        const tableRows = [];
        for (const [id, qty] of required) {
            const item = materials[id];
            const available = number(item.availableBase);
            const missing = qty > available ? qty - available : 0n;
            hasShortage ||= missing > 0n;

            const row = document.createElement('tr');
            const name = document.createElement('th');
            name.scope = 'row';
            name.textContent = item.name;
            row.append(name);
            const cells = [item.unitName, format(qty), format(number(item.onHandBase)), format(number(item.reservedBase)),
                format(available), format(missing)];
            for (const value of cells) row.insertCell().textContent = value;
            row.lastElementChild.dataset.stockBalance = missing ? 'shortage' : 'enough';
            tableRows.push(row);
        }
        if (tableRows.length === 0) {
            const row = document.createElement('tr');
            const empty = row.insertCell();
            empty.colSpan = 7;
            empty.className = 'wms-table-message';
            empty.textContent = 'Chưa có nhu cầu nguyên vật liệu để tổng hợp.';
            tableRows.push(row);
        }
        stockSummary.replaceChildren(...tableRows);
        const state = hasShortage ? 'shortage' : (complete ? 'enough' : 'incomplete');
        const title = {
            shortage: 'Thiếu nguyên vật liệu',
            enough: 'Đủ nguyên vật liệu',
            incomplete: 'Chưa đủ dữ liệu để kiểm tra nguyên vật liệu',
        }[state];
        materialStatus.dataset.stockBalance = state;
        materialStatus.hidden = false;
        if (materialTitle.textContent !== title) materialTitle.textContent = title;
    }
    function update() {
        const rows = assignments();
        const required = new Map();
        const capacityUsed = new Map();
        const orderUsed = new Map();
        let materialsComplete = rows.length > 0;
        for (const row of rows) {
            const id = row.dataset.planLine;
            orderUsed.set(id, (orderUsed.get(id) ?? 0n) + readQuantity(quantity(row)));
        }
        let valid = rows.length > 0 && start.value === form.elements['body[startDate]'].value
            && end.value === form.elements['body[endDate]'].value
            && order.value === form.elements['body[orderId]'].value;
        for (const row of rows) {
            const source = sources[row.dataset.planLine];
            const qty = readQuantity(quantity(row));
            const workshop = row.querySelector('[data-plan-workshop]');
            const available = option => {
                const detail = source.workshops.find(item => String(item.id) === option.value);
                return detail && qty > 0n && number(detail.freeCapacityBase)
                    - (capacityUsed.get(source.productId + ':' + option.value) ?? 0n) >= qty;
            };
            for (const option of workshop.options) if (option.value) option.disabled = !available(option);
            if (!workshop.value || workshop.selectedOptions[0]?.disabled) {
                workshop.value = [...workshop.options].find(option => option.value && !option.disabled)?.value ?? '';
            }
            row.querySelector('[data-plan-workshop-note]').textContent =
                workshop.value ? '' : 'Chưa có xưởng đủ năng lực cho sản lượng và lịch đã chọn.';
            const key = source.productId + ':' + workshop.value;
            capacityUsed.set(key, (capacityUsed.get(key) ?? 0n) + qty);
            valid = valid && Boolean(workshop.value && bomFor(row)) && source.productStatus === 'ACTIVE'
                && qty > 0n && qty % scale === 0n && orderUsed.get(row.dataset.planLine) <= number(source.maxRemainingBase ?? source.remainingBase);
            quantity(row).setCustomValidity(orderUsed.get(row.dataset.planLine) > number(source.maxRemainingBase ?? source.remainingBase)
                ? 'Tổng sản lượng phân công vượt số lượng còn lại của dòng đơn (đã gồm tỷ lệ hao hụt cho phép).' : '');
            const items = materialRows(row);
            const selected = new Set();
            materialsComplete = materialsComplete && items.length > 0 && qty > 0n && Boolean(bomFor(row));
            for (const item of items) {
                const id = select(item).value;
                const qty = readQuantity(quantity(item));
                const material = materials[id];
                materialsComplete = materialsComplete && Boolean(material && qty > 0n && !selected.has(id)
                    && (!material.discrete || qty % scale === 0n));
                if (material && qty > 0n) {
                    selected.add(id);
                    required.set(id, (required.get(id) ?? 0n) + qty);
                }
            }
        }
        for (const button of dialog.querySelectorAll('[data-plan-split]')) {
            const id = button.dataset.planSplit;
            button.disabled = (orderUsed.get(id) ?? 0n) >= number(sources[id].maxRemainingBase ?? sources[id].remainingBase);
        }
        updateStockSummary(required, materialsComplete);
        save.disabled = !(valid && materialsComplete);
    }
    dialog.addEventListener('click', event => {
        const split = event.target.closest('[data-plan-split]');
        if (split) {
            const id = split.dataset.planSplit;
            const source = sources[id];
            const template = [...form.querySelectorAll('[data-plan-line-template]')].find(item => item.dataset.planLineTemplate === id);
            const fragment = instantiate(template, '__line__', form.dataset.nextLine++);
            const row = fragment.firstElementChild;
            const used = assignments().filter(item => item.dataset.planLine === id)
                .reduce((sum, item) => sum + readQuantity(quantity(item)), 0n);
            quantity(row).value = format(number(source.maxRemainingBase ?? source.remainingBase) - used);
            row.querySelector('[data-plan-bom]').value = source.boms.at(-1)?.id ?? '';
            loadBom(row);
            list.append(fragment);
            update();
            quantity(row).focus();
            return;
        }
        const row = event.target.closest('[data-plan-line]');
        if (!row) return;
        if (event.target.closest('[data-plan-add-material]')) {
            addMaterial(row);
            select(materialRows(row).at(-1)).focus();
        } else if (event.target.closest('[data-plan-remove-material]')) {
            event.target.closest('[data-plan-material]').remove();
        } else if (event.target.closest('[data-plan-remove-line]')) {
            row.remove();
        } else return;
        update();
    });
    form.addEventListener('change', event => {
        const field = event.target;
        const row = field.closest('[data-plan-line]');
        if (!row) return;
        if (field.matches('input[name$="[quantityBase]"]') && readQuantity(field) > 0n) {
            field.value = format(readQuantity(field));
        }
        if (field.matches('[data-plan-bom]')) loadBom(row);
        if (field.matches('[name$="[materialId]"]')) fillMaterial(field.closest('[data-plan-material]'));
        if (field.matches('[data-plan-quantity]')) {
            const output = readQuantity(field);
            const previous = number(row.dataset.previousQuantity);
            const bom = bomFor(row);
            if (output && previous) {
                for (const item of materialRows(row)) {
                    const material = materials[select(item).value];
                    const original = bom?.materials.find(entry => String(entry.materialId) === select(item).value);
                    const amount = readQuantity(quantity(item));
                    const perBatch = number(original?.quantityPerOutputBase);
                    const batch = number(bom?.outputQuantityBase);
                    const unchanged = original && amount === needed(previous, perBatch, batch, material?.discrete);
                    quantity(item).value = format(needed(output, unchanged ? perBatch : amount,
                        unchanged ? batch : previous, material?.discrete));
                }
                row.dataset.previousQuantity = decimal(output);
            } else if (output) loadBom(row);
        }
        update();
    });
    form.addEventListener('input', event => {
        if (event.target.matches('[data-plan-material] input[name$="[quantityBase]"]')) update();
    });
    form.addEventListener('formdata', event => {
        for (const input of form.querySelectorAll('[data-plan-lines] input[name$="[quantityBase]"]')) {
            event.formData.set(input.name, decimal(readQuantity(input)));
        }
    });
    sourceForm.addEventListener('change', update);
    for (const row of assignments()) row.dataset.previousQuantity = decimal(readQuantity(quantity(row)));
    update();
}
