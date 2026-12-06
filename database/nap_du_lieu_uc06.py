"""Nạp dữ liệu test UC06 – Tra cứu dữ liệu kho (3 bộ độc lập).

Chạy sau nap_du_lieu_demo.py:   python database/nap_du_lieu_uc06.py [http://127.0.0.1:8090]

Mỗi bộ n (n = 1..3) gồm, tại Kho nguyên liệu mẫu:
  - NVL-U06-nA-xxxx "Đường cát Bn" và NVL-U06-nB-xxxx "Đường phèn Bn" (hai tên gần giống nhau, để test tìm kiếm)
  - lô A1: Đạt 20 kg, không giữ (T03)            - lô A2: Cách ly 30 kg (T04)
  - lô B1: nhập +40 rồi điều chỉnh -15 = còn 25 (T05, sổ biến động)
  - lô R : Đạt 50 kg, đang giữ 10 kg bằng phiếu xuất đã xác nhận (T03: thực có 50, giữ 10, khả dụng 40)
  - lô F : 15 kg ở vị trí U06-n-KK đang bị khóa vì phiên kiểm kê đang mở (T04)
Dùng chung: NVL-U06-PAGE-xxxx với 24 lô x 1 kg, giúp kho có hơn 20 dòng (T07 phân trang).
Lưu ý: giữ tồn của lô R hết hạn sau 120 phút; chạy lại script để có bộ mới.
"""
import datetime as dt
from nap_chung import *

K, G, P, W, X = dang_nhap('khach01', 'giamdoc01', 'kehoach01', 'quanlykho01', 'xuong01')
counters = thanh_vien_dem(W)
staff = next(str(p['id']) for p in ok(W.call('GET', '/material-assignment-options'), 'nhân viên')['staff'])


def phieu_xuat_giu_ton(mat_id, kg):
    o = ok(K.call('POST', '/orders', {'dueDate': iso(TODAY + dt.timedelta(days=14)), 'deliveryAddress': 'Địa chỉ test UC06', 'recipient': 'Người nhận', 'recipientPhone': '0900000006',
                                      'lines': [{'productId': '1', 'unitId': '5', 'packagingVersionId': '3', 'quantity': '1'}]}), 'đơn')
    o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), 'gửi đơn')
    o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), 'xác nhận đơn')
    s, e = iso(TODAY + dt.timedelta(days=1)), iso(TODAY + dt.timedelta(days=3))
    line = {'orderLineId': o['lines'][0]['id'], 'workshopId': '1', 'productId': '1', 'quantityBase': '24', 'bomVersionId': '1', 'startDate': s, 'endDate': e,
            'materials': [{'materialId': str(mat_id), 'unitId': '7', 'quantityBase': str(kg)}]}
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': s, 'endDate': e, 'lines': [line]}), 'KHSX')
    ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), 'duyệt KHSX')
    pl = next(x for x in ok(X.call('GET', '/lookups/plan-lines'), 'dòng KHSX') if str(x['planId']) == str(p['id']))
    mr = ok(X.call('POST', '/material-requests', {'planLineId': str(pl['id']), 'lines': [{'materialId': str(d['materialId']), 'demandId': str(d['id']), 'quantityBase': num(d['qtyRequired'])} for d in pl['demands']]}), 'yêu cầu cấp')
    mr = ok(X.call('POST', f"/material-requests/{mr['id']}/submit", {'expectedVersion': mr['version']}), 'gửi yêu cầu')
    sg = ok(W.call('GET', f"/material-requests/{mr['id']}/issue-suggestions?warehouseId=1"), 'gợi ý FEFO')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'MATERIAL', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    return ok(W.call('POST', '/issues', {'kind': 'MATERIAL', 'sourceId': mr['id'], 'warehouseId': '1', 'lines': lines, 'assignment': {'expectedVersion': mr['version'], 'staffIds': [staff]}}), 'phiếu xuất NL')


# 1. Danh mục + lô
page_mat = tao_nguyen_lieu(W, f'NVL-U06-PAGE-{SUFFIX}', 'Nguyên liệu phân trang U06')
page_lots = [tao_lo_nl(W, page_mat['id'], 300) for _ in range(24)]
sets = []
for n in (1, 2, 3):
    a = tao_nguyen_lieu(W, f'NVL-U06-{n}A-{SUFFIX}', f'Đường cát B{n}')
    b = tao_nguyen_lieu(W, f'NVL-U06-{n}B-{SUFFIX}', f'Đường phèn B{n}')
    sets.append({'n': n, 'a': a, 'b': b, 'A1': tao_lo_nl(W, a['id'], 200), 'A2': tao_lo_nl(W, a['id'], 365), 'R': tao_lo_nl(W, a['id'], 30),
                 'B1': tao_lo_nl(W, b['id'], 365), 'F': tao_lo_nl(W, b['id'], 365)})
he_so_nguyen_lieu(f'%-U06-%-{SUFFIX}')

# 2. Tồn đầu (vị trí 1) rồi điều chỉnh -15 cho B1 (sổ biến động có +40 và -15)
dong = [DONG_NL(1, l['id'], 1) for l in page_lots]
for s in sets:
    dong += [DONG_NL(1, s['A1']['id'], 20), DONG_NL(1, s['A2']['id'], 30, 'QUARANTINE'), DONG_NL(1, s['B1']['id'], 40), DONG_NL(1, s['R']['id'], 50)]
print('Kiểm kê nhập tồn:', kiem_ke(W, G, counters, 1, 1, dong_moi=dong, ghi_chu='Nhập tồn UC06')['status'])
print('Kiểm kê điều chỉnh -15:', kiem_ke(W, G, counters, 1, 1, sua={('MATERIAL', str(s['B1']['id']), 'DAT'): 25 for s in sets}, ghi_chu='Xuất/điều chỉnh -15 UC06')['status'])

# 3. Vị trí bị khóa kiểm kê (lô F)
for s in sets:
    loc = ok(W.call('POST', '/warehouses/1/locations', {'code': f'U06-{s["n"]}-KK-{SUFFIX}', 'name': f'U06 bộ {s["n"]} (khóa kiểm kê)', 'capacity': '1000', 'capacityUnitId': '7'}), 'vị trí')
    s['loc'] = loc
    kiem_ke(W, G, counters, 1, loc['id'], dong_moi=[DONG_NL(loc['id'], s['F']['id'], 15)], ghi_chu='Nhập tồn lô F')
    st = ok(W.call('POST', '/stocktakes', {'warehouseId': '1', 'locationIds': [str(loc['id'])], 'counterAccountIds': counters, 'mode': 'FROZEN_SCOPE'}), 'phiên kiểm kê mở')
    ok(W.call('POST', f"/stocktakes/{st['id']}/cutoff", {'expectedVersion': st['version']}), 'chốt phạm vi')
    s['kk'] = st

# 4. Giữ tồn lô R
for s in sets:
    s['issue'] = phieu_xuat_giu_ton(s['a']['id'], 10)

for s in sets:
    print(f"\n=== BỘ {s['n']} ===")
    print(f"  Mặt hàng: {s['a']['code']} \"{s['a']['name']}\" | {s['b']['code']} \"{s['b']['name']}\"")
    print(f"  A1 (20/giữ 0): {s['A1']['code']} | A2 cách ly 30: {s['A2']['code']} | R (50/giữ 10): {s['R']['code']}")
    print(f"  B1 sổ biến động +40, -15 (còn 25): {s['B1']['code']} | F khóa kiểm kê 15 kg: {s['F']['code']} tại vị trí {s['loc']['code']} (phiên {s['kk']['code']})")
print(f"\nPhân trang: NVL-U06-PAGE-{SUFFIX}, 24 lô (kho nguyên liệu mẫu có > 20 dòng tồn).")
