"""Nạp dữ liệu để test UC17 (Nhập kho hàng trả) qua API, 3 bộ độc lập.

Chạy SAU nap_du_lieu_demo.py (cần tồn thành phẩm ở kho 2):
    NAP_DB_EXEC='docker exec -i <container-db>' python database/nap_du_lieu_uc17.py [http://127.0.0.1:8090]

Mỗi bộ có 4 lô hàng trả (mỗi lô: đơn giao 24 chai -> yêu cầu trả 4 chai -> tiếp nhận cách ly kho 3):
  A  (T07 -> T01 -> T08): QC đạt 3 / lỗi 1, phiếu RETURN 3 chai đã xác nhận phân bổ, chưa ghi sổ.
  B  (T02): đã tiếp nhận 4 chai cách ly, biên bản QC còn NHÁP (chưa xác nhận).
  C  (T03, T04, T05): QC đạt 3 / lỗi 1 đã xác nhận, CHƯA lập phiếu nhập lại (thử lập 4 chai, kho sai, lô sai).
  D  (T06): QC đạt 3 / lỗi 1; phiếu RETURN 3 chai tại vị trí riêng U17-n-KK (tự chốt kiểm kê để khóa vị trí rồi ghi sổ).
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
    il = ix['lines'][0]
    dl = db(f"select id from ChiTietGiaoHang where issue_line_id={il['id']} limit 1").strip()
    return o, il, dl, il['lotId'] if 'lotId' in il else lines[0]['lotId']


def hang_tra(qty=4):
    """Giao hàng -> khách yêu cầu trả -> kho tiếp nhận vào kho cách ly (3). Trả (mã tiếp nhận, id lô)."""
    o, il, dl, lot = giao_hang()
    rq = ok(K.call('POST', '/return-requests', {'orderId': str(o['id']), 'reason': 'Hàng lỗi bao bì', 'lines': [{'originalDeliveryLineId': str(dl), 'originalIssueLineId': str(il['id']),
                                                                                                               'productLotId': str(lot), 'quantityBase': str(qty)}]}), 'yêu cầu trả')
    rq = ok(S.call('GET', f"/return-requests/{rq['id']}"), 'đọc yêu cầu trả')
    rc = ok(S.call('POST', '/return-receptions', {'returnRequestId': rq['id'], 'warehouseId': '3', 'expectedVersion': rq['version'],
                                                  'lines': [{'returnLineId': str(rq['lines'][0]['id']), 'locationId': '3', 'productLotId': str(lot), 'quantityBase': str(qty), 'unitId': '1'}]}), 'tiếp nhận hàng trả')
    return rc, lot, o


def qc_tra(rc, dat, loi, xac_nhan=True, qty=4):
    src = next(s for s in ok(Q.call('GET', '/lookups/qc-sources'), 'nguồn QC') if s['kind'] == 'RETURN' and s['code'] == rc['code'])
    b = {'sourceLineId': str(src['lines'][0]['id']), 'lotId': str(src['lines'][0].get('lotId') or src['lines'][0].get('productLotId')), 'quantityInspectedBase': str(qty), 'acceptedBase': str(dat), 'rejectedBase': str(loi), 'batchSequence': 1}
    if loi:
        b['rejectionReason'] = 'Hỏng nắp'
    q = ok(Q.call('POST', '/qc/returns', {'sourceId': str(src['id']), 'lines': [b]}), 'QC hàng trả')
    if xac_nhan:
        ok(Q.call('POST', f"/qc/returns/{q['id']}/confirm", {'expectedVersion': q['version']}), 'QC xác nhận')
    return ok(Q.call('GET', f"/qc/returns/{q['id']}"), 'đọc QC')


def phieu_return(qc, lot, qty, loc='2'):
    r = ok(W.call('POST', '/receipts', {'kind': 'RETURN', 'warehouseId': '2', 'sourceQcType': 'RETURN', 'staffIds': ['6'],
                                         'lines': [{'qcLineId': str(qc['lines'][0]['id']), 'lotKind': 'PRODUCT', 'lotId': str(lot), 'locationId': str(loc), 'unitId': '1', 'quantity': str(qty)}]}), 'phiếu RETURN')
    return ok(W.call('GET', f"/receipts/{r['id']}"), 'đọc phiếu')


for n in (1, 2, 3):
    print(f'\n=== BỘ {n} ===')
    rc, lot, _ = hang_tra(); qc = qc_tra(rc, 3, 1); p = phieu_return(qc, lot, 3)
    print(f"  A (T07/T01/T08): tiếp nhận {rc['code']} | QC {qc['code']} (đạt 3, lỗi 1) | phiếu RETURN {p['code']} 3 chai (DA_XAC_NHAN) | lô {db(f'select code from LoThanhPham where id={lot}').strip()}")
    rc, lot, _ = hang_tra(); qc = qc_tra(rc, 3, 1, xac_nhan=False)
    print(f"  B (T02): tiếp nhận {rc['code']} (4 chai cách ly) | QC {qc['code']} NHÁP")
    rc, lot, _ = hang_tra(); qc = qc_tra(rc, 3, 1)
    lot2 = db(f"select id from LoThanhPham where product_id=1 and id<>{lot} order by id limit 1").strip()
    print(f"  C (T03/T04/T05): tiếp nhận {rc['code']} | QC {qc['code']} (đạt 3, chưa nhập) | lô gốc {db(f'select code from LoThanhPham where id={lot}').strip()} | lô khác SKU cùng mã: {db(f'select code from LoThanhPham where id={lot2}').strip()}")
    loc = ok(W.call('POST', '/warehouses/2/locations', {'code': f'U17-{n}-KK-{SUFFIX}', 'name': f'U17 bộ {n} (khóa kiểm kê)', 'capacity': '1000', 'capacityUnitId': '7'}), 'vị trí')
    rc, lot, _ = hang_tra(); qc = qc_tra(rc, 3, 1); p = phieu_return(qc, lot, 3, loc=loc['id'])
    print(f"  D (T06): tiếp nhận {rc['code']} | QC {qc['code']} | phiếu RETURN {p['code']} 3 chai tại vị trí {loc['code']}")
print('Đăng nhập truongthinh / kho123456789 -> Nhập kho hàng trả. Quản lý kho: quanlykho01.')
