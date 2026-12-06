"""Nạp dữ liệu test UC22 – Lập yêu cầu xuất nguyên liệu (3 bộ độc lập).

Chạy sau nap_du_lieu_demo.py:   python database/nap_du_lieu_uc22.py [http://127.0.0.1:8090]

Mỗi bộ n (n = 1..3) tạo nguyên liệu "Đường U22-n" (tồn 500 kg), "Hương U22-n" (tồn 10 kg) ở vị trí "U22 bộ n" của Kho nguyên liệu mẫu,
"Đường thiếu U22-n" và "Hương thiếu U22-n" (không có tồn) và các KHSX (đều đã duyệt, Xưởng mẫu, xuong01 thấy) sau:
  - KHSX-OK1 (T01, T02)  : đường 40 kg + hương 0,250 kg (đủ tồn)           - KHSX-OK2 (T07 xóa nháp) và KHSX-OK3 (T08 phân công): cùng định mức
  - KHSX-OK4 (T06)        : đường 40 kg + hương 0,250 kg (để thử dữ liệu lệch snapshot)
  - KHSX-THIEU (T03)      : thiếu đường 20 kg. PO: bộ 1 = 20 kg CHO_DUYET; bộ 2 = 19 kg DA_DUYET; bộ 3 = 20 kg DA_DUYET
  - KHSX-SAI (T04)        : thiếu đường 20 kg + hương 2 kg. PO đường 20 kg DA_DUYET ở cả 3 bộ (PO lớn hơn nhu cầu 20 kg bị chặn PURCHASE_QUOTA_EXCEEDED); PO hương: bộ 1 = không có; bộ 2 = 1 kg DA_DUYET (còn thiếu 1); bộ 3 = 2 kg CHO_DUYET
  - KHSX-B (T05)          : KHSX DA_DUYET của Xưởng B (xuong01 không thấy); KHSX-CHO (T05): KHSX CHO_DUYET của Xưởng mẫu
"""
from nap_chung import *

K, G, P, PU, W = dang_nhap('khach01', 'giamdoc01', 'kehoach01', 'muahang01', 'quanlykho01')
counters = thanh_vien_dem(W)
WS_B = xuong_b()
db("UPDATE Kho SET capacity=GREATEST(capacity,50000) WHERE code='DEMO-NL';")   # tránh hết sức chứa khi chạy nhiều bộ dữ liệu
out = []
for n in (1, 2, 3):
    loc = ok(W.call('POST', '/warehouses/1/locations', {'code': f'U22-{n}-{SUFFIX}', 'name': f'U22 bộ {n}', 'capacity': '2000', 'capacityUnitId': '7'}), 'vị trí')
    duong = tao_nguyen_lieu(W, f'NVL-U22-{n}-D-{SUFFIX}', f'Đường U22 bộ {n}')
    huong = tao_nguyen_lieu(W, f'NVL-U22-{n}-H-{SUFFIX}', f'Hương U22 bộ {n}')
    d_thieu = tao_nguyen_lieu(W, f'NVL-U22-{n}-DT-{SUFFIX}', f'Đường thiếu U22 bộ {n}')
    d_sai = tao_nguyen_lieu(W, f'NVL-U22-{n}-DS-{SUFFIX}', f'Đường thiếu (T04) U22 bộ {n}')
    h_thieu = tao_nguyen_lieu(W, f'NVL-U22-{n}-HT-{SUFFIX}', f'Hương thiếu U22 bộ {n}')
    he_so_nguyen_lieu(f'NVL-U22-{n}-%-{SUFFIX}')
    for m in (d_thieu, d_sai, h_thieu):
        bao_gia(m['id'])
    ld, lh = tao_lo_nl(W, duong['id'], 300), tao_lo_nl(W, huong['id'], 300)
    kiem_ke(W, G, counters, 1, loc['id'], dong_moi=[DONG_NL(loc['id'], ld['id'], 500), DONG_NL(loc['id'], lh['id'], 10)], ghi_chu='Nhập tồn UC22')
    plans = {k: tao_ke_hoach(K, G, P, 24, [(duong['id'], 40), (huong['id'], '0.25')]) for k in ('OK1', 'OK2', 'OK3', 'OK4')}
    thieu = tao_ke_hoach(K, G, P, 24, [(d_thieu['id'], 20)])
    sai = tao_ke_hoach(K, G, P, 24, [(d_sai['id'], 20), (h_thieu['id'], 2)])
    po1 = {1: (20, False), 2: (19, True), 3: (20, True)}[n]
    p_thieu = tao_po(PU, G, P, thieu, [(d_thieu['id'], po1[0])], duyet=po1[1])
    p_sai = tao_po(PU, G, P, sai, [(d_sai['id'], 20)])
    p_sai2 = None if n == 1 else tao_po(PU, G, P, sai, [(h_thieu['id'], 1 if n == 2 else 2)], duyet=(n == 2))
    kb = tao_ke_hoach(K, G, P, 24, [(duong['id'], 10)], workshop=WS_B)
    kc = tao_ke_hoach(K, G, P, 24, [(duong['id'], 10)], duyet=False)
    out.append(f'Bộ {n}: ' + ', '.join(f'{k} {v["code"]}' for k, v in plans.items()) + f', THIEU {thieu["code"]} (PO {p_thieu["code"]} {p_thieu["status"]}), SAI {sai["code"]} (PO {p_sai["code"]}'
               + (f', PO hương {p_sai2["code"]} {p_sai2["status"]}' if p_sai2 else '') + f'), B {kb["code"]}, CHO {kc["code"]}')
print('\n'.join(out))
print('Đăng nhập xuong01 -> Yêu cầu xuất nguyên liệu -> Thêm mới (chọn KHSX).')
