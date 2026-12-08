"""Nạp dữ liệu để test UC14 (Kiểm tra hàng trả về), 3 bộ. Chạy SAU nap_du_lieu_demo.py.

    NAP_DB_EXEC='docker exec -i <container-db>' python database/nap_du_lieu_uc14.py [http://127.0.0.1:8090]

Mỗi bộ (đơn giao 6 chai):
  X (T02, T01): đơn đã giao; khách thử trả 7 (vượt) rồi trả 4.
  Y (T03):      yêu cầu trả 4 chai đã tạo; nhân viên tiếp nhận vào cách ly.
  Z (T05, T04): đã tiếp nhận 4 chai vào cách ly; QC thử tổng sai rồi lập biên bản đúng (đạt 3, lỗi 1).
Mật khẩu mọi tài khoản: kho123456789.
"""
import sys
sys.path.insert(0, __import__('os').path.dirname(__file__))
from nap_chung import *
import time

K, G, W, S, Q = dang_nhap('khach01', 'giamdoc01', 'quanlykho01', 'truongthinh', 'qc01')


def giao_hang():
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC14', 'recipient': 'Người nhận UC14', 'recipientPhone': '0900000014',
                                      'lines': [{'productId': '1', 'unitId': '4', 'packagingVersionId': '2', 'quantity': '1'}]}), 'đơn')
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


def yeu_cau(qty=4):
    o, il, dl, lot = giao_hang()
    qty = min(qty, int(float(il['quantity'])))
    rq = ok(K.call('POST', '/return-requests', {'orderId': str(o['id']), 'reason': 'Hàng lỗi bao bì', 'lines': [{'originalDeliveryLineId': str(dl), 'originalIssueLineId': str(il['id']),
                                                                                                               'productLotId': str(lot), 'quantityBase': str(qty)}]}), 'yêu cầu trả')
    return o, ok(S.call('GET', f"/return-requests/{rq['id']}"), 'đọc yêu cầu trả'), lot, qty


def tiep_nhan(rq, lot, qty):
    return ok(S.call('POST', '/return-receptions', {'returnRequestId': rq['id'], 'warehouseId': '3', 'expectedVersion': rq['version'],
                                                    'lines': [{'returnLineId': str(rq['lines'][0]['id']), 'locationId': '3', 'productLotId': str(lot), 'quantityBase': str(qty), 'unitId': '1'}]}), 'tiếp nhận hàng trả')


for n in (1, 2, 3):
    print(f'\n=== BỘ {n} ===')
    o, il, dl, lot = giao_hang()
    print(f"  X (T02/T01): đơn {o['code']} đã giao {float(il['quantity']):g} chai (dòng lớn nhất), lô {db(f'select code from LoThanhPham where id={lot}').strip()}")
    o, rq, lot, qty = yeu_cau(4)
    print(f"  Y (T03): đơn {o['code']} | yêu cầu trả {rq['code']} ({qty} chai)")
    o, rq, lot, qty = yeu_cau(4); rc = tiep_nhan(rq, lot, qty)
    print(f"  Z (T05/T04): đơn {o['code']} | yêu cầu {rq['code']} | tiếp nhận {rc['code']} ({qty} chai cách ly, chưa QC)")
print('Đăng nhập khach01 (yêu cầu trả), truongthinh (tiếp nhận), qc01 (QC hàng trả).')
