# Nhật ký lỗi khi test từng UC

Mỗi dòng: mã lỗi, UC, mức độ, mô tả, cách tái hiện, trạng thái. Mức độ: **Nhỏ** (hiển thị/tiện dụng), **Vừa** (sai hành vi nhưng có cách vòng), **Nặng** (sai số liệu/bảo mật).

| Mã | UC | Mức | Mô tả | Tái hiện | Trạng thái |
|---|---|---|---|---|---|
| UC06-L01 | UC06 | Nhỏ | Tham số sai (page=abc, ngày sai định dạng) hiện thông báo tiếng Anh "Invalid request" | `/inventory?page=abc` ; `/inventory?view=ledger&from=06/12/2026` | Mở |
| UC06-L02 | UC06 | Nhỏ | Trang vượt tổng số trang vẫn hiện "Trang 999 / 4" và "Không có dữ liệu" thay vì chuyển về trang cuối | `/inventory?page=999` | Mở |
| UC06-L03 | UC06 | Nhỏ | API không cắt khoảng trắng đầu/cuối của `q` (web có cắt) → kết quả khác nhau giữa hai kênh | `GET /api/v1/inventory?q=%20LO-...%20` trả 0 dòng | Mở |
| UC06-L04 | UC06 | Vừa | Nguyên liệu tạo với điều kiện bảo quản không nhập được vào vị trí không có quy tắc bảo quản; lỗi `STORAGE_CONDITION_MISMATCH` chỉ xuất hiện muộn lúc duyệt điều chỉnh kiểm kê | Tạo nguyên liệu `storageCondition='Khô'`, kiểm kê vị trí id 1, duyệt điều chỉnh | Mở |
| UC06-L05 | UC06 | Nhỏ | API `/inventory?status=ACTIVE` trả 0 dòng dù có dữ liệu; ý nghĩa tham số `status` không rõ | `GET /api/v1/inventory?status=ACTIVE` | Cần xác minh |
| UC07-L01 | UC07 | Nhỏ | "Dự kiến chốt" sai định dạng hoặc chuỗi rỗng (API) báo "Invalid request" bằng tiếng Anh | `POST /stocktakes` với `plannedCutoff:"abc"` | Mở |
| UC07-L02 | UC07 | Nhỏ | Đếm thiếu lô, hoặc đánh dấu vị trí có tồn là "trống", vẫn lưu/gửi được không cảnh báo; chỉ lộ chênh lệch ở bước xác nhận | Đếm vị trí A chỉ lô 1 + gửi | Cần xác nhận |
| UC20-L01 | UC20 | Nhỏ | API cho tự gửi mã lô (LOT-TP-T01 được lưu) dù mã lô phải tự sinh | `POST /product-lots` kèm `code` | Cần xác nhận |
| UC20-L02 | UC20 | Nhỏ | HSD không giới hạn trên (2100, 9999-12-31 được lưu), không cảnh báo khi vượt HSD mặc định SKU | `POST /product-lots` expiresOn=9999-12-31 | Mở |
| UC21-L01 | UC21 | Nhỏ | Chọn trùng nhân viên hai lần vẫn lập được phiếu nhập NL (tự gộp) | `POST /receipts` staffIds [17,17] | Mở |
| UC21-L02 | UC21 | Nhỏ | Vị trí có quy tắc bảo quản vẫn nhận NL không khai điều kiện bảo quản | Đặt storage_rule=Lạnh cho vị trí, lập phiếu NL không điều kiện | Cần xác nhận |
| UC22-L01 | UC22 | Ghi chú | Đề T04 "PO duyệt 22 kg" không thể tạo: PO bị chặn khi vượt nhu cầu thiếu 20 kg (PURCHASE_QUOTA_EXCEEDED) | `POST /purchases` quantity 22 | Ghi chú |
| UC22-L02 | UC22 | Nhỏ | Quản lý kho gọi `GET /material-requests` nhận 403 chung chung, không chỉ ra màn hình thay thế | `GET /material-requests` bằng quanlykho01 | Mở |
| UC23-L01 | UC23 | Nhỏ | Tiếp nhận phiếu giữ chỗ đã hết hạn báo STALE_VERSION chung chung, không nói rõ hạn giữ đã hết | Đặt expires_at quá khứ rồi post-material | Mở |
| UC23-L02 | UC23 | Nhỏ | Yêu cầu cấp đã chuyển Đang cấp (sau phiếu 20/50 hoàn thành) không lập được phiếu 30 kg còn lại (INVALID_STATE) | Lập phiếu 20 kg, tiếp nhận, rồi lập phiếu 30 kg | Cần xác nhận |
| UC24-L01 | UC24 | Nhỏ | Số lượng âm/chữ báo "Invalid request" tiếng Anh | `POST /product-requests` quantityCompletedBase=abc | Mở |
| UC25-L01 | UC25 | Ghi chú | Không có tài khoản demo chỉ-đọc danh mục thành phẩm; T08 chỉ kiểm được nhánh bị chặn | Đăng nhập các tài khoản khác quanlykho01 | Ghi chú |
| UC25-L02 | UC25 | Nhỏ | shelfLifeDays không có giới hạn trên (100000 được lưu); giá bán 0 được lưu | `POST /products` shelfLifeDays=100000 | Mở |
| UC25-L03 | UC25 | Nhỏ | Tạo SKU không có quy cách đơn vị cơ sở; revision nhảy cóc (v1 → v5) được chấp nhận | `POST /products` chỉ có CARTON; `PUT` revision 5 | Mở |
| UC25-L04 | UC25 | Nhỏ | Mã SKU chữ thường được lưu nguyên văn | `POST /products` code=tp-test-f-xxxx | Mở |
| UC15-L01 | UC15 | Nhỏ | Giải phóng giữ tồn lần hai vẫn trả 200, không báo đã giải phóng | POST /issues/{id}/release-reservations hai lần | Mở |
| UC15-L02 | UC15 | Nhỏ | Lô QUARANTINE báo "chỉ còn 0 khả dụng" thay vì nêu lý do cách ly | Lập phiếu chọn lô cách ly rồi xác nhận | Mở |
| UC15-L03 | UC15 | Ghi chú | T05 chỉ kiểm tuần tự, chưa tranh chấp song song thật | Hai tab xác nhận đồng thời | Ghi chú |
| UC17-L01 | UC17 | Cần xác nhận | Phiếu RETURN tạo được ở kho thành phẩm khác kho tiếp nhận nguồn | Lập phiếu RETURN chọn kho DEMO-KB | Mở |
| UC18-L01 | UC18 | Ghi chú | T03 maker-checker không test được bằng vai trò: không actor nào vừa lập vừa duyệt (quản lý kho duyệt trả 403) | Thử duyệt bằng quanlykho01 | Mở |
| UC19-L01 | UC19 | Nhỏ | Sức chứa kho = 0 được chấp nhận | Tạo kho sức chứa 0 | Mở |
| UC19-L02 | UC19 | Nhỏ | Sức chứa vị trí lớn hơn sức chứa kho vẫn được chấp nhận | Vị trí 7000 trong kho 6000 | Mở |
| UC19-L03 | UC19 | Nhỏ | Sức chứa vị trí = 0 được chấp nhận | Tạo vị trí sức chứa 0 | Mở |
| UC21-L03 | UC21 | Vừa | Khóa kiểm kê tự hết hạn sau 1 giờ kể từ lúc chốt số liệu, kể cả khi phiên đã gửi số đếm và đang chờ xác nhận; sau đó phiếu nhập vào vị trí ghi sổ được, phiên thành Hết hiệu lực không cảnh báo | Chốt số liệu, đặt `KhoaViTriKiemKe.expires_at` quá khứ, ghi sổ phiếu nhập NL vào vị trí đó | Chờ quyết định cách sửa |
| UC21-L04 | UC21 | Ghi chú | Phiên kiểm kê mới tạo (Nháp, chưa chốt số liệu) chưa khóa vị trí; phiếu vẫn ghi sổ được | Tạo phiên, chưa bấm Chốt, ghi sổ phiếu vào vị trí | Chờ xác nhận quy tắc |
| UC21-L05 | UC21 | Cần xác nhận | Người dùng báo nhập 2 đợt 25 kg cùng lô, cùng VT lớn nhưng tồn chỉ +25; test API 4 cách đều cộng đúng (25 → 50) | Chưa tái hiện; cần mã phiếu và nơi thấy "+25" | Cần thêm thông tin |
| UC22-L03 | UC22 | Nhỏ | Cột "Nhu cầu theo kế hoạch sản xuất" là dòng chữ chốt lúc duyệt KHSX ("cần 50, thiếu 50"), không trừ số đã đặt; số còn lại nằm ở trường khác không hiển thị | Thiếu 50, PO 30 + PO 20, xem chi tiết PO | Chờ quyết định cách sửa |
| UC22-L04 | UC22 | Vừa | Tạo và gửi PO không tính PO chờ duyệt: thiếu 50 kg, PO 30 và 20 còn chờ duyệt vẫn tạo/gửi thêm được PO 1 kg (tổng 51); chỉ bị chặn `PURCHASE_QUOTA_EXCEEDED` khi duyệt | Tạo 3 PO CHO_DUYET rồi duyệt PO 1 kg | Chờ quyết định cách sửa |
