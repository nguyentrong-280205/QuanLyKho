# Hướng dẫn test theo từng UC

Mỗi UC một file `ucNN.html` (mở bằng trình duyệt), gồm: tài khoản đăng nhập theo từng bước, dữ liệu cần chuẩn bị và các bước test T01…Tnn trên giao diện.

| UC | Tên | Hướng dẫn | Dữ liệu sinh sẵn |
|---|---|---|---|
| UC06 | Tra cứu dữ liệu kho | [uc06.html](uc06.html) | `python database/nap_du_lieu_uc06.py` |
| UC07 | Lập biên bản kiểm kê | [uc07.html](uc07.html) | `python database/nap_du_lieu_uc07.py` |
| UC15 | Điều phối xuất kho | [uc15.html](uc15.html) | `python database/nap_du_lieu_uc15.py` |
| UC20 | Quản lý lô thành phẩm | [uc20.html](uc20.html) | `python database/nap_du_lieu_uc20.py` |
| UC23 | Xuất kho nguyên liệu | [uc23.html](uc23.html) | `python database/nap_du_lieu_uc23.py` |
| UC24 | Yêu cầu nhập thành phẩm | [uc24.html](uc24.html) | `python database/nap_du_lieu_uc24.py` |
| UC25 | Danh mục thành phẩm / quy cách | [uc25.html](uc25.html) | `python database/nap_du_lieu_uc20.py` (dùng chung UC20) |
| UC21 | Nhập kho nguyên liệu | [uc21.html](uc21.html) | `python database/nap_du_lieu_uc21.py` |
| UC22 | Lập yêu cầu xuất nguyên liệu | [uc22.html](uc22.html) | `python database/nap_du_lieu_uc22.py` |
| UC16 | Nhập kho thành phẩm | [uc16.html](uc16.html) | `python database/nap_du_lieu_uc16.py` |
| UC17 | Nhập kho hàng trả | [uc17.html](uc17.html) | `python database/nap_du_lieu_uc17.py` |
| UC18 | Xử lý hàng lỗi hoặc hàng trả | [uc18.html](uc18.html) | `python database/nap_du_lieu_uc18.py` |
| UC19 | Quản lý dữ liệu kho | [uc19.html](uc19.html) | `python database/nap_du_lieu_uc19.py` |
| UC11 | Đặt đơn hàng | [uc11.html](uc11.html) | `python database/nap_du_lieu_uc11.py` |
| UC12 | Xuất kho thành phẩm giao hàng | [uc12.html](uc12.html) | `python database/nap_du_lieu_uc12.py` |
| UC13 | Điều phối nhập kho | [uc13.html](uc13.html) | `python database/nap_du_lieu_uc13.py` |
| UC14 | Kiểm tra hàng trả về | [uc14.html](uc14.html) | `python database/nap_du_lieu_uc14.py` |

**Dữ liệu mẫu cho cả 29 UC (mỗi UC 2 mẫu) trên bản demo cổng 8090:** `py database/nap_du_lieu_29uc.py` (hoặc chỉ một số UC: `py database/nap_du_lieu_29uc.py UC12 UC08`). Danh sách mã chứng từ đã sinh: [du_lieu_mau_29uc.md](du_lieu_mau_29uc.md).

**Dữ liệu demo hiện hành: 5 đơn hàng ở 5 trạng thái + KHSX chờ duyệt** (`py database/nap_5_don_mau.py`), xem [du_lieu_mau_5_don.md](du_lieu_mau_5_don.md).

**Dữ liệu sẵn để test nút "Thêm mới" (QC thành phẩm/nguyên liệu/hàng trả, yêu cầu nhập TP, yêu cầu/phiếu xuất NL, phiếu nhập, xuất bán, trả hàng...):** `py database/nap_du_lieu_them_moi.py` (hoặc một luồng: `py database/nap_du_lieu_them_moi.py QC_TP`). Mã chứng từ nguồn: [du_lieu_mau_them_moi.md](du_lieu_mau_them_moi.md).

## Quy ước khi thêm UC mới
- Đặt tên `ucNN.html` (hai chữ số) trong thư mục này và thêm một dòng vào bảng trên.
- Mỗi bước ghi rõ tài khoản đăng nhập (mật khẩu chung `kho123456789`, xem `docs/luong_nghiep_vu_test_ui.md`).
- Nếu cần dữ liệu sinh sẵn, viết script `database/nap_du_lieu_ucNN.py` chạy được qua API và ghi tên script vào cột cuối.

## Nhật ký lỗi
Lỗi tìm thấy khi test từng UC được ghi ở [NHAT_KY_LOI.md](NHAT_KY_LOI.md).
