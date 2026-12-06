"""Nạp dữ liệu để test toàn bộ UC24 (Yêu cầu nhập thành phẩm) qua API của hệ thống.

Chạy SAU nap_du_lieu_demo.py (cần tồn nguyên liệu ở kho 1):
    python database/nap_du_lieu_uc24.py [http://127.0.0.1:8090]

Tạo các KHSX đã duyệt, xưởng đã nhận đủ nguyên liệu (yêu cầu cấp -> xuất kho -> ghi sổ -> xưởng xác nhận)
để xuất hiện trong "Phân công KHSX đã duyệt" của xuong01, cùng các lô thành phẩm đã đăng ký.
Mật khẩu mọi tài khoản: kho123456789. Chạy lại sẽ tạo thêm một bộ mới.
"""
import datetime as dt, json, os, subprocess, sys, urllib.error, urllib.request, http.cookiejar, uuid

HOST = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8090'
B = HOST + '/api/v1'
TODAY = dt.date.today()
iso = lambda d: d.isoformat()


class Client:
    def __init__(self, user, pw='kho123456789'):
        self.cj = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cj))
        self.csrf = None
        r = self.call('POST', '/auth/login', {'username': user, 'password': pw}, idem=False)
        if r[0] != 200:
            raise SystemExit(f'Đăng nhập {user} thất bại: {r}')
        self.csrf = r[1].get('csrfToken')

    def call(self, method, path, body=None, idem=True):
        h = {'Content-Type': 'application/json', 'Origin': HOST}
        if self.csrf:
            h['X-CSRF-Token'] = self.csrf
        if method != 'GET' and idem:
            h['Idempotency-Key'] = str(uuid.uuid4())
        rq = urllib.request.Request(B + path, data=json.dumps(body).encode() if body is not None else None, headers=h, method=method)
        try:
            r = self.op.open(rq)
            return r.status, json.loads(r.read() or b'{}')
        except urllib.error.HTTPError as e:
            t = e.read()
            try:
                return e.code, json.loads(t)
            except ValueError:
                return e.code, {'raw': t[:300].decode('utf-8', 'replace')}


def ok(r, label):
    if r[0] not in (200, 201):
        raise SystemExit(f'[LỖI] {label}: HTTP {r[0]} {json.dumps(r[1], ensure_ascii=False)[:400]}')
    return r[1].get('data', r[1])


# Xưởng B (chỉ để test T06: KHSX của xưởng khác). Seed mẫu chỉ có 1 xưởng nên tạo thêm bằng SQL.
# Mặc định chạy qua 'docker compose exec db'; đổi bằng biến môi trường UC24_DB_EXEC (vd 'docker exec -i wms-test-db-1').
SQL_B = (
    "INSERT IGNORE INTO XuongSanXuat (code,name) VALUES ('DEMO-XSX-B','Xưởng B (test)');\n"
    "SET @b=(SELECT id FROM XuongSanXuat WHERE code='DEMO-XSX-B');\n"
    "INSERT IGNORE INTO TaiKhoan_Xuong (account_id,workshop_id) SELECT id,@b FROM TaiKhoan WHERE login IN ('kehoach01','giamdoc01');\n"
    "INSERT IGNORE INTO LichNangLucXuong (workshop_id,product_id,business_date,capacity_base) "
    "SELECT @b,product_id,business_date,capacity_base FROM LichNangLucXuong WHERE workshop_id=(SELECT id FROM XuongSanXuat WHERE code='DEMO-XSX');\n"
    "SELECT @b;\n"
)


def ensure_workshop_b():
    cmd = os.environ.get('UC24_DB_EXEC', 'docker compose exec -T db').split()
    sh = 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot -N --default-character-set=utf8mb4 ' + os.environ.get('UC24_DB_NAME', 'quan_ly_kho_demo')
    r = subprocess.run(cmd + ['sh', '-c', sh], input=SQL_B.encode('utf-8'), capture_output=True)
    if r.returncode:
        raise SystemExit('Không tạo được Xưởng B bằng SQL: ' + r.stderr.decode('utf-8', 'replace'))
    return r.stdout.decode().split()[-1]


WS_B = ensure_workshop_b()
K, G, P, W, S, X = (Client(u) for u in ('khach01', 'giamdoc01', 'kehoach01', 'quanlykho01', 'truongthinh', 'xuong01'))
num = lambda s: str(s).rstrip('0').rstrip('.') if '.' in str(s) else str(s)


def make_plan(chai, workshop='1', approve=True, material_kg=2):
    """Đơn khách (đủ thùng) -> KHSX có NL -> (tuỳ chọn) giám đốc duyệt."""
    cartons = max(1, -(-chai // 24))
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC24', 'recipient': 'Người nhận UC24',
                                      'recipientPhone': '0900000024', 'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': str(cartons)}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    s, e = iso(TODAY + dt.timedelta(days=1)), iso(TODAY + dt.timedelta(days=3))
    line = {'orderLineId': o['lines'][0]['id'], 'workshopId': workshop, 'productId': '1', 'quantityBase': str(chai), 'bomVersionId': '1', 'startDate': s, 'endDate': e,
            'materials': [{'materialId': '1', 'unitId': '7', 'quantityBase': str(material_kg)}]}
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': s, 'endDate': e, 'lines': [line]}), 'KHSX')
    if approve:
        ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), 'duyệt KHSX')
    return ok(P.call('GET', f"/production-plans/{p['id']}"), 'đọc KHSX')


def deliver_materials(plan):
    """Xưởng yêu cầu cấp NL -> kho xuất -> nhân viên ghi sổ -> xưởng xác nhận đã nhận."""
    pl = next(x for x in ok(X.call('GET', '/lookups/plan-lines'), 'dòng KHSX') if str(x['planId']) == str(plan['id']))
    body = {'planLineId': str(pl['id']), 'lines': [{'materialId': str(d['materialId']), 'demandId': str(d['id']), 'quantityBase': num(d['qtyRequired'])} for d in pl['demands']]}
    mr = ok(X.call('POST', '/material-requests', body), 'yêu cầu cấp')
    mr = ok(X.call('POST', f"/material-requests/{mr['id']}/submit", {'expectedVersion': mr['version']}), 'gửi yêu cầu cấp')
    sg = ok(W.call('GET', f"/material-requests/{mr['id']}/issue-suggestions?warehouseId=1"), 'gợi ý FEFO')
    sl = {l['sourceLineId']: l for l in sg['lines']}
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'MATERIAL', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sl.values()]
    ix = ok(W.call('POST', '/issues', {'kind': 'MATERIAL', 'sourceId': mr['id'], 'warehouseId': '1', 'lines': lines, 'assignment': {'expectedVersion': mr['version'], 'staffIds': ['6']}}), 'phiếu xuất NL')
    ix = ok(S.call('POST', f"/issues/{ix['id']}/post-material", {'expectedVersion': ix['version'], 'expectedAllocationVersion': ix['allocationVersion']}), 'ghi sổ xuất NL')
    v = ok(X.call('GET', f"/material-requests/{mr['id']}"), 'đọc yêu cầu cấp')['version']
    mr = ok(X.call('POST', f"/material-requests/{mr['id']}/confirm-receipt", {'expectedVersion': v, 'issueId': ix['id']}), 'xưởng xác nhận nhận NL')
    return mr, ix


def product_lot():
    return ok(W.call('POST', '/product-lots', {'itemId': '1', 'manufacturedOn': iso(TODAY), 'packagingVersionId': '3'}), 'lô TP')


out = []
def case(label, plan, extra=''):
    out.append((label, plan['code'], extra))


lots = [product_lot() for _ in range(4)]

a = make_plan(240); deliver_materials(a); case('T01 (lưu nháp + gửi QC, 240 chai, 1 lô)', a)
b = make_plan(240); deliver_materials(b); case('T02 (lô để trống / thiếu lô)', b)
c = make_plan(240); deliver_materials(c); case('T03 (lô khác SKU; seed mẫu chỉ có 1 SKU nên cần tự thêm SKU + lô thứ hai)', c)
d = make_plan(100); deliver_materials(d); case('T04 (sản lượng 0 / âm / vượt 100)', d)
e = make_plan(240); deliver_materials(e); case('T05 (chia 100 + 140, rồi thử thêm 1 chai)', e)
f = make_plan(24); deliver_materials(f); case('T07 (gửi hai lần / hai tab)', f)
g = make_plan(240); deliver_materials(g); case('T08 (một KHSX, nhiều dòng lô: 120 + 120 hoặc 40=20+20)', g)
h = make_plan(24, approve=False); case('T06a (CHO_DUYET, cùng xưởng -> không được thấy)', h)
i = make_plan(24, workshop=WS_B); case('T06b (DA_DUYET nhưng của Xưởng 2 -> xuong01 không thấy)', i)

print('Lô thành phẩm đã đăng ký (cùng SKU, quy cách 3):', ', '.join(l['code'] for l in lots))
for label, kh, extra in out:
    print(f'  {label:70s} -> {kh}')
print('Đăng nhập xuong01 / kho123456789 -> Yêu cầu nhập thành phẩm -> Thêm mới.')
