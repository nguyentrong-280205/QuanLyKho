"""Nạp dữ liệu để test UC12 (Xuất kho thành phẩm giao hàng), 3 bộ. Chạy SAU nap_du_lieu_demo.py.

    NAP_DB_EXEC='docker exec -i <container-db>' python database/nap_du_lieu_uc12.py [http://127.0.0.1:8090]

Mỗi bộ (đơn 1 gói 6 chai, người ghi sổ truongthinh):
  A (T01, T03): phiếu xuất đã xác nhận phân bổ, chưa ghi sổ.
  B (T02):      phiếu xuất Nháp.
  C (T04, T05): phiếu đã ghi sổ, đợt giao hàng chờ xác nhận (giao 4/6 rồi thử giao thêm 3).
Mật khẩu mọi tài khoản: kho123456789.
"""
import sys
sys.path.insert(0, __import__('os').path.dirname(__file__))
from nap_chung import *

K, G, W, S = dang_nhap('khach01', 'giamdoc01', 'quanlykho01', 'truongthinh')


def phieu(post=False, confirm=True):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC12', 'recipient': 'Người nhận UC12', 'recipientPhone': '0900000012',
                                      'lines': [{'productId': '1', 'unitId': '4', 'packagingVersionId': '2', 'quantity': '1'}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    sg = ok(W.call('GET', f"/orders/{o['id']}/issue-suggestions?warehouseId=2"), 'gợi ý FEFO')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'PRODUCT', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    ix = ok(W.call('POST', '/issues', {'kind': 'SALE', 'sourceId': o['id'], 'warehouseId': '2', 'staffIds': ['6'], 'lines': lines}), 'phiếu xuất')
    if confirm:
        ix = ok(W.call('POST', f"/issues/{ix['id']}/confirm-allocation", {'expectedVersion': ix['version'], 'staffIds': ['6']}), 'duyệt phân bổ')
    if post:
        ix = ok(S.call('POST', f"/issues/{ix['id']}/post-sale", {'expectedVersion': ix['version'], 'expectedAllocationVersion': ix['allocationVersion']}), 'ghi sổ xuất')
    return o, ix


for n in (1, 2, 3):
    print(f'\n=== BỘ {n} ===')
    o, ix = phieu(); print(f"  A (T01/T03): đơn {o['code']} | phiếu {ix['code']} {ix['status']} ({sum(float(l['quantity']) for l in ix['lines']):g} chai)")
    o, ix = phieu(confirm=False); print(f"  B (T02): đơn {o['code']} | phiếu {ix['code']} {ix['status']}")
    o, ix = phieu(post=True); print(f"  C (T04/T05): đơn {o['code']} | phiếu {ix['code']} {ix['status']} (đợt giao chờ xác nhận)")
print('Đăng nhập truongthinh -> Xuất kho thành phẩm / Giao hàng.')
