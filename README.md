# Hệ thống quản lý kho nhà máy nước ngọt

Một bộ mã nguồn PHP MVC dùng PDO MySQL cho XAMPP, Docker và bản triển khai InfinityFree. Các màn hình dùng PHP View, HTML, CSS và JavaScript thuần.

| Môi trường | Website | phpMyAdmin | Database |
| --- | --- | --- | --- |
| XAMPP | [localhost/quanLyKho](http://localhost/quanLyKho) | [localhost/phpmyadmin](http://localhost/phpmyadmin/) | MariaDB cổng 3306, database `kho_xampp` |
| Docker | [localhost:8080](http://localhost:8080) | [localhost:8081](http://localhost:8081) | MySQL 8.4 LTS, cổng 3307 trên host và `db:3306` trong Docker, database `kho_docker` hoặc `quan_ly_kho_demo` |
| InfinityFree | HTTPS trên tên miền của tài khoản | Trong Control Panel | MariaDB theo hostname và tên database được cấp |

## Yêu cầu

- PHP 8.2 trở lên, 64-bit, có `pdo_mysql`, `bcmath`, `mbstring`, `fileinfo`, `openssl` và Argon2id. Docker cài thêm `intl` và công cụ đóng gói cần `zip` trên PHP CLI.
- Apache có `mod_rewrite`. Thư mục public phải được ánh xạ đúng theo `APP_URL`.
- MariaDB 10.4.32 của XAMPP hoặc MySQL 8.4.13, sử dụng InnoDB và `utf8mb4`. Schema hosting sử dụng sequence của MariaDB.
- Tạo `CSRF_SECRET` ngẫu nhiên dài ít nhất 32 byte. Giữ ổn định giữa các lần khởi động. Đổi URL thì cấu hình đúng scheme, host, port và đường dẫn. Có thể đặt `CORS_ORIGINS` nếu dùng origin phụ đã biết.

## XAMPP

Trên máy đã chuyển đổi, bật **Apache** và **MySQL** trong XAMPP Control Panel, rồi vào [http://localhost/quanLyKho](http://localhost/quanLyKho). Kiểm tra [health](http://localhost/quanLyKho/health).

Trên máy khác, làm theo các bước sau.

1. Tạo database mới `kho_xampp`, collation `utf8mb4_unicode_520_ci`, từ phpMyAdmin. Chọn đúng database rồi import `database/cau_truc.sql`. Tài khoản import cục bộ cần quyền DDL và TRIGGER. Cho ứng dụng một tài khoản riêng có quyền đọc và ghi dữ liệu trên database này.
2. Trên database còn trống, import `nap_phpmyadmin.sql` trong thư mục snapshot riêng. Tệp cụ thể của lần chuyển đổi hiện tại nằm ở `.artifacts/data-migrations/kho-httt01-final/`. Chép các tệp trong thư mục `evidence` của snapshot tới thư mục riêng `EVIDENCE_STORAGE` với đúng tên gốc. Dùng tài khoản chỉ có quyền ứng dụng khi chạy web.
3. Tạo `.env` theo `.env.example`, điền `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=kho_xampp`, tài khoản, mật khẩu và bí mật CSRF. Giữ tệp ở gốc dự án, bên ngoài `public/`.
4. Thêm cấu hình sau vào `apache/conf/httpd.conf`, cập nhật đường dẫn dự án, rồi khởi động lại Apache.

```apache
Define KHO_XAMPP_PUBLIC "D:/du-an/public"
Define KHO_XAMPP_PATH "/quanLyKho"
Define KHO_XAMPP_URL "http://localhost/quanLyKho"
Include "D:/du-an/infra/apache/xampp.conf"
```

## Docker Compose

Cài và mở Docker Desktop. Sau khi clone, mở PowerShell ở thư mục chứa `compose.yaml` và chạy:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/khoi_dong_docker.ps1 -NapDuLieuMau
```

Lệnh tạo hai file cấu hình cục bộ từ mẫu, sinh mật khẩu MySQL và khóa CSRF riêng, dựng container và nạp dữ liệu giả vào database `quan_ly_kho_demo`. Mở [hệ thống kho](http://localhost:8080) và dùng tài khoản trong `.artifacts/demo-php/dang_nhap.local.md`. Dữ liệu MySQL và tệp bằng chứng nằm trên hai volume riêng. Nên chọn tùy chọn `-NapDuLieuMau` ngay lần chạy đầu nếu cần tài khoản để test.

Nếu muốn khởi động với database trống `kho_docker`, bỏ `-NapDuLieuMau`. Có thể cấu hình thủ công trên mọi hệ điều hành bằng cách chép `infra/environments/.env.docker-db.example` và `infra/environments/.env.docker-web.example` thành file cùng tên bỏ đuôi `.example`. Đặt cùng mật khẩu cho `MYSQL_PASSWORD` và `DB_PASSWORD`. Sinh riêng `MYSQL_ROOT_PASSWORD` và `CSRF_SECRET`, sau đó chạy `docker compose up -d --build`. Để nhập bản sao dữ liệu đã có, dùng [phpMyAdmin Docker](http://localhost:8081/) và chọn database đích trước khi import.

Kiểm tra bằng `docker compose ps` và [trang health](http://localhost:8080/health). XAMPP dùng cổng 80/3306, Docker dùng 8080/8081/3307 trên máy local. Dừng tạm bằng `docker compose stop` và mở lại bằng `docker compose up -d`.


Bật cấu hình phát triển có bind mount khi muốn PHP đọc bản sửa trực tiếp từ workspace.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d
```

## Di trú, sao lưu và phục hồi

- Bản sao SQL Server dùng `BACKUP DATABASE ... WITH COPY_ONLY, CHECKSUM` và `RESTORE VERIFYONLY ... WITH CHECKSUM`. Cách chạy và đường dẫn bản sao của lần chuyển đổi này nằm trong [báo cáo](docs/chuyen_doi_mysql_20261130.md).
- Để chuyển lại từ nguồn, đặt biến tiến trình `SOURCE_SQLSERVER_SERVER`, `SOURCE_SQLSERVER_DATABASE`, `SOURCE_SQLSERVER_EXPECTED_NAME` và `SOURCE_EVIDENCE_DIR`. Với instance Windows cục bộ, có thể dùng `lpc:.\HTTT01` và xác thực Windows. Với nguồn từ xa dùng tài khoản đọc và chứng chỉ hợp lệ.
- Để import trực tiếp và đối chiếu, đặt `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` và `EVIDENCE_STORAGE` của đích. Chọn database mới đã tạo schema. CLI từ chối dữ liệu đích nếu đã có bản ghi.

```powershell
php database/chuyen_du_lieu.php export ten-snapshot
php database/chuyen_du_lieu.php import ten-snapshot
php database/chuyen_du_lieu.php verify ten-snapshot
php database/chuyen_du_lieu.php sql ten-snapshot
php database/chuyen_du_lieu.php sql-hosting ten-snapshot
```

Các file dữ liệu và bằng chứng nằm trong `.artifacts/data-migrations/<tên>`. Giữ chúng riêng tư. Chế độ `finish` đối chiếu lại bản ghi, khôi phục bộ đếm ID và chép tệp bằng chứng khi lần import đã commit nhưng khâu chép tệp bị gián đoạn. Với schema MariaDB sequence, đặt thêm `DB_ID_STRATEGY=mariadb-sequence`.

Khi sao lưu MySQL, export cả cấu trúc, trigger và dữ liệu từ phpMyAdmin hoặc dùng `mysqldump --single-transaction --triggers --default-character-set=utf8mb4` với client đúng phiên bản máy chủ. Sao lưu thư mục bằng chứng trong cùng cửa sổ bảo trì. Khi phục hồi, chọn một database trống, import backup, phục hồi tệp riêng tư và kiểm tra `/health`, đăng nhập, số dư cùng sổ biến động trước khi chuyển cấu hình ứng dụng. Khôi phục cấu hình XAMPP cũ nếu cần quay về SQL Server từ `.artifacts/xampp-sqlserver-rollback.local.ini`.

## Tác vụ bảo trì kho

XAMPP có thể chạy `php scripts/bao_tri_kho.php` mỗi phút qua Windows Task Scheduler. Docker có thể gọi lệnh sau từ lịch của máy host.

```powershell
docker compose exec -T web php scripts/bao_tri_kho.php
```

Các thao tác ghi kho cũng kiểm tra và xử lý hết hạn trong giao dịch. Trên InfinityFree, dữ liệu hết hạn được xử lý khi nghiệp vụ liên quan chạy. Thời điểm giải phóng khi hệ thống không có người dùng phụ thuộc khả năng chạy tác vụ định kỳ của hosting.

## InfinityFree

1. Tạo domain có TLS và MySQL Database trong Control Panel. Điền hostname được cấp trong bảng cấu hình, thường có dạng `sqlNNN...`, cùng tên database đầy đủ có tiền tố tài khoản. Trong phpMyAdmin chạy `SELECT VERSION();` để xác nhận MariaDB. Cần quyền tạo bảng/sequence, lập khóa ngoại, sửa cấu trúc và ghi dữ liệu trong database riêng.
2. Import `database/cau_truc_hosting.sql` vào database mới. Sau đó import `nap_hosting.sql` từ snapshot riêng. Phiên bản này cấp ID bằng sequence và giữ CHECK khóa chính dương, CHECK của định mức cùng FK và index. Môi trường local/Docker vẫn dùng `cau_truc.sql` với AUTO_INCREMENT và trigger. Xác minh hai file import thành công trước khi mở hệ thống. [MariaDB SEQUENCE](https://mariadb.com/docs/server/reference/sql-structure/sequences/create-sequence)
3. Chạy `php scripts/dong_goi_infinityfree.php` tại máy local. Giải nén và upload **nội dung** thư mục `htdocs/` vào `htdocs` của domain bằng FTP. Giữ các file `.htaccess`. Tạo `htdocs/_wms/.env` từ `infra/environments/.env.infinityfree.example`, điền URL HTTPS, tên DB, tài khoản, mật khẩu và CSRF. Gói upload có hai lớp chặn truy cập HTTP tới `_wms`; chỉ thư mục tài nguyên ngoài và front controller được công khai.
4. Chép tệp của snapshot `evidence/` vào `htdocs/_wms/storage/uploads/evidence/` và kiểm tra quyền ghi từ PHP. Tệp phải qua quyền tải của ứng dụng, kích thước mỗi bằng chứng tối đa 500 KiB. SQL và backup lưu ở máy quản trị, dùng phpMyAdmin để import rồi giữ chúng ngoài cây upload.
5. Dùng trình duyệt mở `/health`, thử URL `/_wms/.env` và `/_wms/docs/api_contract.yaml` phải bị chặn, kiểm tra đăng nhập/đăng xuất, đọc/ghi phiếu và tải bằng chứng. Cấu hình production dùng cookie Secure và giữ `AUTH_ALLOW_SIMPLE_DEMO=false`. Tài khoản cục bộ có mật khẩu ngắn cần được người quản trị đặt mật khẩu phù hợp trước khi dùng trên hosting.

InfinityFree công bố PHP 8.4 và hỗ trợ MariaDB/InnoDB. Gói miễn phí không cấp trigger hoặc stored procedure, cơ chế cron cũng bị tắt. DDL hosting dùng sequence và CHECK, cùng logic giao dịch PHP hiện hành. Kết quả kiểm thử MariaDB cục bộ xác nhận cách này với login giới hạn. Quyền tạo sequence và cấu hình Apache cần được xác nhận trên chính tài khoản hosting trước khi mở thật. [PHP 8.4](https://forum.infinityfree.com/t/free-hosting-is-now-upgraded-to-php-8-4/120906) · [MariaDB](https://forum.infinityfree.com/t/php-8-2-and-mariadb-10-4-upgrades/73463) · [InnoDB](https://forum.infinityfree.com/t/database-storage-engine/112247) · [Trigger](https://forum.infinityfree.com/t/how-to-allow-my-database-with-trigger/108931) · [Stored procedure](https://forum.infinityfree.com/t/can-i-create-stored-procedures-and-functions/117696) · [Cron](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495) · [Giới hạn upload](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308)

## Mã chứng từ

Phiếu tạo mới dùng tiền tố theo loại và số thứ tự từ hai chữ số, ví dụ DH01, KHSX01, DMNL01, PN01, PX01 và KK01. Bộ đếm lưu cùng giao dịch tạo phiếu. Các trang danh sách và chi tiết hiển thị mã chứng từ, còn API dùng khóa số trong liên kết và tham số.

Khi cập nhật một database MySQL/MariaDB đã có dữ liệu, sao lưu trước và áp dụng [ma_chung_tu.sql](database/ma_chung_tu.sql) với tài khoản có quyền tạo bảng trên đúng database. Chạy lệnh xem trước và kiểm tra database đích. Ví dụ với XAMPP:

```powershell
php database/cap_nhat_ma_chung_tu.php --database=kho_xampp --doi-ma-cu
php database/cap_nhat_ma_chung_tu.php --database=kho_xampp --apply --doi-ma-cu
```

Dùng --apply để đồng bộ bộ đếm. Thêm --doi-ma-cu để đổi mã các chứng từ cũ và ghi nhật ký mã trước, mã sau. Database cài mới lấy bảng bộ đếm từ schema.

## Kiểm thử

Xem [kết quả chuyển đổi và phạm vi đã chạy](docs/chuyen_doi_mysql_20261130.md). Kiểm thử có ghi yêu cầu database `quan_ly_kho_test`, login `warehouse_test_app`, endpoint test và marker riêng. Trên máy này dùng `infra/environments/.env.mysql-test` cho MariaDB, hoặc `infra/environments/.env.mysql-docker-test` cho MySQL Docker. Cấu hình kiểm thử SQL Server cũ đã được lưu riêng.

```powershell
php tests/giao_dien.php
php tests/hop_dong.php
powershell -NoProfile -ExecutionPolicy Bypass -File tests/e2e/chay_kiem_thu.ps1 -EnvFile infra/environments/.env.mysql-test -Lenh "tests/kiem_thu_wms.php --lan-moi"
powershell -NoProfile -ExecutionPolicy Bypass -File tests/e2e/chay_kiem_thu.ps1 -EnvFile infra/environments/.env.mysql-docker-test -Lenh "tests/khoa_ton_mysql.php" -KhongMoSite
```

| Hiện tượng | Kiểm tra |
| --- | --- |
| 404 ở `/quanLyKho` | Alias, `Require local`, `APP_URL`, URL base và đường dẫn tới `public/`. |
| 503 ở `/health` | PHP có `pdo_mysql`, MySQL đang chạy và database đã import schema, thông tin đăng nhập chính xác. |
| Docker đợi DB lâu | `docker compose ps`, `docker compose logs db`, thông tin đăng nhập và việc tạo schema lần đầu. |
| phpMyAdmin báo trùng bảng hoặc khóa | Kiểm tra đúng database đích. Dùng database trống cho lượt import mới. |
| Phiếu bằng chứng bị lỗi | Kiểm tra đường dẫn riêng tư, checksum, quyền PHP đọc/ghi và giới hạn dung lượng. |
| Website không giữ phiên | `APP_URL` và origin phải khớp với URL trình duyệt, cookie Secure cần HTTPS, `CSRF_SECRET` phải ổn định. |
| InfinityFree báo lỗi sequence | Kiểm tra `SELECT VERSION()` và quyền CREATE/ALTER SEQUENCE trên tài khoản. Chỉ mở triển khai sau khi import đầy đủ. |
