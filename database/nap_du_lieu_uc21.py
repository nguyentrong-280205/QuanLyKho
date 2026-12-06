"""Nạp dữ liệu test UC21 – Nhập kho nguyên liệu (3 bộ độc lập).

Chạy sau nap_du_lieu_demo.py:   python database/nap_du_lieu_uc21.py [http://127.0.0.1:8090]

Với mỗi kịch bản (T01, T02+T03, T04, T06, T08) và mỗi bộ n = 1..3, tạo: nguyên liệu NVL-U21-<kb><n>-xxxx -> đơn khách + KHSX
-> PO đã duyệt -> lô nguyên liệu -> NCC giao -> "Biên bản QC nguyên liệu" ĐÃ XÁC NHẬN, sẵn để lập phiếu nhập kho:
  T01: giao 55, đạt 55 | T02/T03: giao 100, đạt 100 | T04: giao 100, đạt 80, loại 20 | T06: giao 50, đạt 50 | T08: giao 50, đạt 50
Mỗi bộ n có thêm ba vị trí ở Kho nguyên liệu mẫu: "U21 bộ n VT lớn" (sức chứa 1000 kg), "U21 bộ n VT nhỏ" (40 kg, T06 lượt A),
"U21 bộ n VT khóa" (người test tự lập phiên kiểm kê UC07 để khóa, T06 lượt B). Ghi chú: một lần chạy thất bại trước đó có thể để lại vài biên bản QC dư.
"""
import datetime as dt
from nap_chung import *

K, G, P, PU, Q, W, S = dang_nhap('khach01', 'giamdoc01', 'kehoach01', 'muahang01', 'qc01', 'quanlykho01', 'truongthinh')
SCEN = {'T01': (55, 55, 0), 'T02': (100, 100, 0), 'T04': (100, 80, 20), 'T06': (50, 50, 0), 'T08': (50, 50, 0)}
out = []
for n in (1, 2, 3):
    for nm, ma, cap in (('VT lớn', 'LON', '1000'), ('VT nhỏ', 'NHO', '40'), ('VT khóa', 'KHOA', '1000')):
        ok(W.call('POST', '/warehouses/1/locations', {'code': f'U21-{n}-{ma}-{SUFFIX}', 'name': f'U21 bộ {n} {nm}', 'capacity': cap, 'capacityUnitId': '7'}), 'vị trí')
for kb, (giao, dat, loai) in SCEN.items():
  for n in (1, 2, 3):
    mat = tao_nguyen_lieu(W, f'NVL-U21-{kb}{n}-{SUFFIX}', f'Bột mì U21 {kb} bộ {n}')
    he_so_nguyen_lieu(f'NVL-U21-{kb}{n}-{SUFFIX}')
    db(f"INSERT INTO BaoGiaNguyenLieu (supplier_id,material_id,unit_id,revision,unit_price,effective_at) VALUES (1,{mat['id']},7,1,20000,DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 1 DAY));")
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC21', 'recipient': 'Người nhận', 'recipientPhone': '0900000021',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': '1'}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    s, e = iso(TODAY + dt.timedelta(days=1)), iso(TODAY + dt.timedelta(days=3))
    line = {'orderLineId': o['lines'][0]['id'], 'workshopId': '1', 'productId': '1', 'quantityBase': '24', 'bomVersionId': '1', 'startDate': s, 'endDate': e,
            'materials': [{'materialId': str(mat['id']), 'unitId': '7', 'quantityBase': str(giao)}]}
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': s, 'endDate': e, 'lines': [line]}), 'KHSX')
    ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), 'duyệt KHSX')
    ap = next(x for x in ok(PU.call('GET', '/lookups/approved-plans'), 'KHSX duyệt') if str(x['id']) == str(p['id']))
    dem = next(d['id'] for d in ap['demands'] if str(d['materialId']) == str(mat['id']))
    po = ok(PU.call('POST', '/purchases', {'planId': p['id'], 'supplierId': '1', 'currency': 'VND', 'notes': 'UC21',
                                           'lines': [{'materialId': str(mat['id']), 'demandId': str(dem), 'quantity': str(giao), 'unitId': '7', 'unitPrice': '20000'}]}), 'PO')
    po = ok(PU.call('POST', f"/purchases/{po['id']}/submit", {'expectedVersion': po['version']}), 'gửi PO')
    po = ok(G.call('POST', f"/purchases/{po['id']}/decision", {'expectedVersion': po['version'], 'decision': 'APPROVE'}), 'duyệt PO')
    po = ok(PU.call('GET', f"/purchases/{po['id']}"), 'đọc PO')
    lot = tao_lo_nl(W, mat['id'], 200, 5)
    dl = ok(S.call('POST', '/material-deliveries', {'purchaseId': po['id'], 'warehouseId': '1', 'lines': [{'purchaseLineId': po['lines'][0]['id'], 'lotId': lot['id'], 'quantityReceivedBase': str(giao)}]}), 'giao hàng')
    ln = {'sourceLineId': dl['lines'][0]['id'], 'lotId': lot['id'], 'batchSequence': 1, 'quantityInspectedBase': str(giao), 'acceptedBase': str(dat), 'rejectedBase': str(loai)}
    if loai:
        ln['rejectionReason'] = 'Bột ẩm, vón cục'
    qc = ok(Q.call('POST', '/qc/materials', {'sourceId': dl['id'], 'lines': [ln]}), 'biên bản QC')
    qc = ok(Q.call('POST', f"/qc/materials/{qc['id']}/confirm", {'expectedVersion': qc['version']}), 'xác nhận QC')
    out.append(f'{kb} bộ {n}: NVL {mat["code"]}, lô {lot["code"]}, giao {giao} kg, QC {qc["code"]} (đạt {dat}, loại {loai})')
print('\n'.join(out))
print('Đăng nhập quanlykho01 -> Phiếu nhập nguyên liệu -> Thêm mới (nguồn: biên bản QC).')
