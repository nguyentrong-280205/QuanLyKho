"""Nạp dữ liệu demo đầy đủ vào DB demo đã seed bằng du_lieu_mau.sql, thông qua chính API của hệ thống.

Chạy một lần trên DB vừa seed (chưa có lô hay tồn kho):
    python database/nap_du_lieu_demo.py [http://127.0.0.1:8090]

Tồn đầu kỳ được tạo đúng quy trình kiểm kê (hội đồng đếm 2 vòng -> quản lý kho xác minh -> giám đốc duyệt),
nên sổ cái khớp tồn. Hàng lỗi nằm ở kho hàng lỗi kèm mô tả lỗi. Mật khẩu mọi tài khoản demo: kho123456789.
"""
import base64, datetime as dt, json, subprocess, time, sys, urllib.error, urllib.request, http.cookiejar, uuid

HOST = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8090'
B = HOST + '/api/v1'
PNG = base64.b64encode(bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63f8ffff3f0005fe02fea7d6c3a50000000049454e44ae426082')).decode()
TODAY = dt.date.today()
iso = lambda d: d.isoformat()


class Client:
    def __init__(self, user, pw='khokho123456789789'):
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


K, G, P, W, S = Client('khach01'), Client('giamdoc01'), Client('kehoach01'), Client('quanlykho01'), Client('nhanvienkho01')
C1, C2 = Client('kiemke01'), Client('kiemke02')


def stocktake(warehouse_id, location_id, lines, note):
    """Kiểm kê một vị trí: tạo -> chốt -> 2 người đếm -> xác nhận -> xác minh -> duyệt. lines: danh sách dòng đếm."""
    st = ok(W.call('POST', '/stocktakes', {'warehouseId': warehouse_id, 'locationIds': [location_id], 'counterAccountIds': counter_ids, 'mode': 'FROZEN_SCOPE'}), 'tạo phiên')
    sid = st['id']
    st = ok(W.call('POST', f'/stocktakes/{sid}/cutoff', {'expectedVersion': st['version']}), 'chốt')
    for rnd, c in ((1, C1), (2, C2)):
        s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
        r = ok(c.call('POST', f'/stocktakes/{sid}/counts', {'round': rnd, 'expectedVersion': s['version'], 'lines': lines, 'scopeGeneration': s['scopeGeneration']}), f'đếm vòng {rnd}')
        ok(c.call('POST', f"/stocktakes/{sid}/counts/{r['id']}/submit", {'expectedVersion': r['version']}), f'nộp vòng {rnd}')
    s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    ok(C1.call('POST', f'/stocktakes/{sid}/confirm', {'expectedVersion': s['version']}), 'xác nhận')
    s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    ev = ok(W.call('POST', '/evidence', {'warehouseId': warehouse_id, 'stocktakeId': sid, 'fileName': 'bien_ban_kiem_ke.png', 'mediaType': 'image/png', 'contentBase64': PNG}), 'bằng chứng')
    for v in [x for x in s['variances'] if x['status'] == 'CHO_XAC_MINH']:
        ok(W.call('POST', f"/stocktake-variances/{v['id']}/verify", {'expectedVersion': v['version'], 'reason': note, 'evidenceIds': [ev['id']], 'acceptedCountRound': 2, 'proposeAdjustment': True}), 'xác minh')
    s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    for a in s['adjustments']:
        ok(G.call('POST', f"/adjustments/{a['id']}/decision", {'expectedVersion': a['version'], 'decision': 'APPROVE', 'scopeGeneration': s['scopeGeneration']}), 'duyệt điều chỉnh')
    return ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')['status']


# id hai tài khoản hội đồng (kiemke01, kiemke02)
counter_ids = sorted({str(x['id']) for x in ok(W.call('GET', '/lookups/count-members'), 'thành viên đếm')}, key=int)[:2]
print('Hội đồng đếm:', counter_ids)

# ---- 1. Lô nguyên liệu và thành phẩm
def lot_nl(days):
    return ok(W.call('POST', '/material-lots', {'code': 'x', 'itemId': '1', 'manufacturedOn': iso(TODAY), 'expiresOn': iso(TODAY + dt.timedelta(days=days))}), 'lô NL')


def lot_tp(days=None):
    body = {'itemId': '1', 'manufacturedOn': iso(TODAY), 'packagingVersionId': '3'}
    if days:
        body['expiresOn'] = iso(TODAY + dt.timedelta(days=days))
    return ok(W.call('POST', '/product-lots', body), 'lô TP')


nl = [lot_nl(365), lot_nl(120), lot_nl(30)]
tp = [lot_tp(), lot_tp(200), lot_tp(25)]                     # còn hạn dài / vừa / cận hạn
hl = [lot_tp(300), lot_tp(300), lot_tp(300)]                  # lô hàng lỗi (mô tả đặt sau)
print('Lô NL:', [x['code'] for x in nl]); print('Lô TP:', [x['code'] for x in tp]); print('Lô hàng lỗi:', [x['code'] for x in hl])

LN = lambda lot, qty: {'locationId': '1', 'lotKind': 'MATERIAL', 'lotId': lot['id'], 'qualityBucket': 'DAT', 'materialQuantityBase': str(qty), 'condition': 'NGUYEN_VEN'}
LT = lambda lot, cartons, loc='2', bucket='DAT', cond='NGUYEN_VEN': {'locationId': loc, 'lotKind': 'PRODUCT', 'lotId': lot['id'], 'qualityBucket': bucket, 'cartons': str(cartons), 'packagingVersionId': '3', 'condition': cond}
LC = lambda lot, chai, loc='3', bucket='FAILED', cond='NGUYEN_VEN': {'locationId': loc, 'lotKind': 'PRODUCT', 'lotId': lot['id'], 'qualityBucket': bucket, 'looseUnits': str(chai), 'condition': cond}

# ---- 2. Tồn đầu kỳ (qua kiểm kê)
print('Kho nguyên liệu:', stocktake('1', '1', [LN(nl[0], 500), LN(nl[1], 300), LN(nl[2], 200)], 'Tồn đầu kỳ'))
print('Kho thành phẩm:', stocktake('2', '2', [LT(tp[0], 40), LT(tp[1], 10), LT(tp[2], 5)], 'Tồn đầu kỳ'))
print('Kho hàng lỗi:', stocktake('3', '3', [LC(hl[0], 30), LC(hl[1], 12, cond='RO_RI'), LC(hl[2], 18, bucket='DAT', cond='DA_TAI_CHE')], 'Tồn hàng lỗi đầu kỳ'))

# ---- 3. Mô tả lỗi đặt sẵn trên lô (hiển thị ở kho hàng lỗi để phân biệt)
notes = {hl[0]['id']: 'Móp vỏ chai', hl[1]['id']: 'Hở nắp, rò rỉ', hl[2]['id']: 'Đã tái chế (trước đây móp vỏ chai), chờ bán giảm giá'}
sql = ';'.join(f"UPDATE LoThanhPham SET defect_note='{v}' WHERE id={k}" for k, v in notes.items())
try:
    subprocess.run(['docker', 'compose', 'exec', '-T', 'db', 'sh', '-c', 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot --default-character-set=utf8mb4 quan_ly_kho_demo -e "' + sql + '"'], check=True, capture_output=True)
    print('Đã đặt mô tả lỗi cho 3 lô hàng lỗi')
except Exception as e:  # không có docker: in lệnh SQL để chạy tay
    print('Chạy tay SQL sau trên quan_ly_kho_demo:\n' + sql)

# ---- 4. Đơn hàng ở các trạng thái khác nhau
def order(qty, who, addr):
    return ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': addr, 'recipient': who, 'recipientPhone': '0933000111',
              'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': str(qty)}]}), 'đơn')


o1 = order(2, 'Nguyễn Văn A', '12 Lê Lợi, Q1')                                   # NHAP
o2 = order(3, 'Trần Thị B', '45 Nguyễn Huệ, Q1')                                  # CHO_XAC_NHAN
o2 = ok(K.call('POST', f"/orders/{o2['id']}/submit", {'expectedVersion': o2['version']}), 'đặt hàng')
o3 = order(4, 'Lê Văn C', '8 Hai Bà Trưng, Q3')                                   # XAC_NHAN (kho đã nhận thông tin, chưa xuất)
o3 = ok(K.call('POST', f"/orders/{o3['id']}/submit", {'expectedVersion': o3['version']}), 'đặt hàng')
o3 = ok(G.call('POST', f"/orders/{o3['id']}/confirm", {'expectedVersion': o3['version']}), 'xác nhận')
o4 = order(1, 'Phạm Thị D', '90 Cách Mạng Tháng 8')                               # HUY (giám đốc từ chối)
o4 = ok(K.call('POST', f"/orders/{o4['id']}/submit", {'expectedVersion': o4['version']}), 'đặt hàng')
o4 = ok(G.call('POST', f"/orders/{o4['id']}/reject", {'expectedVersion': o4['version'], 'reason': 'Địa chỉ giao hàng ngoài vùng phục vụ'}), 'từ chối')
o5 = order(5, 'Võ Văn E', '17 Pasteur, Q1')                                       # DA_GIAO: xuất kho -> giao hàng
o5 = ok(K.call('POST', f"/orders/{o5['id']}/submit", {'expectedVersion': o5['version']}), 'đặt hàng')
o5 = ok(G.call('POST', f"/orders/{o5['id']}/confirm", {'expectedVersion': o5['version']}), 'xác nhận')
sg = ok(W.call('GET', f"/orders/{o5['id']}/issue-suggestions?warehouseId=2"), 'gợi ý FEFO')
lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'PRODUCT', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': x['quantity'].rstrip('0').rstrip('.')} for x in sg['lines']]
iss = ok(W.call('POST', '/issues', {'kind': 'SALE', 'sourceId': o5['id'], 'warehouseId': '2', 'staffIds': ['6'], 'lines': lines}), 'phiếu xuất')
iss = ok(W.call('POST', f"/issues/{iss['id']}/confirm-allocation", {'expectedVersion': iss['version'], 'staffIds': ['6']}), 'duyệt phân bổ')
iss = ok(S.call('POST', f"/issues/{iss['id']}/post-sale", {'expectedVersion': iss['version'], 'expectedAllocationVersion': iss['allocationVersion']}), 'ghi sổ')
gh = [g for g in ok(S.call('GET', '/deliveries'), 'giao hàng') if g['issueId'] == iss['id']][0]
time.sleep(2)  # thời điểm giao phải sau thời điểm xuất kho (làm tròn giây)
now = (dt.datetime.now(dt.timezone.utc)).strftime('%Y-%m-%dT%H:%M:%S.000Z')
ok(S.call('POST', f"/deliveries/{gh['id']}/confirm", {'expectedVersion': gh['version'], 'lines': [{'issueLineId': l['issueLineId'], 'quantityDeliveredBase': l['quantityDispatchedBase']} for l in gh['lines']], 'deliveredAt': now}), 'xác nhận giao')
print('Đơn:', [(o['code'], s) for o, s in ((o1, 'NHAP'), (o2, 'CHO_XAC_NHAN'), (o3, 'XAC_NHAN'), (o4, 'HUY'), (o5, 'DA_GIAO'))])
print('XONG. Đăng nhập khach01, kehoach01, ... / kho123456789.')
