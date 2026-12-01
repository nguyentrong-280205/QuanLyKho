# Kiểm thử PHP MVC · 29/11/2026

Kiểm thử dùng PHP độc lập 8.3.37 và MySQL Community Server 8.4.13.1 tạm trên Windows, với `quan_ly_kho_test` và marker riêng. Seed hư cấu được nạp riêng vào `quan_ly_kho_demo`. SQL Server, mã nguồn và container cũ vẫn có thể phục vụ qua runbook cũ.

| Hạng mục | Trạng thái | Kết quả |
| --- | --- | --- |
| Kiểm cú pháp, router, OpenAPI và hợp đồng request | PASS | PHP lint 118 tệp, 173 thao tác trong contract nguồn, xác thực tham số, quyền và JSON. |
| PHP và MySQL | PASS | `khoi_dong.bat`, health kết nối thật, nạp 81 bảng, 256 FK, 146 trigger và dữ liệu demo. |
| Xác thực | PASS | Mật khẩu Argon2id, hash PHC cũ, khóa tạm sau năm lần sai, xoay và thu hồi phiên, giới hạn idle/hard, cập nhật quyền, CSRF. |
| Giao diện | PASS | Edge tải ảnh/CSS/JS và login ở root và thư mục con. Đăng nhập và bảng đơn hàng từ MySQL trên trình duyệt. |
| Luồng chứng từ | PASS | Đơn hàng → KHSX → duyệt mua → QC → nhập nguyên liệu → giữ và xuất tồn → QC thành phẩm → nhập thành phẩm → tự hoàn thành kế hoạch → giao hàng → tiếp nhận và QC hàng trả. |
| Xử lý hàng lỗi và hàng chưa định danh | PASS | Nhận cách ly, định danh dựa trên chứng từ giao và bằng chứng, QC không đạt, ghi sổ hàng lỗi, duyệt và ghi sổ xử lý tiêu hủy. |
| Kiểm kê và điều chỉnh | PASS | Khóa phạm vi, nộp đếm, chặn xác nhận khi cần đếm lại, đếm bởi người khác, lưu và đọc bằng chứng, xác minh và duyệt điều chỉnh. |
| Báo cáo, lọc và phân trang | PASS | 53 route GET danh sách/lookup có phản hồi theo contract, báo cáo tồn, biến động, hạn dùng, chênh lệch, lọc theo ngày và cấu hình ngưỡng cảnh báo. |
| Cạnh tranh và rollback | PASS | Hai tiến trình PHP gửi song song cùng idempotency key và chỉ tạo một đơn. Sau khi lỗi ở dòng thứ hai, có thể gửi lại cùng key với dữ liệu hợp lệ. Kiểm tra xung đột key, giá nháp và xóa đúng bản nháp. |
| Nhập và đối soát bản sao thử | PASS | MySQL mới nhận 680 dòng hư cấu, khớp hash/count/FK/tổng tồn theo nhóm và tệp bằng chứng. Yêu cầu nạp lại vào đích đã có dữ liệu bị từ chối. |
| Sao lưu và nhập dữ liệu SQL Server đang dùng | BLOCKED | Duyệt tự động từ chối thao tác sao chép bằng chứng dự án vào bản sao cục bộ. Phần này cần xác nhận cho phép chuyển dữ liệu hiện hữu và bằng chứng. |
| Toàn bộ bộ ca của 29 UC và nghiệm thu | NOT RUN | Các ca ngoại lệ riêng như tranh chấp nhiều tác nhân trên cùng kho, giữ tồn hết hạn, truy nguồn tái xử lý nhiều vòng, đối chiếu từng màn hình và quy trình khôi phục production còn phải kiểm riêng. |

Khi kiểm thử thực tế, đã sửa đệ quy chuyển DTO ở lookup, xử lý phương thức chuỗi tùy chọn, và nhận diện bảng con sở hữu bằng metadata MySQL trên Windows. Các bước lỗi tương ứng đã chạy lại.

Các lệnh lặp lại kiểm tra cơ bản gồm `php tests/giao_dien.php`, `php tests/hop_dong.php`, `php tests/bang_chung.php`, `php tests/xac_thuc.php`, `php tests/nghiep_vu.php`. Chế độ `--mysql` của hai bài kiểm tra sau cần database test, user `warehouse_test_app`, marker và endpoint khớp cấu hình. Để chạy nghiệp vụ với fixture, tạo SQL từ `php database/tao_mat_khau_mau.php --test`, nạp vào test DB trống đã có marker, đặt `WMS_TEST_DEMO_PASSWORD` bằng mật khẩu trong hướng dẫn riêng mà công cụ tạo.

## Apache XAMPP local

`httpd -t` và nạp lại Apache đang chạy đều đạt. `/quan-ly-kho/`, trang đăng nhập, URL trực tiếp `/orders` và JavaScript trả 200. API kiểm phiên trả 401 khi chưa có cookie. API đăng nhập nhận đúng origin và trả 422 khi thiếu trường. Yêu cầu truy cập `.env` và router CLI bị chặn. Health trả 503 vì máy local chưa cấu hình `.env` cho MySQL 8.4. Phần kiểm thử MySQL bên trên dùng máy chủ kiểm thử riêng.

## Kết nối SQL Server HTTT01

| Kiểm tra | Kết quả |
| --- | --- |
| PDO_SQLSRV với database `kho` qua Shared Memory | PASS với kết nối kiểm tra chỉ đọc. Phân trang, tiếng Việt, DECIMAL, BIGINT, BIT, UTC, metadata khóa ngoại và phạm vi kho. |
| Truy vấn nghiệp vụ SQL Server | PASS tra cứu tồn với 20 dòng khả dụng của kho, sổ biến động 60 dòng, lọc ngày, OUTER APPLY và CTE truy nguồn kế hoạch. |
| Mã ID từ INSERT OUTPUT | PASS trên biến bảng riêng của phiên kiểm tra SQL Server. |
| Hồi quy MySQL và HTTP contract | PASS xác thực trên database test đã xác minh, rollback, idempotency, giá bản nháp và xóa bản nháp. Kiểm tra hợp đồng 173 thao tác vẫn đạt. |
| Apache dùng tài khoản ứng dụng tại HTTT01/kho | PASS. Health và trang đăng nhập trả 200. PDO dùng `kho_php_app` đúng instance/database, đọc được tồn kho và sổ biến động. Đã xác minh quyền đọc và quyền ghi theo bảng, gồm quyền ghi nhật ký và cập nhật bộ đếm đăng nhập. Kiểm tra trên `kho` chỉ đọc. |
