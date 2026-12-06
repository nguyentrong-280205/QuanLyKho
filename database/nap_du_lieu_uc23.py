"""Nạp dữ liệu test UC23 – Xuất kho nguyên liệu (3 bộ độc lập).

Chạy sau nap_du_lieu_demo.py:   python database/nap_du_lieu_uc23.py [http://127.0.0.1:8090]

Mỗi kịch bản × mỗi bộ n = 1..3 có: nguyên liệu riêng "Muối U23 Txx bộ n", tồn tại vị trí "U23 bộ n" (Kho nguyên liệu mẫu),
KHSX đã duyệt và MỘT YÊU CẦU CẤP NGUYÊN LIỆU ĐÃ GỬI của xưởng (trạng thái DA_GUI), sẵn để quản lý kho lập phiếu xuất:
  T01: lô X 100 kg, yêu cầu 40 kg        T02: lô A (HSD +30 ngày) 10 kg, lô B (HSD +60 ngày) 35 kg, yêu cầu 25 kg
  T03: lô hết hạn 20 kg, lô cách ly 20 kg, lô đạt (HSD +30) 50 kg, yêu cầu 25 kg
  T04: lô đạt chỉ 30 kg, yêu cầu 50 kg (lượt A 40 kg > tồn khả dụng; lượt B 51 kg > nguồn)
  T05, T07: lô 100 kg, yêu cầu 10 kg     T06 (lượt A: giữ chỗ hết hạn) và T06B (lượt B: vị trí khóa kiểm kê): lô 100 kg, yêu cầu 10 kg
  T08: lô 100 kg, yêu cầu 50 kg (phiếu 20 kg rồi 30 kg)
Dữ liệu bị tiêu thụ khi test: chạy lại script để có bộ mới.
"""
import datetime as dt
from nap_chung import *

K, G, P, W, X, PU = dang_nhap('khach01', 'giamdoc01', 'kehoach01', 'quanlykho01', 'xuong01', 'muahang01')
counters = thanh_vien_dem(W)
db("UPDATE Kho SET capacity=GREATEST(capacity,50000) WHERE code='DEMO-NL';")
HIEN = lambda d: TODAY + dt.timedelta(days=d)
SC = {'T01': 40, 'T02': 25, 'T03': 25, 'T04': 50, 'T05': 10, 'T06': 10, 'T06B': 10, 'T07': 10, 'T08': 50}
out = []
for n in (1, 2, 3):
    loc = ok(W.call('POST', '/warehouses/1/locations', {'code': f'U23-{n}-{SUFFIX}', 'name': f'U23 bộ {n}', 'capacity': '5000', 'capacityUnitId': '7'}), 'vị trí')
    mats, dong = {}, []
    for kb in SC:
        m = tao_nguyen_lieu(W, f'NVL-U23-{kb}{n}-{SUFFIX}', f'Muối U23 {kb} bộ {n}')
        mats[kb] = m
    he_so_nguyen_lieu(f'NVL-U23-%-{SUFFIX}')
    L = lambda kb, days, back=0: tao_lo_nl(W, mats[kb]['id'], days, back)
    for kb in ('T01', 'T05', 'T06', 'T06B', 'T07', 'T08'):
        dong.append(DONG_NL(loc['id'], L(kb, 300)['id'], 100))
    a, b = L('T02', 30), L('T02', 60)
    dong += [DONG_NL(loc['id'], a['id'], 10), DONG_NL(loc['id'], b['id'], 35)]
    het = L('T03', -1, 30)
    cl = L('T03', 200)
    ok3 = L('T03', 30)
    dong += [DONG_NL(loc['id'], het['id'], 20), DONG_NL(loc['id'], cl['id'], 20, 'QUARANTINE'), DONG_NL(loc['id'], ok3['id'], 50)]
    dong.append(DONG_NL(loc['id'], L('T04', 300)['id'], 30))
    kiem_ke(W, G, counters, 1, loc['id'], dong_moi=dong, ghi_chu='Nhập tồn UC23')
    for kb, kg in SC.items():
        plan = tao_ke_hoach(K, G, P, 24, [(mats[kb]['id'], kg)])
        if kb == 'T04':   # tồn chỉ 30 kg < 50 kg: cần PO đã duyệt cho phần thiếu 20 kg thì xưởng mới lập được yêu cầu cấp
            bao_gia(mats[kb]['id'])
            tao_po(PU, G, P, plan, [(mats[kb]['id'], 20)])
        pl = next(x for x in ok(X.call('GET', '/lookups/plan-lines'), 'dòng KHSX') if str(x['planId']) == str(plan['id']))
        mr = ok(X.call('POST', '/material-requests', {'planLineId': str(pl['id']), 'lines': [{'materialId': str(d['materialId']), 'demandId': str(d['id']), 'quantityBase': num(d['qtyRequired'])} for d in pl['demands']]}), 'yêu cầu cấp')
        mr = ok(X.call('POST', f"/material-requests/{mr['id']}/submit", {'expectedVersion': mr['version']}), 'gửi yêu cầu')
        out.append(f'{kb} bộ {n}: yêu cầu {mr["code"]} ({kg} kg) – NVL {mats[kb]["name"]}')
print('\n'.join(out))
