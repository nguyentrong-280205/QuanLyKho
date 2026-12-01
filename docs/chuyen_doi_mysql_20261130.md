# Chuyển đổi WMS từ SQL Server sang MySQL

Ngày 30/11/2026. XAMPP và Docker đang chạy từ cùng một bộ mã nguồn PHP MVC. Hai môi trường dùng database và storage bằng chứng riêng.

## Nguồn, sao lưu và đối chiếu

- Nguồn là `HTTT01/kho`. SQL Server ghi nhận 82 bảng, gồm bảng lịch sử migration của SQL Server. Đã xuất và chuyển 81 bảng nghiệp vụ, 3.209 dòng. Danh mục nguồn không có view, procedure, function hoặc trigger nghiệp vụ. Bảng lịch sử migration được đọc để xác minh đủ lineage và nằm trong bản sao nguồn.
- Đã tạo bản sao `COPY_ONLY` có checksum trước khi xuất. `RESTORE VERIFYONLY ... WITH CHECKSUM` xác minh tệp `D:\sql_developer_2022_HTTT01\MSSQL16.HTTT01\MSSQL\Backup\kho-pre-mysql-20261130-143051-54493e.bak`. Các tác vụ di trú đọc dữ liệu nguồn, gồm metadata, khóa ngoại và bộ đếm identity.
- Đã đối chiếu số dòng, SHA-256 của toàn bộ dòng theo khóa chính, 256 khóa ngoại và kiểm tra tham chiếu mồ côi. Giá trị Unicode tiếng Việt, DECIMAL, ID và dữ liệu trên từng dòng khớp snapshot. Bộ đếm cấp ID không thấp hơn giá trị tiếp theo của nguồn.
- `TonKho` có 40 dòng, `LichSuBienDongTon` có 60 dòng, `BangChung` có 1 dòng. Cả ba nhóm tổng tồn thực và giữ tồn theo kho, loại lô, chất lượng, đơn vị đều khớp nguồn. Tệp bằng chứng lấy từ volume cũ gắn chỉ đọc, kiểm tra kích thước và checksum.
- Đối chiếu đạt trên `kho_xampp`, `kho_docker` và database MariaDB thử schema hosting. File `nap_phpmyadmin.sql` đã được nhập thử vào Docker test trên Linux, sau đó đối chiếu đạt. File `nap_hosting.sql` đã được nhập thử bằng login MariaDB không có quyền TRIGGER, CREATE ROUTINE hoặc CREATE VIEW.
- Đối chiếu ngày 01/12 xác nhận toàn bộ bảng nghiệp vụ, 256 khóa ngoại và tổng tồn vẫn khớp. Phần chênh lệch so với snapshot chỉ thuộc đăng nhập, đăng xuất, phiên và cột metadata `version`/`updated_at` của tài khoản sau khi chạy ứng dụng. Login test bị từ chối đọc database vận hành trên cả XAMPP và Docker.
- So sánh lại toàn bộ dữ liệu Docker đạt sau khi rebuild web và restart MySQL. Volume cũ được giữ lại. 146 trigger kiểm tra của schema local/Docker duy trì điều kiện nguồn trên cột AUTO_INCREMENT. Schema hosting thay cách cấp ID bằng 76 sequence MariaDB và giữ CHECK gốc. Probe đã kiểm tra từ chối ID âm, từ chối định mức tự tham chiếu, đọc được ID mới từ PDO và rollback được dòng thử.

## Chạy và kiểm thử

| Môi trường | Kết quả thực tế |
| --- | --- |
| Apache XAMPP, MariaDB 10.4.32 | `/quanLyKho/health`, `/quanLyKho/login` và `/phpmyadmin/` trả 200. Bộ ca nghiệp vụ dùng PHP HTTP riêng kết nối bản sao MariaDB. |
| Apache Docker, MySQL 8.4.13 | `localhost:8080/health`, `/login` và phpMyAdmin cổng 8081 trả 200. Bộ ca nghiệp vụ dùng PHP HTTP riêng kết nối MySQL Docker qua 3307. Web trong Compose dùng `db:3306`. |
| Gói triển khai InfinityFree trên Apache thử | Trang health, đăng nhập, CSS trả 200. `/_wms/.env`, mã PHP nội bộ và tài liệu contract trả 403. Schema hosting được kiểm tra trên MariaDB cục bộ. Chưa có tài khoản InfinityFree để kiểm tra đặc quyền và PHP extension của máy chủ thật. |

Tài liệu [test_cases_wms.md](test_cases_wms.md) hiện có 241 mã ca. Bộ chạy tự động đã ghi kết quả cho 101 mã trong tài liệu, thêm ca smoke báo cáo riêng và ca tích hợp thành phẩm, giao hàng, hàng trả chạy riêng ngày 01/12.

| Bộ chạy | PASS trong tài liệu | FAIL | BLOCKED | Cần xác nhận | Chưa chạy |
| --- | ---: | ---: | ---: | ---: | ---: |
| MariaDB XAMPP | 74 | 1 | 26 | 0 | 140 |
| MySQL Docker | 85 | 1 | 14 | 1 | 140 |

- Cả hai engine qua xác thực tích hợp, đăng nhập, khóa tạm, idle/absolute expiration, CSRF, thu hồi phiên, phân quyền và các ca HTML Form đã chạy.
- Cả hai qua ca chốt snapshot và mở khóa kiểm kê, nhập nguyên liệu từ PO qua QC tới ghi sổ, xuất nguyên liệu theo phân bổ cho đúng nhân viên, đối chiếu tồn và ledger, chặn ghi sổ lại. Ca smoke báo cáo riêng kiểm tra trang báo cáo, tra cứu tồn theo kho và lọc biến động theo ngày.
- Cả hai qua test rollback/idempotency đặt hàng. Test hai kết nối cạnh tranh xác nhận khóa dòng InnoDB và rollback giữ nguyên tồn/giữ.
- Ngày 01/12 đã chạy thêm ca từ yêu cầu nhập thành phẩm, QC, nhập kho, xuất bán và xác nhận giao đến tiếp nhận hàng trả, QC và chuyển đúng một đơn vị từ cách ly sang tồn đạt. Ca này đạt trên cả hai engine. Lượt Apache Docker test gửi đồng thời hai request ghi sổ xuất với hai Idempotency-Key riêng, nhận HTTP 200 và 409, tồn chỉ giảm một lần.
- Gói ZIP cuối được kiểm tra khớp mã nguồn và hợp đồng API hiện hành. Apache và PDO trên schema sequence đã qua thử riêng. Đã xác minh đăng nhập, đọc phiên và thu hồi phiên trên schema sequence trong MariaDB local.
- Ca `UC27-T02` phát hiện chi tiết đơn mua thiếu lý do từ chối. Đã sửa và chạy lại đạt trên MySQL Docker. Bộ chạy MariaDB ở lượt cuối bị chặn tại khâu dựng thêm kế hoạch vượt tồn do fixture năng lực đã được dùng trong lượt trước.
- Ca `UC19-T10` vẫn lệch kỳ vọng ở đầu vào `1.500`. Hệ thống hiện đọc theo dấu ngăn hàng nghìn và lưu 1500 theo cách trình bày đã yêu cầu. Fixture cũ kỳ vọng 1,5. Đầu vào `1,5` hoặc `1.5` đều lưu 1,5. Giữ cách nhập đang dùng.
- Các ca bị chặn còn thiếu fixture hoặc kịch bản, gồm một số ca phân quyền theo xưởng, chênh lệch và phê duyệt điều chỉnh kiểm kê, xuất thành phẩm, hàng trả và hàng lỗi. Chưa thực hiện đối chiếu ảnh pixel toàn bộ trang.
- Hai tệp kết quả chi tiết nằm trong `.artifacts/mysql-xampp-test-results.json` và `.artifacts/mysql-docker-test-results.json`. Các ca thành phẩm và hàng trả ghi vào `.artifacts/mysql-xampp-finished-results.json`, `.artifacts/mysql-docker-finished-results.json` và `.artifacts/mysql-docker-apache-concurrent-results.json`. Cấu hình kiểm thử được kiểm tra theo driver, database, endpoint, login và marker.

## Tệp bàn giao

| Nhóm | Tệp |
| --- | --- |
| Thêm | `Dockerfile`, `.dockerignore`, `compose.yaml`, `compose.dev.yaml`, `infra/apache/docker.conf`, `infra/environments/.env.docker-db.example`, `infra/environments/.env.docker-web.example`, `infra/environments/.env.infinityfree.example` |
| Thêm | `core/KetNoiMysql.php`, `database/cau_truc_hosting.sql`, `scripts/dong_goi_infinityfree.php`, `tests/khoa_ton_mysql.php`, `tests/kich_ban_wms_nhom3.php`, `tests/kich_ban_wms_nhom4.php`, báo cáo này |
| Sửa | `core/KetNoi.php`, `core/PhienTruyVan.php`, `core/CauLenhMysql.php`, `database/tao_cau_truc.php`, `database/cau_truc.sql`, `database/chuyen_du_lieu.php`, `public/index.php`, `scripts/kiem_tra_php.php` |
| Sửa | `app/models/DonHangChoLapKeHoach.php`, `app/models/DonHangRepository.php`, `app/models/DuLieuNghiepVu.php`, `app/services/SanXuatDuLieuLapKeHoach.php`, `app/services/MuaNguyenLieuService.php`, `app/views/workflows/chi_tiet_chung_tu.php`, `docs/api_contract.yaml`, `docs/runtime_api.json` |
| Sửa kiểm thử | `tests/nghiep_vu.php`, `tests/xac_thuc.php`, `tests/kich_ban_wms_nhom1.php`, `tests/e2e/chay_kiem_thu.ps1`, `tests/e2e/khung.php`, `tests/e2e/kiem_tra_an_toan.php`, `tests/e2e/lay_marker.php` |
| Sửa vận hành | `README.md`, `.env.example`, `.gitignore`. Cấu hình local ngoài Git gồm `.env`, `infra/environments/.env.docker-db`, `infra/environments/.env.docker-web`, `infra/environments/.env.mysql-test` và `infra/environments/.env.mysql-docker-test`. |
| Sinh khi chạy | Tệp dữ liệu SQL, ảnh/báo cáo kiểm thử và gói ZIP runtime. Tệp nhập chứa dữ liệu riêng nằm trong `.artifacts/data-migrations/kho-httt01-final/`. Gói runtime nằm ở `.artifacts/infinityfree/`. |

Không xóa tệp mã nguồn hay volume hiện hữu. Lịch sử SQL Server và lựa chọn quay về cấu hình trước được lưu riêng. Xem [README](../README.md) để khởi động và phục hồi.

## Việc còn lại trên InfinityFree

Cấp domain HTTPS và database trong Control Panel. Kiểm tra quyền CREATE/ALTER SEQUENCE, InnoDB, quyền ghi thư mục PHP và extension trên môi trường thật. Import `cau_truc_hosting.sql` rồi `nap_hosting.sql` từ phpMyAdmin vào database mới. Upload nội dung `htdocs/` từ gói runtime, tạo cấu hình `_wms/.env` riêng và chép tệp bằng chứng qua thư mục riêng. Sau đó kiểm health, đăng nhập, quyền truy cập và thử luồng nghiệp vụ với tài khoản được phép. Nếu quyền sequence bị từ chối, cần môi trường cấp quyền thích hợp để dùng schema này.

InfinityFree tắt cron và không cung cấp trigger/stored procedure cho gói miễn phí. Nghiệp vụ ghi kho tiếp tục giải phóng giữ tồn và khóa quá hạn khi xử lý giao dịch liên quan. Những lúc hệ thống không có thao tác thì việc dọn định kỳ cần môi trường hỗ trợ lịch. [Quy định cron](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495) · [Hạn chế trigger](https://forum.infinityfree.com/t/how-to-allow-my-database-with-trigger/108931) · [Hạn chế stored procedure](https://forum.infinityfree.com/t/can-i-create-stored-procedures-and-functions/117696)
