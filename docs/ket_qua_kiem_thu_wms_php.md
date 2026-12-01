# Kết quả kiểm thử WMS trên giao diện PHP

Ngày 30/11/2026. Lượt chạy `T1130-203201`. Kịch bản trong [docs/test_cases_wms.md](test_cases_wms.md). Dữ liệu máy đọc: [kiem_thu/ket_qua_lan_chay.json](kiem_thu/ket_qua_lan_chay.json); bảng Excel: [kiem_thu/ket_qua_test_case_wms.xlsx](kiem_thu/ket_qua_test_case_wms.xlsx). Báo cáo lượt 29/11/2026 được lưu tại [kiem_thu/ket_qua_kiem_thu_wms_php_29_11.md](kiem_thu/ket_qua_kiem_thu_wms_php_29_11.md).

Ca gốc (232): **72 PASS**, **1 FAIL**, **14 BLOCKED**, **1 CẦN XÁC NHẬN**, **144 NOT RUN**.  
Ca bổ sung (9): **8 PASS**, **1 FAIL**, **0 BLOCKED**, **0 CẦN XÁC NHẬN**, **0 NOT RUN**.

## Môi trường

- Site test: `php -S` loopback (PHP 8.2.12 XAMPP) với router `public/router.php` và biến môi trường riêng của tiến trình nạp từ `.env.test` (`tests/e2e/chay_kiem_thu.ps1`). Không dùng Apache, không sửa `.env`/`httpd.conf`.
- Cơ sở dữ liệu: SQL Server instance HTTT01, database `quan_ly_kho_test`, login `warehouse_test_app`. Database `kho` không được kết nối hay ghi.
- Thao tác chính của các ca đi qua HTML Form (lấy `_csrf`, `_key` từ trang); API và SQL chỉ dùng để dựng dữ liệu và đối chiếu. Ca cần trình duyệt chạy bằng Microsoft Edge có sẵn qua `playwright-core` (`tests/e2e/trinh_duyet.cjs`), ảnh tại `docs/kiem_thu/anh/`.
- PHP CLI không bật extension `intl`; không sửa `php.ini` (ứng dụng có đường dự phòng khi thiếu `Normalizer`).

## Kiểm tra an toàn

- (a) Bộ chặn `KetNoi::kiemTraTest()`: **QUA** — database `quan_ly_kho_test`, login `warehouse_test_app`, marker khớp `TEST_INSTANCE_ID`.
- (b) `SELECT TOP 1 1 FROM kho.dbo.TaiKhoan` bằng login test: **BỊ TỪ CHỐI (đúng)** (SQLSTATE[08004]: [Microsoft][ODBC Driver 17 for SQL Server][SQL Server]The server principal "warehouse_test_app" is not able to access the database "kho" under the current security context.).

## Kiểm thử không cần CSDL và tích hợp

| Lệnh | Kết quả | Ghi chú |
| --- | --- | --- |
| `php tests/giao_dien.php` | PASS | View PHP, tài nguyên tĩnh và route bảo vệ |
| `php tests/hop_dong.php` | PASS | Hợp đồng body, tham chiếu, đường dẫn, header, phiên bản, phân trang |
| `php tests/bang_chung.php` | PASS | MIME, chữ ký tệp, base64, giới hạn 64 KiB |
| `php tests/bieu_mau.php` | PASS | 113 thao tác ghi dựng đúng nhãn, ô chọn, ô cha, transient, chuẩn hóa |
| `php tests/xac_thuc.php --sqlsrv` | PASS | Đăng nhập, phân quyền, xoay phiên, khóa tạm, CSRF, thu hồi trên quan_ly_kho_test |
| `php tests/nghiep_vu.php --sqlsrv` | BLOCKED | Đăng ký 173 thao tác API PASS; phần tích hợp cần tài khoản demo.customer không có trong quan_ly_kho_test |

## Dữ liệu thử đã tạo trong quan_ly_kho_test

- Nguyên liệu T1130203201NL
- Lô nguyên liệu LO-DUONG-THU-T1130203201-43-01
- Kho T1130203201KHO
- Vị trí T1130203201VT
- Lô thành phẩm T1130203201LOT
- Thành phẩm T1130203201TPA
- Tài khoản t1130203201.chidoc (vai trò riêng: materials.read, products.read, warehouses.read, materialLots.read, productLots.read, inventory.search; kho 1)
- Tài khoản t1130203201.qlkhoa (vai trò UC01_DEMO_warehouse; kho 1)
- Tài khoản t1130203201.nvkho2 (vai trò UC01_DEMO_staff; kho 2)
- Đơn hàng DH-9345746f-02ee-4409-9d2b-1f0ec757f152 (khách khach01)
- Tài khoản t1130203201.khachb (vai trò UC01_DEMO_customer; khách moi)
- Kế hoạch KH-5b9e638d-d9f2-450b-ba13-3841d26254d1
- Tài khoản t1130203201.khxuonga (vai trò UC01_DEMO_planner; kho 1,2,3; xưởng 3)
- Tài khoản t1130203201.lapduyet (vai trò riêng: plans.create, plans.read, plans.decide; kho 1,2,3; xưởng 3,4,5)
- Tài khoản t1130203201.muaduyet (vai trò riêng: purchases.create, purchases.read, purchases.submit, purchases.decide; kho 1,2,3)
- Đơn mua PO-f42b2a85-417b-4613-a927-c7748d78485d

## Lỗi phát hiện

- **L01** (UC19-T10, Trung bình): Ô số kiểu Việt Nam hiểu "1.500" là 1500 (dấu chấm hàng nghìn), trong khi căn cứ quy định ô nhập nhận dấu chấm thập phân nên "1.500" là 1,5.
- **L02** (UC27-T02, Trung bình): PO bị Ban giám đốc từ chối có lý do, nhưng người mua không xem được lý do: dữ liệu chi tiết PO không trả lý do từ chối.

## Đối chiếu từng mã ca

| Mã | Ca kiểm thử | Nguồn | Trạng thái | Kết quả thực tế / nguyên nhân |
| --- | --- | --- | --- | --- |
| UC01-T01 | Đăng nhập đúng | Gốc | PASS | Đăng nhập 303 → /kho/; trang chủ 200 có menu Tổng quan kho. |
| UC01-T02 | Mật khẩu sai | Gốc | PASS | HTTP 401, thông báo "không hợp lệ", ô mật khẩu trống, vẫn ở trang Đăng nhập. |
| UC01-T03 | Truy cập trực tiếp khi chưa đăng nhập | Gốc | PASS | /dashboard 303 → /kho/login, trang hiện "Đăng nhập hệ thống". |
| UC01-T04 | Tài khoản bị khóa | Gốc | PASS | Tài khoản LOCKED (uc01.workshop, mật khẩu đúng) → HTTP 401; trạng thái vẫn LOCKED. |
| UC01-T05 | Phiên sau khi tải lại | Gốc | PASS | Edge: sau tải lại vẫn có menu Tổng quan kho; cookie warehouse_session HttpOnly=true; localStorage trống, sessionStorage không chứa phiên/CSRF; document.cookie không lộ token. |
| UC01-T06 | Đăng xuất | Gốc | PASS | Đăng xuất qua menu tài khoản → 303 /kho/login; dùng lại cookie cũ gọi /auth/me → 401. |
| UC01-T07 | Khóa tạm sau nhiều lần sai | Gốc | PASS | 5 lần sai: HTTP 401,401,401,401,429; lần đúng ngay sau đó HTTP 429 "tạm khóa". |
| UC01-T08 | Hết hạn phiên | Gốc | PASS | Lùi idle 31 phút → /dashboard 303 → /kho/login, không hiện màn nghiệp vụ. |
| UC01-T09 | Tự đăng xuất khi hết phiên | Bổ sung | PASS | Edge: mở trang với phiên còn 12s; trang tự chuyển về /login sau ~11s, không thao tác. Yêu cầu giữ phiên định kỳ: 0. |
| UC01-T10 | Tìm kiếm chung trên header | Bổ sung | PASS | Quản lý: ô tìm có phạm vi /inventory, gửi → 303 /kho/inventory?q=LO-. Khách: không có phạm vi /inventory, gửi thẳng → về trang chủ; mở /inventory → 403. |
| UC01-T11 | Huy hiệu việc chờ theo quyền đọc | Bổ sung | PASS | Mỗi huy hiệu khớp số hàng đợi trong /work-queue-counts, số nguyên không âm. manager: 9 menu có huy hiệu, endpoint 200, tổng 9; staff: 8 menu có huy hiệu, endpoint 200, tổng 0 |
| UC02-T01 | Lập kế hoạch hợp lệ | Gốc | PASS | Form lập KHSX → 303; KH-5b9e638d-d9f2-450b-ba13-3841d26254d1 CHO_DUYET, dòng đơn 32, xưởng Xưởng nước giải khát, 24 lon, lịch 2026-12-01. |
| UC02-T02 | Đơn nguồn chưa đủ điều kiện | Gốc | PASS | Ô chọn đơn có DH-9345746f-02ee-4409-9d2b-1f0ec757f152 (XAC_NHAN), không có đơn nháp DH-2d7984b6-44d1-42e0-8393-715c0104a8c4. |
| UC02-T03 | Xem ngữ cảnh đơn và định mức | Gốc | PASS | Form hiện đơn, SKU TP001, lượng và bảng nhu cầu vật tư; tổng tồn/giữ/đặt giữ không đổi. |
| UC02-T04 | Năng lực xưởng không đủ | Gốc | PASS | Đơn 9.624 lon, xưởng còn 9576.000000 trong một ngày: gửi 9.624 → HTTP 409 "Lịch xưởng chưa cấu hình hoặc không đủ năng lực còn lại."; không tạo phân công. |
| UC02-T05 | Vượt chỉ tiêu đơn | Gốc | PASS | Còn 24 lon chưa lập, gửi 25 → HTTP 409 "Tổng KHSX vượt lượng đơn hàng còn hiệu lực."; không tạo kế hoạch. |
| UC02-T06 | Điều chỉnh vật tư gợi ý | Gốc | PASS | Sửa vật tư 6: 24.000000 → 25.000000; KHSX KH-122e3f01-0ba7-4fd4-b207-703807b28515 lưu định mức riêng (override), định mức chung giữ hệ số 24.000000. |
| UC02-T07 | Sửa kế hoạch đang chờ | Gốc | PASS | Sửa lịch qua form sửa → 303, vẫn CHO_DUYET, lịch 2026-12-02; không có KHSX Đã duyệt để đối chiếu. |
| UC02-T08 | Phạm vi xưởng | Gốc | PASS | Người lập chỉ scope Xưởng 3: danh sách xưởng sẵn sàng chỉ gồm [3]; ô chọn không có xưởng 4/5. |
| UC03-T01 | Duyệt đủ nguyên liệu | Gốc | PASS | KHSX KH-5b9e638d-d9f2-450b-ba13-3841d26254d1 DA_DUYET (tình trạng vật tư DU_NGUYEN_VAT_LIEU); xuất hiện trong hàng đợi tiếp nhận của xưởng. |
| UC03-T02 | Duyệt thiếu nguyên liệu | Gốc | PASS | KHSX KH-bbd1ad3d-4ec9-42e2-a414-18e517f86037 thiếu vật tư → duyệt → DA_DUYET; hàng đợi mua của muahang01 có KHSX này. |
| UC03-T03 | Từ chối có lý do | Gốc | PASS | Từ chối qua form → TU_CHOI; người lập mở chi tiết thấy lý do "Cần điều chỉnh lịch xưởng". |
| UC03-T04 | Từ chối thiếu lý do | Gốc | PASS | Từ chối với "   " → HTTP 422 "Từ chối phải có lý do."; KHSX vẫn CHO_DUYET. |
| UC03-T05 | Tách người lập và người duyệt | Gốc | PASS | Tài khoản có cả quyền lập và duyệt tự duyệt KHSX của mình → HTTP 403 "Người lập không được tự duyệt."; vẫn CHO_DUYET. |
| UC03-T06 | Duyệt ngoài scope | Gốc | BLOCKED | Không có xưởng sẵn sàng ngoài xưởng 3 để tạo KHSX ngoài scope. |
| UC03-T07 | Duyệt lại hoặc phiên bản cũ | Gốc | PASS | Tab 1 duyệt → DA_DUYET; tab 2 (phiên bản cũ) duyệt → HTTP 409 "Dữ liệu đã thay đổi. Hãy tải lại."; số nhu cầu vật tư giữ 7. |
| UC03-T08 | Thiếu người nhận bàn giao | Gốc | BLOCKED | Cần khóa mọi tài khoản mua hàng ACTIVE (muahang01, uc01.purchasing) — thay đổi fixture dùng chung ngoài phạm vi ca; chưa thực hiện. |
| UC04-T01 | Lập biên bản hợp lệ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC04-T02 | Xác nhận biên bản | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC04-T03 | Tổng lượng sai | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC04-T04 | Thiếu lý do lỗi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC04-T05 | Kiểm nhiều đợt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC04-T06 | Sai lô nguồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC04-T07 | Sai quyền hoặc scope xưởng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC04-T08 | Tái xử lý | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T01 | Xem báo cáo tồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T02 | Báo cáo theo kỳ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T03 | Khoảng ngày không hợp lệ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T04 | Cảnh báo tồn thấp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T05 | Cảnh báo hạn sử dụng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T06 | Không có dữ liệu | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T07 | Khách hàng không có quyền báo cáo | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC05-T08 | Tổng quan kho trên di động | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T01 | Tìm theo mã lô | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T02 | Tìm theo SKU hoặc tên | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T03 | Đối chiếu tồn và giữ tồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T04 | Tồn không khả dụng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T05 | Tra sổ biến động | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T06 | Không tìm thấy | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T07 | Kho ngoài phạm vi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC06-T08 | Đổi trang khi đổi bộ lọc | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T01 | Tạo và chốt phạm vi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T02 | Ghi phiên đếm đủ phạm vi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T03 | Đếm thành phẩm theo quy cách | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T04 | Thiếu vị trí | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T05 | Người ngoài Hội đồng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T06 | Chênh lệch cần đếm lại độc lập | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T07 | Không chênh lệch và đóng biên bản | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC07-T08 | Hủy hoặc hết hạn khóa | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T01 | Xác minh và đề nghị điều chỉnh | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T02 | Thiếu bằng chứng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T03 | Lý do không hợp lệ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T04 | Bằng chứng sai phạm vi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T05 | Sai vòng đếm | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T06 | Xác minh không điều chỉnh | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T07 | Không điều chỉnh từ hàng chưa định danh | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC08-T08 | Từ chối actor sai quyền | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T01 | Duyệt chênh lệch thiếu | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T02 | Duyệt chênh lệch thừa | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T03 | Từ chối có lý do | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T04 | Từ chối thiếu lý do | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T05 | Người đề nghị tự duyệt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T06 | Bấm lặp hoặc hai tab cùng duyệt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T07 | Xung đột tồn đang giữ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC09-T08 | Khóa hoặc thế hệ đã hết hiệu lực | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC10-T01 | Tạo nguyên liệu hợp lệ | Gốc | PASS | Form 303 → /kho/materials/catalog; DB/API: mã, tên, đơn vị kg (7), yêu cầu HSD đúng; danh sách có dòng. |
| UC10-T02 | Trùng mã | Gốc | PASS | HTTP 409 "Mã hoặc phiên bản đã tồn tại."; vẫn đúng 1 bản ghi, tên gốc giữ nguyên. |
| UC10-T03 | Thiếu dữ liệu bắt buộc | Gốc | PASS | HTTP 422 "Một hoặc nhiều trường chưa hợp lệ."; không có bản ghi T1130203201BAD. |
| UC10-T04 | Sửa thông tin mô tả | Gốc | PASS | Sửa bảo quản → 303; ID và mã giữ nguyên, chi tiết hiện "Khô ráo". |
| UC10-T05 | Đổi đơn vị đã có lịch sử | Gốc | PASS | Đổi kg→lít: HTTP 409 "Không sửa định danh/quy đổi đã phát sinh lịch sử."; đơn vị vẫn kg. |
| UC10-T06 | Khóa và mở khóa | Gốc | PASS | Khóa qua form → LOCKED; mở khóa qua form → ACTIVE (cùng ID 43). |
| UC10-T07 | Xóa nguyên liệu có lịch sử | Gốc | PASS | Chi tiết NVL001 không có thao tác Xóa; DELETE API HTTP 405; bản ghi còn nguyên. |
| UC10-T08 | Chỉ có quyền xem | Gốc | PASS | Danh sách và chi tiết 200, không có nút Thêm; mở thẳng Thêm/Sửa/Khóa → 403,403,403. |
| UC10-T09 | Ô chọn đơn vị và nhãn tiếng Việt | Bổ sung | PASS | Danh sách hiện "Kilogram"; ô đơn vị cơ sở là <select>. |
| UC11-T01 | Tạo đơn với hồ sơ giao đủ | Gốc | PASS | Form tự điền hồ sơ giao; lưu → đơn DH-9345746f-02ee-4409-9d2b-1f0ec757f152 NHAP, đúng khách, 2 thùng = 48 lon cơ sở, giao 2026-12-07. |
| UC11-T02 | Hồ sơ thiếu số điện thoại | Gốc | PASS | Hồ sơ thiếu SĐT: người nhận/địa chỉ tự điền, ô SĐT trống; bổ sung 0900000001 và lưu → đơn DH-4c4d5fe7-74ba-4f0f-b9da-e2d49c3933a3. |
| UC11-T03 | Thông tin riêng của đơn | Gốc | PASS | Đơn DH-c06712b0-0f8d-4edc-b53c-0a84487d1d5c lưu địa chỉ B; hồ sơ vẫn "Địa chỉ hồ sơ TWEB0B33FF0C". |
| UC11-T04 | Ngày giao ít hơn 7 ngày | Gốc | PASS | Gửi D+6: Tạo đơn qua form HTTP 422 Ngày giao phải cách ngày đặt hàng ít nhất 7 ngày. Ngày giao sớm nhất là 07/12/2026.; số đơn không đổi; ô ngày có min = D+7. |
| UC11-T05 | Xác nhận đơn và chốt tiền | Gốc | PASS | Xác nhận qua form → XAC_NHAN; đơn giá 240000.000000, tổng 480000 VND (bằng tạm tính). |
| UC11-T06 | Xác nhận bản nháp muộn | Gốc | PASS | Đơn nháp giao còn 6 ngày: xác nhận → HTTP 422 "Ngày giao phải cách ngày đặt hàng ít nhất 7 ngày. Ngày giao sớm nhất là 07/12/2026. Hãy lập đơn mới với ngày giao phù hợp."; vẫn NHAP. |
| UC11-T07 | Phạm vi khách hàng | Gốc | PASS | Khách B: tìm mã DH-9345746f-02ee-4409-9d2b-1f0ec757f152 không có dòng; mở thẳng chi tiết → HTTP 404. |
| UC11-T08 | Đóng form bằng bàn phím | Gốc | BLOCKED | Chưa có kịch bản trình duyệt cho UC11-T08 |
| UC12-T01 | Ghi sổ xuất đã giữ tồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC12-T02 | Phiếu chưa xác nhận phân bổ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC12-T03 | Sai kho | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC12-T04 | Lô mất điều kiện sau phân bổ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC12-T05 | Giữ tồn hết hạn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC12-T06 | Thao tác lặp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC12-T07 | Xác nhận giao một phần | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC12-T08 | Giao vượt lượng đã xuất | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T01 | Phân bổ đúng nguồn QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T02 | Nguồn chưa chốt QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T03 | Vượt lượng QC còn lại | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T04 | Sai lô hoặc đơn vị | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T05 | Sai vị trí nguyên liệu | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T06 | Thiếu sức chứa hoặc vị trí khóa | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T07 | Mở lại phân bổ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC13-T08 | Phân bổ cũ hoặc ngoài scope | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T01 | Yêu cầu trả đúng lượng đã giao | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T02 | Trả vượt lượng giao | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T03 | Tiếp nhận vật lý vào cách ly | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T04 | QC hàng trả | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T05 | Tổng QC không khớp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T06 | Hàng chưa định danh | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T07 | Không đủ quyền/scope | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC14-T08 | Kiểm lại vượt quota | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T01 | Giữ tồn đúng FEFO | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T02 | Sai thứ tự FEFO | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T03 | Lô không đủ điều kiện | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T04 | Nguồn hoặc scope không hợp lệ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T05 | Hai phiếu tranh cùng tồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T06 | Gia hạn giữ tồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T07 | Mở lại hoặc hủy giữ tồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC15-T08 | Phiếu nguyên liệu quản lý lập và gửi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T01 | Ghi sổ thành phẩm đạt QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T02 | Nhập từng phần | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T03 | Vượt lượng đạt chưa nhập | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T04 | Sức chứa đổi trước ghi sổ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T05 | Không đủ quyền hoặc sai kho | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T06 | Ghi sổ lặp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T07 | Hoàn thành từng phân công | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC16-T08 | Không cộng hàng lỗi hoặc hàng trả | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T01 | Nhập lại phần QC đạt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T02 | Chưa có kết luận QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T03 | Vượt lượng được phép | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T04 | Sai kho nguồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T05 | Sai lô gốc | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T06 | Kho hoặc vị trí không khả dụng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T07 | Sai quyền ghi sổ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC17-T08 | Ghi sổ lặp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T01 | Lập phương án xử lý lỗi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T02 | Duyệt độc lập | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T03 | Tự duyệt bị chặn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T04 | Từ chối hoặc thiếu lý do | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T05 | Thực hiện khi chưa duyệt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T06 | Tái xử lý và QC lại | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T07 | Tiêu hủy hoặc trả nhà cung cấp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC18-T08 | Lượng xử lý vượt tồn | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC19-T01 | Tạo kho hợp lệ | Gốc | PASS | Form (sức chứa "6.000") → 303; kho MATERIAL, 6000 kg, người tạo có scope kho 14. |
| UC19-T02 | Tạo vị trí trong kho | Gốc | PASS | Vị trí T1130203201VT xuất hiện dưới kho T1130203201KHO, sức chứa 2000 kg. |
| UC19-T03 | Đơn vị sức chứa sai | Gốc | PASS | Gửi đơn vị Lon: HTTP 422 "FS05 chỉ cho KG/M3 tương thích."; không tạo kho; ô chọn không có đơn vị đếm. |
| UC19-T04 | Hạ sức chứa dưới lượng chiếm | Gốc | PASS | Vị trí VITRi-A chiếm 540.000000000000000, đặt 539.000000 → HTTP 409 "Không được giảm sức chứa thấp hơn phần chiếm chỗ thực tế."; sức chứa giữ 2000.000000. |
| UC19-T05 | Khóa vị trí | Gốc | PASS | Khóa qua form → LOCKED. |
| UC19-T06 | Mở khóa vị trí hợp lệ | Gốc | PASS | Mở khóa qua form → ACTIVE; vị trí T1130203201VT vẫn còn với lịch sử. |
| UC19-T07 | Vị trí ngưng sử dụng | Gốc | PASS | Mở khóa VT_NVL_KHOITAO: HTTP 409 "Vị trí cũ đã ngưng sử dụng sau chuyển tồn; giữ khóa để bảo toàn lịch sử."; vẫn LOCKED; lịch sử biến động còn 40 dòng. |
| UC19-T08 | Sửa ngoài scope hoặc xóa có tồn | Gốc | PASS | Quản lý chỉ scope Kho NL: không thấy Kho thành phẩm; mở thẳng URL khóa vị trí Kho TP → HTTP 403, gửi form → HTTP 403, phiên bản vị trí không đổi; không có thao tác xóa vị trí. |
| UC19-T09 | Tổng quan vị trí tất cả kho | Bổ sung | PASS | Tổng quan có thẻ từng kho, cột sức chứa/đã sử dụng/trạng thái tiếng Việt; lọc từ khóa giữ đúng 1 vị trí; lọc Đã khóa loại vị trí ACTIVE; có nút Vị trí. |
| UC19-T10 | Ô số kiểu Việt Nam ở sức chứa | Bổ sung | FAIL | Sai với: 1.500. "1,5" → HTTP 303 lưu 1.5; "1.5" → HTTP 303 lưu 1.5; "abc" → HTTP 422 không lưu; "-5" → HTTP 422 không lưu; "1.500" → HTTP 303 lưu 1500 |
| UC20-T01 | Tạo lô dùng HSD mặc định | Gốc | PASS | Bỏ trống HSD → lô T1130203201LOT HSD 2027-11-30 (NSX + 365), giữ quy cách 5. |
| UC20-T02 | Nhập HSD thực tế | Gốc | PASS | Lô T1130203201EXP lưu HSD thực tế 2027-09-26. |
| UC20-T03 | Ngày không hợp lệ | Gốc | PASS | HTTP 422 "HSD phải từ ngày sản xuất trở đi."; không tạo lô. |
| UC20-T04 | Mã lô trùng | Gốc | PASS | HTTP 409 "Mã hoặc phiên bản đã tồn tại."; lô gốc giữ nguyên. |
| UC20-T05 | Đổi HSD mặc định của SKU | Gốc | PASS | Đổi mặc định TP001 365→540: lô A giữ 2027-11-30; lô B mới 2028-05-23. |
| UC20-T06 | Không sửa hồi tố lô đã giao dịch | Gốc | BLOCKED | Không có lô thành phẩm đã có giao dịch. |
| UC20-T07 | Tra cứu tồn theo lô và HSD | Gốc | BLOCKED | Không có lô thành phẩm có tồn ở hai vị trí; cần dựng bằng phiếu nhập (nhóm 4). |
| UC20-T08 | Khóa hoặc xóa lô có lịch sử | Gốc | BLOCKED | Không có lô thành phẩm có ledger. |
| UC20-T09 | Ô quy cách theo SKU | Bổ sung | PASS | Ô quy cách là <select data-packaging="itemId">; 64 lựa chọn gắn data-product, 4 thuộc TP001 (JS lọc theo SKU đã chọn). |
| UC21-T01 | Ghi sổ nguyên liệu đạt QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC21-T02 | Nhập nhiều đợt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC21-T03 | Vượt lượng đạt còn lại | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC21-T04 | Hàng không đạt QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC21-T05 | Vị trí không đúng nhóm vật tư | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC21-T06 | Sức chứa hoặc khóa thay đổi trước ghi sổ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC21-T07 | Sai quyền hoặc sai phạm vi kho | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC21-T08 | Ghi sổ lặp hoặc tab cũ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T01 | Lập yêu cầu từ kế hoạch đủ vật tư | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T02 | Gửi yêu cầu hợp lệ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T03 | Kế hoạch thiếu và PO chưa được duyệt đủ | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T04 | Đủ tổng nhưng sai vật tư | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T05 | Nguồn không đúng trạng thái hoặc phạm vi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T06 | Thừa, thiếu hoặc sai dòng snapshot | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T07 | Xóa phiếu nháp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC22-T08 | Phân công theo kho và người nhận | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T01 | Tiếp nhận phiếu đã gửi | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T02 | Chọn lô theo FEFO và tách lượng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T03 | Loại lô không đủ điều kiện | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T04 | Thiếu tồn hoặc vượt hạn mức | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T05 | Nhận ngoài phân công hoặc sai người | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T06 | Lượng giữ hết hạn hoặc vị trí bị khóa | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T07 | Ghi sổ trùng hoặc stale | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC23-T08 | Xuất từng phần | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T01 | Lưu và gửi QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T02 | Bắt buộc có lô | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T03 | Sai SKU của lô | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T04 | Lượng sai hoặc vượt mức của phân công | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T05 | Nhiều đợt kê khai cùng phân công | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T06 | Kế hoạch chưa duyệt hoặc ngoài xưởng | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T07 | Cập nhật sau khi chuyển QC | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC24-T08 | Hoàn tất KHSX theo nhập kho thực tế | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC25-T01 | Tạo SKU chai hoặc lon | Gốc | PASS | SKU T1130203201TPA: CAN, 330 ml, đơn vị Lon, HSD 365; chi tiết hiện tiếng Việt. |
| UC25-T02 | Dữ liệu bắt buộc và mã duy nhất | Gốc | PASS | {"code":"T1130203201TPA"} → 409 "Mã hoặc phiên bản đã tồn tại."; {"code":"T1130203201TPB","name":""} → 422 "Invalid request"; {"code":"T1130203201TPC","volumeMl":"0"} → 422 "Số thập phân không hợp lệ hoặc vượt độ chính xác cho phép."; {"code":"T1130203201TPD","volumeMl":"-330"} → 422 "Invalid request" |
| UC25-T03 | Quy cách lốc, thùng, pallet | Gốc | PASS | TP001: lốc 6, thùng 24, pallet 1440; TP015: lốc 6, thùng 24, pallet 1920. Đối chiếu dữ liệu quy cách và chi tiết SKU; chưa kiểm form chứng từ (xem UC11). |
| UC25-T04 | Phiên bản quy cách có lịch sử | Gốc | PASS | Sửa v1 thành 30: HTTP 409, v1 vẫn 24; thêm v2 → 303; quy cách: CAN v1=1, PACK v1=6, CARTON v1=24, CARTON v2=30. |
| UC25-T05 | Hạn mặc định và hạn thực tế của lô | Gốc | PASS | Lô 1 (trống HSD) 2027-11-30, lô 2 (HSD thực tế) 2027-09-26; đổi mặc định 365→400 không đổi hai lô. |
| UC25-T06 | Giá theo đơn vị và snapshot | Gốc | BLOCKED | Cần đơn khách hàng đã xác nhận và đơn nháp cho SKU có giá; dựng ở nhóm 2 (UC11) rồi chạy lại. |
| UC25-T07 | Khóa SKU có lịch sử | Gốc | BLOCKED | Cần SKU có chứng từ đã xác nhận; dựng ở nhóm 2 (UC11) rồi chạy lại. |
| UC25-T08 | Tách quyền xem và sửa | Gốc | PASS | Chỉ đọc: danh sách 200, không có nút Thêm, mở thẳng form → 403. Khách hàng (ngoài chức năng) → 403. |
| UC25-T09 | Nhãn loại bao bì tiếng Việt | Bổ sung | PASS | Danh sách và ô chọn loại bao bì hiện Chai nhựa PET / Chai thủy tinh / Lon. |
| UC26-T01 | Nhận thiếu vật tư mà không có scope xưởng | Gốc | PASS | Người mua (không scope xưởng) thấy nguồn KH-bbd1ad3d-4ec9-42e2-a414-18e517f86037: 3 vật tư thiếu, ví dụ Vỏ lon 330ml cần mua 7624.000000; không có BOM/phân công. |
| UC26-T02 | Lưu nháp và gửi duyệt | Gốc | PASS | Lưu nháp → NHAP; gửi duyệt → CHO_DUYET; tổng 60000 VND (2 × 30.000); BGĐ thấy phiếu; tổng tồn không đổi. |
| UC26-T03 | Gợi ý giá nhà cung cấp | Gốc | PASS | Giá gợi ý 1200.000000; sửa thành 2200 → PO lưu giá sửa; báo giá gốc vẫn 1200.000000. |
| UC26-T04 | Thiếu dữ liệu hoặc lượng/giá sai | Gốc | PASS | NCC trống → HTTP 422; 0 dòng → HTTP 422; −2 → HTTP 422; giá −1 → HTTP 422; không tạo PO. |
| UC26-T05 | Vượt nhu cầu còn được mua | Gốc | BLOCKED | Cần dựng PO đã duyệt sát hạn mức nhu cầu (20/12/8 kg); chưa dựng trong lượt này. |
| UC26-T06 | Đơn vị và làm tròn VND | Gốc | BLOCKED | Nguồn thiếu không có vật tư đo theo kg để thử lượng lẻ. |
| UC26-T07 | Nguồn không vào hàng đợi mua | Gốc | BLOCKED | Cần KHSX đủ vật tư, KHSX CHO_DUYET và nguồn kho ngoài scope cho người mua; chưa dựng trong lượt này. |
| UC26-T08 | Xóa nháp và giữ lịch sử đơn đã gửi | Gốc | PASS | Mở xác nhận xóa (chưa gửi) → nháp còn; xác nhận → nháp bị xóa; PO đã gửi PO-f42b2a85-417b-4613-a927-c7748d78485d vẫn đọc được. |
| UC27-T01 | Duyệt PO hợp lệ | Gốc | PASS | PO PO-f42b2a85-417b-4613-a927-c7748d78485d DA_DUYET, giữ snapshot 60000 VND, chi tiết hiện 60.000; tồn chưa tăng (chưa có giao nhận). |
| UC27-T02 | Từ chối có lý do | Gốc | FAIL | PO trạng thái TU_CHOI; chi tiết của người mua không có lý do. |
| UC27-T03 | Bắt buộc lý do từ chối | Gốc | PASS | Từ chối với "   " → HTTP 422 "Từ chối phải có lý do."; PO vẫn CHO_DUYET. |
| UC27-T04 | Chặn tự duyệt | Gốc | PASS | Tài khoản có cả quyền lập/duyệt PO tự duyệt phiếu của mình → HTTP 403 "Không tự duyệt đơn do mình lập."; PO vẫn CHO_DUYET. |
| UC27-T05 | Sai quyền hoặc ngoài phạm vi | Gốc | CẦN XÁC NHẬN | Phần 1 đạt: người lập không thấy thao tác duyệt, mở thẳng → HTTP 403. Phần 2 (người duyệt không có scope kho A) cần xác nhận: theo AGENTS.md 26/10 luồng mua độc lập phạm vi xưởng, chưa có căn cứ PO gắn với một kho. |
| UC27-T06 | PO đã xử lý và phiên bản cũ | Gốc | PASS | Người A duyệt → DA_DUYET; người B từ chối bằng tab cũ → HTTP 409 "Dữ liệu đã thay đổi. Hãy tải lại."; PO giữ DA_DUYET. |
| UC27-T07 | Hai PO cạnh tranh quota | Gốc | BLOCKED | Cần hai PO chờ duyệt cạnh tranh đúng phần còn lại của một nhu cầu; chưa dựng trong lượt này. |
| UC27-T08 | Mở yêu cầu cấp NL đúng mức | Gốc | BLOCKED | Cần KHSX thiếu nhiều dòng vật tư và PO duyệt lần lượt; chưa dựng trong lượt này. |
| UC29-T01 | Tiếp nhận đúng PO và lô | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC29-T02 | QC chia đạt và không đạt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC29-T03 | Toàn bộ lô không đạt | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC29-T04 | Tổng lượng QC không khớp | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC29-T05 | PO chưa duyệt hoặc lô sai vật tư | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC29-T06 | Nhận nhiều đợt và chặn vượt PO | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC29-T07 | Thiếu quyền hoặc không đúng kho | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC29-T08 | Xác nhận lặp biên bản | Gốc | NOT RUN | Chưa chạy trong lượt này. |
| UC30-T01 | Cấp mã lô tự động | Gốc | PASS | Ô mã chỉ đọc; lưu → 303, mã sinh LO-DUONG-THU-T1130203201-43-01 thuộc nguyên liệu T1130203201NL. |
| UC30-T02 | Không đổi vật tư hoặc mã lô cũ | Gốc | PASS | Form sửa không có ô mã/vật tư; gửi kèm itemId giả: trường cho phép (HSD) đã đổi; mã và vật tư giữ nguyên. |
| UC30-T03 | Bắt buộc HSD theo vật tư | Gốc | PASS | HTTP 422 "Lô phải có hạn sử dụng."; số lô không đổi. |
| UC30-T04 | Thứ tự ngày và lô hết hạn | Gốc | BLOCKED | Phần 1 đạt (HSD trước NSX → 422 "HSD phải từ ngày sản xuất trở đi."). Phần 2 cần lô NL quá HSD còn tồn; bản sao không có, chưa dựng được bằng chứng từ hợp lệ. |
| UC30-T05 | Truy vết theo vị trí | Gốc | PASS | Quản lý thấy lô LO-VO-LON-250ML-01 ở Kho nguyên liệu kèm vị trí; nhân viên chỉ scope kho 2 không thấy lô này; sổ biến động mở được. |
| UC30-T06 | Sinh mã khi thao tác đồng thời | Gốc | PASS | Hai quản lý gửi song song (curl_multi): HTTP 303,303; không có mã lô trùng cho nguyên liệu. |
| UC30-T07 | Lô đã phát sinh chứng từ | Gốc | PASS | Không có thao tác xóa; khóa → LOCKED, không còn trong danh mục chọn lô; chi tiết vẫn đọc được; đã mở khóa lại. |
| UC30-T08 | Người xem không được tạo hoặc sửa | Gốc | PASS | Chỉ đọc: danh sách 200, không có Thêm, mở thẳng form → 403; khách hàng → 403. |
| UC30-T09 | Danh sách lô hiện tên nguyên liệu | Bổ sung | PASS | Dòng lô LO-DUONG-THU-T1130203201-43-01 hiện tên "Đường thử T1130203201". |
