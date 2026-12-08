"""Dữ liệu cho các việc của nhân viên kho (truongthinh, nguyentrong, vuthinh — mỗi phiếu giao cả ba người): nhập/xuất kho nguyên liệu, thành phẩm, giao nguyên liệu từ NCC.
Mỗi chuỗi dừng ở bước chờ nhân viên thao tác, gom nhiều mẫu vào một đơn khi nghiệp vụ cho phép.

    py database/nap_viec_nhan_vien.py                     # mọi luồng
    py database/nap_viec_nhan_vien.py XUAT_TP XUAT_NL     # chỉ một số luồng (vd nạp lại khi phiếu xuất hết hạn giữ tồn)

Luồng:
    NHAP_TP  1 KHSX 2 thùng -> 2 phiếu nhập thành phẩm đã giao nhân viên, chờ ghi sổ.
    MUA      1 đơn mua 40 kg nguyên liệu mẫu: 2 đợt giao 10 kg đã QC -> 2 phiếu nhập NL chờ ghi sổ; còn 20 kg chờ "Giao NL từ NCC".
    XUAT_NL  1 phiếu xuất nguyên liệu đã gửi nhân viên, chờ "Tiếp nhận phiếu" (giữ tồn tối đa 2 giờ).
    XUAT_TP  1 đơn 2 thùng -> 2 phiếu xuất bán 24 chai đã gửi nhân viên, chờ ghi sổ (giữ tồn tối đa 2 giờ).
"""
import os, sys, traceback

CHON = [a.upper() for a in sys.argv[1:] if not a.startswith('http')]
sys.argv = sys.argv[:1] + [a for a in sys.argv[1:] if a.startswith('http')]
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from nap_du_lieu_them_moi import *  # noqa: E402,F403  (kèm các hàm của nap_du_lieu_29uc)

UC = 'Việc nhân viên'
NVS = [NV, acc('nguyentrong'), acc('vuthinh')]   # nhân viên kho cùng nhận mọi việc
NV_TEN = ', '.join(q1(f"SELECT COALESCE(display_name, login) FROM TaiKhoan WHERE id={i}") for i in NVS)
KQ_NV = []


def ra_nv(text):
    KQ_NV.append(text)
    print('  ' + text)


def l_nhap_tp():
    c = san_xuat(UC, 1, thung=2, den='xuong_nhan')
    for n in (1, 2):
        q, lt = yc_nhap_tp(c['p'], UC, UPP)
        qc = qc_tp(q, lt, UC, UPP)
        r = phieu_nhap('FINISHED', 'PRODUCT', qc, lt['id'], UPP, VT_TP, KHO_TP, UC, staff=NVS)
        ra_nv(f'Nhập kho > Thành phẩm, mẫu {n}: phiếu nhập {r["code"]} ({UPP} chai, lô {lt["code"]}, KHSX {c["p"]["code"]}) chờ ghi sổ.')


def l_mua():
    p, po = po_da_duyet(UC, 40)
    for n in (1, 2):
        dl, lot = giao_nl(po, UC, 10)
        qc = qc_nl(dl, lot, UC, 10, 1)
        r = phieu_nhap('MATERIAL', 'MATERIAL', qc, lot['id'], 9, VT_HUONG, KHO_NL, UC, staff=NVS)
        ra_nv(f'Nhập kho > Nguyên liệu, mẫu {n}: phiếu nhập NL {r["code"]} (9 kg Hương bạc hà, lô {lot["code"]}, đợt giao {dl["code"]}) chờ ghi sổ.')
    ra_nv(f'Giao NL từ NCC: đơn mua {po["code"]} (KHSX {p["code"]}) đã duyệt 40 kg, đã giao 20 kg, còn 20 kg -> Thêm mới đợt giao (có thể giao 2 lần).')


def l_xuat_nl():
    o = don(UC, 1)
    p = khsx(o, UC)
    mr = yc_cap(p, UC)
    sg = ok(W.call('GET', f"/material-requests/{mr['id']}/issue-suggestions?warehouseId={KHO_NL}"), 'gợi ý FEFO NL')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'MATERIAL', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    ix = ok(W.call('POST', '/issues', {'kind': 'MATERIAL', 'sourceId': mr['id'], 'warehouseId': KHO_NL, 'lines': lines,
                                       'assignment': {'expectedVersion': mr['version'], 'staffIds': NVS}}), 'phiếu xuất NL')
    ra_nv(f'Xuất kho > Nguyên liệu: phiếu {ix["code"]} ({len(lines)} dòng, yêu cầu {mr["code"]}, KHSX {p["code"]}) chờ "Tiếp nhận phiếu". Giữ tồn tối đa 2 giờ.')


def l_xuat_tp():
    c = san_xuat(UC, 1, thung=2)
    o = c['o']
    for n in (1, 2):
        sg = ok(W.call('GET', f"/orders/{o['id']}/issue-suggestions?warehouseId={KHO_TP}"), 'gợi ý FEFO TP')
        lines, con = [], UPP          # mỗi phiếu xuất 1 thùng (24 chai)
        for x in sg['lines']:
            if con <= 0:
                break
            q = min(con, int(float(x['quantity'])))
            lines.append({'sourceLineId': x['sourceLineId'], 'lotKind': 'PRODUCT', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': str(q)})
            con -= q
        ix = ok(W.call('POST', '/issues', {'kind': 'SALE', 'sourceId': o['id'], 'warehouseId': KHO_TP, 'staffIds': NVS, 'lines': lines}), 'phiếu xuất bán')
        if ix['status'] != 'DA_XAC_NHAN':
            ix = ok(W.call('POST', f"/issues/{ix['id']}/confirm-allocation", {'expectedVersion': ix['version'], 'staffIds': NVS}), 'gửi phiếu xuất')
        ra_nv(f'Xuất kho > Thành phẩm, mẫu {n}: phiếu xuất {ix["code"]} ({UPP} chai, đơn {o["code"]}) chờ ghi sổ. Giữ tồn tối đa 2 giờ.')


# Phiếu xuất giữ tồn có hạn nên chạy sau cùng.
VIEC = {'NHAP_TP': (l_nhap_tp, 2), 'MUA': (l_mua, 1), 'XUAT_NL': (l_xuat_nl, 1), 'XUAT_TP': (l_xuat_tp, 2)}

if __name__ == '__main__':
    chay = [k for k in VIEC if not CHON or k in CHON]
    print(f'Nạp việc nhân viên kho ({NV_TEN}) tại {HOST}. Luồng: {", ".join(chay)}')
    bo_sung_nl(sum(VIEC[k][1] for k in chay))
    loi = {}
    for k in chay:
        print(f'\n== {k} ==')
        try:
            VIEC[k][0]()
        except SystemExit as e:
            loi[k] = str(e); print(f'  [{k}] LỖI: {e}')
        except Exception as e:  # noqa: BLE001
            loi[k] = f'{type(e).__name__}: {e}'; traceback.print_exc()
    print(f'\nLuồng lỗi: {", ".join(loi) or "không"}')
