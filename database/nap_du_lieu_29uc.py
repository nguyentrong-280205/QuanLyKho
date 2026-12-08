"""Nạp dữ liệu mẫu cho 29 UC (mỗi UC 2 mẫu) trên bản demo Docker, đi qua API đúng quy trình nghiệp vụ.

    py database/nap_du_lieu_29uc.py                 # nạp cho cả 29 UC
    py database/nap_du_lieu_29uc.py UC12 UC08       # chỉ nạp lại một số UC (vd dữ liệu có hạn giữ tồn/khóa kiểm kê)
    py database/nap_du_lieu_29uc.py http://127.0.0.1:8090 UC04

Biến môi trường (mặc định cho bản demo wms-demo-8e40220, cổng 8090):
    NAP_DB_EXEC = 'docker exec -i wms-demo-8e40220-db-1'   NAP_DB_NAME = 'kho_docker'
SQL chỉ dùng để đọc ID danh mục và cho phần API không có (báo giá NCC, hệ số chiếm chỗ, vị trí cho phép của nguyên liệu mẫu).
Mọi chứng từ (đơn, KHSX, phiếu cấp, phiếu nhập/xuất, QC, kiểm kê, trả hàng...) đều tạo qua API.
Mỗi bản ghi mang nhãn "Dữ liệu mẫu UCxx" (địa chỉ giao, ghi chú, tên vị trí...) để dễ tìm.
Kết quả được in ra màn hình và ghi thêm vào docs/huong_dan_test/du_lieu_mau_29uc.md.
Mật khẩu mọi tài khoản: kho123456789.
"""
import os, sys, time, traceback, datetime as dt

os.environ.setdefault('NAP_DB_EXEC', 'docker exec -i wms-demo-8e40220-db-1')
os.environ.setdefault('NAP_DB_NAME', 'kho_docker')
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from nap_chung import *  # noqa: E402,F403

CHON = [a.upper() for a in sys.argv[1:] if not a.startswith('http')]
NGAY = lambda d: iso(TODAY + dt.timedelta(days=d))
q1 = lambda sql: db(sql).split('\n')[0].split('\t')[0]

# ---------------------------------------------------------------- danh mục (đọc từ DB, không gán cứng ID)
SP_CODE = os.environ.get('NAP_SP', 'TP002')
SP, SP_DV = db(f"SELECT id,base_unit_id FROM ThanhPham WHERE code='{SP_CODE}'").split('\t')
SP_TEN = q1(f"SELECT name FROM ThanhPham WHERE id={SP}")
PKG, UPP = db(f"SELECT q.id,CAST(q.units_per_pack AS UNSIGNED) FROM QuyCachDongGoi q JOIN DonViTinh u ON u.id=q.unit_id WHERE q.product_id={SP} AND u.code='CARTON' ORDER BY q.revision DESC LIMIT 1").split('\t')
UPP = int(UPP)
DV_THUNG = q1("SELECT id FROM DonViTinh WHERE code='CARTON'")
DV_KG = q1("SELECT id FROM DonViTinh WHERE code='KG'")
BOM = q1(f"SELECT id FROM DinhMuc WHERE product_id={SP} AND is_plan_override=0 AND effective_from<=CURDATE() AND (effective_to IS NULL OR effective_to>=CURDATE()) ORDER BY revision DESC LIMIT 1")
XSX = q1(f"SELECT x.workshop_id FROM TaiKhoan_Xuong x JOIN TaiKhoan a ON a.id=x.account_id WHERE a.login='xuong01' AND EXISTS "
         f"(SELECT 1 FROM LichNangLucXuong l WHERE l.workshop_id=x.workshop_id AND l.product_id={SP} AND l.business_date>CURDATE()) ORDER BY x.workshop_id LIMIT 1")
kho = lambda t: q1(f"SELECT id FROM Kho WHERE type='{t}' AND status='ACTIVE' ORDER BY id LIMIT 1")
KHO_NL, KHO_TP, KHO_LOI = kho('MATERIAL'), kho('FINISHED'), kho('CONTROLLED')
vt = lambda k: q1(f"SELECT id FROM ViTriLuuKho WHERE warehouse_id={k} AND status='ACTIVE' ORDER BY capacity DESC,id LIMIT 1")
VT_TP, VT_LOI = vt(KHO_TP), vt(KHO_LOI)
VT_HUONG = q1(f"SELECT id FROM ViTriLuuKho WHERE warehouse_id={KHO_NL} AND status='ACTIVE' AND code='VITRi-B' UNION ALL "
              f"SELECT id FROM ViTriLuuKho WHERE warehouse_id={KHO_NL} AND status='ACTIVE' ORDER BY 1 LIMIT 1")
acc = lambda login: q1(f"SELECT id FROM TaiKhoan WHERE login='{login}'")
NV, KK1, KK2 = acc('truongthinh'), acc('kiemke01'), acc('kiemke02')
NCC = q1("SELECT id FROM NhaCungCap WHERE status='ACTIVE' AND code='NCC006' UNION ALL SELECT id FROM NhaCungCap WHERE status='ACTIVE' ORDER BY 1 LIMIT 1")
if not all((SP, PKG, BOM, XSX, KHO_NL, KHO_TP, KHO_LOI, VT_TP, VT_LOI, NV, KK1, KK2, NCC)):
    raise SystemExit('Thiếu danh mục nền (SKU/quy cách/định mức/xưởng/kho/tài khoản). Kiểm tra lại DB.')

K, G, P, PU, W, S, Q, X, C1, C2 = dang_nhap('khach01', 'giamdoc01', 'kehoach01', 'muahang01', 'quanlykho01', 'truongthinh', 'qc01', 'xuong01', 'kiemke01', 'kiemke02')
KQ = {}


def ghi(uc, text):
    KQ.setdefault(uc, []).append(text)
    print(f'  [{uc}] {text}')


# ---------------------------------------------------------------- nguyên liệu mẫu cho luồng mua hàng (không có tồn -> KHSX thiếu)
def nl_mau():
    mid = q1("SELECT id FROM NguyenLieu WHERE code='NVL-MAU-BH'")
    if not mid:
        mid = ok(W.call('POST', '/materials', {'code': 'NVL-MAU-BH', 'name': 'Hương bạc hà (dữ liệu mẫu)', 'baseUnitId': DV_KG, 'requiresExpiry': True}), 'nguyên liệu mẫu')['id']
    db(f"INSERT INTO BaoGiaNguyenLieu (supplier_id,material_id,unit_id,revision,unit_price,effective_at) SELECT {NCC},{mid},{DV_KG},1,150000,DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 1 DAY) "
       f"FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM BaoGiaNguyenLieu WHERE material_id={mid});\n"
       f"INSERT INTO HeSoChiemCho (product_id,material_id,capacity_unit_id,revision,factor_per_base,effective_at) SELECT NULL,{mid},capacity_unit_id,1,1,DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 1 DAY) "
       f"FROM Kho WHERE id={KHO_NL} AND NOT EXISTS (SELECT 1 FROM HeSoChiemCho WHERE material_id={mid});\n"
       f"INSERT INTO ViTriNguyenLieuDuocPhep (location_id,material_id) SELECT {VT_HUONG},{mid} FROM DUAL "
       f"WHERE NOT EXISTS (SELECT 1 FROM ViTriNguyenLieuDuocPhep WHERE location_id={VT_HUONG} AND material_id={mid});")
    return str(mid)


# NAP_NL_MAU=0: không tạo nguyên liệu mẫu (dùng khi chỉ cần các hàm sản xuất/xuất bán, vd nap_5_don_mau.py).
NL_MAU = nl_mau() if os.environ.get('NAP_NL_MAU', '1') == '1' else None


def kha_dung(mid):
    """Lượng NL còn dùng được cho KHSX mới ≈ tồn đạt QC chưa giữ − phần các KHSX khác đã giữ chỗ dự kiến mà chưa xuất (như SanXuatDuKienRepository)."""
    free = q1(f"SELECT COALESCE(SUM(t.qty_on_hand-t.qty_reserved),0) FROM TonKho t JOIN LoNguyenLieu l ON l.id=t.material_lot_id JOIN ViTriLuuKho v ON v.id=t.location_id "
              f"WHERE v.warehouse_id={KHO_NL} AND l.material_id={mid} AND t.quality_bucket='DAT' AND l.status='ACTIVE' AND v.status='ACTIVE' "
              f"AND (l.expires_on IS NULL OR l.expires_on>=CURDATE()) AND NOT EXISTS (SELECT 1 FROM KhoaViTriKiemKe x WHERE x.location_id=v.id)")
    claimed = q1("SELECT COALESCE(SUM(GREATEST(f.qty_assigned-COALESCE((SELECT SUM(cl.qty_base) FROM ChiTietPhieuXuat cl JOIN PhieuXuatKho h ON h.id=cl.issue_id "
                 "JOIN ChiTietYeuCauXuatNL r ON r.id=cl.material_request_line_id WHERE r.demand_id=f.demand_id AND h.warehouse_id=f.warehouse_id AND h.status='HOAN_THANH' "
                 "AND cl.generation=h.allocation_generation),0),0)),0) FROM PhanBoTonDuKien f JOIN NhuCauNguyenLieuKHSX n ON n.id=f.demand_id "
                 "JOIN ChiTietKeHoachSanXuat pl ON pl.id=n.plan_line_id JOIN KeHoachSanXuat k ON k.id=pl.plan_id "
                 f"WHERE f.warehouse_id={KHO_NL} AND n.material_id={mid} AND k.status IN ('CHO_DUYET','DA_DUYET','DANG_THUC_HIEN')")
    return float(free) - float(claimed)


def bo_sung_nl(thung):
    """Đủ NL theo định mức cho `thung` thùng sắp sản xuất; thiếu thì nhập bổ sung qua phiên kiểm kê (đếm dư -> xác minh -> giám đốc duyệt)."""
    if thung <= 0:
        return
    out_qty = float(q1(f"SELECT output_qty_base FROM DinhMuc WHERE id={BOM}"))
    for row in db(f"SELECT c.material_id,c.qty_per_output,m.code FROM ChiTietDinhMuc c JOIN NguyenLieu m ON m.id=c.material_id WHERE c.bom_id={BOM}").split('\n'):
        mid, per, code = row.split('\t')
        need = float(per) * UPP * thung / out_qty
        avail = kha_dung(mid)
        if avail >= need * 1.2 + 1:
            continue
        add = int(need * 1.5 - avail) + 10
        r = db(f"SELECT t.location_id,t.material_lot_id,t.qty_on_hand FROM TonKho t JOIN LoNguyenLieu l ON l.id=t.material_lot_id JOIN ViTriLuuKho v ON v.id=t.location_id "
               f"WHERE v.warehouse_id={KHO_NL} AND l.material_id={mid} AND t.quality_bucket='DAT' AND l.status='ACTIVE' AND v.status='ACTIVE' "
               f"AND (l.expires_on IS NULL OR l.expires_on>CURDATE()) ORDER BY t.qty_on_hand DESC LIMIT 1")
        if not r:
            print(f'  ! {code}: không có lô/vị trí đang hoạt động để bổ sung tồn')
            continue
        loc, lot, sysq = r.split('\t')
        st = kiem_ke(W, G, [KK1, KK2], KHO_NL, loc, sua={('MATERIAL', lot, 'DAT'): f'{float(sysq) + add:.6f}'},
                     ghi_chu=f'Dữ liệu mẫu: bổ sung tồn {code} cho sản xuất mẫu')
        print(f'  + Bổ sung {add} {code} (khả dụng {avail:g}, cần {need:g}) qua phiên kiểm kê {st["code"]}')


# ---------------------------------------------------------------- các bước nghiệp vụ dùng chung
def don(uc, n, thung=1, gui=True, xac_nhan=True):
    o = ok(K.call('POST', '/orders', {'dueDate': NGAY(14), 'deliveryAddress': f'Dữ liệu mẫu {uc} – mẫu {n}', 'recipient': f'Người nhận {uc}-{n}', 'recipientPhone': '0900000000',
                                      'lines': [{'productId': SP, 'unitId': DV_THUNG, 'packagingVersionId': PKG, 'quantity': str(thung)}]}), f'{uc} đơn')
    if gui:
        o = ok(K.call('POST', f"/orders/{o['id']}/submit", {'expectedVersion': o['version']}), f'{uc} gửi đơn')
    if xac_nhan:
        o = ok(G.call('POST', f"/orders/{o['id']}/confirm", {'expectedVersion': o['version']}), f'{uc} xác nhận đơn')
    return o


def khsx(o, uc, thung=1, duyet=True, vat_tu=None):
    line = {'orderLineId': o['lines'][0]['id'], 'workshopId': XSX, 'productId': SP, 'quantityBase': str(UPP * thung), 'bomVersionId': BOM, 'startDate': NGAY(1), 'endDate': NGAY(3)}
    if vat_tu:
        line['materials'] = [{'materialId': str(m), 'unitId': DV_KG, 'quantityBase': str(kg)} for m, kg in vat_tu]
    p = ok(P.call('POST', '/production-plans', {'orderId': o['id'], 'startDate': NGAY(1), 'endDate': NGAY(3), 'lines': [line]}), f'{uc} KHSX')
    if duyet:
        ok(G.call('POST', f"/production-plans/{p['id']}/decision", {'expectedVersion': p['version'], 'decision': 'APPROVE'}), f'{uc} duyệt KHSX')
    return ok(P.call('GET', f"/production-plans/{p['id']}"), 'đọc KHSX')


def yc_cap(p, uc, gui=True):
    pl = next(x for x in ok(X.call('GET', '/lookups/plan-lines'), 'dòng KHSX') if str(x['planId']) == str(p['id']))
    mr = ok(X.call('POST', '/material-requests', {'planLineId': str(pl['id']), 'notes': f'Dữ liệu mẫu {uc}',
                                                  'lines': [{'materialId': str(d['materialId']), 'demandId': str(d['id']), 'quantityBase': num(d['qtyRequired'])} for d in pl['demands']]}), f'{uc} yêu cầu cấp NL')
    if gui:
        mr = ok(X.call('POST', f"/material-requests/{mr['id']}/submit", {'expectedVersion': mr['version']}), f'{uc} gửi yêu cầu cấp')
    return mr


def cap_nl(mr, uc):
    """Kho lập phiếu xuất NL (giao truongthinh) -> ghi sổ -> xưởng xác nhận đã nhận."""
    sg = ok(W.call('GET', f"/material-requests/{mr['id']}/issue-suggestions?warehouseId={KHO_NL}"), f'{uc} gợi ý FEFO NL')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'MATERIAL', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    ix = ok(W.call('POST', '/issues', {'kind': 'MATERIAL', 'sourceId': mr['id'], 'warehouseId': KHO_NL, 'lines': lines, 'assignment': {'expectedVersion': mr['version'], 'staffIds': [NV]}}), f'{uc} phiếu xuất NL')
    ix = ok(S.call('POST', f"/issues/{ix['id']}/post-material", {'expectedVersion': ix['version'], 'expectedAllocationVersion': ix['allocationVersion']}), f'{uc} ghi sổ xuất NL')
    v = ok(X.call('GET', f"/material-requests/{mr['id']}"), 'đọc yêu cầu cấp')['version']
    ok(X.call('POST', f"/material-requests/{mr['id']}/confirm-receipt", {'expectedVersion': v, 'issueId': ix['id']}), f'{uc} xưởng nhận NL')
    return ix


def lo_tp():
    return ok(W.call('POST', '/product-lots', {'itemId': SP, 'manufacturedOn': iso(TODAY), 'packagingVersionId': PKG}), 'lô thành phẩm')


def yc_nhap_tp(p, uc, qty, gui=True):
    lt = lo_tp()
    q = ok(X.call('POST', '/product-requests', {'planLineId': str(p['lines'][0]['id']), 'lines': [{'productLotId': str(lt['id']), 'quantityCompletedBase': str(qty)}]}), f'{uc} yêu cầu nhập TP')
    if gui:
        q = ok(X.call('POST', f"/product-requests/{q['id']}/submit", {'expectedVersion': q['version']}), f'{uc} gửi QC')
    return q, lt


def qc_tp(q, lt, uc, qty, loi=0):
    src = next(s for s in ok(Q.call('GET', '/lookups/qc-sources'), 'nguồn QC') if s['code'] == q['code'] and s['kind'] == 'PRODUCT')
    b = {'sourceLineId': str(src['lines'][0]['id']), 'lotId': str(lt['id']), 'quantityInspectedBase': str(qty), 'acceptedBase': str(qty - loi), 'rejectedBase': str(loi), 'batchSequence': 1}
    if loi:
        b['rejectionReason'] = 'Móp vỏ chai'
    qq = ok(Q.call('POST', '/qc/products', {'sourceId': str(src['id']), 'lines': [b]}), f'{uc} QC TP')
    ok(Q.call('POST', f"/qc/products/{qq['id']}/confirm", {'expectedVersion': qq['version']}), f'{uc} xác nhận QC TP')
    return ok(Q.call('GET', f"/qc/products/{qq['id']}"), 'đọc QC TP')


def phieu_nhap(kind, src_type, qc, lot_id, qty, loc, wh, uc, staff=None):
    r = ok(W.call('POST', '/receipts', {'kind': kind, 'warehouseId': wh, 'sourceQcType': src_type, 'staffIds': staff or [NV],
                                         'lines': [{'qcLineId': str(qc['lines'][0]['id']), 'lotKind': 'MATERIAL' if kind == 'MATERIAL' else 'PRODUCT', 'lotId': str(lot_id),
                                                    'locationId': str(loc), 'unitId': DV_KG if kind == 'MATERIAL' else SP_DV, 'quantity': str(qty)}]}), f'{uc} phiếu nhập {kind}')
    r = ok(W.call('GET', f"/receipts/{r['id']}"), 'đọc phiếu nhập')
    if r['status'] != 'DA_XAC_NHAN':
        r = ok(W.call('POST', f"/receipts/{r['id']}/confirm-allocation", {'expectedVersion': r['version']}), f'{uc} xác nhận phân bổ nhập')
    return r


def ghi_so_nhap(r, uc):
    d = ok(S.call('GET', f"/receipts/{r['id']}"), 'đọc phiếu nhập')
    path = {'FINISHED': 'post-product', 'RETURN': 'post-return', 'REJECTED': 'post-rejected', 'MATERIAL': 'post-material'}[d['kind']]
    return ok(S.call('POST', f"/receipts/{r['id']}/{path}", {'expectedVersion': d['version'], 'expectedAllocationVersion': d['allocationVersion']}), f'{uc} ghi sổ nhập')


def san_xuat(uc, n, thung=1, den='nhap_kho', loc=None):
    """Chuỗi đơn -> KHSX -> cấp NL -> xưởng nhận -> yêu cầu nhập TP -> QC -> phiếu nhập -> ghi sổ, dừng ở bước `den`."""
    o = don(uc, n, thung)
    p = khsx(o, uc, thung)
    mr = yc_cap(p, uc)
    if den == 'yc_cap':
        return dict(o=o, p=p, mr=mr)
    cap_nl(mr, uc)
    if den == 'xuong_nhan':
        return dict(o=o, p=p, mr=mr)
    q, lt = yc_nhap_tp(p, uc, UPP * thung)
    if den == 'cho_qc':
        return dict(o=o, p=p, q=q, lt=lt)
    qc = qc_tp(q, lt, uc, UPP * thung)
    if den == 'qc_xong':
        return dict(o=o, p=p, q=q, lt=lt, qc=qc)
    r = phieu_nhap('FINISHED', 'PRODUCT', qc, lt['id'], UPP * thung, loc or VT_TP, KHO_TP, uc)
    if den == 'cho_ghi_so':
        return dict(o=o, p=p, lt=lt, qc=qc, r=r)
    ghi_so_nhap(r, uc)
    return dict(o=o, p=p, lt=lt, qc=qc, r=r)


def xuat_ban(o, uc, ghi_so=True, giao=True):
    sg = ok(W.call('GET', f"/orders/{o['id']}/issue-suggestions?warehouseId={KHO_TP}"), f'{uc} gợi ý FEFO TP')
    lines = [{'sourceLineId': x['sourceLineId'], 'lotKind': 'PRODUCT', 'lotId': x['lotId'], 'locationId': x['locationId'], 'unitId': x['unitId'], 'quantity': num(x['quantity'])} for x in sg['lines']]
    ix = ok(W.call('POST', '/issues', {'kind': 'SALE', 'sourceId': o['id'], 'warehouseId': KHO_TP, 'staffIds': [NV], 'lines': lines}), f'{uc} phiếu xuất bán')
    if ix['status'] != 'DA_XAC_NHAN':
        ix = ok(W.call('POST', f"/issues/{ix['id']}/confirm-allocation", {'expectedVersion': ix['version'], 'staffIds': [NV]}), f'{uc} gửi phiếu xuất')
    if not ghi_so:
        return ix, None
    ix = ok(S.call('POST', f"/issues/{ix['id']}/post-sale", {'expectedVersion': ix['version'], 'expectedAllocationVersion': ix['allocationVersion']}), f'{uc} ghi sổ xuất bán')
    gh_id = q1(f"SELECT id FROM DotGiaoHang WHERE issue_id={ix['id']}")
    gh = ok(S.call('GET', f'/deliveries/{gh_id}'), 'đọc đợt giao')
    if giao:
        time.sleep(2)
        now = dt.datetime.now(dt.timezone.utc).strftime('%Y-%m-%dT%H:%M:%S.000Z')
        gh = ok(S.call('POST', f"/deliveries/{gh['id']}/confirm", {'expectedVersion': gh['version'], 'deliveredAt': now,
                                                                     'lines': [{'issueLineId': l['issueLineId'], 'quantityDeliveredBase': l['quantityDispatchedBase']} for l in gh['lines']]}), f'{uc} xác nhận giao')
    return ix, gh


def tra_hang(o, gh, uc, qty, tiep_nhan=True):
    dl, il, lot, sl = db(f"SELECT g.id,g.issue_line_id,l.product_lot_id,CAST(g.qty_delivered AS UNSIGNED) FROM ChiTietGiaoHang g JOIN ChiTietPhieuXuat l ON l.id=g.issue_line_id "
                         f"WHERE g.delivery_id={gh['id']} ORDER BY g.qty_delivered DESC LIMIT 1").split('\t')
    qty = min(qty, int(sl))
    rq = ok(K.call('POST', '/return-requests', {'orderId': str(o['id']), 'reason': f'Dữ liệu mẫu {uc}: chai bị móp khi nhận',
                                                'lines': [{'originalDeliveryLineId': dl, 'originalIssueLineId': il, 'productLotId': lot, 'quantityBase': str(qty)}]}), f'{uc} yêu cầu trả')
    rq = ok(S.call('GET', f"/return-requests/{rq['id']}"), 'đọc yêu cầu trả')
    if not tiep_nhan:
        return rq, None, lot, qty
    rc = ok(S.call('POST', '/return-receptions', {'returnRequestId': rq['id'], 'warehouseId': KHO_LOI, 'expectedVersion': rq['version'],
                                                  'lines': [{'returnLineId': str(rq['lines'][0]['id']), 'locationId': VT_LOI, 'productLotId': lot, 'quantityBase': str(qty), 'unitId': SP_DV}]}), f'{uc} tiếp nhận trả')
    return rq, rc, lot, qty


def qc_tra(rc, lot, uc, qty, dat):
    src = next(s for s in ok(Q.call('GET', '/lookups/qc-sources'), 'nguồn QC') if s['kind'] == 'RETURN' and s['code'] == rc['code'])
    b = {'sourceLineId': str(src['lines'][0]['id']), 'lotId': str(lot), 'quantityInspectedBase': str(qty), 'acceptedBase': str(dat), 'rejectedBase': str(qty - dat), 'batchSequence': 1}
    if qty - dat:
        b['rejectionReason'] = 'Hở nắp, rò rỉ'
    qq = ok(Q.call('POST', '/qc/returns', {'sourceId': str(src['id']), 'lines': [b]}), f'{uc} QC hàng trả')
    ok(Q.call('POST', f"/qc/returns/{qq['id']}/confirm", {'expectedVersion': qq['version']}), f'{uc} xác nhận QC trả')
    return ok(Q.call('GET', f"/qc/returns/{qq['id']}"), 'đọc QC trả')


def vi_tri(wh, code, name, cap='1000'):
    unit = q1(f"SELECT capacity_unit_id FROM Kho WHERE id={wh}")
    return ok(W.call('POST', f'/warehouses/{wh}/locations', {'code': code, 'name': name, 'capacity': cap, 'capacityUnitId': unit}), 'vị trí ' + code)


def mua(uc, n, den):
    """KHSX thiếu NL mẫu (20 kg) -> PO -> giao hàng -> QC NL -> phiếu nhập NL, dừng ở bước `den`."""
    o = don(uc, n)
    p = khsx(o, uc, vat_tu=[(NL_MAU, 20)])
    if den == 'khsx':
        return dict(p=p)
    ap = next(x for x in ok(PU.call('GET', '/lookups/approved-plans'), 'KHSX đã duyệt') if str(x['id']) == str(p['id']))
    dem = next(d['id'] for d in ap['demands'] if str(d['materialId']) == NL_MAU)
    po = ok(PU.call('POST', '/purchases', {'planId': p['id'], 'supplierId': NCC, 'currency': 'VND', 'notes': f'Dữ liệu mẫu {uc} – mẫu {n}',
                                           'lines': [{'materialId': NL_MAU, 'demandId': str(dem), 'quantity': '20', 'unitId': DV_KG, 'unitPrice': '150000'}]}), f'{uc} PO')
    po = ok(PU.call('POST', f"/purchases/{po['id']}/submit", {'expectedVersion': po['version']}), f'{uc} gửi PO')
    if den == 'po_cho_duyet':
        return dict(p=p, po=po)
    po = ok(G.call('POST', f"/purchases/{po['id']}/decision", {'expectedVersion': po['version'], 'decision': 'APPROVE'}), f'{uc} duyệt PO')
    po = ok(PU.call('GET', f"/purchases/{po['id']}"), 'đọc PO')
    lot = tao_lo_nl(W, NL_MAU, 300)
    dl = ok(S.call('POST', '/material-deliveries', {'purchaseId': po['id'], 'warehouseId': KHO_NL,
                                                    'lines': [{'purchaseLineId': po['lines'][0]['id'], 'lotId': lot['id'], 'quantityReceivedBase': '20'}]}), f'{uc} giao NL')
    if den == 'cho_qc':
        return dict(p=p, po=po, dl=dl, lot=lot)
    ln = {'sourceLineId': dl['lines'][0]['id'], 'lotId': lot['id'], 'batchSequence': 1, 'quantityInspectedBase': '20', 'acceptedBase': '18', 'rejectedBase': '2', 'rejectionReason': 'Bao bì rách'}
    qc = ok(Q.call('POST', '/qc/materials', {'sourceId': dl['id'], 'lines': [ln]}), f'{uc} QC NL')
    qc = ok(Q.call('POST', f"/qc/materials/{qc['id']}/confirm", {'expectedVersion': qc['version']}), f'{uc} xác nhận QC NL')
    qc = ok(Q.call('GET', f"/qc/materials/{qc['id']}"), 'đọc QC NL')
    return dict(p=p, po=po, dl=dl, lot=lot, qc=qc)


# ---------------------------------------------------------------- kiểm kê
def kk_tao(loc, uc):
    return ok(W.call('POST', '/stocktakes', {'warehouseId': KHO_TP, 'locationIds': [str(loc)], 'counterAccountIds': [KK1, KK2], 'mode': 'FROZEN_SCOPE'}), f'{uc} tạo phiên kiểm kê')


def kk_den_chenh_lech(st, uc, lech):
    """Chốt -> hai lượt đếm lệch `lech` chai so với hệ thống -> hội đồng xác nhận (sinh chênh lệch chờ xác minh)."""
    sid = st['id']
    ok(W.call('POST', f'/stocktakes/{sid}/cutoff', {'expectedVersion': st['version']}), f'{uc} chốt số liệu')
    snap = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    lines = [{'locationId': s['locationId'], 'qualityBucket': s['qualityBucket'], 'condition': 'NGUYEN_VEN', 'lotKind': 'PRODUCT', 'lotId': s['productLotId'],
              'looseUnits': str(int(float(s['qtySystem'])) + lech)} for s in snap['snapshots']]
    for rnd, c in ((1, C1), (2, C2)):
        s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
        r = ok(c.call('POST', f'/stocktakes/{sid}/counts', {'round': rnd, 'expectedVersion': s['version'], 'lines': lines, 'scopeGeneration': s['scopeGeneration']}), f'{uc} đếm lượt {rnd}')
        ok(c.call('POST', f"/stocktakes/{sid}/counts/{r['id']}/submit", {'expectedVersion': r['version']}), f'{uc} nộp lượt {rnd}')
    s = ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')
    ok(C1.call('POST', f'/stocktakes/{sid}/confirm', {'expectedVersion': s['version']}), f'{uc} hội đồng xác nhận')
    return ok(W.call('GET', f'/stocktakes/{sid}'), 'đọc phiên')


def kk_xac_minh(st, uc):
    ev = ok(W.call('POST', '/evidence', {'warehouseId': KHO_TP, 'stocktakeId': st['id'], 'fileName': 'bien_ban_mau.png', 'mediaType': 'image/png', 'contentBase64': PNG}), f'{uc} bằng chứng')
    for v in [x for x in st['variances'] if x['status'] == 'CHO_XAC_MINH']:
        ok(W.call('POST', f"/stocktake-variances/{v['id']}/verify", {'expectedVersion': v['version'], 'reason': f'Dữ liệu mẫu {uc}: đếm lại xác nhận thiếu', 'evidenceIds': [ev['id']],
                                                                       'acceptedCountRound': 2, 'proposeAdjustment': True}), f'{uc} xác minh chênh lệch')
    return ok(W.call('GET', f"/stocktakes/{st['id']}"), 'đọc phiên')


# ---------------------------------------------------------------- 29 UC
def uc01():
    ghi('UC01', 'Không cần tạo dữ liệu: mẫu 1 = khach01 (đang hoạt động, đăng nhập thành công); mẫu 2 = test (đang KHÓA, đăng nhập bị từ chối). Mật khẩu kho123456789.')


def uc02():
    for n in (1, 2):
        o = don('UC02', n)
        ghi('UC02', f'mẫu {n}: đơn {o["code"]} đã xác nhận, chưa có KHSX -> kehoach01 vào Kế hoạch sản xuất > Thêm mới, chọn đơn này.')


def uc03():
    o = don('UC03', 1); p = khsx(o, 'UC03', duyet=False)
    ghi('UC03', f'mẫu 1: KHSX {p["code"]} (đơn {o["code"]}) chờ duyệt, ĐỦ nguyên vật liệu -> giamdoc01 duyệt.')
    o = don('UC03', 2); p = khsx(o, 'UC03', duyet=False, vat_tu=[(NL_MAU, 20)])
    ghi('UC03', f'mẫu 2: KHSX {p["code"]} (đơn {o["code"]}) chờ duyệt, THIẾU 20 kg Hương bạc hà -> giamdoc01 duyệt (chuyển mua hàng) hoặc từ chối.')


def uc04():
    for n in (1, 2):
        c = san_xuat('UC04', n, den='cho_qc')
        ghi('UC04', f'mẫu {n}: yêu cầu nhập TP {c["q"]["code"]} ({UPP} chai, lô {c["lt"]["code"]}, KHSX {c["p"]["code"]}) chờ QC -> qc01 vào QC thành phẩm > Thêm mới.')


def uc05():
    for n, (kind, wh, item, low) in enumerate((('PRODUCT', KHO_TP, SP, 1000), ('MATERIAL', KHO_NL, q1("SELECT id FROM NguyenLieu WHERE code='NVL013'") or NL_MAU, 50)), 1):
        col = 'product_id' if kind == 'PRODUCT' else 'material_id'
        rev = int(q1(f"SELECT COALESCE(MAX(revision),0) FROM CauHinhNghiepVu WHERE warehouse_id={wh} AND {col}={item}") or 0)
        ok(W.call('POST', '/reports/alert-rules', {'warehouseId': wh, 'itemKind': kind, 'itemId': str(item), 'expectedVersion': rev, 'lowStockBase': str(low), 'nearExpiryDays': 200, 'slowMovingDays': 7}), 'UC05 cảnh báo')
        ten = q1(f"SELECT CONCAT(code,' – ',name) FROM {'ThanhPham' if kind == 'PRODUCT' else 'NguyenLieu'} WHERE id={item}")
        ghi('UC05', f'mẫu {n}: ngưỡng cảnh báo cho {ten}: tồn thấp < {low}, sắp hết hạn trong 200 ngày, chậm luân chuyển 7 ngày -> xem Báo cáo > Cảnh báo.')


def uc06():
    for n in (1, 2):
        c = san_xuat('UC06', n)
        ghi('UC06', f'mẫu {n}: lô {c["lt"]["code"]} ({SP_TEN}) có {UPP} chai tại kho thành phẩm (phiếu nhập {c["r"]["code"]}) -> tra cứu tồn/sổ biến động theo mã lô.')


KK_LOCS = {}


def ton_kiem_ke():
    """Một KHSX 6 thùng, nhập 6 phiếu x 24 chai vào 6 vị trí riêng cho UC07/UC08/UC09."""
    if KK_LOCS:
        return KK_LOCS
    c = san_xuat('UC07-09', 0, thung=6, den='qc_xong')
    for uc in ('UC07', 'UC08', 'UC09'):
        for n in (1, 2):
            loc = vi_tri(KHO_TP, f'VT-MAU-{uc}-{n}-{SUFFIX}', f'Dữ liệu mẫu {uc} – mẫu {n}')
            ghi_so_nhap(phieu_nhap('FINISHED', 'PRODUCT', c['qc'], c['lt']['id'], UPP, loc['id'], KHO_TP, uc), uc)
            KK_LOCS[(uc, n)] = loc
    KK_LOCS['lot'] = c['lt']
    return KK_LOCS


def uc07():
    L = ton_kiem_ke()
    for n in (1, 2):
        st = kk_tao(L[('UC07', n)]['id'], 'UC07')
        ghi('UC07', f'mẫu {n}: phiên kiểm kê {st["code"]} (vị trí {L[("UC07", n)]["code"]}, lô {L["lot"]["code"]} hệ thống {UPP} chai), hội đồng kiemke01 + kiemke02 '
                    '-> quanlykho01 chốt số liệu, kiemke01/kiemke02 ghi lượt đếm.')


def uc08():
    L = ton_kiem_ke()
    for n in (1, 2):
        st = kk_den_chenh_lech(kk_tao(L[('UC08', n)]['id'], 'UC08'), 'UC08', -2 * n)
        ghi('UC08', f'mẫu {n}: phiên {st["code"]} (vị trí {L[("UC08", n)]["code"]}) đếm thiếu {2 * n} chai, chênh lệch CHỜ XÁC MINH -> quanlykho01 xác minh. '
                    'Lưu ý: khóa kiểm kê tối đa 4 giờ, quá hạn thì chạy lại: py database/nap_du_lieu_29uc.py UC08')


def uc09():
    L = ton_kiem_ke()
    for n in (1, 2):
        st = kk_xac_minh(kk_den_chenh_lech(kk_tao(L[('UC09', n)]['id'], 'UC09'), 'UC09', -n), 'UC09')
        ghi('UC09', f'mẫu {n}: phiên {st["code"]} (vị trí {L[("UC09", n)]["code"]}) thiếu {n} chai, đề nghị điều chỉnh tồn CHỜ GIÁM ĐỐC DUYỆT -> giamdoc01 duyệt/từ chối. '
                    'Lưu ý: tối đa 4 giờ, quá hạn chạy lại: py database/nap_du_lieu_29uc.py UC09')


def uc10():
    for n, ten in ((1, 'Bột cacao'), (2, 'Hương vani')):
        m = tao_nguyen_lieu(W, f'NVL-MAU-UC10-{n}-{SUFFIX}', f'{ten} (dữ liệu mẫu UC10 – mẫu {n})')
        ghi('UC10', f'mẫu {n}: nguyên liệu {m["code"]} – {m["name"]} (chưa có chứng từ) -> quanlykho01 xem/sửa/khóa trong Nguyên liệu.')


def uc11():
    for n in (1, 2):
        o = don('UC11', n, gui=False, xac_nhan=False)
        ghi('UC11', f'mẫu {n}a: đơn NHÁP {o["code"]} của khach01 -> sửa/Đặt hàng.')
        o = don('UC11', n, thung=2, xac_nhan=False)
        ghi('UC11', f'mẫu {n}b: đơn {o["code"]} CHỜ XÁC NHẬN (2 thùng) -> giamdoc01 xác nhận/từ chối.')


def uc12():
    for n in (1, 2):
        c = san_xuat('UC12', n); ix, _ = xuat_ban(c['o'], 'UC12', ghi_so=False)
        ghi('UC12', f'mẫu {n}a: phiếu xuất bán {ix["code"]} (đơn {c["o"]["code"]}) đã giao truongthinh, CHỜ GHI SỔ (giữ tồn 2 giờ; quá hạn chạy lại UC12).')
        c = san_xuat('UC12', n); ix, gh = xuat_ban(c['o'], 'UC12', giao=False)
        ghi('UC12', f'mẫu {n}b: phiếu {ix["code"]} đã ghi sổ, đợt giao {gh["code"]} CHỜ XÁC NHẬN GIAO THÀNH CÔNG (đơn {c["o"]["code"]}) -> truongthinh.')


def uc13():
    for n in (1, 2):
        c = san_xuat('UC13', n, den='qc_xong')
        ghi('UC13', f'mẫu {n}: biên bản QC {c["qc"]["code"]} đạt {UPP} chai (lô {c["lt"]["code"]}) chưa lập phiếu nhập -> quanlykho01 vào Nhập kho thành phẩm > Thêm mới.')


def uc14():
    for n in (1, 2):
        c = san_xuat('UC14', n); _, gh = xuat_ban(c['o'], 'UC14')
        rq, _, _, qty = tra_hang(c['o'], gh, 'UC14', 4, tiep_nhan=False)
        ghi('UC14', f'mẫu {n}a: đơn {c["o"]["code"]} ĐÃ GIAO; yêu cầu trả {rq["code"]} ({qty} chai) CHỜ TIẾP NHẬN -> truongthinh tiếp nhận; khach01 có thể lập thêm yêu cầu trả cho đơn này.')
        c = san_xuat('UC14', n); _, gh = xuat_ban(c['o'], 'UC14')
        rq, rc, _, qty = tra_hang(c['o'], gh, 'UC14', 4)
        ghi('UC14', f'mẫu {n}b: tiếp nhận {rc["code"]} ({qty} chai, yêu cầu {rq["code"]}) đang cách ly CHỜ QC hàng trả -> qc01.')


def uc15():
    for n in (1, 2):
        c = san_xuat('UC15', n)
        ghi('UC15', f'mẫu {n}: đơn {c["o"]["code"]} (1 thùng = {UPP} chai) đã nhập kho thành phẩm (lô {c["lt"]["code"]}), CHỜ LẬP PHIẾU XUẤT -> quanlykho01 vào Xuất kho thành phẩm > Thêm mới.')


def uc16():
    for n in (1, 2):
        c = san_xuat('UC16', n, den='cho_ghi_so')
        ghi('UC16', f'mẫu {n}: phiếu nhập TP {c["r"]["code"]} ({UPP} chai, lô {c["lt"]["code"]}) đã giao truongthinh, CHỜ GHI SỔ.')


def uc17():
    for n in (1, 2):
        c = san_xuat('UC17', n); _, gh = xuat_ban(c['o'], 'UC17')
        rq, rc, lot, qty = tra_hang(c['o'], gh, 'UC17', 4)
        qc = qc_tra(rc, lot, 'UC17', qty, qty - 1)
        r = phieu_nhap('RETURN', 'RETURN', qc, lot, qty - 2, VT_TP, KHO_TP, 'UC17')
        ghi('UC17', f'mẫu {n}: QC hàng trả {qc["code"]} (đạt {qty - 1}, lỗi 1, tiếp nhận {rc["code"]}); phiếu nhập hàng trả {r["code"]} {qty - 2} chai CHỜ GHI SỔ (truongthinh); '
                    f'còn 1 chai đạt chưa lập phiếu (quanlykho01 lập thêm).')


def uc18():
    for n in (1, 2):
        c = san_xuat('UC18', n); _, gh = xuat_ban(c['o'], 'UC18')
        rq, rc, lot, qty = tra_hang(c['o'], gh, 'UC18', 8)
        qc = qc_tra(rc, lot, 'UC18', qty, 0)
        ghi_so_nhap(phieu_nhap('REJECTED', 'RETURN', qc, lot, qty, VT_LOI, KHO_LOI, 'UC18'), 'UC18')
        d = ok(W.call('POST', '/dispositions', {'sourceQcType': 'RETURN', 'sourceQcLineId': str(qc['lines'][0]['id']), 'method': 'DISPOSAL' if n == 1 else 'REWORK',
                                                'quantityBase': str(qty // 2), 'reason': f'Dữ liệu mẫu UC18 – mẫu {n}'}), 'UC18 phương án')
        d = ok(W.call('POST', f"/dispositions/{d['id']}/submit", {'expectedVersion': ok(W.call('GET', f"/dispositions/{d['id']}"), 'đọc')['version']}), 'UC18 gửi duyệt')
        if n == 2:
            d = ok(G.call('POST', f"/dispositions/{d['id']}/decision", {'expectedVersion': ok(G.call('GET', f"/dispositions/{d['id']}"), 'đọc')['version'], 'decision': 'APPROVE'}), 'UC18 duyệt')
        d = ok(W.call('GET', f"/dispositions/{d['id']}"), 'đọc phương án')
        viec = 'CHỜ GIÁM ĐỐC DUYỆT (giamdoc01)' if n == 1 else 'ĐÃ DUYỆT, chờ quanlykho01 thực hiện'
        ghi('UC18', f'mẫu {n}: {qty} chai lỗi tại kho hàng lỗi (QC {qc["code"]}); phương án {d["code"]} ({"tiêu hủy" if n == 1 else "tái xử lý"} {qty // 2} chai) {viec}; '
                    f'còn {qty - qty // 2} chai để lập phương án mới.')


def uc19():
    a = vi_tri(KHO_TP, f'VT-MAU-UC19-1-{SUFFIX}', 'Dữ liệu mẫu UC19 – mẫu 1 (đang dùng)')
    b = vi_tri(KHO_TP, f'VT-MAU-UC19-2-{SUFFIX}', 'Dữ liệu mẫu UC19 – mẫu 2 (đã khóa)')
    ok(W.call('POST', f"/warehouses/{KHO_TP}/locations/{b['id']}/lock", {'expectedVersion': b['version'], 'reason': 'Dữ liệu mẫu UC19: tạm ngưng sử dụng'}), 'UC19 khóa vị trí')
    ghi('UC19', f'mẫu 1: vị trí {a["code"]} (trống, đang hoạt động) -> sửa/khóa.')
    ghi('UC19', f'mẫu 2: vị trí {b["code"]} (đã khóa) -> mở khóa.')


def uc20():
    for n in (1, 2):
        lt = lo_tp()
        ghi('UC20', f'mẫu {n}: lô thành phẩm {lt["code"]} ({SP_TEN}, NSX hôm nay, chưa có tồn) -> quanlykho01 xem/sửa/khóa trong Lô thành phẩm.')


def uc21():
    for n in (1, 2):
        c = mua('UC21', n, 'qc_xong')
        r = phieu_nhap('MATERIAL', 'MATERIAL', c['qc'], c['lot']['id'], 10, VT_HUONG, KHO_NL, 'UC21')
        ghi('UC21', f'mẫu {n}: QC nguyên liệu {c["qc"]["code"]} (Hương bạc hà đạt 18 kg, loại 2 kg, lô {c["lot"]["code"]}); phiếu nhập NL {r["code"]} 10 kg CHỜ GHI SỔ (truongthinh); '
                    'còn 8 kg đạt chưa lập phiếu (quanlykho01).')


def uc22():
    for n in (1, 2):
        o = don('UC22', n); p = khsx(o, 'UC22')
        ghi('UC22', f'mẫu {n}: KHSX {p["code"]} đã duyệt, đủ nguyên vật liệu, chưa có yêu cầu cấp -> xuong01 vào Yêu cầu xuất nguyên liệu > Thêm mới.')


def uc23():
    for n in (1, 2):
        c = san_xuat('UC23', n, den='yc_cap')
        ghi('UC23', f'mẫu {n}: yêu cầu cấp NL {c["mr"]["code"]} (KHSX {c["p"]["code"]}) đã gửi kho -> quanlykho01 lập phiếu xuất nguyên liệu.')


def uc24():
    for n in (1, 2):
        c = san_xuat('UC24', n, den='xuong_nhan')
        ghi('UC24', f'mẫu {n}: KHSX {c["p"]["code"]} xưởng đã nhận đủ nguyên liệu -> xuong01 vào Yêu cầu nhập thành phẩm > Thêm mới.')


def uc25():
    # Danh mục chỉ giữ 4 thành phẩm TP001–TP004 (theo yêu cầu): không tạo SKU mới, dùng SKU sẵn có làm mẫu.
    for n, code in ((1, 'TP003'), (2, 'TP004')):
        ten = q1(f"SELECT name FROM ThanhPham WHERE code='{code}'")
        ton = 'chưa có tồn/chứng từ' if code == 'TP003' else 'đang có tồn trong kho thành phẩm'
        ghi('UC25', f'mẫu {n}: thành phẩm {code} – {ten} ({ton}) -> quanlykho01 xem/sửa quy cách, giá, khóa/mở khóa trong Thành phẩm; tạo SKU mới tự nhập trên giao diện.')


def uc26():
    for n in (1, 2):
        c = mua('UC26', n, 'khsx')
        ghi('UC26', f'mẫu {n}: KHSX {c["p"]["code"]} đã duyệt, THIẾU 20 kg Hương bạc hà, chưa có đơn mua -> muahang01 vào Đơn mua nguyên liệu > Thêm mới.')


def uc27():
    for n in (1, 2):
        c = mua('UC27', n, 'po_cho_duyet')
        ghi('UC27', f'mẫu {n}: đơn mua {c["po"]["code"]} (20 kg Hương bạc hà, KHSX {c["p"]["code"]}) CHỜ DUYỆT -> giamdoc01 duyệt/từ chối.')


def uc29():
    for n in (1, 2):
        c = mua('UC29', n, 'cho_qc')
        ghi('UC29', f'mẫu {n}: đợt giao NL {c["dl"]["code"]} (đơn mua {c["po"]["code"]}, 20 kg, lô {c["lot"]["code"]}) CHỜ QC -> qc01 vào QC nguyên liệu > Thêm mới.')


def uc30():
    for n in (1, 2):
        lot = tao_lo_nl(W, NL_MAU, 180 * n)
        ghi('UC30', f'mẫu {n}: lô nguyên liệu {lot["code"]} (Hương bạc hà, HSD {180 * n} ngày, chưa có tồn) -> quanlykho01 xem/sửa/khóa trong Lô nguyên liệu.')


# UC15 chạy sau các UC có xuất bán để FEFO không lấy mất tồn của đơn chờ xuất.
THU_TU = ['UC01', 'UC02', 'UC03', 'UC05', 'UC10', 'UC11', 'UC19', 'UC20', 'UC25', 'UC30', 'UC22', 'UC23', 'UC24', 'UC04', 'UC13', 'UC16',
          'UC26', 'UC27', 'UC29', 'UC21', 'UC12', 'UC14', 'UC17', 'UC18', 'UC06', 'UC07', 'UC08', 'UC09', 'UC15']
TAI_KHOAN = {'UC01': 'mọi tài khoản', 'UC02': 'kehoach01', 'UC03': 'giamdoc01', 'UC04': 'qc01', 'UC05': 'quanlykho01 / giamdoc01', 'UC06': 'quanlykho01',
             'UC07': 'quanlykho01, kiemke01, kiemke02', 'UC08': 'quanlykho01', 'UC09': 'giamdoc01', 'UC10': 'quanlykho01', 'UC11': 'khach01, giamdoc01',
             'UC12': 'truongthinh', 'UC13': 'quanlykho01', 'UC14': 'khach01, truongthinh, qc01', 'UC15': 'quanlykho01', 'UC16': 'truongthinh',
             'UC17': 'quanlykho01, truongthinh', 'UC18': 'quanlykho01, giamdoc01', 'UC19': 'quanlykho01', 'UC20': 'quanlykho01', 'UC21': 'quanlykho01, truongthinh',
             'UC22': 'xuong01', 'UC23': 'quanlykho01, truongthinh', 'UC24': 'xuong01', 'UC25': 'quanlykho01', 'UC26': 'muahang01', 'UC27': 'giamdoc01',
             'UC29': 'qc01', 'UC30': 'quanlykho01'}

if __name__ == '__main__':
    chay = [u for u in THU_TU if not CHON or u in CHON]
    loi = {}
    print(f'Nạp dữ liệu mẫu tại {HOST} – SKU {SP_CODE} ({SP_TEN}), xưởng {XSX}, NV kho {NV}. UC: {", ".join(chay)}')
    THUNG = {'UC03': 1, 'UC04': 2, 'UC06': 2, 'UC12': 4, 'UC13': 2, 'UC14': 4, 'UC15': 2, 'UC16': 2, 'UC17': 2, 'UC18': 2, 'UC22': 2, 'UC23': 2, 'UC24': 2}
    bo_sung_nl(sum(THUNG.get(u, 0) for u in chay) + (6 if {'UC07', 'UC08', 'UC09'} & set(chay) else 0))
    for uc in chay:
        print(f'\n== {uc} ==')
        try:
            globals()[uc.lower()]()
        except SystemExit as e:
            loi[uc] = str(e)
            print(f'  [{uc}] LỖI: {e}')
        except Exception as e:  # noqa: BLE001
            loi[uc] = f'{type(e).__name__}: {e}'
            traceback.print_exc()
    duong_dan = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'docs', 'huong_dan_test', 'du_lieu_mau_29uc.md')
    moi = not os.path.exists(duong_dan)
    with open(duong_dan, 'a', encoding='utf-8') as f:
        if moi:
            f.write('# Dữ liệu mẫu cho 29 UC\n\nSinh bởi `py database/nap_du_lieu_29uc.py`. Mật khẩu mọi tài khoản: `kho123456789`. '
                    'Mỗi lần chạy thêm một mục mới bên dưới (mã chứng từ của lần chạy gần nhất ở cuối file).\n')
        f.write(f'\n## Lần nạp {dt.datetime.now():%d/%m/%Y %H:%M} ({HOST})\n\n| UC | Tài khoản test | Dữ liệu mẫu |\n|---|---|---|\n')
        for uc in chay:
            noi_dung = '<br>'.join(KQ.get(uc, [])) or ''
            if uc in loi:
                noi_dung += ('<br>' if noi_dung else '') + f'**Lỗi khi nạp:** {loi[uc][:300]}'
            f.write(f'| {uc} | {TAI_KHOAN[uc]} | {noi_dung.replace("|", "/")} |\n')
    print(f'\nĐã ghi kết quả vào docs/huong_dan_test/du_lieu_mau_29uc.md. UC lỗi: {", ".join(loi) or "không"}')
