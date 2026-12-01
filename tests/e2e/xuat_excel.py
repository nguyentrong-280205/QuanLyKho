"""Xuất docs/kiem_thu/ket_qua_test_case_wms.xlsx từ docs/kiem_thu/du_lieu_bao_cao.json (chạy xuat_bao_cao.php trước)."""
import json
import pathlib

from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter

ROOT = pathlib.Path(__file__).resolve().parents[2]
DATA = json.loads((ROOT / "docs/kiem_thu/du_lieu_bao_cao.json").read_text(encoding="utf-8"))
OUT = ROOT / "docs/kiem_thu/ket_qua_test_case_wms.xlsx"

MAU = {
    "PASS": "C6EFCE", "FAIL": "FFC7CE", "BLOCKED": "FFEB9C", "CẦN XÁC NHẬN": "DDEBF7", "NOT RUN": "EDEDED",
    "Nghiêm trọng": "FF9999", "Cao": "FFC7CE", "Trung bình": "FFEB9C", "Thấp": "E2EFDA",
}
HEAD = PatternFill("solid", fgColor="1F4E78")
THIN = Side(style="thin", color="BFBFBF")
BORDER = Border(left=THIN, right=THIN, top=THIN, bottom=THIN)
WRAP = Alignment(wrap_text=True, vertical="top")


def header(ws, row, values):
    for i, v in enumerate(values, 1):
        c = ws.cell(row=row, column=i, value=v)
        c.font = Font(bold=True, color="FFFFFF")
        c.fill = HEAD
        c.alignment = Alignment(wrap_text=True, vertical="center")
        c.border = BORDER


def body(ws, row, values, color_col=None):
    for i, v in enumerate(values, 1):
        c = ws.cell(row=row, column=i, value=v)
        c.alignment = WRAP
        c.border = BORDER
    if color_col and values[color_col - 1] in MAU:
        ws.cell(row=row, column=color_col).fill = PatternFill("solid", fgColor=MAU[values[color_col - 1]])


def widths(ws, sizes):
    for i, w in enumerate(sizes, 1):
        ws.column_dimensions[get_column_letter(i)].width = w


wb = Workbook()
states = DATA["trangThai"]

# Sheet 1: Tổng hợp
ws = wb.active
ws.title = "Tổng hợp"
ws["A1"] = "Kết quả kiểm thử WMS trên giao diện PHP"
ws["A1"].font = Font(bold=True, size=14)
ws["A2"] = f"Ngày chạy: {DATA['ngay']} — lượt {DATA['lanChay']}"
ws["A3"] = f"Môi trường: {DATA['moiTruong']}"
an = DATA.get("anToan", {})
ws["A4"] = f"An toàn (a) bộ chặn test: {an.get('a_boChanTest', {}).get('ketQua', '?')}; (b) đọc kho.dbo.TaiKhoan: {an.get('b_docKho', {}).get('ketQua', '?')}"
row = 6
cols = ["UC", "Tên UC"] + [f"Gốc — {s}" for s in states] + [f"Bổ sung — {s}" for s in states]
header(ws, row, cols)
first = row
for uc, info in sorted(DATA["theoUc"].items(), key=lambda kv: int(kv[0][2:])):
    row += 1
    body(ws, row, [uc, info["ten"]] + [info.get("Gốc", {}).get(s, 0) for s in states] + [info.get("Bổ sung", {}).get(s, 0) for s in states])
row += 1
body(ws, row, ["Tổng", ""] + [DATA["tongGoc"][s] for s in states] + [DATA["tongBoSung"][s] for s in states])
for c in ws[row]:
    c.font = Font(bold=True)
ws.freeze_panes = ws.cell(row=first + 1, column=3)
ws.auto_filter.ref = f"A{first}:{get_column_letter(len(cols))}{row - 1}"

row += 2
ws.cell(row=row, column=1, value="So sánh với lượt 29/11/2026 (chỉ 232 ca gốc)").font = Font(bold=True)
row += 1
header(ws, row, ["Trạng thái", "Lượt 29/11", "Lượt này"])
for s in states:
    row += 1
    body(ws, row, [s, DATA["cu"].get(s, 0), DATA["tongGoc"][s]], 1)

row += 2
ws.cell(row=row, column=1, value="Kiểm thử không cần CSDL và tích hợp").font = Font(bold=True)
row += 1
header(ws, row, ["Lệnh", "Kết quả", "Ghi chú"])
for t in DATA["khongCsdl"]:
    row += 1
    body(ws, row, [t["lenh"], t["ketQua"], t["ghiChu"]], 2)

row += 2
ws.cell(row=row, column=1, value="Dữ liệu thử đã tạo trong quan_ly_kho_test").font = Font(bold=True)
for d in DATA["duLieuThu"] or ["Chưa có"]:
    row += 1
    ws.cell(row=row, column=1, value=d).alignment = WRAP
widths(ws, [16, 38] + [11] * (len(states) * 2))

# Sheet 2: Test case
ws = wb.create_sheet("Test case")
cols = ["Mã ca", "UC", "Nguồn (Gốc / Bổ sung)", "Chức năng", "Vai trò", "Tiền điều kiện", "Mô tả", "Dữ liệu test",
        "Kết quả mong muốn", "Kết quả thực tế", "Trạng thái", "Cách kiểm thử (Form / API / Trình duyệt)", "Bằng chứng", "Căn cứ", "Ghi chú"]
header(ws, 1, cols)
for i, c in enumerate(DATA["ca"], 2):
    body(ws, i, [c["ma"], c["uc"], c["nguon"], c["chucNang"], c["vaiTro"], c["tienDieuKien"], c["moTa"], c["duLieu"], c["mongMuon"],
                 c["thucTe"], c["trangThai"], c["cach"], c["bangChung"], c["canCu"], c["ghiChu"]], 11)
ws.freeze_panes = "B2"
ws.auto_filter.ref = f"A1:{get_column_letter(len(cols))}{len(DATA['ca']) + 1}"
widths(ws, [11, 7, 10, 28, 18, 30, 32, 26, 38, 48, 13, 14, 30, 34, 34])

# Sheet 3: Lỗi phát hiện
ws = wb.create_sheet("Lỗi phát hiện")
cols = ["Mã lỗi", "Mã ca", "Mô tả", "Các bước tái hiện", "Mong muốn", "Thực tế", "Mức độ", "Màn hình / file nghi ngờ", "Ảnh"]
header(ws, 1, cols)
for i, b in enumerate(DATA["loi"], 2):
    body(ws, i, [b["ma"], b["ca"], b["moTa"], b["buoc"], b["mongMuon"], b["thucTe"], b["mucDo"], b["file"], b.get("anh", "")], 7)
ws.freeze_panes = "A2"
ws.auto_filter.ref = f"A1:{get_column_letter(len(cols))}{max(2, len(DATA['loi']) + 1)}"
widths(ws, [8, 11, 40, 44, 36, 36, 12, 34, 20])

OUT.parent.mkdir(parents=True, exist_ok=True)
wb.save(OUT)
print(f"Đã ghi {OUT.relative_to(ROOT)} ({len(DATA['ca'])} ca, {len(DATA['loi'])} lỗi)")
