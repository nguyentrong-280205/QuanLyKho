"""Nạp dữ liệu test UC20 (Quản lý lô thành phẩm) và UC25 (Danh mục thành phẩm) – 3 bộ độc lập.

Chạy sau nap_du_lieu_demo.py:   python database/nap_du_lieu_uc20.py [http://127.0.0.1:8090]

Mỗi bộ n (n = 1..3) tạo:
  - SKU TP-UC20-n-xxxx: bộ 1 = lon 330 ml, HSD mặc định 180 ngày; bộ 2 = chai PET 500 ml, 365 ngày; bộ 3 = chai thủy tinh 330 ml, 730 ngày
    quy cách: 1 / lốc 6 / thùng 24 / pallet 60 thùng (hiệu lực từ 30 ngày trước)
  - Hai vị trí mới ở Kho thành phẩm mẫu: "U20 bộ n VT-A", "U20 bộ n VT-B"
  - Lô A (đã có lịch sử): VT-A 50 + VT-B 30 chai/lon (nhập qua kiểm kê; NSX 10 ngày trước) -> dùng cho T06, T07, T08 (UC20), T07 (UC25)
  - Một đơn hàng đã xác nhận 2 thùng của SKU (giá 100.000 VND/thùng) -> UC25 T06 (snapshot giá), T07 (SKU có chứng từ)
Chưa tạo sẵn lô nào khác: T01, T02, T03 do người test tự tạo trên giao diện.
"""
import datetime as dt
from nap_chung import *

K, G, W = dang_nhap('khach01', 'giamdoc01', 'quanlykho01')
counters = thanh_vien_dem(W)
CFG = {1: ('CAN', '330', 180, '2', 'Nước ngọt lon 330 ml'), 2: ('PET', '500', 365, '1', 'Nước suối chai 500 ml'), 3: ('GLASS', '330', 730, '1', 'Nước ép chai thủy tinh 330 ml')}
pk = lambda code, upp, cpp=None: {'unitCode': code, 'unitsPerPack': upp, 'revision': 1, 'effectiveFrom': iso(TODAY - dt.timedelta(days=30)), **({'cartonsPerPallet': cpp} if cpp else {})}
sets = []
for n in (1, 2, 3):
    ct, vol, days, base, name = CFG[n]
    body = {'code': f'TP-UC20-{n}-{SUFFIX}', 'name': f'{name} (UC20 bộ {n})', 'baseUnitId': base, 'containerType': ct, 'volumeMl': vol, 'shelfLifeDays': days,
            'packaging': [pk('CAN' if ct == 'CAN' else 'BOTTLE', '1'), pk('PACK', '6'), pk('CARTON', '24'), pk('PALLET', '1440', 60)],
            'salesPrices': [{'unitId': '5', 'unitPrice': '100000'}], 'description': f'SKU test UC20/UC25 bộ {n}'}
    p = ok(W.call('POST', '/products', body), 'SKU')
    full = ok(W.call('GET', f"/products/{p['id']}"), 'đọc SKU')
    pv = next(x['id'] for x in full['packaging'] if x['unitCode'] == 'CARTON')
    locs = [ok(W.call('POST', '/warehouses/2/locations', {'code': f'U20-{n}-{k}-{SUFFIX}', 'name': f'U20 bộ {n} VT-{k}', 'capacity': '2000', 'capacityUnitId': '7'}), 'vị trí') for k in 'AB']
    lot = ok(W.call('POST', '/product-lots', {'itemId': str(p['id']), 'manufacturedOn': iso(TODAY - dt.timedelta(days=10)), 'packagingVersionId': str(pv)}), 'lô A')
    sets.append((n, p, pv, locs, lot))
db("INSERT INTO HeSoChiemCho (product_id,material_id,capacity_unit_id,revision,factor_per_base,effective_at) "
   "SELECT p.id,NULL,(SELECT capacity_unit_id FROM Kho WHERE code='DEMO-TP'),1,0.5,DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 1 DAY) FROM ThanhPham p "
   f"WHERE p.code LIKE 'TP-UC20-%-{SUFFIX}' AND NOT EXISTS (SELECT 1 FROM HeSoChiemCho h WHERE h.product_id=p.id);")
for n, p, pv, locs, lot in sets:
    for loc, q in zip(locs, (50, 30)):
        print(f'Bộ {n} nhập tồn {loc["name"]}:', kiem_ke(W, G, counters, 2, loc['id'], dong_moi=[DONG_TP(loc['id'], lot['id'], q)], ghi_chu='Nhập tồn UC20')['status'])
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC25', 'recipient': 'Người nhận UC25', 'recipientPhone': '0900000025',
                                      'lines': [{'productId': str(p['id']), 'unitId': '5', 'packagingVersionId': str(pv), 'quantity': '2'}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    print(f'Bộ {n}: SKU {p["code"]} ({CFG[n][0]}, HSD {CFG[n][2]} ngày), lô {lot["code"]} (VT-A 50 + VT-B 30), đơn xác nhận {o["code"]}')
