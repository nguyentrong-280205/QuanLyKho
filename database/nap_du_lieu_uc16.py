"""Nạp dữ liệu để test UC16 (Nhập kho thành phẩm) qua API, 3 bộ độc lập.

Chạy SAU nap_du_lieu_demo.py (cần tồn nguyên liệu kho 1):
    NAP_DB_EXEC='docker exec -i <container-db>' python database/nap_du_lieu_uc16.py [http://127.0.0.1:8090]

Mỗi bộ gồm (người thực hiện ghi sổ: truongthinh, đã được phân công):
  T01  QC đạt 90 -> phiếu nhập 90 đã xác nhận phân bổ, chưa ghi sổ.
  T02  QC đạt 90; phiếu 60 đã ghi sổ, phiếu 30 đã xác nhận (chưa ghi sổ).
  T03  QC đạt 90; phiếu 60 đã ghi sổ, phiếu 30 chưa ghi sổ (thử lập phiếu 31 -> vượt quota).
  T04  QC đạt 60; vị trí riêng sức chứa 1000, phiếu 60 đã xác nhận (tự hạ sức chứa xuống 1 rồi ghi sổ).
  T05  Phiếu nhập ở kho DEMO-KB (chỉ quanlykho01 + giathinh có phạm vi) giao giathinh; truongthinh không có phạm vi.
  T06  QC đạt 90 -> phiếu 90 đã xác nhận (ghi sổ lặp / hai tab).
  T07  KHSX 2 phân công (A 100, B 80): A đã nhập 100, B đã nhập 70, phiếu 10 còn lại đã xác nhận.
  T08  KHSX 30 chai: QC đạt 20 / không đạt 10; phiếu 20 đã ghi sổ (tiến độ chỉ tính 20).
Mật khẩu mọi tài khoản: kho123456789.
"""
import sys
sys.path.insert(0, __import__('os').path.dirname(__file__))
from nap_chung import *

K, G, P, W, Q, WS = dang_nhap('khach01', 'giamdoc01', 'kehoach01', 'quanlykho01', 'qc01', 'xuong01')
T, GT = Client('truongthinh'), Client('giathinh')
LOOKUP = lambda sql: db(sql).split('\n')


def don_hang(dong):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC16', 'recipient': 'Người nhận UC16',
                                      'recipientPhone': '0900000016', 'lines': dong}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    return ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')


def ke_hoach(*chai):
    """KHSX đã duyệt, mỗi phần tử = một phân công (dòng đơn riêng) với số chai tương ứng."""
    cfg = [('5', '3', 24), ('4', '2', 6)]
    dong = [{'productId': '1', 'unitId': cfg[i][0], 'packagingVersionId': cfg[i][1], 'quantity': str(max(1, -(-c // cfg[i][2])))} for i, c in enumerate(chai)]
    o = don_hang(dong)
    s, e = iso(TODAY + dt.timedelta(days=1)), iso(TODAY + dt.timedelta(days=3))
    lines = [{'orderLineId': o['lines'][i]['id'], 'workshopId': '1', 'productId': '1', 'quantityBase': str(c), 'bomVersionId': '1', 'startDate': s, 'endDate': e,
              'materials': [{'materialId': '1', 'unitId': '7', 'quantityBase': '2'}]} for i, c in enumerate(chai)]
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': s, 'endDate': e, 'lines': lines}), 'KHSX')
    ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), 'duyệt KHSX')
    p = ok(P.call('GET', f"/production-plans/{p['id']}"), 'đọc KHSX')
    for pl in [x for x in ok(WS.call('GET', '/lookups/plan-lines'), 'dòng KHSX') if str(x['planId']) == str(p['id'])]:
        nhan_nl(pl)
    return p


def nhan_nl(pl):
    body = {'planLineId': str(pl['id']), 'lines': [{'materialId': str(d['materialId']), 'demandId': str(d['id']), 'quantityBase': num(d['qtyRequired'])} for d in pl['demands']]}
    mr = ok(WS.call('POST', '/material-requests', body), 'yêu cầu cấp')
    mr = ok(WS.call('POST', f"/material-requests/{mr['id']}/submit", {'expectedVersion': mr['version']}), 'gửi yêu cầu cấp')
    sg = ok(W.call('GET', f"/material-requests/{mr['id']}/issue-suggestions?warehouseId=1"), 'gợi ý FEFO')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'MATERIAL', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    ix = ok(W.call('POST', '/issues', {'kind': 'MATERIAL', 'sourceId': mr['id'], 'warehouseId': '1', 'lines': lines, 'assignment': {'expectedVersion': mr['version'], 'staffIds': ['6']}}), 'phiếu xuất NL')
    ix = ok(T.call('POST', f"/issues/{ix['id']}/post-material", {'expectedVersion': ix['version'], 'expectedAllocationVersion': ix['allocationVersion']}), 'ghi sổ xuất NL')
    v = ok(WS.call('GET', f"/material-requests/{mr['id']}"), 'đọc yêu cầu cấp')['version']
    ok(WS.call('POST', f"/material-requests/{mr['id']}/confirm-receipt", {'expectedVersion': v, 'issueId': ix['id']}), 'xưởng nhận NL')


def lo_tp():
    return ok(W.call('POST', '/product-lots', {'itemId': '1', 'manufacturedOn': iso(TODAY), 'packagingVersionId': '3'}), 'lô TP')


def qc_tp(plan, qty, dat=None, loi=0, dong=0):
    """Xưởng lập yêu cầu nhập TP cho phân công thứ `dong`, gửi QC; QC lập và xác nhận biên bản. Trả (yêu cầu, QC đầy đủ, lô)."""
    pl = LOOKUP(f"select id from ChiTietKeHoachSanXuat where plan_id={plan['id']} order by id")[dong]
    lt = lo_tp()
    q = ok(WS.call('POST', '/product-requests', {'planLineId': pl, 'lines': [{'productLotId': str(lt['id']), 'quantityCompletedBase': str(qty)}]}), 'yêu cầu nhập TP')
    ok(WS.call('POST', f"/product-requests/{q['id']}/submit", {'expectedVersion': q['version']}), 'gửi QC')
    src = next(s for s in ok(Q.call('GET', '/lookups/qc-sources'), 'nguồn QC') if s['code'] == q['code'] and s['kind'] == 'PRODUCT')
    dat = qty if dat is None else dat
    b = {'sourceLineId': str(src['lines'][0]['id']), 'lotId': str(lt['id']), 'quantityInspectedBase': str(qty), 'acceptedBase': str(dat), 'rejectedBase': str(loi), 'batchSequence': 1}
    if loi:
        b['rejectionReason'] = 'Lỗi nắp'
    qq = ok(Q.call('POST', '/qc/products', {'sourceId': str(src['id']), 'lines': [b]}), 'QC')
    ok(Q.call('POST', f"/qc/products/{qq['id']}/confirm", {'expectedVersion': qq['version']}), 'QC xác nhận')
    return q, ok(Q.call('GET', f"/qc/products/{qq['id']}"), 'đọc QC'), lt


def phieu(qc, lot, qty, loc='2', wh='2', staff='6', tao=W):
    """Lập phiếu nhập FINISHED (hệ thống tự xác nhận phân bổ -> DA_XAC_NHAN)."""
    r = ok(tao.call('POST', '/receipts', {'kind': 'FINISHED', 'warehouseId': wh, 'sourceQcType': 'PRODUCT', 'staffIds': [staff],
                                           'lines': [{'qcLineId': str(qc['lines'][0]['id']), 'lotKind': 'PRODUCT', 'lotId': str(lot['id']), 'locationId': str(loc), 'unitId': '1', 'quantity': str(qty)}]}), 'phiếu nhập')
    return ok(W.call('GET', f"/receipts/{r['id']}"), 'đọc phiếu')


def ghi_so(rc, nguoi=T):
    d = ok(nguoi.call('GET', f"/receipts/{rc['id']}"), 'đọc phiếu')
    return ok(nguoi.call('POST', f"/receipts/{rc['id']}/post-product", {'expectedVersion': d['version'], 'expectedAllocationVersion': d['allocationVersion']}), 'ghi sổ')


# ---- Chuẩn bị kho DEMO-KB (T05): chỉ quanlykho01 và giathinh có phạm vi
ids = {r.split('\t')[1]: r.split('\t')[0] for r in LOOKUP("select id,login from TaiKhoan where login in ('quanlykho01','giathinh')")}
db(f"INSERT IGNORE INTO TaiKhoan_Kho (account_id,warehouse_id) SELECT id,4 FROM TaiKhoan WHERE login IN ('quanlykho01','giathinh');")
kb = ok(W.call('POST', '/warehouses/4/locations', {'code': f'KB-{SUFFIX}', 'name': 'Vị trí Kho B test UC16', 'capacity': '1000', 'capacityUnitId': '7'}), 'vị trí DEMO-KB')

out = []
for n in (1, 2, 3):
    r = {'n': n}
    # T01
    p = ke_hoach(90); q, qc, lt = qc_tp(p, 90); r['T01'] = (p['code'], qc['code'], lt['code'], phieu(qc, lt, 90)['code'])
    # T02
    p = ke_hoach(90); q, qc, lt = qc_tp(p, 90); a = phieu(qc, lt, 60); ghi_so(a); b = phieu(qc, lt, 30); r['T02'] = (p['code'], qc['code'], lt['code'], a['code'], b['code'])
    # T03
    p = ke_hoach(90); q, qc, lt = qc_tp(p, 90); a = phieu(qc, lt, 60); ghi_so(a); b = phieu(qc, lt, 30); r['T03'] = (p['code'], qc['code'], lt['code'], a['code'], b['code'])
    # T04: vị trí riêng
    loc = ok(W.call('POST', '/warehouses/2/locations', {'code': f'U16-{n}-CAP-{SUFFIX}', 'name': f'Vị trí UC16 bộ {n}', 'capacity': '1000', 'capacityUnitId': '7'}), 'vị trí T04')
    p = ke_hoach(60); q, qc, lt = qc_tp(p, 60); b = phieu(qc, lt, 60, loc=loc['id']); r['T04'] = (p['code'], qc['code'], lt['code'], loc['code'], b['code'])
    # T05: kho DEMO-KB giao giathinh
    p = ke_hoach(30); q, qc, lt = qc_tp(p, 30); b = phieu(qc, lt, 30, loc=kb['id'], wh='4', staff=ids['giathinh']); r['T05'] = (p['code'], qc['code'], lt['code'], b['code'])
    # T06
    p = ke_hoach(90); q, qc, lt = qc_tp(p, 90); r['T06'] = (p['code'], qc['code'], lt['code'], phieu(qc, lt, 90)['code'])
    # T07: KHSX hai phân công
    p = ke_hoach(100, 80)
    q1, qc1, l1 = qc_tp(p, 100, dong=0); a = phieu(qc1, l1, 100); ghi_so(a)
    q2, qc2, l2 = qc_tp(p, 80, dong=1); b1 = phieu(qc2, l2, 70); ghi_so(b1); b2 = phieu(qc2, l2, 10)
    r['T07'] = (p['code'], qc1['code'], qc2['code'], a['code'], b1['code'], b2['code'])
    # T08
    p = ke_hoach(30); q, qc, lt = qc_tp(p, 30, dat=20, loi=10); a = phieu(qc, lt, 20); ghi_so(a); r['T08'] = (p['code'], qc['code'], lt['code'], a['code'])
    out.append(r)

for r in out:
    print(f"\n=== BỘ {r['n']} ===")
    for k in ('T01', 'T02', 'T03', 'T04', 'T05', 'T06', 'T07', 'T08'):
        print(f'  {k}: ' + ' | '.join(r[k]))
print('Đăng nhập truongthinh (T05: giathinh) / kho123456789 -> Nhập kho thành phẩm.')
