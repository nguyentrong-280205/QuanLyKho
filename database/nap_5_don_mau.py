"""Bộ dữ liệu mẫu gọn: 5 đơn hàng ở 5 trạng thái + 1 KHSX chờ giám đốc duyệt, đi qua API đúng quy trình (bản demo cổng 8090).

    py database/nap_5_don_mau.py

Chạy trên DB chưa có đơn hàng (mã sẽ là DH01..DH05). Kết quả:
    DH01 Nháp                (khach01 sửa/đặt hàng)
    DH02 Chờ xác nhận        (giamdoc01 xác nhận/từ chối)
    DH03 Đã xác nhận         + KHSX01 CHỜ DUYỆT (giamdoc01 duyệt/từ chối)
    DH04 Đang giao           (đã sản xuất, nhập kho, xuất kho; truongthinh xác nhận giao thành công)
    DH05 Đã giao             (khach01 lập yêu cầu trả hàng)
Trước khi dựng đơn, nhập tồn đầu kỳ 4 thành phẩm TP001–TP004 vào Kho thành phẩm qua một phiên kiểm kê.
"""
import os, sys

os.environ['NAP_NL_MAU'] = '0'   # không tạo nguyên liệu mẫu cho luồng mua hàng
sys.argv = sys.argv[:1] + [a for a in sys.argv[1:] if a.startswith('http')]
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from nap_du_lieu_29uc import *  # noqa: E402,F403

if q1("SELECT COUNT(*) FROM DonHang") != '0':
    raise SystemExit('DB đã có đơn hàng: script này dùng cho DB trống chứng từ (mã DH01..DH05).')

# ---- tồn đầu kỳ thành phẩm (lô mới tại vị trí lớn nhất của Kho thành phẩm) ----
TON_TP = (('TP001', 166), ('TP002', 120), ('TP003', 48), ('TP004', 90))
dong = []
for code, qty in TON_TP:
    pid = q1(f"SELECT id FROM ThanhPham WHERE code='{code}'")
    pkg = q1(f"SELECT q.id FROM QuyCachDongGoi q JOIN DonViTinh u ON u.id=q.unit_id WHERE q.product_id={pid} AND u.code='CARTON' ORDER BY q.revision DESC LIMIT 1")
    lot = ok(W.call('POST', '/product-lots', {'itemId': pid, 'manufacturedOn': iso(TODAY), 'packagingVersionId': pkg}), 'lô ' + code)
    dong.append(DONG_TP(VT_TP, lot['id'], qty))
    print(f'Lô {lot["code"]}: {qty} ({code})')
st = kiem_ke(W, G, [KK1, KK2], KHO_TP, VT_TP, dong_moi=dong, ghi_chu='Nhập tồn đầu kỳ thành phẩm TP001–TP004')
print('Phiên kiểm kê', st['code'], st['status'])

# ---- 5 đơn hàng ----
bo_sung_nl(3)   # 1 KHSX chờ duyệt + 2 chuỗi sản xuất
o1 = don('5 đơn mẫu', 1, gui=False, xac_nhan=False)
o2 = don('5 đơn mẫu', 2, xac_nhan=False)
o3 = don('5 đơn mẫu', 3)
p3 = khsx(o3, '5 đơn mẫu', duyet=False)
c4 = san_xuat('5 đơn mẫu', 4)
ix4, gh4 = xuat_ban(c4['o'], '5 đơn mẫu', giao=False)
c5 = san_xuat('5 đơn mẫu', 5)
ix5, gh5 = xuat_ban(c5['o'], '5 đơn mẫu')

trang_thai = {r.split('\t')[0]: r.split('\t')[1] for r in db("SELECT code,status FROM DonHang").split('\n')}
print()
print(f'{o1["code"]} {trang_thai[o1["code"]]}: nháp của khach01 -> Sửa / Đặt hàng.')
print(f'{o2["code"]} {trang_thai[o2["code"]]}: chờ giamdoc01 xác nhận / từ chối.')
print(f'{o3["code"]} {trang_thai[o3["code"]]}: KHSX {p3["code"]} ({p3["status"]}) chờ giamdoc01 duyệt / từ chối.')
print(f'{c4["o"]["code"]} {trang_thai[c4["o"]["code"]]}: KHSX {c4["p"]["code"]}, phiếu xuất {ix4["code"]}, đợt giao {gh4["code"]} chờ truongthinh xác nhận giao thành công.')
print(f'{c5["o"]["code"]} {trang_thai[c5["o"]["code"]]}: KHSX {c5["p"]["code"]}, phiếu xuất {ix5["code"]}, đợt giao {gh5["code"]} -> khach01 lập yêu cầu trả hàng.')
