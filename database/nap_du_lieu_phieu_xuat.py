"""Sinh sẵn phiếu xuất kho cho từng nhân viên kho: mỗi nhân viên có 2 phiếu xuất THÀNH PHẨM (bán hàng) và
2 phiếu xuất NGUYÊN LIỆU, đã điều phối và giao đúng nhân viên đó (trạng thái "Đã xác nhận", chưa ghi sổ).

Chạy sau nap_du_lieu_demo.py:
    python database/nap_du_lieu_phieu_xuat.py [http://127.0.0.1:8090]

Nhân viên đăng nhập (truongthinh / nguyentrong / giathinh) -> Tiếp nhận phiếu -> Ghi sổ.
Lưu ý: phiếu đang giữ tồn và hết hạn giữ sau 120 phút nếu chưa tiếp nhận; chạy lại script để tạo bộ mới.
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



K, G, P, W, X = (Client(u) for u in ('khach01', 'giamdoc01', 'kehoach01', 'quanlykho01', 'xuong01'))
num = lambda s: str(s).rstrip('0').rstrip('.') if '.' in str(s) else str(s)
opts = ok(W.call('GET', '/material-assignment-options'), 'nhân viên')
STAFF = {}
for p in opts['staff']:
    STAFF.setdefault(str(p['id']), p['name'])


def sale_issue(sid):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test phiếu xuất', 'recipient': 'Người nhận test', 'recipientPhone': '0900000099',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': '1'}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    sg = ok(W.call('GET', f"/orders/{o['id']}/issue-suggestions?warehouseId=2"), 'gợi ý FEFO')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'PRODUCT', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    i = ok(W.call('POST', '/issues', {'kind': 'SALE', 'sourceId': o['id'], 'warehouseId': '2', 'staffIds': [sid], 'lines': lines}), 'phiếu xuất bán')
    i = ok(W.call('POST', f"/issues/{i['id']}/confirm-allocation", {'expectedVersion': i['version'], 'staffIds': [sid]}), 'duyệt phân bổ')
    return i


def material_issue(sid, kg=5):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test phiếu xuất', 'recipient': 'Người nhận test', 'recipientPhone': '0900000099',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': '1'}]}), 'đơn KH')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    s, e = iso(TODAY + dt.timedelta(days=1)), iso(TODAY + dt.timedelta(days=3))
    line = {'orderLineId': o['lines'][0]['id'], 'workshopId': '1', 'productId': '1', 'quantityBase': '24', 'bomVersionId': '1', 'startDate': s, 'endDate': e,
            'materials': [{'materialId': '1', 'unitId': '7', 'quantityBase': str(kg)}]}
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': s, 'endDate': e, 'lines': [line]}), 'KHSX')
    ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), 'duyệt KHSX')
    pl = next(x for x in ok(X.call('GET', '/lookups/plan-lines'), 'dòng KHSX') if str(x['planId']) == str(p['id']))
    mr = ok(X.call('POST', '/material-requests', {'planLineId': str(pl['id']), 'lines': [{'materialId': str(d['materialId']), 'demandId': str(d['id']), 'quantityBase': num(d['qtyRequired'])} for d in pl['demands']]}), 'yêu cầu cấp')
    mr = ok(X.call('POST', f"/material-requests/{mr['id']}/submit", {'expectedVersion': mr['version']}), 'gửi yêu cầu cấp')
    sg = ok(W.call('GET', f"/material-requests/{mr['id']}/issue-suggestions?warehouseId=1"), 'gợi ý FEFO')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'MATERIAL', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    return ok(W.call('POST', '/issues', {'kind': 'MATERIAL', 'sourceId': mr['id'], 'warehouseId': '1', 'lines': lines, 'assignment': {'expectedVersion': mr['version'], 'staffIds': [sid]}}), 'phiếu xuất NL')


for sid, name in STAFF.items():
    sales = [sale_issue(sid) for _ in range(2)]
    mats = [material_issue(sid) for _ in range(2)]
    print(f"{name} (id {sid}): xuất thành phẩm {', '.join(i['code'] for i in sales)} | xuất nguyên liệu {', '.join(i['code'] for i in mats)}")
print('Nhân viên đăng nhập kho123456789 -> Tiếp nhận phiếu / Ghi sổ.')
