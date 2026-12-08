# Dữ liệu sẵn để test nút "Thêm mới"

> **08/12/2026: dữ liệu bên dưới đã được gỡ** để chỉ còn 5 đơn mẫu, xem [du_lieu_mau_5_don.md](du_lieu_mau_5_don.md). Các mã trong bảng không còn tồn tại; nạp lại luồng nào cần bằng lệnh `py database/nap_du_lieu_them_moi.py <LUỒNG>`.

Sinh bởi `py database/nap_du_lieu_them_moi.py` (bản demo http://127.0.0.1:8090). Mật khẩu mọi tài khoản: `kho123456789`. Mỗi luồng có 2 nguồn đang chờ đúng bước "Thêm mới"; đã dùng hết thì nạp lại riêng luồng đó, vd `py database/nap_du_lieu_them_moi.py QC_TP`.
Luồng: YC_XUAT_NL, PHIEU_XUAT_NL, YC_NHAP_TP, QC_TP, NHAP_TP, GIAO_NL, QC_NL, NHAP_NL, YC_TRA, TIEP_NHAN_TRA, QC_TRA, NHAP_TRA_LOI, XUAT_TP.

## Lần nạp 08/12/2026 16:14

| Luồng (màn hình) | Tài khoản | Dữ liệu sẵn |
|---|---|---|
| QC thành phẩm | qc01 | mẫu 1: yêu cầu nhập TP YCN02 (24 chai, lô LO-TP-TP002-3-02, KHSX KHSX05) chờ QC -> Thêm mới. |
| QC thành phẩm | qc01 | mẫu 2: yêu cầu nhập TP YCN03 (24 chai, lô LO-TP-TP002-3-03, KHSX KHSX05) chờ QC -> Thêm mới. |

## Lần nạp 08/12/2026 16:16

| Luồng (màn hình) | Tài khoản | Dữ liệu sẵn |
|---|---|---|
| Yêu cầu xuất nguyên liệu | xuong01 | mẫu 1: KHSX KHSX06 (đơn DH07) đã duyệt, đủ NL, chưa có yêu cầu -> Thêm mới, chọn dòng KHSX này. |
| Yêu cầu xuất nguyên liệu | xuong01 | mẫu 2: KHSX KHSX07 (đơn DH08) đã duyệt, đủ NL, chưa có yêu cầu -> Thêm mới, chọn dòng KHSX này. |
| Phiếu xuất nguyên liệu | quanlykho01 | mẫu 1: yêu cầu cấp NL YCX03 (KHSX KHSX08) đã gửi kho -> Thêm mới phiếu xuất. |
| Phiếu xuất nguyên liệu | quanlykho01 | mẫu 2: yêu cầu cấp NL YCX04 (KHSX KHSX09) đã gửi kho -> Thêm mới phiếu xuất. |
| Yêu cầu nhập thành phẩm | xuong01 | mẫu 1: KHSX KHSX10 (24 chai) xưởng đã nhận đủ NL -> Thêm mới, chọn dòng KHSX này. |
| Yêu cầu nhập thành phẩm | xuong01 | mẫu 2: KHSX KHSX11 (24 chai) xưởng đã nhận đủ NL -> Thêm mới, chọn dòng KHSX này. |
| Phiếu nhập kho thành phẩm | quanlykho01 | mẫu 1: biên bản QC QCTP31 đạt 24 chai (lô LO-TP-TP002-3-04) chưa lập phiếu nhập -> Thêm mới. |
| Phiếu nhập kho thành phẩm | quanlykho01 | mẫu 2: biên bản QC QCTP32 đạt 24 chai (lô LO-TP-TP002-3-05) chưa lập phiếu nhập -> Thêm mới. |
| Giao nguyên liệu (nhận hàng NCC) | truongthinh | mẫu 1: đơn mua DMNL03 (20 kg Hương bạc hà, KHSX KHSX13) ĐÃ DUYỆT, chưa giao -> Thêm mới đợt giao. |
| Giao nguyên liệu (nhận hàng NCC) | truongthinh | mẫu 2: đơn mua DMNL04 (20 kg Hương bạc hà, KHSX KHSX14) ĐÃ DUYỆT, chưa giao -> Thêm mới đợt giao. |
| QC nguyên liệu | qc01 | mẫu 1: đợt giao GN03 (10 kg Hương bạc hà, lô LO-HUONG-BAC-HA-DU-LIEU-M-28-01, đơn mua DMNL05) chờ QC -> Thêm mới. |
| QC nguyên liệu | qc01 | mẫu 2: đợt giao GN04 (10 kg Hương bạc hà, lô LO-HUONG-BAC-HA-DU-LIEU-M-28-02, đơn mua DMNL05) chờ QC -> Thêm mới. |
| Phiếu nhập kho nguyên liệu | quanlykho01 | mẫu 1: biên bản QC NL QCNL10 đạt 9 kg (lô LO-HUONG-BAC-HA-DU-LIEU-M-28-03) chưa lập phiếu nhập -> Thêm mới. |
| Phiếu nhập kho nguyên liệu | quanlykho01 | mẫu 2: biên bản QC NL QCNL11 đạt 9 kg (lô LO-HUONG-BAC-HA-DU-LIEU-M-28-04) chưa lập phiếu nhập -> Thêm mới. |
| Yêu cầu trả hàng | khach01 | mẫu 1: đơn DH18 ĐÃ GIAO 48 chai, chưa có yêu cầu trả -> Thêm mới. |
| Yêu cầu trả hàng | khach01 | mẫu 2: đơn DH03 (đã giao, có sẵn trong hệ thống) -> Thêm mới. |
| Tiếp nhận hàng trả | truongthinh | mẫu 1: yêu cầu trả YCT01 (4 chai, đơn DH19) chờ tiếp nhận -> Thêm mới tiếp nhận. |
| Tiếp nhận hàng trả | truongthinh | mẫu 2: yêu cầu trả YCT02 (4 chai, đơn DH19) chờ tiếp nhận -> Thêm mới tiếp nhận. |
| QC hàng trả | qc01 | mẫu 1: tiếp nhận TNTH11 (4 chai, yêu cầu YCT03) đang cách ly chờ QC -> Thêm mới. |
| QC hàng trả | qc01 | mẫu 2: tiếp nhận TNTH12 (4 chai, yêu cầu YCT04) đang cách ly chờ QC -> Thêm mới. |
| Phiếu nhập hàng trả | quanlykho01 | mẫu 1: QC hàng trả QCTRA08 có 3 chai ĐẠT chưa lập phiếu nhập -> Thêm mới. |
| Phiếu nhập hàng trả | quanlykho01 | mẫu 2: QC hàng trả QCTRA09 có 3 chai ĐẠT chưa lập phiếu nhập -> Thêm mới. |
| Phiếu nhập hàng lỗi | quanlykho01 | mẫu 1: QC hàng trả QCTRA08 còn 1 chai LỖI chưa nhập kho hàng lỗi -> Thêm mới. |
| Phiếu nhập hàng lỗi | quanlykho01 | mẫu 2: QC hàng trả QCTRA09 có 3 chai LỖI chưa nhập -> Thêm mới. |
| Phương án xử lý hàng lỗi | quanlykho01 | mẫu 1 và 2: 2 chai lỗi TP002 trong Kho hàng lỗi (từ QC QCTRA08) -> Thêm mới, mỗi phương án lấy 1 chai (tiêu hủy / tái xử lý). |
| Phiếu xuất kho thành phẩm | quanlykho01 | mẫu 1: đơn DH22 (24 chai) đã nhập kho thành phẩm, chờ xuất -> Thêm mới phiếu xuất. |
| Phiếu xuất kho thành phẩm | quanlykho01 | mẫu 2: đơn DH23 (24 chai) đã nhập kho thành phẩm, chờ xuất -> Thêm mới phiếu xuất. |
