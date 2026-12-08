"""Nạp dữ liệu nguồn để test nút "Thêm mới" của từng luồng (mỗi luồng 2 mẫu) trên bản demo Docker, đi qua API.

    py database/nap_du_lieu_them_moi.py                    # nạp cho mọi luồng
    py database/nap_du_lieu_them_moi.py QC_TP QC_NL        # chỉ nạp một số luồng (xem LUONG bên dưới)

Khác nap_du_lieu_29uc.py: mỗi chuỗi chỉ dừng NGAY TRƯỚC bước "Thêm mới" cần test, và gom 2 mẫu vào cùng một
đơn hàng khi nghiệp vụ cho phép (vd một KHSX 2 thùng -> 2 yêu cầu nhập TP chờ QC), để không sinh quá nhiều đơn.
Thành phẩm dùng: TP002 (1 thùng = 24 chai). Mua hàng dùng nguyên liệu mẫu "Hương bạc hà (dữ liệu mẫu)".
Kết quả in ra màn hình và ghi thêm vào docs/huong_dan_test/du_lieu_mau_them_moi.md.
"""
import os, sys, traceback, datetime as dt

CHON_LUONG = [a.upper() for a in sys.argv[1:] if not a.startswith('http')]
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from nap_du_lieu_29uc import *  # noqa: E402,F403  (chỉ dùng hàm/danh mục; phần chạy UC của file đó không chạy khi import)

KET_QUA = []


def ra(luong, tk, text):
    KET_QUA.append((luong, tk, text))
    print(f'  [{luong}] {text}')


# ---------------------------------------------------------------- sản xuất
def l_yc_xuat_nl():
    for n in (1, 2):
        o = don('YC xuất NL', n); p = khsx(o, 'YC xuất NL')
        ra('Yêu cầu xuất nguyên liệu', 'xuong01', f'mẫu {n}: KHSX {p["code"]} (đơn {o["code"]}) đã duyệt, đủ NL, chưa có yêu cầu -> Thêm mới, chọn dòng KHSX này.')


def l_phieu_xuat_nl():
    for n in (1, 2):
        c = san_xuat('Phiếu xuất NL', n, den='yc_cap')
        ra('Phiếu xuất nguyên liệu', 'quanlykho01', f'mẫu {n}: yêu cầu cấp NL {c["mr"]["code"]} (KHSX {c["p"]["code"]}) đã gửi kho -> Thêm mới phiếu xuất.')


def l_yc_nhap_tp():
    for n in (1, 2):
        c = san_xuat('YC nhập TP', n, den='xuong_nhan')
        ra('Yêu cầu nhập thành phẩm', 'xuong01', f'mẫu {n}: KHSX {c["p"]["code"]} ({UPP} chai) xưởng đã nhận đủ NL -> Thêm mới, chọn dòng KHSX này.')


def l_qc_tp():
    c = san_xuat('QC TP', 1, thung=2, den='xuong_nhan')
    for n in (1, 2):
        q, lt = yc_nhap_tp(c['p'], 'QC TP', UPP)
        ra('QC thành phẩm', 'qc01', f'mẫu {n}: yêu cầu nhập TP {q["code"]} ({UPP} chai, lô {lt["code"]}, KHSX {c["p"]["code"]}) chờ QC -> Thêm mới.')


def l_nhap_tp():
    c = san_xuat('Nhập TP', 1, thung=2, den='xuong_nhan')
    for n in (1, 2):
        q, lt = yc_nhap_tp(c['p'], 'Nhập TP', UPP)
        qc = qc_tp(q, lt, 'Nhập TP', UPP)
        ra('Phiếu nhập kho thành phẩm', 'quanlykho01', f'mẫu {n}: biên bản QC {qc["code"]} đạt {UPP} chai (lô {lt["code"]}) chưa lập phiếu nhập -> Thêm mới.')


def l_xuat_tp():
    for n in (1, 2):
        c = san_xuat('Xuất TP', n)
        ra('Phiếu xuất kho thành phẩm', 'quanlykho01', f'mẫu {n}: đơn {c["o"]["code"]} ({UPP} chai) đã nhập kho thành phẩm, chờ xuất -> Thêm mới phiếu xuất.')


# ---------------------------------------------------------------- trả hàng
def don_da_giao(luong, thung=2):
    c = san_xuat(luong, 1, thung=thung)
    _, gh = xuat_ban(c['o'], luong)
    return c['o'], gh


def l_yc_tra():
    o, _ = don_da_giao('YC trả hàng')
    ra('Yêu cầu trả hàng', 'khach01', f'mẫu 1: đơn {o["code"]} ĐÃ GIAO {2 * UPP} chai, chưa có yêu cầu trả -> Thêm mới.')
    ra('Yêu cầu trả hàng', 'khach01', 'mẫu 2: đơn DH03 (đã giao, có sẵn trong hệ thống) -> Thêm mới.')


def l_tiep_nhan_tra():
    o, gh = don_da_giao('Tiếp nhận trả')
    for n in (1, 2):
        rq, _, _, qty = tra_hang(o, gh, 'Tiếp nhận trả', 4, tiep_nhan=False)
        ra('Tiếp nhận hàng trả', 'truongthinh', f'mẫu {n}: yêu cầu trả {rq["code"]} ({qty} chai, đơn {o["code"]}) chờ tiếp nhận -> Thêm mới tiếp nhận.')


def l_qc_tra():
    o, gh = don_da_giao('QC hàng trả')
    for n in (1, 2):
        rq, rc, lot, qty = tra_hang(o, gh, 'QC hàng trả', 4)
        ra('QC hàng trả', 'qc01', f'mẫu {n}: tiếp nhận {rc["code"]} ({qty} chai, yêu cầu {rq["code"]}) đang cách ly chờ QC -> Thêm mới.')


def l_nhap_tra_va_loi():
    """2 QC hàng trả (mỗi biên bản 3 đạt/3 lỗi): phần đạt chờ phiếu nhập hàng trả, phần lỗi chờ phiếu nhập hàng lỗi;
    biên bản 1 nhập trước 2 chai lỗi vào kho hàng lỗi để có hàng lỗi cho Phương án xử lý."""
    o, gh = don_da_giao('Nhập trả/lỗi')
    qcs = []
    for n in (1, 2):
        rq, rc, lot, qty = tra_hang(o, gh, 'Nhập trả/lỗi', 6)
        qcs.append((qc_tra(rc, lot, 'Nhập trả/lỗi', qty, qty // 2), lot, qty))
    qc1, lot1, qty1 = qcs[0]
    loi1 = qty1 - qty1 // 2
    ghi_so_nhap(phieu_nhap('REJECTED', 'RETURN', qc1, lot1, loi1 - 1, VT_LOI, KHO_LOI, 'Nhập trả/lỗi'), 'Nhập trả/lỗi')
    for n, (qc, lot, qty) in enumerate(qcs, 1):
        ra('Phiếu nhập hàng trả', 'quanlykho01', f'mẫu {n}: QC hàng trả {qc["code"]} có {qty // 2} chai ĐẠT chưa lập phiếu nhập -> Thêm mới.')
    ra('Phiếu nhập hàng lỗi', 'quanlykho01', f'mẫu 1: QC hàng trả {qc1["code"]} còn 1 chai LỖI chưa nhập kho hàng lỗi -> Thêm mới.')
    ra('Phiếu nhập hàng lỗi', 'quanlykho01', f'mẫu 2: QC hàng trả {qcs[1][0]["code"]} có {qcs[1][2] - qcs[1][2] // 2} chai LỖI chưa nhập -> Thêm mới.')
    ra('Phương án xử lý hàng lỗi', 'quanlykho01', f'mẫu 1 và 2: {loi1 - 1} chai lỗi {SP_CODE} trong Kho hàng lỗi (từ QC {qc1["code"]}) -> Thêm mới, '
                                                  'mỗi phương án lấy 1 chai (tiêu hủy / tái xử lý).')


# ---------------------------------------------------------------- mua hàng nguyên liệu
def po_da_duyet(luong, kg):
    o = don(luong, 1)
    p = khsx(o, luong, vat_tu=[(NL_MAU, kg)])
    ap = next(x for x in ok(PU.call('GET', '/lookups/approved-plans'), 'KHSX đã duyệt') if str(x['id']) == str(p['id']))
    dem = next(d['id'] for d in ap['demands'] if str(d['materialId']) == NL_MAU)
    po = ok(PU.call('POST', '/purchases', {'planId': p['id'], 'supplierId': NCC, 'currency': 'VND', 'notes': f'Dữ liệu mẫu {luong}',
                                           'lines': [{'materialId': NL_MAU, 'demandId': str(dem), 'quantity': str(kg), 'unitId': DV_KG, 'unitPrice': '150000'}]}), f'{luong} PO')
    po = ok(PU.call('POST', f"/purchases/{po['id']}/submit", {'expectedVersion': po['version']}), f'{luong} gửi PO')
    ok(G.call('POST', f"/purchases/{po['id']}/decision", {'expectedVersion': po['version'], 'decision': 'APPROVE'}), f'{luong} duyệt PO')
    return p, ok(PU.call('GET', f"/purchases/{po['id']}"), 'đọc PO')


def giao_nl(po, luong, kg):
    lot = tao_lo_nl(W, NL_MAU, 300)
    dl = ok(S.call('POST', '/material-deliveries', {'purchaseId': po['id'], 'warehouseId': KHO_NL,
                                                    'lines': [{'purchaseLineId': po['lines'][0]['id'], 'lotId': lot['id'], 'quantityReceivedBase': str(kg)}]}), f'{luong} giao NL')
    return dl, lot


def qc_nl(dl, lot, luong, kg, loi):
    ln = {'sourceLineId': dl['lines'][0]['id'], 'lotId': lot['id'], 'batchSequence': 1, 'quantityInspectedBase': str(kg),
          'acceptedBase': str(kg - loi), 'rejectedBase': str(loi)}
    if loi:
        ln['rejectionReason'] = 'Bao bì rách'
    qc = ok(Q.call('POST', '/qc/materials', {'sourceId': dl['id'], 'lines': [ln]}), f'{luong} QC NL')
    ok(Q.call('POST', f"/qc/materials/{qc['id']}/confirm", {'expectedVersion': qc['version']}), f'{luong} xác nhận QC NL')
    return ok(Q.call('GET', f"/qc/materials/{qc['id']}"), 'đọc QC NL')


def l_giao_nl():
    for n in (1, 2):
        p, po = po_da_duyet('Giao NL', 20)
        ra('Giao nguyên liệu (nhận hàng NCC)', 'truongthinh', f'mẫu {n}: đơn mua {po["code"]} (20 kg Hương bạc hà, KHSX {p["code"]}) ĐÃ DUYỆT, chưa giao -> Thêm mới đợt giao.')


def l_qc_nl():
    p, po = po_da_duyet('QC NL', 20)
    for n in (1, 2):
        dl, lot = giao_nl(po, 'QC NL', 10)
        ra('QC nguyên liệu', 'qc01', f'mẫu {n}: đợt giao {dl["code"]} (10 kg Hương bạc hà, lô {lot["code"]}, đơn mua {po["code"]}) chờ QC -> Thêm mới.')


def l_nhap_nl():
    p, po = po_da_duyet('Nhập NL', 20)
    for n in (1, 2):
        dl, lot = giao_nl(po, 'Nhập NL', 10)
        qc = qc_nl(dl, lot, 'Nhập NL', 10, 1)
        ra('Phiếu nhập kho nguyên liệu', 'quanlykho01', f'mẫu {n}: biên bản QC NL {qc["code"]} đạt 9 kg (lô {lot["code"]}) chưa lập phiếu nhập -> Thêm mới.')


# Thứ tự: xuất bán chạy sau cùng của nhóm có tồn để FEFO không lấy mất tồn của đơn chờ xuất.
LUONG = {'YC_XUAT_NL': (l_yc_xuat_nl, 2), 'PHIEU_XUAT_NL': (l_phieu_xuat_nl, 2), 'YC_NHAP_TP': (l_yc_nhap_tp, 2), 'QC_TP': (l_qc_tp, 2),
         'NHAP_TP': (l_nhap_tp, 2), 'GIAO_NL': (l_giao_nl, 2), 'QC_NL': (l_qc_nl, 1), 'NHAP_NL': (l_nhap_nl, 1),
         'YC_TRA': (l_yc_tra, 2), 'TIEP_NHAN_TRA': (l_tiep_nhan_tra, 2), 'QC_TRA': (l_qc_tra, 2), 'NHAP_TRA_LOI': (l_nhap_tra_va_loi, 2),
         'XUAT_TP': (l_xuat_tp, 2)}

if __name__ == '__main__':
    chay = [k for k in LUONG if not CHON_LUONG or k in CHON_LUONG]
    print(f'Nạp dữ liệu "Thêm mới" tại {HOST} – SKU {SP_CODE}. Luồng: {", ".join(chay)}')
    bo_sung_nl(sum(LUONG[k][1] for k in chay))
    loi = {}
    for k in chay:
        print(f'\n== {k} ==')
        try:
            LUONG[k][0]()
        except SystemExit as e:
            loi[k] = str(e); print(f'  [{k}] LỖI: {e}')
        except Exception as e:  # noqa: BLE001
            loi[k] = f'{type(e).__name__}: {e}'; traceback.print_exc()
    duong_dan = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'docs', 'huong_dan_test', 'du_lieu_mau_them_moi.md')
    moi = not os.path.exists(duong_dan)
    with open(duong_dan, 'a', encoding='utf-8') as f:
        if moi:
            f.write('# Dữ liệu sẵn để test nút "Thêm mới"\n\nSinh bởi `py database/nap_du_lieu_them_moi.py` (bản demo http://127.0.0.1:8090). '
                    'Mật khẩu mọi tài khoản: `kho123456789`. Mỗi luồng có 2 nguồn đang chờ đúng bước "Thêm mới"; '
                    'đã dùng hết thì nạp lại riêng luồng đó, vd `py database/nap_du_lieu_them_moi.py QC_TP`.\n'
                    'Luồng: ' + ', '.join(LUONG) + '.\n')
        f.write(f'\n## Lần nạp {dt.datetime.now():%d/%m/%Y %H:%M}\n\n| Luồng (màn hình) | Tài khoản | Dữ liệu sẵn |\n|---|---|---|\n')
        for luong, tk, text in KET_QUA:
            f.write(f'| {luong} | {tk} | {text.replace("|", "/")} |\n')
        for k, e in loi.items():
            f.write(f'| {k} | | **Lỗi khi nạp:** {e[:300].replace("|", "/")} |\n')
    print(f'\nĐã ghi vào docs/huong_dan_test/du_lieu_mau_them_moi.md. Luồng lỗi: {", ".join(loi) or "không"}')
