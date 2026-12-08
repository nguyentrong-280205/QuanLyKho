"""Nạp dữ liệu để test UC13 (Điều phối nhập kho thành phẩm), 3 bộ. Chạy SAU nap_du_lieu_demo.py.

    NAP_DB_EXEC='docker exec -i <container-db>' python database/nap_du_lieu_uc13.py [http://127.0.0.1:8090]

Mỗi bộ: QC thành phẩm đạt 100 chưa lập phiếu (T03 -> T04 -> T01 -> T05 dùng chung), QC còn Nháp (T02),
hai vị trí kho 2 (A, B sức chứa 1000) và một vị trí nhỏ (sức chứa 1) cho T04.
Mật khẩu mọi tài khoản: kho123456789. Người điều phối: quanlykho01.
"""
import sys
sys.path.insert(0, __import__('os').path.dirname(__file__))
from nap_chung import *
import importlib.util
src = open(__import__('os').path.join(__import__('os').path.dirname(__file__), 'nap_du_lieu_uc16.py'), encoding='utf-8').read().split('# ---- Chuẩn bị kho DEMO-KB')[0]
exec(compile(src, 'uc16_helpers', 'exec'))   # dùng lại ke_hoach / qc_tp từ UC16


def qc_nhap(plan, qty):
    """Như qc_tp nhưng QC để Nháp (không xác nhận)."""
    pl = LOOKUP(f"select id from ChiTietKeHoachSanXuat where plan_id={plan['id']} order by id")[0]
    lt = lo_tp()
    q = ok(WS.call('POST', '/product-requests', {'planLineId': pl, 'lines': [{'productLotId': str(lt['id']), 'quantityCompletedBase': str(qty)}]}), 'yêu cầu nhập TP')
    ok(WS.call('POST', f"/product-requests/{q['id']}/submit", {'expectedVersion': q['version']}), 'gửi QC')
    s = next(x for x in ok(Q.call('GET', '/lookups/qc-sources'), 'nguồn QC') if x['code'] == q['code'] and x['kind'] == 'PRODUCT')
    b = {'sourceLineId': str(s['lines'][0]['id']), 'lotId': str(lt['id']), 'quantityInspectedBase': str(qty), 'acceptedBase': str(qty), 'rejectedBase': '0', 'batchSequence': 1}
    return ok(Q.call('POST', '/qc/products', {'sourceId': str(s['id']), 'lines': [b]}), 'QC nháp'), lt


for n in (1, 2, 3):
    print(f'\n=== BỘ {n} ===')
    p = ke_hoach(100); q, qc, lt = qc_tp(p, 100)
    a = ok(W.call('POST', '/warehouses/2/locations', {'code': f'U13-{n}-A-{SUFFIX}', 'name': f'UC13 bộ {n} vị trí A', 'capacity': '1000', 'capacityUnitId': '7'}), 'vị trí A')
    b = ok(W.call('POST', '/warehouses/2/locations', {'code': f'U13-{n}-B-{SUFFIX}', 'name': f'UC13 bộ {n} vị trí B', 'capacity': '1000', 'capacityUnitId': '7'}), 'vị trí B')
    s = ok(W.call('POST', '/warehouses/2/locations', {'code': f'U13-{n}-NHO-{SUFFIX}', 'name': f'UC13 bộ {n} vị trí nhỏ', 'capacity': '1', 'capacityUnitId': '7'}), 'vị trí nhỏ')
    print(f"  QC {qc['code']} (đạt 100, lô {lt['code']}, KHSX {p['code']}) | vị trí A {a['code']} | B {b['code']} | nhỏ {s['code']}")
    p2 = ke_hoach(30); qn, lt2 = qc_nhap(p2, 30)
    print(f"  T02: QC {qn['code']} (Nháp, KHSX {p2['code']})")
print('Đăng nhập quanlykho01 -> Nhập kho thành phẩm -> Thêm.')
