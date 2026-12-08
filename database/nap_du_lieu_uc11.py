"""Nạp dữ liệu để test UC11 (Đặt đơn hàng), 3 bộ.

    python database/nap_du_lieu_uc11.py [http://127.0.0.1:8090]

T01, T02, T03, T05 (khach01) tự tạo đơn trên giao diện nên không cần dữ liệu.
T04: mỗi bộ có 1 đơn đã gửi (giá 25.000 đ/thùng áp dụng khi giamdoc01 xác nhận) – giamdoc01 bấm Xác nhận đơn.
Mật khẩu mọi tài khoản: kho123456789.
"""
import sys
sys.path.insert(0, __import__('os').path.dirname(__file__))
from nap_chung import *

K, = dang_nhap('khach01')
for n in (1, 2, 3):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': f'Địa chỉ test UC11 bộ {n}', 'recipient': 'Người nhận UC11', 'recipientPhone': '0900000011',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': '2'}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    print(f"Bộ {n} (T04): đơn {o['code']} 2 thùng, trạng thái {o['status']}")
print('Đăng nhập giamdoc01 -> Đơn hàng -> Xác nhận đơn. T01/T02/T03/T05: đăng nhập khach01 -> Đơn hàng -> Thêm mới.')
