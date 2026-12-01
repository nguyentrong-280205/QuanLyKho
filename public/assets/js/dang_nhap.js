'use strict';

const form = document.querySelector('.login-form');
const username = form.elements.username;
const password = form.elements.password;
const remember = form.elements.remember;
const toggle = form.querySelector('.login-password-toggle');
const key = 'wms.login.username';
const valid = /^[a-z0-9][a-z0-9_.-]{0,99}$/;

toggle.hidden = false;
remember.closest('label').hidden = false;

try {
    const stored = localStorage.getItem(key);
    if (!username.value && valid.test(stored ?? '')) {
        username.value = stored;
        remember.checked = true;
    }
} catch {
    // Browser storage may be unavailable.
}

toggle.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    toggle.querySelector('[data-show]').hidden = show;
    toggle.querySelector('[data-hide]').hidden = !show;
});

function rememberUsername() {
    try {
        const value = username.value.trim().toLowerCase();
        if (remember.checked && valid.test(value)) localStorage.setItem(key, value);
        else localStorage.removeItem(key);
    } catch {
        // The login form still works without browser storage.
    }
}

remember.addEventListener('change', rememberUsername);
form.addEventListener('submit', () => {
    rememberUsername();
    const button = form.querySelector('button[type=submit]');
    button.disabled = true;
    button.querySelector('span').textContent = 'Đang đăng nhập…';
});
window.addEventListener('pageshow', () => {
    const button = form.querySelector('button[type=submit]');
    button.disabled = false;
    button.querySelector('span').textContent = 'Đăng nhập';
});
