'use strict';

/* Tự đăng xuất khi hết phiên (AuthProvider.jsx): hẹn giờ tới min(idle, absolute), không gọi API định kỳ để giữ phiên. */
let sessionTimer;
function scheduleSessionExpiry() {
    const body = document.body;
    const idle = Date.parse(body.dataset.idleExpiresAt || '');
    const absolute = Date.parse(body.dataset.absoluteExpiresAt || '');
    const deadline = Math.min(Number.isFinite(idle) ? idle : Infinity, Number.isFinite(absolute) ? absolute : Infinity);
    clearTimeout(sessionTimer);
    if (!Number.isFinite(deadline) || !body.dataset.loginUrl) return;
    sessionTimer = setTimeout(() => location.assign(body.dataset.loginUrl), Math.min(Math.max(0, deadline - Date.now()), 2147483647));
}
function syncSessionExpiry(value) {
    const next = Date.parse(value || '');
    const current = Date.parse(document.body.dataset.idleExpiresAt || '');
    if (Number.isFinite(next) && (!Number.isFinite(current) || next > current)) {
        document.body.dataset.idleExpiresAt = new Date(next).toISOString();
        scheduleSessionExpiry();
    }
}
scheduleSessionExpiry();
window.addEventListener('pageshow', event => {
    if (event.persisted) scheduleSessionExpiry();
});

/* Chuông cảnh báo kho: đếm mục chưa đọc, lưu sessionStorage theo tài khoản. */
const bell = document.querySelector('[data-notice-bell]');
if (bell) {
    const storageKey = 'wms.alerts.read.' + bell.dataset.account;
    const ids = [...bell.querySelectorAll('[data-notice-id]')].map(item => item.dataset.noticeId);
    let seen = new Set();
    try {
        seen = new Set(JSON.parse(sessionStorage.getItem(storageKey) || '[]'));
    } catch {
        seen = new Set();
    }
    const counter = bell.querySelector('[data-notice-count]');
    const render = () => {
        const unread = ids.filter(id => !seen.has(id)).length;
        counter.textContent = unread > 9 ? '9+' : String(unread);
        counter.hidden = unread === 0;
        bell.querySelector('summary').setAttribute('aria-label', unread ? `Cảnh báo kho, ${unread} chưa đọc` : 'Cảnh báo kho');
        for (const item of bell.querySelectorAll('[data-notice-id]')) item.classList.toggle('wms-notice-unread', !seen.has(item.dataset.noticeId));
    };
    render();
    bell.addEventListener('toggle', () => {
        if (!bell.open) return;
        seen = new Set([...seen, ...ids].slice(-200));
        try {
            sessionStorage.setItem(storageKey, JSON.stringify([...seen]));
        } catch {
            // Bộ nhớ phiên không khả dụng: vẫn đánh dấu đã đọc trong trang hiện tại.
        }
        setTimeout(render, 1500);
    });
}
document.addEventListener('click', event => {
    for (const panel of document.querySelectorAll('details.wms-notice-bell[open], details.wms-header-search[open]')) {
        if (!panel.contains(event.target)) panel.open = false;
    }
});

const toggle = document.querySelector('.wms-menu-toggle');
const side = document.getElementById('wms-navigation');
const backdrop = document.querySelector('.workflow-sidebar-backdrop');
const closeMenu = document.querySelector('.workflow-sidebar-close');
const mobile = matchMedia('(max-width: 1023px)');
const workBadges = [...document.querySelectorAll('[data-work-queues]')].map(element => ({
    element,
    path: element.dataset.workMenu,
    home: element.getAttribute('href'),
    queues: JSON.parse(element.dataset.workQueues),
    totals: [],
}));

if (workBadges.length) {
    let loading = false;
    async function refreshWorkCounts() {
        if (loading || document.hidden) return;
        loading = true;
        try {
            const response = await fetch(side.dataset.workCountUrl, { cache: 'no-store' });
            syncSessionExpiry(response.headers.get('X-Session-Idle-Expires-At'));
            if (!response.ok) return;

            const { counts } = await response.json();
            for (const badge of workBadges) {
                const totals = counts?.[badge.path] ?? [];
                const active = badge.queues.flatMap((queue, index) => {
                    const count = totals[index];
                    if (Number.isSafeInteger(count) && count >= 0) badge.totals[index] = count;
                    const total = badge.totals[index] ?? 0;
                    return total > 0 ? [{ ...queue, total }] : [];
                });
                const total = active.reduce((sum, queue) => sum + queue.total, 0);
                const label = active.map(queue => queue.total + ' ' + queue.label).join(', ');
                badge.element.textContent = total > 99 ? '99+' : String(total);
                badge.element.setAttribute('aria-label', label);
                badge.element.title = label;
                badge.element.href = active.length === 1 ? active[0].href : badge.home;
                badge.element.hidden = total === 0;
            }
        } catch {
            // Giữ số gần nhất khi kết nối gián đoạn.
        } finally {
            loading = false;
        }
    }
    refreshWorkCounts();
    setInterval(refreshWorkCounts, 30000);
    window.addEventListener('focus', refreshWorkCounts);
    window.addEventListener('pageshow', refreshWorkCounts);
    document.addEventListener('visibilitychange', refreshWorkCounts);
}

function openNavigation(open) {
    side.dataset.collapsed = String(!open);
    toggle.setAttribute('aria-expanded', String(open));
    backdrop.hidden = !open;
    closeMenu.hidden = !open;
    if (open) closeMenu.focus();
}

toggle.hidden = false;
openNavigation(false);
toggle.addEventListener('click', () => openNavigation(side.dataset.collapsed === 'true'));
mobile.addEventListener('change', () => openNavigation(false));
for (const button of [backdrop, closeMenu]) {
    button.addEventListener('click', () => {
        openNavigation(false);
        toggle.focus();
    });
}
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobile.matches && side.dataset.collapsed === 'false') {
        openNavigation(false);
        toggle.focus();
    }
});

const collapse = document.querySelector('[data-orders-collapse]');
collapse?.addEventListener('click', () => {
    const collapsed = document.body.classList.toggle('orders-collapsed');
    collapse.setAttribute('aria-expanded', String(!collapsed));
    collapse.setAttribute('aria-label', collapsed ? 'Mở rộng menu' : 'Thu gọn menu');
});
