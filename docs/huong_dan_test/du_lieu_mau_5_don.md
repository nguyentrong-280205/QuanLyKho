# Bộ dữ liệu mẫu gọn: 5 đơn hàng ở 5 trạng thái (+ việc của nhân viên kho)

Trạng thái hiện hành của bản demo http://127.0.0.1:8090 (DB `kho_docker`) từ 08/12/2026. Mật khẩu mọi tài khoản: `kho123456789`.
Sinh bởi `py database/nap_5_don_mau.py` (đi qua API đúng quy trình), sau khi gỡ toàn bộ chứng từ về mốc 05/12/2026 14:49 (chỉ giữ danh mục và tồn nguyên liệu đầu kỳ KK01).

| Đơn | Trạng thái | Chứng từ kèm theo | Test |
|---|---|---|---|
| DH01 | Nháp | — | khach01: Sửa đơn nháp / Đặt hàng / Xóa |
| DH02 | Chờ xác nhận | — | giamdoc01: Xác nhận / Từ chối |
| DH03 | Đã xác nhận | **KHSX01 chờ duyệt** | giamdoc01: Duyệt / Từ chối kế hoạch sản xuất |
| DH04 | Đang giao | KHSX02 (hoàn thành), phiếu xuất PX02, đợt giao GH24 | truongthinh, nguyentrong, vuthinh: Xác nhận giao thành công |
| DH05 | Đã giao | KHSX03 (hoàn thành), phiếu xuất PX04, đợt giao GH25 | khach01: Lập yêu cầu trả hàng |

Tồn Kho thành phẩm (nhập đầu kỳ qua phiên kiểm kê KK02): TP001 166, TP002 120, TP003 48, TP004 90.
Tồn Kho nguyên liệu: mức đầu kỳ KK01.

Các luồng phía sau (QC, nhập/xuất kho, mua hàng, trả hàng...) không còn phiếu nguồn sẵn. Cần thì nạp riêng luồng đó bằng
`py database/nap_du_lieu_them_moi.py <LUỒNG>` (mỗi luồng sinh thêm đơn hàng), xem [du_lieu_mau_them_moi.md](du_lieu_mau_them_moi.md).

Bản sao lưu trước khi gỡ: `backup_db/kho_docker_demo_truoc_rut_con_5_don_20261208.sql` (thư mục `tổng hợp code`).

## Việc của nhân viên kho (truongthinh, nguyentrong, vuthinh) — nạp thêm 08/12/2026

Sinh bởi `py database/nap_viec_nhan_vien.py`, thêm 4 đơn DH06–DH09 (đã xác nhận) làm nguồn. Mỗi phiếu giao cho cả ba nhân viên `truongthinh`, `nguyentrong`, `vuthinh`: đăng nhập tài khoản nào cũng thấy đủ việc, số việc hiện trên menu.
Một người ghi sổ/tiếp nhận xong thì phiếu rời khỏi hàng việc của cả ba.

| Menu | Dữ liệu chờ nhân viên |
|---|---|
| Nhập kho > Thành phẩm | PN03, PN04 (mỗi phiếu 24 chai TP002, KHSX04) chờ ghi sổ |
| Nhập kho > Nguyên liệu | PN05, PN06 (mỗi phiếu 9 kg Hương bạc hà, đợt giao GN01, GN02) chờ ghi sổ |
| Giao NL từ NCC | Đơn mua DMNL01 (KHSX05) đã duyệt 40 kg, đã giao 20 kg, còn 20 kg -> Thêm mới đợt giao |
| Xuất kho > Nguyên liệu | PX06 (yêu cầu YCX04, KHSX06) chờ "Tiếp nhận phiếu" |
| Xuất kho > Thành phẩm | PX08, PX09 (mỗi phiếu 24 chai, đơn DH09) chờ ghi sổ |
| Giao hàng | Đợt giao của DH04 chờ xác nhận giao thành công |

**Phiếu xuất (PX06, PX08, PX09) giữ tồn tối đa 2 giờ.** Quá hạn thì phiếu chuyển "Hết hạn giữ tồn"; nạp lại bằng
`py database/nap_viec_nhan_vien.py XUAT_NL XUAT_TP` (sinh thêm đơn mới). Đã dùng hết luồng nào thì nạp lại riêng luồng đó (`NHAP_TP`, `MUA`).
Bản sao lưu trạng thái chỉ có 5 đơn: `backup_db/kho_docker_demo_5_don_20261208.sql`.
