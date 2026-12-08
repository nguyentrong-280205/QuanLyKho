"""Nạp dữ liệu để test UC19 (Quản lý dữ liệu kho) qua API, 3 bộ độc lập.

Chạy SAU nap_du_lieu_demo.py:
    NAP_DB_EXEC='docker exec -i <container-db>' python database/nap_du_lieu_uc19.py [http://127.0.0.1:8090]

Mỗi bộ tạo 3 vị trí trong kho nguyên liệu (DEMO-NL):
  OCC  (T04): sức chứa 2000 kg, đang chiếm 800 kg (một lô nguyên liệu nhập bằng kiểm kê) -> thử hạ sức chứa còn 799.
  LOCK (T05, T06): vị trí trống, ACTIVE -> khóa rồi mở khóa.
  OLD  (T07): vị trí đã chuyển tồn và ngưng sử dụng (khóa + có phiếu chuyển vị trí) -> không mở lại được.
T01, T02 (tạo kho / tạo vị trí) tự nhập trên giao diện nên không cần dữ liệu. Mật khẩu mọi tài khoản: kho123456789.
"""
import sys
sys.path.insert(0, __import__('os').path.dirname(__file__))
from nap_chung import *

W, G = dang_nhap('quanlykho01', 'giamdoc01')
counters = thanh_vien_dem(W)


def vi_tri(code, name, cap='2000'):
    return ok(W.call('POST', '/warehouses/1/locations', {'code': code, 'name': name, 'capacity': cap, 'capacityUnitId': '7'}), 'vị trí ' + code)


for n in (1, 2, 3):
    mat = tao_nguyen_lieu(W, f'NVL-U19-{n}-{SUFFIX}', f'Nguyên liệu UC19 bộ {n}')
    he_so_nguyen_lieu(f'%-U19-{n}-{SUFFIX}')
    lot = tao_lo_nl(W, mat['id'], 365)
    occ = vi_tri(f'U19-{n}-OCC-{SUFFIX}', f'U19 bộ {n} đang chiếm 800 kg')
    kiem_ke(W, G, counters, 1, occ['id'], dong_moi=[DONG_NL(occ['id'], lot['id'], 800)], ghi_chu='Nhập tồn 800 kg UC19')
    lock = vi_tri(f'U19-{n}-LOCK-{SUFFIX}', f'U19 bộ {n} để khóa/mở khóa', '1000')
    old = vi_tri(f'U19-{n}-OLD-{SUFFIX}', f'U19 bộ {n} đã ngưng sử dụng', '500')
    ok(W.call('POST', f"/warehouses/1/locations/{old['id']}/lock", {'expectedVersion': old['version'], 'reason': 'Chuyển tồn sang vị trí mới'}), 'khóa vị trí cũ')
    db(f"INSERT INTO PhieuChuyenViTri (code,warehouse_id,source_location_id,created_by_id,status,created_at) "
       f"SELECT 'CV-U19-{n}-{SUFFIX}',1,{old['id']},id,'HOAN_THANH',UTC_TIMESTAMP(3) FROM TaiKhoan WHERE login='quanlykho01';")
    print(f"Bộ {n}: OCC {occ['code']} (800 kg, lô {lot['code']}, NVL {mat['code']}) | LOCK {lock['code']} | OLD {old['code']} (ngưng sử dụng)")
print('Đăng nhập quanlykho01 -> Vị trí lưu kho.')
