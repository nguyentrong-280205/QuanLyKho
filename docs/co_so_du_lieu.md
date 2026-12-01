# MySQL của bản PHP MVC

## Tạo cấu trúc mới

Nguồn chuyển đổi là tám migration SQL Server trong `database/sqlserver/migrations`. `database/cau_truc.sql` chứa 81 bảng nghiệp vụ InnoDB và 256 khóa ngoại. DDL dùng UTF-8 `utf8mb4`, giữ tên bảng/cột, khóa, mặc định, cột sinh và độ chính xác `DECIMAL(20,0)`, `(20,6)`, `(20,9)`, `(35,15)`. Mã định danh dùng collation nhị phân, văn bản mô tả dùng `utf8mb4_0900_ai_ci`. Các cột JSON lưu nguyên chuỗi `LONGTEXT` và kiểm JSON object/array để giữ nội dung lịch sử. Phiên kết nối dùng UTC, ngày nghiệp vụ theo Việt Nam.

MySQL dùng `AUTO_INCREMENT` cho cột `IDENTITY`. Trigger sau `INSERT`/`UPDATE` kiểm các điều kiện gốc có tham chiếu cột tự tăng vì CHECK của MySQL giới hạn trường này. MySQL `UNIQUE` cho phép nhiều `NULL`, tương ứng các unique index chỉ áp dụng khóa khác `NULL` trong nguồn. Khóa ngoại dùng hành vi giới hạn mặc định khi sửa hoặc xóa bản ghi cha. [CHECK constraints](https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html) · [Foreign key constraints](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html)

DBA chạy `CREATE DATABASE quan_ly_kho CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;` trên MySQL Community Server 8.4 độc lập. Sau đó dùng tài khoản migration có quyền DDL, index, FK và trigger. Hãy nhập schema trên một database mới, trước khi chạy ứng dụng.

```powershell
cmd /d /c 'mysql -h 127.0.0.1 -u wms_migration -p --default-character-set=utf8mb4 quan_ly_kho < database\cau_truc.sql'
```

Tài khoản runtime `wms_user` do DBA provision riêng với các quyền `SELECT`, `INSERT`, `UPDATE`, `DELETE` giới hạn ở database ứng dụng. Tài khoản tạo trigger cần tiếp tục có quyền theo MySQL vì trigger chạy theo quyền của `DEFINER`. Với hosting bật binary log, kiểm tra quyền tạo trigger trước khi nhập schema. MySQL xác nhận DDL theo từng câu. Nếu một lệnh thất bại, hãy kiểm tra lỗi trước khi thử lại trên database trống. [CREATE TRIGGER](https://dev.mysql.com/doc/refman/8.4/en/create-trigger.html)

`database/tao_cau_truc.php` tái tạo DDL trên từ bản nguồn trong repository. Chế độ `--manifest` xuất cấu trúc dùng bởi công cụ import. Cả hai chế độ chỉ đọc tệp nguồn và kiểm tra đồ thị bảng/FK trước khi xuất ra stdout.

## Sao lưu và chuyển dữ liệu hiện hữu

1. Chọn đích mới, nạp schema, giữ ứng dụng PHP dừng. Xác định SQL Server nguồn đang chứa `warehouse_db`. Tắt luồng ghi của ứng dụng cũ trong thời gian chốt dữ liệu để tránh chứng từ mới xuất hiện sau khi sao lưu. Có thể giữ thêm bản sao `.bak` của SQL Server bằng quy trình DBA đang dùng. Công cụ bên dưới tạo một bản sao logic dùng được độc lập với máy chủ nguồn.
2. Cấp thông tin kết nối trong biến môi trường của phiên PowerShell. `SOURCE_SQLSERVER_SERVER` là endpoint, ví dụ `127.0.0.1,14330` với Docker local. `SOURCE_SQLSERVER_EXPECTED_NAME` phải trùng `SERVERPROPERTY('ServerName')`. Dùng account nguồn chỉ đọc qua `SOURCE_SQLSERVER_USER` và `SOURCE_SQLSERVER_PASSWORD`. Khi nguồn dùng chứng chỉ tự ký trên loopback, cấu hình `SOURCE_SQLSERVER_TRUST_CERTIFICATE=1` nếu đã xác minh endpoint. PHP CLI dùng thêm extension `pdo_sqlsrv` cho bước xuất.
3. Nếu có dòng `BangChung`, trỏ `SOURCE_EVIDENCE_DIR` tới thư mục nguồn chứa các tệp theo `storage_key`. Với Docker, cần bản sao chỉ đọc của thư mục `uploads/evidence` từ đúng volume. Với bản Windows cũ, mặc định là `backend/uploads/evidence`. Bản sao SQL và tệp đính kèm được đối chiếu cùng phiên đọc. Công cụ kiểm migration, cột, FK đang hiệu lực và yêu cầu xử lý riêng nếu nguồn có view, procedure, function hoặc trigger ngoài schema đã chuyển.
4. Khai báo `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` cho đích MySQL. Công cụ đọc biến môi trường của tiến trình CLI. Dùng tài khoản migration có quyền nhập, đọc và `ALTER` tại đích để phục hồi bộ đếm ID vượt các dòng hiện hữu, nếu nguồn từng xóa ID cao hơn. Giữ thư mục `.artifacts/data-migrations/` riêng tư vì snapshot chứa tài khoản, lịch sử, hash mật khẩu và các tệp bằng chứng. Giữ một bản sao của snapshot ngoài máy để khôi phục khi cần.

```powershell
php database/chuyen_du_lieu.php export warehouse-chot-so
php database/chuyen_du_lieu.php import warehouse-chot-so
php database/chuyen_du_lieu.php verify warehouse-chot-so
```

`export` dùng một transaction đọc SQL Server ở mức `SERIALIZABLE`, giữ nguyên ID, dữ liệu dòng chứng từ, số chính xác dưới dạng chuỗi, các bản ghi có FK vòng và toàn bộ lịch sử quyền. `import` yêu cầu 81 bảng trống, nạp trong một transaction InnoDB, kiểm lại từng FK bằng truy vấn tham chiếu và so nội dung từng bảng theo SHA-256, số dòng, tổng tồn thực và tồn giữ theo kho, chất lượng và đơn vị. Tệp đính kèm được kiểm kích thước và SHA-256 khi nạp vào `storage/uploads/evidence` hoặc đường dẫn `EVIDENCE_STORAGE` dùng chung với ứng dụng. Hash Argon2id được giữ nguyên. Cookie từ hệ thống cũ cần đăng nhập lại khi cấu hình bí mật phiên khác. Ngoại lệ mật khẩu ngắn của tài khoản mẫu đã duyệt cần `AUTH_ALLOW_SIMPLE_DEMO=true` trên bản local `APP_ENV=development`, với DB `quan_ly_kho` và host ứng dụng, DB đều loopback.

Nếu `import` lỗi trước xác nhận transaction, các dòng vừa nạp được rollback. Nếu thiếu quyền ở bước nâng bộ đếm sau commit hoặc lỗi quyền ghi tệp bằng chứng, sửa điều kiện rồi chạy `php database/chuyen_du_lieu.php finish warehouse-chot-so`. Lệnh này đối chiếu lại toàn bộ trước khi hoàn tất bộ đếm/tệp. Chỉ chuyển kết nối của người dùng sang PHP sau khi `verify` thành công và chạy hồi quy nghiệp vụ trên môi trường tách riêng. Khi quay lại hệ thống cũ, chạy lại Express từ mã nguồn và kết nối SQL Server/volume cũ. Các giao dịch phát sinh sau khi đổi sang PHP cần được đối chiếu trước khi đổi chiều trở lại.

## Demo và kiểm thử

Tạo `quan_ly_kho_demo` trống và nạp `cau_truc.sql` như trên. Sau đó chạy:

```powershell
php database/tao_mat_khau_mau.php
cmd /d /c 'mysql -h 127.0.0.1 -u wms_migration -p --default-character-set=utf8mb4 quan_ly_kho_demo < .artifacts\demo-php\nap_mau.sql'
```

Seed chỉ áp dụng `quan_ly_kho_demo`, có kiểm tra dữ liệu trống và transaction. Tên đăng nhập và mật khẩu ngẫu nhiên lưu ở `.artifacts/demo-php/dang_nhap.local.md`. Bộ mẫu có 9 vai trò, 10 tài khoản, một sản phẩm, một nguyên liệu, ba kho, một xưởng, lịch năng lực và giá tham khảo hư cấu. Tồn ban đầu để trống và số dư chỉ phát sinh qua nghiệp vụ hợp lệ.

Tạo `quan_ly_kho_test` riêng cho test ghi. Nạp cùng DDL, dùng `warehouse_test_app` với quyền chỉ trong database test. Tạo marker bằng tài khoản tạo schema, thay UUID trong câu lệnh thứ hai bằng mã riêng của lần cài.

```sql
CREATE TABLE _warehouse_environment (
    id TINYINT NOT NULL PRIMARY KEY CHECK (id=1),
    environment VARCHAR(16) NOT NULL CHECK (environment='test'),
    instance_id CHAR(36) NOT NULL
) ENGINE=InnoDB;
INSERT INTO _warehouse_environment VALUES (1, 'test', '<UUID>');
```

Đặt `APP_ENV=test`, `TEST_ALLOWED_ENDPOINTS` bằng giá trị DB host và port dạng `127.0.0.1:3306`, `TEST_INSTANCE_ID` bằng UUID trên. Tạo bộ fixture dành riêng cho test với `php database/tao_mat_khau_mau.php --test`. Nạp SQL trong `.artifacts/test-php/nap_mau.sql` vào database test trống đã có marker. Khi chạy `php tests/nghiep_vu.php --mysql`, đặt mật khẩu fixture thông qua biến môi trường `WMS_TEST_DEMO_PASSWORD`.

## Xác minh tại thời điểm chuyển mã

| Hạng mục | Kết quả |
| --- | --- |
| Converter đối chiếu tên bảng và đồ thị khóa ngoại với manifest nguồn | PASS, 81 bảng và 256 FK |
| Tham chiếu tới khóa chính/khóa duy nhất, cột trong seed và cú pháp PHP CLI | PASS, kiểm tra tĩnh |
| Tạo bộ tệp mật khẩu demo và kiểm tra chặn ghi đè | PASS, kiểm tra trong thư mục tạm |
| Nạp schema/demo và chạy transaction trên MySQL 8.4 | PASS, MySQL độc lập tạm trên Windows |
| Nhập và đối chiếu bản sao hư cấu có chứng từ và tệp bằng chứng | PASS, 680 dòng trên 81 bảng và 256 FK |
| Sao lưu nguồn và đối chiếu chứng từ thực | BLOCKED, duyệt tự động chặn sao chép bằng chứng từ Docker |
