# Chuyển đổi PHP MVC · 29/11/2026

Ứng dụng PHP dùng public/index.php để xử lý HTTP, middleware giữ hợp đồng API và quyền, controller gọi service/model, model dùng PDO MySQL. Các mô-đun nghiệp vụ được chuyển từ mã nguồn Express theo từng miền để đối chiếu. `app/helpers/ban_do_nghiep_vu.php` liên kết mô-đun PHP hiện hành với tên mô-đun nguồn. Mã PHP gọi trực tiếp PDO và có lớp tương thích nhỏ để giữ hành vi thiếu trường, chuỗi ID, số thập phân và các câu truy vấn khóa. Các tác vụ nhập/xuất và duyệt dùng transaction InnoDB, khóa dòng, phiên bản và idempotency, cùng nhật ký ghi trong transaction.

- View PHP nạp CSS/ảnh/JavaScript trình duyệt đã đóng gói từ giao diện hiện có. React chỉ chạy ở trình duyệt. Cách đóng gói này giữ các trang, modal, biểu đồ và hành vi cũ, còn PHP phục vụ view và API cùng origin.
- Phiên xác thực tiếp tục dùng cookie opaque HttpOnly, hash token trong CSDL, CSRF, RBAC, scope kho/xưởng đã được cấp. Hash Argon2id cũ được xác minh bằng `password_verify()` sau khi chuẩn hóa thứ tự tham số PHC trong bộ nhớ.
- DDL MySQL dùng InnoDB, UTF-8, khóa ngoại, cột sinh và DECIMAL chính xác. Công cụ chuyển dữ liệu đối chiếu từng bảng và tổng tồn. [Hướng dẫn CSDL](co_so_du_lieu.md).
- Mã Express, mã nguồn React và cấu hình Docker chạy ứng dụng cũ đã được đưa ra khỏi dự án. PHP phục vụ giao diện đã đóng gói trong `public/assets/`. Tám migration SQL Server dùng để đối chiếu schema nằm trong `database/sqlserver/migrations/`.

Route `/users` vẫn là trang giới thiệu mẫu của giao diện cũ. Phạm vi tài khoản hiện hành gồm đăng nhập, vai trò, quyền và dữ liệu được cấp qua các bảng phân quyền.

Xem [báo cáo kiểm thử](bao_cao_kiem_thu.md) để biết mức độ kiểm chứng. Các nghiệp vụ đã chạy tập trung trên MySQL 8.4 riêng. Nghiệm thu toàn bộ 29 UC và cutover dữ liệu thật vẫn mở.
