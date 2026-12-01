'use strict';
/*
 * Ca kiểm thử cần trình duyệt, chạy bằng Microsoft Edge có sẵn (playwright-core, channel 'msedge', không tải trình duyệt).
 * Dùng: node tests/e2e/trinh_duyet.cjs <mã ca> '<json tham số>'
 * In một dòng JSON {status: PASS|FAIL|BLOCKED, actual}. Không in mật khẩu/token. Ảnh: docs/kiem_thu/anh/<mã ca>.png
 */
const path = require('path');
const fs = require('fs');
const { chromium } = require('playwright-core');

const base = process.env.WMS_TEST_HTTP; // http://localhost:<port>/kho
const password = process.env.WMS_TEST_PASSWORD;
const [, , id] = process.argv;
const rawParams = process.env.WMS_TRINH_DUYET_THAM_SO;
const params = rawParams ? JSON.parse(rawParams) : {};
const shotDir = path.resolve(__dirname, '../../docs/kiem_thu/anh');
fs.mkdirSync(shotDir, { recursive: true });

function out(status, actual) {
	process.stdout.write(JSON.stringify({ status, actual }) + '\n');
}

async function login(page, user) {
	await page.goto(base + '/login');
	await page.fill('input[name="username"]', user);
	await page.fill('input[name="password"]', password);
	await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login'), { timeout: 20000 }), page.click('button[type="submit"]')]);
}

const cases = {
	async 'UC01-T05'(browser) {
		const context = await browser.newContext();
		const page = await context.newPage();
		await login(page, 'giamdoc01');
		await page.reload();
		const menu = await page.locator('a[href="/kho/dashboard"]').count();
		const cookies = await context.cookies();
		const session = cookies.find((c) => c.name === 'warehouse_session');
		const storage = await page.evaluate(() => {
			const dump = (s) => Object.keys(s).map((k) => k + '=' + s.getItem(k)).join('\n');
			return { local: dump(localStorage), session: dump(sessionStorage), cookie: document.cookie };
		});
		await page.screenshot({ path: path.join(shotDir, 'UC01-T05.png'), fullPage: false });
		const leaked = session && (storage.local.includes(session.value) || storage.session.includes(session.value) || storage.cookie.includes(session.value));
		const csrfLeak = /csrf/i.test(storage.local + storage.session);
		if (!menu) return ['FAIL', 'Sau tải lại không thấy menu Tổng quan kho.'];
		if (!session || !session.httpOnly) return ['FAIL', 'Cookie phiên không có hoặc không HttpOnly.'];
		if (leaked || csrfLeak) return ['FAIL', 'Thông tin phiên nằm trong localStorage/sessionStorage/document.cookie.'];
		return ['PASS', `Edge: sau tải lại vẫn có menu Tổng quan kho; cookie warehouse_session HttpOnly=${session.httpOnly}; localStorage ${storage.local ? 'có khóa không chứa phiên' : 'trống'}, sessionStorage không chứa phiên/CSRF; document.cookie không lộ token.`];
	},
	async 'UC01-T09'(browser) {
		if (!params.cookie) return ['BLOCKED', 'Thiếu phiên test.'];
		const url = new URL(base);
		const context = await browser.newContext();
		await context.addCookies([{ name: 'warehouse_session', value: params.cookie, domain: url.hostname, path: '/', httpOnly: true }]);
		const page = await context.newPage();
		const requests = [];
		page.on('request', (r) => requests.push(r.url()));
		await page.goto(base + '/');
		if (page.url().endsWith('/login')) return ['FAIL', 'Phiên test đã hết trước khi mở trang.'];
		const start = Date.now();
		await page.waitForURL((u) => u.pathname.endsWith('/login'), { timeout: 40000 }).catch(() => null);
		const waited = Math.round((Date.now() - start) / 1000);
		await page.screenshot({ path: path.join(shotDir, 'UC01-T09.png') });
		if (!page.url().endsWith('/login')) return ['FAIL', `Sau ${waited}s trang vẫn ở ${page.url()}, không tự chuyển về Đăng nhập.`];
		const keepAlive = requests.filter((u) => /auth\/me|keep-?alive|refresh/.test(u)).length;
		return ['PASS', `Edge: mở trang với phiên còn ${params.conLai}s; trang tự chuyển về /login sau ~${waited}s, không thao tác. Yêu cầu giữ phiên định kỳ: ${keepAlive}.`];
	},
};

(async () => {
	if (!base || !password) return out('BLOCKED', 'Thiếu biến môi trường WMS_TEST_HTTP/WMS_TEST_PASSWORD.');
	if (!cases[id]) return out('BLOCKED', 'Chưa có kịch bản trình duyệt cho ' + id);
	let browser;
	try {
		browser = await chromium.launch({ channel: 'msedge', headless: true });
	} catch (e) {
		return out('BLOCKED', 'Không khởi động được Microsoft Edge: ' + String(e.message).split('\n')[0]);
	}
	try {
		const [status, actual] = await cases[id](browser, params);
		out(status, actual);
	} catch (e) {
		out('FAIL', 'Lỗi trình duyệt: ' + String(e.message).split('\n')[0]);
	} finally {
		await browser.close();
	}
})();
