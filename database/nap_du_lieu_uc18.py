"""Nạp dữ liệu để test UC18 (Xử lý hàng lỗi / hàng trả) qua API, 3 bộ độc lập.

Chạy SAU nap_du_lieu_demo.py (cần tồn thành phẩm ở kho 2):
    NAP_DB_EXEC='docker exec -i <container-db>' python database/nap_du_lieu_uc18.py [http://127.0.0.1:8090]

Mỗi bộ có 2 nguồn hàng trả đã tiếp nhận, QC không đạt toàn bộ và đã nhập kho hàng lỗi (FAILED, kho 3):
  Nguồn 1: 12 chai FAILED. Phương án P1 REWORK 4 chai (Chờ duyệt, quản lý kho đã gửi) dùng cho T03 -> T05 -> T02 -> T06;
           P2 Tiêu hủy 4 chai (Chờ duyệt) dùng cho T04. Còn 4 chai quota để T01 tự lập phương án mới.
  Nguồn 2: 12 chai FAILED. P4 Tiêu hủy 4 chai và P5 Tiêu hủy 4 chai đã duyệt, chờ thực hiện (T07, T08).
Mật khẩu mọi tài khoản: kho123456789.
"""
import sys
sys.path.insert(0, __import__('os').path.dirname(__file__))
from nap_chung import *
import time

K, G, W, S, Q = dang_nhap('khach01', 'giamdoc01', 'quanlykho01', 'truongthinh', 'qc01')


def giao_hang():
    """Đơn 24 chai đã xuất kho và giao. Trả (đơn, phiếu xuất, id dòng giao hàng, lô)."""
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC17', 'recipient': 'Người nhận UC17', 'recipientPhone': '0900000017',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': '1'}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    sg = ok(W.call('GET', f"/orders/{o['id']}/issue-suggestions?warehouseId=2"), 'gợi ý FEFO')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'PRODUCT', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    ix = ok(W.call('POST', '/issues', {'kind': 'SALE', 'sourceId': o['id'], 'warehouseId': '2', 'staffIds': ['6'], 'lines': lines}), 'phiếu xuất')
    ix = ok(W.call('POST', f"/issues/{ix['id']}/confirm-allocation", {'expectedVersion': ix['version'], 'staffIds': ['6']}), 'duyệt phân bổ')
    ix = ok(S.call('POST', f"/issues/{ix['id']}/post-sale", {'expectedVersion': ix['version'], 'expectedAllocationVersion': ix['allocationVersion']}), 'ghi sổ xuất')
    gh = next(g for g in ok(S.call('GET', '/deliveries'), 'giao hàng') if g['issueId'] == ix['id'])
    time.sleep(2)
    now = dt.datetime.now(dt.timezone.utc).strftime('%Y-%m-%dT%H:%M:%S.000Z')
    ok(S.call('POST', f"/deliveries/{gh['id']}/confirm", {'expectedVersion': gh['version'], 'lines': [{'issueLineId': l['issueLineId'], 'quantityDeliveredBase': l['quantityDispatchedBase']} for l in gh['lines']], 'deliveredAt': now}), 'giao hàng')
    il = max(ix['lines'], key=lambda x: float(x['quantity']))
    dl = db(f"select id from ChiTietGiaoHang where issue_line_id={il['id']} limit 1").strip()
    return o, il, dl, il['lotId'] if 'lotId' in il else lines[0]['lotId']


def hang_tra(qty=4):
    """Giao hàng -> khách yêu cầu trả -> kho tiếp nhận vào kho cách ly (3). Trả (mã tiếp nhận, id lô)."""
    o, il, dl, lot = giao_hang()
    qty = min(qty, int(float(il['quantity'])))
    rq = ok(K.call('POST', '/return-requests', {'orderId': str(o['id']), 'reason': 'Hàng lỗi bao bì', 'lines': [{'originalDeliveryLineId': str(dl), 'originalIssueLineId': str(il['id']),
                                                                                                               'productLotId': str(lot), 'quantityBase': str(qty)}]}), 'yêu cầu trả')
    rq = ok(S.call('GET', f"/return-requests/{rq['id']}"), 'đọc yêu cầu trả')
    rc = ok(S.call('POST', '/return-receptions', {'returnRequestId': rq['id'], 'warehouseId': '3', 'expectedVersion': rq['version'],
                                                  'lines': [{'returnLineId': str(rq['lines'][0]['id']), 'locationId': '3', 'productLotId': str(lot), 'quantityBase': str(qty), 'unitId': '1'}]}), 'tiếp nhận hàng trả')
    return rc, lot, qty


def qc_tra(rc, dat, loi, xac_nhan=True, qty=4):
    src = next(s for s in ok(Q.call('GET', '/lookups/qc-sources'), 'nguồn QC') if s['kind'] == 'RETURN' and s['code'] == rc['code'])
    b = {'sourceLineId': str(src['lines'][0]['id']), 'lotId': str(src['lines'][0].get('lotId') or src['lines'][0].get('productLotId')), 'quantityInspectedBase': str(qty), 'acceptedBase': str(dat), 'rejectedBase': str(loi), 'batchSequence': 1}
    if loi:
        b['rejectionReason'] = 'Hỏng nắp'
    q = ok(Q.call('POST', '/qc/returns', {'sourceId': str(src['id']), 'lines': [b]}), 'QC hàng trả')
    if xac_nhan:
        ok(Q.call('POST', f"/qc/returns/{q['id']}/confirm", {'expectedVersion': q['version']}), 'QC xác nhận')
    return ok(Q.call('GET', f"/qc/returns/{q['id']}"), 'đọc QC')



def nhap_hang_loi(rc, lot, qc, qty):
    """Nhập kho hàng lỗi (kho 3) từ phần QC không đạt -> tồn FAILED."""
    ql = qc['lines'][0]['id']
    r = ok(W.call('POST', '/receipts', {'kind': 'REJECTED', 'warehouseId': '3', 'sourceQcType': 'RETURN', 'staffIds': ['6'],
                                         'lines': [{'qcLineId': str(ql), 'lotKind': 'PRODUCT', 'lotId': str(lot), 'locationId': '3', 'unitId': '1', 'quantity': str(qty)}]}), 'phiếu hàng lỗi')
    d = ok(W.call('GET', f"/receipts/{r['id']}"), 'đọc phiếu')
    ok(S.call('POST', f"/receipts/{d['id']}/post-rejected", {'expectedVersion': d['version'], 'expectedAllocationVersion': d['allocationVersion']}), 'ghi sổ hàng lỗi')
    return d['code']


def nguon():
    rc, lot, qty = hang_tra(12)
    if qty < 8:
        raise SystemExit('Dòng giao hàng quá nhỏ để dựng dữ liệu UC18 (cần >= 8 chai).')
    qc = qc_tra(rc, 0, qty, qty=qty)
    return rc, lot, qty, qc, nhap_hang_loi(rc, lot, qc, qty)


def phuong_an(qc, method, qty, gui=True, duyet=False):
    d = ok(W.call('POST', '/dispositions', {'sourceQcType': 'RETURN', 'sourceQcLineId': str(qc['lines'][0]['id']), 'method': method, 'quantityBase': str(qty), 'reason': 'Xử lý hàng trả lỗi (test UC18)'}), 'phương án')
    if gui:
        d = ok(W.call('POST', f"/dispositions/{d['id']}/submit", {'expectedVersion': ok(W.call('GET', f"/dispositions/{d['id']}"), 'đọc')['version']}), 'gửi duyệt')
    if duyet:
        d = ok(G.call('POST', f"/dispositions/{d['id']}/decision", {'expectedVersion': ok(G.call('GET', f"/dispositions/{d['id']}"), 'đọc')['version'], 'decision': 'APPROVE'}), 'duyệt')
    return ok(W.call('GET', f"/dispositions/{d['id']}"), 'đọc phương án')


for n in (1, 2, 3):
    print(f'\n=== BỘ {n} ===')
    rc, lot, qty, qc, pn = nguon()
    p1 = phuong_an(qc, 'REWORK', 4); p2 = phuong_an(qc, 'DISPOSAL', 4)
    lotc = db(f'select code from LoThanhPham where id={lot}').strip()
    print(f"  Nguồn 1 (T01–T06): tiếp nhận {rc['code']} | QC {qc['code']} (dòng {qc['lines'][0]['id']}, không đạt {qty}) | phiếu hàng lỗi {pn} | lô {lotc}")
    print(f"     P1 {p1['code']} REWORK 4 {p1['status']} (T03, T05, T02, T06) | P2 {p2['code']} Tiêu hủy 4 {p2['status']} (T04) | T01: tự lập phương án mới tối đa 4 chai")
    rc, lot, qty, qc, pn = nguon()
    p4 = phuong_an(qc, 'DISPOSAL', 4, duyet=True); p5 = phuong_an(qc, 'DISPOSAL', 4, duyet=True)
    print(f"  Nguồn 2 (T07–T08): tiếp nhận {rc['code']} | QC {qc['code']} | phiếu hàng lỗi {pn} | P4 {p4['code']} {p4['status']} (T07), P5 {p5['code']} {p5['status']} (T08) | lô {db(f'select code from LoThanhPham where id={lot}').strip()}")
print('Đăng nhập quanlykho01 -> Xử lý hàng lỗi/hàng trả; giamdoc01 duyệt.')
