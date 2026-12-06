"""Thư viện dùng chung cho các script nạp dữ liệu test theo UC (database/nap_du_lieu_ucNN.py).

Mọi thao tác đi qua API của hệ thống (đúng quy trình nghiệp vụ); chỉ những chỗ API không có (hệ số chiếm chỗ của
mặt hàng mới, kho/xưởng phụ) mới dùng SQL, qua `db()` (biến môi trường NAP_DB_EXEC, mặc định 'docker compose exec -T db').
Mật khẩu mọi tài khoản demo: kho123456789.
"""
import base64, datetime as dt, json, os, subprocess, sys, urllib.error, urllib.request, http.cookiejar, uuid

HOST = next((a for a in sys.argv[1:] if a.startswith('http')), 'http://127.0.0.1:8090')
B = HOST + '/api/v1'
TODAY = dt.date.today()
iso = lambda d: d.isoformat()
num = lambda s: str(s).rstrip('0').rstrip('.') if '.' in str(s) else str(s)
PNG = base64.b64encode(bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63f8ffff3f0005fe02fea7d6c3a50000000049454e44ae426082')).decode()
SUFFIX = uuid.uuid4().hex[:4].upper()   # tránh trùng mã khi chạy lại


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


def db(sql):
    cmd = os.environ.get('NAP_DB_EXEC', 'docker compose exec -T db').split()
    sh = 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot -N --default-character-set=utf8mb4 ' + os.environ.get('NAP_DB_NAME', 'quan_ly_kho_demo')
    r = subprocess.run(cmd + ['sh', '-c', sh], input=sql.encode('utf-8'), capture_output=True)
    if r.returncode:
        raise SystemExit('SQL lỗi: ' + r.stderr.decode('utf-8', 'replace'))
    return r.stdout.decode().strip()


def dang_nhap(*users):
    return [Client(u) for u in users]


def thanh_vien_dem(W):
    return sorted({str(x['id']) for x in ok(W.call('GET', '/lookups/count-members'), 'thành viên đếm')}, key=int)[:2]


def he_so_nguyen_lieu(code_like, kho_code='DEMO-NL'):
    """Hệ số chiếm chỗ 1 kg/đơn vị cho nguyên liệu mới (kiểm kê cần hệ số theo đơn vị sức chứa của kho)."""
    db("INSERT INTO HeSoChiemCho (product_id,material_id,capacity_unit_id,revision,factor_per_base,effective_at) "
       f"SELECT NULL,m.id,(SELECT capacity_unit_id FROM Kho WHERE code='{kho_code}'),1,1,DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 1 DAY) FROM NguyenLieu m "
       f"WHERE m.code LIKE '{code_like}' AND NOT EXISTS (SELECT 1 FROM HeSoChiemCho h WHERE h.material_id=m.id);")


def tao_nguyen_lieu(W, code, name, expiry=True):
    r = W.call('POST', '/materials', {'code': code, 'name': name, 'baseUnitId': '7', 'requiresExpiry': expiry})
    return ok(r, 'nguyên liệu ' + code)


def tao_lo_nl(W, item_id, days=365, mfg_back=0):
    return ok(W.call('POST', '/material-lots', {'code': 'x', 'itemId': str(item_id), 'manufacturedOn': iso(TODAY - dt.timedelta(days=mfg_back)),
                                                'expiresOn': iso(TODAY + dt.timedelta(days=days))}), 'lô nguyên liệu')


def kiem_ke(W, G, counters, warehouse_id, location_id, dong_moi=(), sua=None, ghi_chu='Tồn test'):
    """Kiểm kê một vị trí để tạo/đổi tồn đúng quy trình (đếm 2 vòng -> xác nhận -> xác minh -> giám đốc duyệt).
    dong_moi: các dòng đếm thêm (lô mới). sua: {(lotKind, lotId, bucket): số lượng đếm} cho lô đã có."""
    C1, C2 = dang_nhap('kiemke01', 'kiemke02')
    st = ok(W.call('POST', '/stocktakes', {'warehouseId': str(warehouse_id), 'locationIds': [str(location_id)], 'counterAccountIds': counters, 'mode': 'FROZEN_SCOPE'}), 'tạo phiên kiểm kê')
    sid = st['id']
    st = ok(W.call('POST', f'/stocktakes/{sid}/cutoff', {'expectedVersion': st['version']}), 'chốt')
    snap = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    sua = sua or {}
    lines = []
    for sn in snap['snapshots']:
        kind = 'MATERIAL' if sn['materialLotId'] else 'PRODUCT'
        lot = sn['materialLotId'] or sn['productLotId']
        q = num(sua.get((kind, str(lot), sn['qualityBucket']), sn['qtySystem']))
        base = {'locationId': sn['locationId'], 'qualityBucket': sn['qualityBucket'], 'condition': 'NGUYEN_VEN', 'lotKind': kind, 'lotId': lot}
        lines.append({**base, 'materialQuantityBase': q} if kind == 'MATERIAL' else {**base, 'looseUnits': q})
    lines += list(dong_moi)
    for rnd, c in ((1, C1), (2, C2)):
        s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
        r = ok(c.call('POST', f'/stocktakes/{sid}/counts', {'round': rnd, 'expectedVersion': s['version'], 'lines': lines, 'scopeGeneration': s['scopeGeneration']}), f'đếm vòng {rnd}')
        ok(c.call('POST', f"/stocktakes/{sid}/counts/{r['id']}/submit", {'expectedVersion': r['version']}), f'nộp vòng {rnd}')
    s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    ok(C1.call('POST', f'/stocktakes/{sid}/confirm', {'expectedVersion': s['version']}), 'xác nhận')
    s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    ev = ok(W.call('POST', '/evidence', {'warehouseId': str(warehouse_id), 'stocktakeId': sid, 'fileName': 'bien_ban.png', 'mediaType': 'image/png', 'contentBase64': PNG}), 'bằng chứng')
    for v in [x for x in s['variances'] if x['status'] == 'CHO_XAC_MINH']:
        ok(W.call('POST', f"/stocktake-variances/{v['id']}/verify", {'expectedVersion': v['version'], 'reason': ghi_chu, 'evidenceIds': [ev['id']], 'acceptedCountRound': 2, 'proposeAdjustment': True}), 'xác minh')
    s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    for a in s['adjustments']:
        ok(G.call('POST', f"/adjustments/{a['id']}/decision", {'expectedVersion': a['version'], 'decision': 'APPROVE', 'scopeGeneration': s['scopeGeneration']}), 'duyệt điều chỉnh')
    return ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')


DONG_NL = lambda loc, lot, qty, bucket='DAT': {'locationId': str(loc), 'lotKind': 'MATERIAL', 'lotId': str(lot), 'qualityBucket': bucket, 'materialQuantityBase': str(qty), 'condition': 'NGUYEN_VEN'}
DONG_TP = lambda loc, lot, qty, bucket='DAT': {'locationId': str(loc), 'lotKind': 'PRODUCT', 'lotId': str(lot), 'qualityBucket': bucket, 'looseUnits': str(qty), 'condition': 'NGUYEN_VEN'}


# ---- Dùng chung cho UC22/UC23/UC24: đơn -> kế hoạch sản xuất -> PO ----
def xuong_b():
    """Xưởng B (SQL, vì API không tạo xưởng). Trả về id xưởng."""
    r = db("INSERT IGNORE INTO XuongSanXuat (code,name) VALUES ('DEMO-XSX-B','Xưởng B (test)');\n"
           "SET @b=(SELECT id FROM XuongSanXuat WHERE code='DEMO-XSX-B');\n"
           "INSERT IGNORE INTO TaiKhoan_Xuong (account_id,workshop_id) SELECT id,@b FROM TaiKhoan WHERE login IN ('kehoach01','giamdoc01');\n"
           "INSERT IGNORE INTO LichNangLucXuong (workshop_id,product_id,business_date,capacity_base) "
           "SELECT @b,product_id,business_date,capacity_base FROM LichNangLucXuong WHERE workshop_id=(SELECT id FROM XuongSanXuat WHERE code='DEMO-XSX');\n"
           "SELECT @b;\n")
    return r.split()[-1]


def bao_gia(mat_id, gia=20000):
    db(f"INSERT INTO BaoGiaNguyenLieu (supplier_id,material_id,unit_id,revision,unit_price,effective_at) SELECT 1,{mat_id},7,1,{gia},DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 1 DAY) "
       f"WHERE NOT EXISTS (SELECT 1 FROM BaoGiaNguyenLieu WHERE material_id={mat_id});")


def tao_ke_hoach(K, G, P, chai, vat_tu, workshop='1', duyet=True):
    """Đơn khách (đủ thùng) -> KHSX có danh sách vật tư [(material_id, kg)] -> (tuỳ chọn) giám đốc duyệt. Trả về KHSX đã đọc lại."""
    thung = max(1, -(-chai // 24))
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test', 'recipient': 'Người nhận', 'recipientPhone': '0900000022',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': str(thung)}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    s, e = iso(TODAY + dt.timedelta(days=1)), iso(TODAY + dt.timedelta(days=3))
    line = {'orderLineId': o['lines'][0]['id'], 'workshopId': workshop, 'productId': '1', 'quantityBase': str(chai), 'bomVersionId': '1', 'startDate': s, 'endDate': e,
            'materials': [{'materialId': str(m), 'unitId': '7', 'quantityBase': num(q)} for m, q in vat_tu]}
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': s, 'endDate': e, 'lines': [line]}), 'KHSX')
    if duyet:
        ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), 'duyệt KHSX')
    return ok(P.call('GET', f"/production-plans/{p['id']}"), 'đọc KHSX')


def tao_po(PU, G, P, plan, dong, duyet=True):
    """dong: [(material_id, kg)] -> PO của nhà cung cấp 1; duyet=True thì giám đốc duyệt (DA_DUYET), ngược lại để CHO_DUYET."""
    ap = next(x for x in ok(PU.call('GET', '/lookups/approved-plans'), 'KHSX duyệt') if str(x['id']) == str(plan['id']))
    dem = {str(d['materialId']): d['id'] for d in ap['demands']}
    po = ok(PU.call('POST', '/purchases', {'planId': plan['id'], 'supplierId': '1', 'currency': 'VND', 'notes': 'Test',
                                           'lines': [{'materialId': str(m), 'demandId': str(dem[str(m)]), 'quantity': num(q), 'unitId': '7', 'unitPrice': '20000'} for m, q in dong]}), 'PO ' + str(dong))
    po = ok(PU.call('POST', f"/purchases/{po['id']}/submit", {'expectedVersion': po['version']}), 'gửi PO')
    if duyet:
        po = ok(G.call('POST', f"/purchases/{po['id']}/decision", {'expectedVersion': po['version'], 'decision': 'APPROVE'}), 'duyệt PO')
    return po
