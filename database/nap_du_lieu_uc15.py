"""Nạp dữ liệu để test UC15 (Điều phối xuất kho) qua API của hệ thống, 3 bộ độc lập.

Chạy SAU nap_du_lieu_demo.py:
    python database/nap_du_lieu_uc15.py [http://127.0.0.1:8090]

Vì FEFO tính theo từng mặt hàng (SKU) trong kho, mỗi bộ có SKU riêng nên các bộ/case không giẫm lên nhau:
  - SKU "A" của bộ n (TP-UC15-n-A): lô A (HSD sớm, 40), lô B (HSD muộn, 60), lô hết hạn (30), lô cách ly QUARANTINE (30)
        -> T01, T06, T07, T02, T03 (làm theo thứ tự này: T01 giữ tồn -> T06 gia hạn -> T07 giải phóng -> T02 -> T03)
  - SKU "B" của bộ n (TP-UC15-n-B): lô A 40 + lô B 60, hai đơn cùng cần 70 -> T05
  - T04: đơn nháp (chưa xác nhận), yêu cầu cấp NL nháp, và kho "DEMO-KB" ngoài phạm vi quản lý kho
  - T08: KHSX đã duyệt + yêu cầu cấp NL đã gửi cần 30 kg (chưa lập phiếu xuất)
Tồn được tạo đúng quy trình kiểm kê (cần 2 tài khoản kiểm kê). Mật khẩu mọi tài khoản: kho123456789.
"""
import datetime as dt, json, os, subprocess, sys, urllib.error, urllib.request, http.cookiejar, uuid, base64

HOST = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8090'
B = HOST + '/api/v1'
TODAY = dt.date.today()
iso = lambda d: d.isoformat()
PNG = base64.b64encode(bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63f8ffff3f0005fe02fea7d6c3a50000000049454e44ae426082')).decode()
SETS = 3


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
C1, C2 = Client('kiemke01'), Client('kiemke02')
num = lambda s: str(s).rstrip('0').rstrip('.') if '.' in str(s) else str(s)


def db(sql):
    cmd = os.environ.get('UC15_DB_EXEC', 'docker compose exec -T db').split()
    sh = 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot -N --default-character-set=utf8mb4 ' + os.environ.get('UC15_DB_NAME', 'quan_ly_kho_demo')
    r = subprocess.run(cmd + ['sh', '-c', sh], input=sql.encode('utf-8'), capture_output=True)
    if r.returncode:
        raise SystemExit('SQL lỗi: ' + r.stderr.decode('utf-8', 'replace'))
    return r.stdout.decode()


def pk(code, upp, cpp=None):
    d = {'unitCode': code, 'unitsPerPack': upp, 'revision': 1, 'effectiveFrom': iso(TODAY)}
    if cpp:
        d['cartonsPerPallet'] = cpp
    return d


def new_sku(code, name):
    body = {'code': code, 'name': name, 'baseUnitId': '2', 'containerType': 'CAN', 'volumeMl': '330', 'shelfLifeDays': 365,
            'packaging': [pk('CAN', '1'), pk('PACK', '6'), pk('CARTON', '24'), pk('PALLET', '1440', 60)], 'salesPrices': [{'unitId': '5', 'unitPrice': '100000'}], 'description': 'SKU test UC15'}
    p = ok(W.call('POST', '/products', body), 'SKU ' + code)
    full = ok(W.call('GET', f"/products/{p['id']}"), 'đọc SKU')
    pv = next(x['id'] for x in full['packaging'] if x['unitCode'] == 'CARTON')
    return str(p['id']), str(pv)


def new_lot(item, pv, days, mfg_back=0):
    body = {'itemId': item, 'manufacturedOn': iso(TODAY - dt.timedelta(days=mfg_back)), 'packagingVersionId': pv, 'expiresOn': iso(TODAY + dt.timedelta(days=days))}
    r = W.call('POST', '/product-lots', body)
    return ok(r, f'lô TP (HSD {days} ngày)')


def order(item, pv, cartons, confirm=True):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC15', 'recipient': 'Người nhận UC15', 'recipientPhone': '0900000015',
                                      'lines': [{'productId': item, 'unitId': '5', 'packagingVersionId': pv, 'quantity': str(cartons)}]}), 'đơn')
    if confirm:
        o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
        o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    return o


# ---- 1. Dữ liệu danh mục: SKU + lô
sets = []
for n in range(1, SETS + 1):
    suffix = uuid.uuid4().hex[:4].upper()          # tránh trùng mã khi chạy lại
    s = {'n': n}
    for tag in ('A', 'B'):
        item, pv = new_sku(f'TP-UC15-{n}-{tag}-{suffix}', f'Nước thử UC15 bộ {n} SKU {tag}')
        s[tag] = {'item': item, 'pv': pv}
    a = s['A']
    a['lotA'], a['lotB'] = new_lot(a['item'], a['pv'], 20), new_lot(a['item'], a['pv'], 40)
    a['lotX'] = new_lot(a['item'], a['pv'], 5, mfg_back=0)       # sẽ chuyển thành hết hạn sau khi có tồn
    a['lotQ'] = new_lot(a['item'], a['pv'], 60)
    b = s['B']
    b['lotA'], b['lotB'] = new_lot(b['item'], b['pv'], 20), new_lot(b['item'], b['pv'], 40)
    sets.append(s)

# Hệ số chiếm chỗ (kg/chai) cho SKU mới — kiểm kê cần hệ số theo đơn vị sức chứa của kho
db("INSERT INTO HeSoChiemCho (product_id,material_id,capacity_unit_id,revision,factor_per_base,effective_at) "
   "SELECT p.id,NULL,(SELECT capacity_unit_id FROM Kho WHERE code='DEMO-TP'),1,0.5,DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 1 DAY) FROM ThanhPham p "
   "WHERE p.code LIKE 'TP-UC15-%' AND NOT EXISTS (SELECT 1 FROM HeSoChiemCho h WHERE h.product_id=p.id);")

# ---- 2. Tồn qua kiểm kê (kho thành phẩm 2, vị trí 2): giữ nguyên tồn cũ, thêm số lượng cho lô mới
counter_ids = sorted({str(x['id']) for x in ok(W.call('GET', '/lookups/count-members'), 'thành viên đếm')}, key=int)[:2]
st = ok(W.call('POST', '/stocktakes', {'warehouseId': '2', 'locationIds': ['2'], 'counterAccountIds': counter_ids, 'mode': 'FROZEN_SCOPE'}), 'tạo phiên kiểm kê')
sid = st['id']
st = ok(W.call('POST', f'/stocktakes/{sid}/cutoff', {'expectedVersion': st['version']}), 'chốt')
snap = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
lines = []
for sn in snap['snapshots']:                       # tồn hiện có: đếm đúng bằng số hệ thống
    q = num(sn['qtySystem'])
    base = {'locationId': sn['locationId'], 'qualityBucket': sn['qualityBucket'], 'condition': 'NGUYEN_VIEN' if False else 'NGUYEN_VEN'}
    if sn['materialLotId']:
        lines.append({**base, 'lotKind': 'MATERIAL', 'lotId': sn['materialLotId'], 'materialQuantityBase': q})
    else:
        lines.append({**base, 'lotKind': 'PRODUCT', 'lotId': sn['productLotId'], 'looseUnits': q})
NEW = lambda lot, qty, bucket='DAT': {'locationId': '2', 'lotKind': 'PRODUCT', 'lotId': lot['id'], 'qualityBucket': bucket, 'looseUnits': str(qty), 'condition': 'NGUYEN_VEN'}
for s in sets:
    a, b = s['A'], s['B']
    lines += [NEW(a['lotA'], 40), NEW(a['lotB'], 60), NEW(a['lotX'], 30), NEW(a['lotQ'], 30, 'QUARANTINE'), NEW(b['lotA'], 40), NEW(b['lotB'], 60)]
for rnd, c in ((1, C1), (2, C2)):
    s_ = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    r = ok(c.call('POST', f'/stocktakes/{sid}/counts', {'round': rnd, 'expectedVersion': s_['version'], 'lines': lines, 'scopeGeneration': s_['scopeGeneration']}), f'đếm vòng {rnd}')
    ok(c.call('POST', f"/stocktakes/{sid}/counts/{r['id']}/submit", {'expectedVersion': r['version']}), f'nộp vòng {rnd}')
s_ = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
ok(C1.call('POST', f'/stocktakes/{sid}/confirm', {'expectedVersion': s_['version']}), 'xác nhận')
s_ = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
ev = ok(W.call('POST', '/evidence', {'warehouseId': '2', 'stocktakeId': sid, 'fileName': 'bien_ban_kiem_ke.png', 'mediaType': 'image/png', 'contentBase64': PNG}), 'bằng chứng')
for v in [x for x in s_['variances'] if x['status'] == 'CHO_XAC_MINH']:
    ok(W.call('POST', f"/stocktake-variances/{v['id']}/verify", {'expectedVersion': v['version'], 'reason': 'Tồn đầu kỳ UC15', 'evidenceIds': [ev['id']], 'acceptedCountRound': 2, 'proposeAdjustment': True}), 'xác minh')
s_ = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
for adj in s_['adjustments']:
    ok(G.call('POST', f"/adjustments/{adj['id']}/decision", {'expectedVersion': adj['version'], 'decision': 'APPROVE', 'scopeGeneration': s_['scopeGeneration']}), 'duyệt điều chỉnh')
print('Kiểm kê tồn đầu kỳ:', ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')['status'])

# Lô "hết hạn": đặt HSD đã qua (lô vẫn có tồn DAT) — T03
db(';'.join(f"UPDATE LoThanhPham SET manufactured_on='{iso(TODAY - dt.timedelta(days=60))}', expires_on='{iso(TODAY - dt.timedelta(days=3))}' WHERE id={s['A']['lotX']['id']}" for s in sets) + ';')

# ---- 3. Đơn nguồn, nguồn nháp, yêu cầu cấp NL
for s in sets:
    a, b = s['A'], s['B']
    s['o_t01'] = order(a['item'], a['pv'], 3)          # 72 chai (lấy 70)
    s['o_t02'] = order(a['item'], a['pv'], 1)          # cần 20
    s['o_t03'] = order(a['item'], a['pv'], 1)
    s['o_t05a'], s['o_t05b'] = order(b['item'], b['pv'], 3), order(b['item'], b['pv'], 3)
    s['o_t04'] = order(a['item'], a['pv'], 1, confirm=False)   # đơn nháp: nguồn không hợp lệ


def plan_with_material(kg):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC15', 'recipient': 'Người nhận UC15', 'recipientPhone': '0900000015',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': '1'}]}), 'đơn KH')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    st_, en_ = iso(TODAY + dt.timedelta(days=1)), iso(TODAY + dt.timedelta(days=3))
    line = {'orderLineId': o['lines'][0]['id'], 'workshopId': '1', 'productId': '1', 'quantityBase': '24', 'bomVersionId': '1', 'startDate': st_, 'endDate': en_,
            'materials': [{'materialId': '1', 'unitId': '7', 'quantityBase': str(kg)}]}
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': st_, 'endDate': en_, 'lines': [line]}), 'KHSX')
    ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), 'duyệt KHSX')
    p = ok(P.call('GET', f"/production-plans/{p['id']}"), 'đọc KHSX')
    pl = next(x for x in ok(X.call('GET', '/lookups/plan-lines'), 'dòng KHSX') if str(x['planId']) == str(p['id']))
    body = {'planLineId': str(pl['id']), 'lines': [{'materialId': str(d['materialId']), 'demandId': str(d['id']), 'quantityBase': num(d['qtyRequired'])} for d in pl['demands']]}
    mr = ok(X.call('POST', '/material-requests', body), 'yêu cầu cấp NL')
    return p, mr


for s in sets:
    p, mr = plan_with_material(30)
    s['mr_t08'] = ok(X.call('POST', f"/material-requests/{mr['id']}/submit", {'expectedVersion': mr['version']}), 'gửi yêu cầu cấp')
    s['plan_t08'] = p
    _, s['mr_t04'] = plan_with_material(30)           # để NHÁP (không gửi): nguồn xưởng nháp

# Kho ngoài phạm vi quản lý kho (không cấp quyền cho ai) — T04
db("INSERT INTO Kho (code,name,type,capacity,capacity_unit_id,created_by_id) SELECT 'DEMO-KB','Kho B (ngoài phạm vi)','FINISHED',5000,capacity_unit_id,created_by_id FROM Kho WHERE code='DEMO-TP' AND NOT EXISTS (SELECT 1 FROM (SELECT code FROM Kho WHERE code='DEMO-KB') x);")

# ---- 4. Tóm tắt
lotc = lambda l: l['code']
for s in sets:
    a, b = s['A'], s['B']
    print(f"\n=== BỘ {s['n']} ===")
    print(f"T01/T06/T07/T02/T03 (SKU A, TP-UC15-{s['n']}-A-*): lô A {lotc(a['lotA'])} (40, HSD +20 ngày) | lô B {lotc(a['lotB'])} (60, HSD +40) | hết hạn {lotc(a['lotX'])} (30) | cách ly {lotc(a['lotQ'])} (30)")
    print(f"   T01 đơn {s['o_t01']['code']} (lấy 70: 40 lô A + 30 lô B) -> sau đó T06 gia hạn, T07 giải phóng; T02 đơn {s['o_t02']['code']}; T03 đơn {s['o_t03']['code']}")
    print(f"T05 (SKU B): lô {lotc(b['lotA'])} (40) + {lotc(b['lotB'])} (60); hai đơn cùng cần 70: {s['o_t05a']['code']} và {s['o_t05b']['code']}")
    print(f"T04: đơn nháp {s['o_t04']['code']}; yêu cầu cấp NL nháp {s['mr_t04']['code']}; kho ngoài phạm vi DEMO-KB")
    print(f"T08: yêu cầu cấp NL đã gửi {s['mr_t08']['code']} (30 kg, KHSX {s['plan_t08']['code']})")
print('\nĐăng nhập quanlykho01 / kho123456789 -> Điều phối xuất kho (T08: cần nhân viên truongthinh/nguyentrong/giathinh).')
