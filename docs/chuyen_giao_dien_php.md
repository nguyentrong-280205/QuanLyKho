# Chuyển giao diện sang PHP View

Apache tại http://localhost/quanLyKho phục vụ HTML từ PHP. Controller gọi các thao tác nghiệp vụ ngay trong tiến trình PHP, rồi chuyển kết quả sang View. Form GET xử lý tìm kiếm, lọc và phân trang. Form POST gửi vào cùng cơ chế xác thực, phân quyền, scope, kiểm dữ liệu, khóa phiên bản, idempotency, audit và giao dịch mà API đang dùng. Kết nối vận hành dùng PDO_SQLSRV trên HTTT01/kho.

- View riêng phục vụ đăng nhập, trang chủ, tổng quan kho, tra cứu tồn và sổ biến động, báo cáo, danh mục nguyên liệu và tài liệu API.
- View danh sách, chi tiết và biểu mẫu dùng chung cho 27 đường dẫn nghiệp vụ về thành phẩm, đơn hàng, kế hoạch, phân công, mua hàng, QC, nhập xuất, giao hàng, xử lý hàng trả, kiểm kê, lô và vị trí. Màn hình quản trị người dùng vốn chỉ có placeholder, không có quyền hoặc API quản trị trong hợp đồng hiện hành.
- Gợi ý lô xuất, bối cảnh lập kế hoạch và gợi ý mua hàng lấy từ các endpoint đọc đã có. Tệp đính kèm vào handler bằng chứng, giữ giới hạn dung lượng và quyền tải xuống. Điểm nhập và hiện trường từ danh mục được đưa vào các form HTML, phần chọn nâng cao vẫn dựa vào thao tác đọc của server.
- JavaScript React và Swagger UI cũ lưu ngoài dự án tại thư mục ban-build-trinh-duyet trong bản lưu mã Node.js. Giữ CSS và hình ảnh tĩnh. Tài liệu /docs render bằng PHP và hợp đồng vẫn có tại /api/v1/openapi.json. Các tệp dữ liệu và migration lịch sử vẫn phục vụ khôi phục.

## Kiểm thử

| Kiểm tra | Trạng thái |
| --- | --- |
| PHP lint, kiểm tra giao diện và quyền cấu trúc route, hợp đồng, bằng chứng và xác thực không ghi SQL | PASS |
| Apache XAMPP, PHP 8.2.12, HTTP /quanLyKho và /quanLyKho/, tài nguyên, /docs và /health | PASS |
| PDO_SQLSRV kết nối HTTT01/kho, 81 bảng và 256 khóa ngoại nhìn thấy qua tài khoản ứng dụng | PASS |
| Đăng ký 173 thao tác API theo hợp đồng; 29 UC trong danh mục | PASS |
| 27 đường dẫn danh sách và render 111 biểu mẫu theo quyền hiện có, chỉ đọc trên SQL Server | PASS tại tầng Controller → SQL Server → View |
| Đối chiếu ảnh đăng nhập React/PHP tại 1366 px và 390 px | PASS về bố cục, font, ảnh và form |
| Đối chiếu toàn bộ màn hình sau đăng nhập, gồm modal và các thao tác tương tác chi tiết | NOT RUN. Các biểu mẫu nghiệp vụ mới có luồng điều hướng HTML và một số bước chọn riêng. |
| Gửi biểu mẫu hợp lệ và kiểm thử lưu, rollback, idempotency và cạnh tranh theo các UC | BLOCKED vì chưa có database quan_ly_kho_test với account, endpoint và marker đã xác minh. |

Chỉ dùng truy vấn đọc trong lần kiểm tra với dữ liệu thật. Cần kiểm thử ghi trên SQL Server test trước khi nghiệm thu tương đương nghiệp vụ.
