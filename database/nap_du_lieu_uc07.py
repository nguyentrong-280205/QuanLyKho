"""Nạp dữ liệu test UC07 – Lập biên bản kiểm kê (3 bộ độc lập).

Chạy sau nap_du_lieu_demo.py:   python database/nap_du_lieu_uc07.py [http://127.0.0.1:8090]

Mỗi bộ n (n = 1..3) tạo tại Kho nguyên liệu mẫu ba vị trí mới và KHÔNG mở sẵn phiên kiểm kê nào
(người test tự lập biên bản trên giao diện):
  - U07-n-A : có hàng. Lô 1 = 100 / 60 / 250 kg, lô 2 = 24 / 12 / 10 kg (số sổ sách để đối chiếu T05, T06)
  - U07-n-B : vị trí trống (T02 vị trí chưa khóa; T04 vị trí trống phải xác nhận)
  - U07-n-C : vị trí trống dự phòng (T07 ngày dự kiến chốt, hoặc lập thêm biên bản)
"""
from nap_chung import *

G, W = dang_nhap('giamdoc01', 'quanlykho01')
counters = thanh_vien_dem(W)
SL = {1: (100, 24), 2: (60, 12), 3: (250, 10)}
dong, info = [], []
locs = {}
for n in (1, 2, 3):
    for k in 'ABC':
        locs[(n, k)] = ok(W.call('POST', '/warehouses/1/locations', {'code': f'U07-{n}-{k}-{SUFFIX}', 'name': f'U07 bộ {n} vị trí {k}', 'capacity': '1000', 'capacityUnitId': '7'}), 'vị trí')
for n in (1, 2, 3):
    m = tao_nguyen_lieu(W, f'NVL-U07-{n}-{SUFFIX}', f'Muối tinh U07 bộ {n}')
    he_so_nguyen_lieu(f'NVL-U07-{n}-{SUFFIX}')
    l1, l2 = tao_lo_nl(W, m['id'], 365), tao_lo_nl(W, m['id'], 200)
    q1, q2 = SL[n]
    dong.append((n, [DONG_NL(locs[(n, 'A')]['id'], l1['id'], q1), DONG_NL(locs[(n, 'A')]['id'], l2['id'], q2)]))
    info.append((n, m['code'], l1['code'], q1, l2['code'], q2))
for n, d in dong:
    print(f'Bộ {n} nhập tồn:', kiem_ke(W, G, counters, 1, locs[(n, 'A')]['id'], dong_moi=d, ghi_chu='Nhập tồn UC07')['status'])
for n, code, c1, q1, c2, q2 in info:
    print(f'Bộ {n}: vị trí U07-{n}-A-{SUFFIX} (có hàng: {c1} = {q1} kg, {c2} = {q2} kg), U07-{n}-B-{SUFFIX} (trống), U07-{n}-C-{SUFFIX} (trống); nguyên liệu {code}')
print('Đăng nhập quanlykho01 -> Kiểm kê -> Thêm mới; hội đồng: kiemke01, kiemke02.')
