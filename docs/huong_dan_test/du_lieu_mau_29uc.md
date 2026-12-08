# Dữ liệu mẫu cho 29 UC

> **Trạng thái hiện hành (08/12/2026): chỉ còn 5 đơn mẫu**, xem [du_lieu_mau_5_don.md](du_lieu_mau_5_don.md). Các mục bên dưới là lịch sử.

Sinh bởi `py database/nap_du_lieu_29uc.py`, đi qua API theo đúng quy trình nghiệp vụ, trên bản demo http://127.0.0.1:8090 (DB `kho_docker`).
Mật khẩu mọi tài khoản: `kho123456789`. Mỗi UC có 2 mẫu; mọi bản ghi mang nhãn "Dữ liệu mẫu UCxx" (địa chỉ giao, ghi chú, tên vị trí).
Thành phẩm dùng cho các chuỗi sản xuất: TP002 – Nước ngọt Cola chai PET 500ml (1 thùng = 24 chai), xưởng XSX002.

**Dữ liệu có thời hạn:** UC12 mẫu 1a/2a giữ tồn tối đa 2 giờ; UC08, UC09 khóa kiểm kê tối đa 4 giờ. Quá hạn thì nạp lại riêng UC đó:
`py database/nap_du_lieu_29uc.py UC12` (hoặc `UC08`, `UC09`). Dữ liệu đã dùng khi test cũng nạp lại theo cách này; mỗi lần chạy thêm một mục "Lần nạp" ở cuối file.

## Trạng thái hiện tại (08/12/2026): đã gỡ toàn bộ dữ liệu mẫu

Theo yêu cầu, toàn bộ dữ liệu của "Lần nạp" bên dưới đã bị xóa khỏi `kho_docker` (bản demo 8090). Các mã trong bảng đó không còn tồn tại.
Bản sao lưu trước khi xóa: `backup_db/kho_docker_demo_truoc_xoa_du_lieu_mau_20261208.sql` (thư mục `tổng hợp code`).

Dữ liệu còn lại:
- Danh mục thành phẩm chỉ còn 4 SKU: TP001, TP002, TP003, TP004.
- Đơn hàng: DH01–DH05 (DH03 đã giao, DH05 là bản nháp).
- Tồn Kho thành phẩm tại VITRi-TP-A:
  - TP001: 166 chai (2 lô);
  - TP002: 120 chai, lô LO-TP-TP002-3-01;
  - TP003: 48 chai, lô LO-TP-TP003-4-01;
  - TP004: 90 chai.
  - Tồn của TP002 và TP003 được nhập qua phiên kiểm kê KK03.
- Trang Tồn kho mặc định hiển thị tab "Tồn theo thành phẩm", mỗi SKU một dòng. Tab "Tồn theo lô/vị trí" xem chi tiết từng lô.

Dữ liệu sẵn cho các nút "Thêm mới" (nạp sau, ngày 08/12/2026) xem [du_lieu_mau_them_moi.md](du_lieu_mau_them_moi.md); từ đó đơn hàng tăng lên DH01–DH23.

Muốn có lại dữ liệu cho một UC, chỉ nạp riêng UC đó, ví dụ `py database/nap_du_lieu_29uc.py UC12`.
Không chạy toàn bộ 29 UC nếu không cần: lệnh đó sinh lại hàng chục đơn hàng, KHSX và lô thành phẩm.

## Lần nạp 08/12/2026 14:03–14:10 (http://127.0.0.1:8090) — ĐÃ GỠ

| UC | Tài khoản test | Dữ liệu mẫu |
|---|---|---|
| UC01 | mọi tài khoản | mẫu 1: khach01 (đang hoạt động, đăng nhập thành công).<br>mẫu 2: test (đang KHÓA, đăng nhập bị từ chối). |
| UC02 | kehoach01 | mẫu 1: đơn DH06 đã xác nhận, chưa có KHSX -> Kế hoạch sản xuất > Thêm mới, chọn đơn này.<br>mẫu 2: đơn DH07 (như trên). |
| UC03 | giamdoc01 | mẫu 1: KHSX04 (đơn DH08) chờ duyệt, ĐỦ nguyên vật liệu.<br>mẫu 2: KHSX05 (đơn DH09) chờ duyệt, THIẾU 20 kg Hương bạc hà (duyệt -> chuyển mua hàng, hoặc từ chối). |
| UC04 | qc01 | mẫu 1: yêu cầu nhập TP YCN02 (24 chai, lô LO-TP-TP002-3-03, KHSX12) chờ QC -> QC thành phẩm > Thêm mới.<br>mẫu 2: YCN03 (24 chai, lô LO-TP-TP002-3-04, KHSX13). |
| UC05 | quanlykho01 / giamdoc01 | mẫu 1: ngưỡng cảnh báo TP002 tại Kho thành phẩm: tồn thấp < 1000, sắp hết hạn trong 200 ngày, chậm luân chuyển 7 ngày.<br>mẫu 2: ngưỡng cảnh báo NVL013 – Hương Cola tại Kho nguyên liệu: tồn thấp < 50 (đang ~20 kg -> có cảnh báo). Xem Báo cáo > Cảnh báo. |
| UC06 | quanlykho01 | mẫu 1: lô LO-TP-TP002-3-21 có 24 chai tại kho thành phẩm (phiếu nhập PN24) -> tra cứu tồn/sổ biến động theo mã lô.<br>mẫu 2: lô LO-TP-TP002-3-22 (phiếu nhập PN25). |
| UC07 | quanlykho01, kiemke01, kiemke02 | mẫu 1: phiên kiểm kê KK04 (vị trí VT-MAU-UC07-1-8624, lô LO-TP-TP002-3-23, hệ thống 24 chai), hội đồng kiemke01 + kiemke02 -> quanlykho01 chốt số liệu, hội đồng ghi lượt đếm.<br>mẫu 2: KK05 (vị trí VT-MAU-UC07-2-8624). |
| UC08 | quanlykho01 | mẫu 1: phiên KK06 (vị trí VT-MAU-UC08-1-8624) đếm thiếu 2 chai, chênh lệch CHỜ XÁC MINH.<br>mẫu 2: KK07 (VT-MAU-UC08-2-8624) đếm thiếu 4 chai. Hết hạn sau 4 giờ. |
| UC09 | giamdoc01 | mẫu 1: phiên KK08 (VT-MAU-UC09-1-8624) thiếu 1 chai, đề nghị điều chỉnh tồn CHỜ GIÁM ĐỐC DUYỆT.<br>mẫu 2: KK09 (VT-MAU-UC09-2-8624) thiếu 2 chai. Hết hạn sau 4 giờ. |
| UC10 | quanlykho01 | mẫu 1: nguyên liệu NVL-MAU-UC10-1-CC0D – Bột cacao (chưa có chứng từ).<br>mẫu 2: NVL-MAU-UC10-2-CC0D – Hương vani. Xem/sửa/khóa trong Nguyên liệu. |
| UC11 | khach01, giamdoc01 | mẫu 1: đơn NHÁP DH10 (khach01 sửa/Đặt hàng); đơn DH11 CHỜ XÁC NHẬN 2 thùng (giamdoc01 xác nhận/từ chối).<br>mẫu 2: đơn NHÁP DH12; đơn DH13 CHỜ XÁC NHẬN. |
| UC12 | truongthinh | mẫu 1: phiếu xuất bán PX12 (đơn DH35) CHỜ GHI SỔ (giữ tồn 2 giờ); phiếu PX14 đã ghi sổ, đợt giao GH10 (đơn DH36) CHỜ XÁC NHẬN GIAO THÀNH CÔNG.<br>mẫu 2: PX16 (đơn DH37) CHỜ GHI SỔ; PX18 đã ghi sổ, đợt giao GH11 (đơn DH38) chờ xác nhận giao. |
| UC13 | quanlykho01 | mẫu 1: biên bản QC QCTP10 đạt 24 chai (lô LO-TP-TP002-3-05) chưa lập phiếu nhập -> Nhập kho thành phẩm > Thêm mới.<br>mẫu 2: QCTP11 (lô LO-TP-TP002-3-06). |
| UC14 | khach01, truongthinh, qc01 | mẫu 1: đơn DH39 ĐÃ GIAO, yêu cầu trả YCT01 (4 chai) CHỜ TIẾP NHẬN (truongthinh); tiếp nhận TNTH05 (4 chai) đang cách ly CHỜ QC hàng trả (qc01).<br>mẫu 2: đơn DH41, yêu cầu YCT03 chờ tiếp nhận; tiếp nhận TNTH06 chờ QC. Khách lập yêu cầu trả mới cho các đơn đã giao DH39–DH46. |
| UC15 | quanlykho01 | mẫu 1: đơn DH50 (24 chai) đã nhập kho thành phẩm (lô LO-TP-TP002-3-24), CHỜ LẬP PHIẾU XUẤT -> Xuất kho thành phẩm > Thêm mới.<br>mẫu 2: đơn DH51 (lô LO-TP-TP002-3-25). |
| UC16 | truongthinh | mẫu 1: phiếu nhập TP PN06 (24 chai, lô LO-TP-TP002-3-07) CHỜ GHI SỔ.<br>mẫu 2: PN07 (lô LO-TP-TP002-3-08). |
| UC17 | quanlykho01, truongthinh | mẫu 1: QC hàng trả QCTRA04 (đạt 3, lỗi 1, tiếp nhận TNTH07); phiếu nhập hàng trả PN17 2 chai CHỜ GHI SỔ; còn 1 chai đạt chưa lập phiếu.<br>mẫu 2: QCTRA05 (tiếp nhận TNTH08); phiếu PN19 2 chai chờ ghi sổ; còn 1 chai chưa lập phiếu. |
| UC18 | quanlykho01, giamdoc01 | mẫu 1: 8 chai lỗi tại kho hàng lỗi (QC QCTRA06); phương án XLHL03 tiêu hủy 4 chai CHỜ GIÁM ĐỐC DUYỆT; còn 4 chai để lập phương án mới.<br>mẫu 2: 8 chai lỗi (QC QCTRA07); phương án XLHL04 tái xử lý 4 chai ĐÃ DUYỆT, chờ thực hiện; còn 4 chai. |
| UC19 | quanlykho01 | mẫu 1: vị trí VT-MAU-UC19-1-CC0D (trống, đang hoạt động) -> sửa/khóa.<br>mẫu 2: VT-MAU-UC19-2-CC0D (đã khóa) -> mở khóa. |
| UC20 | quanlykho01 | mẫu 1: lô thành phẩm LO-TP-TP002-3-01 (chưa có tồn).<br>mẫu 2: LO-TP-TP002-3-02. Xem/sửa/khóa trong Lô thành phẩm. |
| UC21 | quanlykho01, truongthinh | mẫu 1: QC nguyên liệu QCNL08 (Hương bạc hà đạt 18 kg, loại 2 kg); phiếu nhập NL PN04 10 kg CHỜ GHI SỔ; còn 8 kg đạt chưa lập phiếu.<br>mẫu 2: QCNL09; phiếu PN05 10 kg chờ ghi sổ; còn 8 kg. |
| UC22 | xuong01 | mẫu 1: KHSX06 đã duyệt, đủ nguyên vật liệu, chưa có yêu cầu cấp -> Yêu cầu xuất nguyên liệu > Thêm mới.<br>mẫu 2: KHSX07. |
| UC23 | quanlykho01, truongthinh | mẫu 1: yêu cầu cấp NL YCX02 (KHSX08) đã gửi kho -> lập phiếu xuất nguyên liệu, giao truongthinh ghi sổ.<br>mẫu 2: YCX03 (KHSX09). |
| UC24 | xuong01 | mẫu 1: KHSX10, xưởng đã nhận đủ nguyên liệu -> Yêu cầu nhập thành phẩm > Thêm mới.<br>mẫu 2: KHSX11. |
| UC25 | quanlykho01 | mẫu 1: thành phẩm TP003 – Nước ngọt Cola chai PET 1.5L (chưa có tồn/chứng từ).<br>mẫu 2: TP004 – Nước ngọt cam lon 330ml (đang có tồn). Xem/sửa quy cách, giá, khóa/mở khóa; tạo SKU mới tự nhập trên giao diện. |
| UC26 | muahang01 | mẫu 1: KHSX17 đã duyệt, THIẾU 20 kg Hương bạc hà, chưa có đơn mua -> Đơn mua nguyên liệu > Thêm mới.<br>mẫu 2: KHSX18. |
| UC27 | giamdoc01 | mẫu 1: đơn mua DMNL03 (20 kg Hương bạc hà, KHSX19) CHỜ DUYỆT.<br>mẫu 2: DMNL04 (KHSX20). |
| UC29 | qc01 | mẫu 1: đợt giao NL GN03 (đơn mua DMNL05, 20 kg) CHỜ QC -> QC nguyên liệu > Thêm mới.<br>mẫu 2: GN04 (DMNL06). |
| UC30 | quanlykho01 | mẫu 1: lô nguyên liệu LO-HUONG-BAC-HA-DU-LIEU-M-25-01 (Hương bạc hà, HSD 180 ngày, chưa có tồn).<br>mẫu 2: LO-HUONG-BAC-HA-DU-LIEU-M-25-02 (HSD 360 ngày). |

Ghi chú:
- Nguyên liệu mẫu "Hương bạc hà (dữ liệu mẫu)" (mã NVL-MAU-BH) không có tồn ban đầu để tạo các KHSX thiếu cho luồng mua hàng.
- Nước đã xử lý (NVL012) được bổ sung 442 L qua phiên kiểm kê KK03 (đếm dư → xác minh → giám đốc duyệt), vì các KHSX có sẵn đã giữ chỗ gần hết lượng nước khả dụng.
- 08/12/2026: danh mục thành phẩm chỉ giữ 4 SKU TP001–TP004. Đã xóa hẳn 16 SKU không có chứng từ (TP005–TP016, TP333, 2 SKU mẫu UC25 cũ, SKU FS cũ) cùng quy cách, giá, định mức, lịch năng lực xưởng, hệ số chiếm chỗ của chúng. Đã xóa đơn dư DH24 và KHSX16 (sinh ra từ lần nạp lỗi). Các mã DH/KHSX còn lại giữ nguyên nên số thứ tự có thể bị nhảy (không có DH24, KHSX16).
