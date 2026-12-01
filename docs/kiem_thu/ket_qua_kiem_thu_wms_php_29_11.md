# Kết quả hồi quy WMS PHP MVC

Ngày 29/11/2026. Kịch bản gốc nằm trong [docs/test_cases_wms.md](test_cases_wms.md).

Tổng 232 ca gồm **43 PASS**, **0 FAIL**, **1 BLOCKED** và **188 NOT RUN**.

## Môi trường và phạm vi

- PHP 8.2 của XAMPP chạy qua cổng loopback riêng với router và biểu mẫu hiện hành. Kiểm tra Apache thật chỉ đọc trạng thái /health.
- SQL Server HTTT01, database quan_ly_kho_test được phục hồi từ bản lưu. Tài khoản test chỉ có quyền trên bản sao. Kết nối xác minh instance, tên database, login và marker trước khi cho phép gửi lệnh ghi. Database kho đang vận hành được giữ nguyên.
- Đã chạy 243 lượt kiểm tra HTTP theo 9 vai trò trên 27 tuyến nghiệp vụ. Có 0 lượt khác kỳ vọng của ma trận. Ma trận chỉ kiểm tra phản hồi mở trang theo quyền và không được tính vào 232 ca nghiệp vụ.
- Kiểm tra hợp đồng 173 thao tác API, xác thực tích hợp, chữ ký tệp bằng chứng và kiểm tra View/route riêng đều đạt.
- Một số ca gửi qua HTML Form và một số ca dùng API, sau đó đối chiếu dữ liệu hoặc phiên bản trong bản sao. Chưa thực hiện đối chiếu toàn bộ trên trình duyệt thật và chưa kiểm thử lưu chứng từ ở mọi UC.

## Kết quả sau khi sửa

- UC19-T01. Tạo kho thành công và người tạo nhận đúng phạm vi. INSERT vào bảng liên kết TaiKhoan_Kho chạy trong cùng giao dịch mà không yêu cầu cột định danh.
- UC30-T01/T02. Form tạo tự truyền yêu cầu sinh mã. Form sửa hiển thị mã và nguyên liệu cố định. Kiểm tra lại cả API chặn đổi nguyên liệu.
- UC11-T08. Edge xác nhận phím Esc đóng hộp thoại, focus về Thêm mới và số đơn giữ nguyên.
- Phân công xưởng chỉ chọn hàng đợi WORKSHOP khi có quyền tiếp nhận xưởng. Người có quyền đọc kế hoạch dùng danh sách kế hoạch. Quyền API và phạm vi đối tượng tiếp tục do backend kiểm tra.

## Đối chiếu 232 mã ca

| Mã | Ca kiểm thử | Trạng thái | Bằng chứng hoặc nguyên nhân |
| --- | --- | --- | --- |
| UC01-T01 | Đăng nhập đúng | PASS | — |
| UC01-T02 | Mật khẩu sai | PASS | — |
| UC01-T03 | Truy cập trực tiếp khi chưa đăng nhập | PASS | — |
| UC01-T04 | Tài khoản bị khóa | PASS | — |
| UC01-T05 | Phiên sau khi tải lại | PASS | — |
| UC01-T06 | Đăng xuất | PASS | — |
| UC01-T07 | Khóa tạm sau nhiều lần sai | PASS | — |
| UC01-T08 | Hết hạn phiên | PASS | — |
| UC02-T01 | Lập kế hoạch hợp lệ | PASS | — |
| UC02-T02 | Đơn nguồn chưa đủ điều kiện | PASS | — |
| UC02-T03 | Xem ngữ cảnh đơn và định mức | NOT RUN | — |
| UC02-T04 | Năng lực xưởng không đủ | NOT RUN | — |
| UC02-T05 | Vượt chỉ tiêu đơn | PASS | — |
| UC02-T06 | Điều chỉnh vật tư gợi ý | NOT RUN | — |
| UC02-T07 | Sửa kế hoạch đang chờ | NOT RUN | — |
| UC02-T08 | Phạm vi xưởng | NOT RUN | — |
| UC03-T01 | Duyệt đủ nguyên liệu | NOT RUN | — |
| UC03-T02 | Duyệt thiếu nguyên liệu | NOT RUN | — |
| UC03-T03 | Từ chối có lý do | PASS | — |
| UC03-T04 | Từ chối thiếu lý do | PASS | — |
| UC03-T05 | Tách người lập và người duyệt | NOT RUN | — |
| UC03-T06 | Duyệt ngoài scope | NOT RUN | — |
| UC03-T07 | Duyệt lại hoặc phiên bản cũ | PASS | — |
| UC03-T08 | Thiếu người nhận bàn giao | NOT RUN | — |
| UC04-T01 | Lập biên bản hợp lệ | NOT RUN | — |
| UC04-T02 | Xác nhận biên bản | NOT RUN | — |
| UC04-T03 | Tổng lượng sai | NOT RUN | — |
| UC04-T04 | Thiếu lý do lỗi | NOT RUN | — |
| UC04-T05 | Kiểm nhiều đợt | NOT RUN | — |
| UC04-T06 | Sai lô nguồn | NOT RUN | — |
| UC04-T07 | Sai quyền hoặc scope xưởng | NOT RUN | — |
| UC04-T08 | Tái xử lý | NOT RUN | — |
| UC05-T01 | Xem báo cáo tồn | NOT RUN | — |
| UC05-T02 | Báo cáo theo kỳ | NOT RUN | — |
| UC05-T03 | Khoảng ngày không hợp lệ | PASS | — |
| UC05-T04 | Cảnh báo tồn thấp | NOT RUN | — |
| UC05-T05 | Cảnh báo hạn sử dụng | NOT RUN | — |
| UC05-T06 | Không có dữ liệu | PASS | — |
| UC05-T07 | Khách hàng không có quyền báo cáo | PASS | — |
| UC05-T08 | Tổng quan kho trên di động | NOT RUN | — |
| UC06-T01 | Tìm theo mã lô | NOT RUN | — |
| UC06-T02 | Tìm theo SKU hoặc tên | NOT RUN | — |
| UC06-T03 | Đối chiếu tồn và giữ tồn | NOT RUN | — |
| UC06-T04 | Tồn không khả dụng | NOT RUN | — |
| UC06-T05 | Tra sổ biến động | NOT RUN | — |
| UC06-T06 | Không tìm thấy | PASS | — |
| UC06-T07 | Kho ngoài phạm vi | NOT RUN | — |
| UC06-T08 | Đổi trang khi đổi bộ lọc | BLOCKED | Cần ít nhất hai trang tồn theo quyền nhân viên. |
| UC07-T01 | Tạo và chốt phạm vi | PASS | — |
| UC07-T02 | Ghi phiên đếm đủ phạm vi | NOT RUN | — |
| UC07-T03 | Đếm thành phẩm theo quy cách | NOT RUN | — |
| UC07-T04 | Thiếu vị trí | NOT RUN | — |
| UC07-T05 | Người ngoài Hội đồng | PASS | — |
| UC07-T06 | Chênh lệch cần đếm lại độc lập | NOT RUN | — |
| UC07-T07 | Không chênh lệch và đóng biên bản | NOT RUN | — |
| UC07-T08 | Hủy hoặc hết hạn khóa | PASS | — |
| UC08-T01 | Xác minh và đề nghị điều chỉnh | NOT RUN | — |
| UC08-T02 | Thiếu bằng chứng | NOT RUN | — |
| UC08-T03 | Lý do không hợp lệ | NOT RUN | — |
| UC08-T04 | Bằng chứng sai phạm vi | NOT RUN | — |
| UC08-T05 | Sai vòng đếm | NOT RUN | — |
| UC08-T06 | Xác minh không điều chỉnh | NOT RUN | — |
| UC08-T07 | Không điều chỉnh từ hàng chưa định danh | NOT RUN | — |
| UC08-T08 | Từ chối actor sai quyền | NOT RUN | — |
| UC09-T01 | Duyệt chênh lệch thiếu | NOT RUN | — |
| UC09-T02 | Duyệt chênh lệch thừa | NOT RUN | — |
| UC09-T03 | Từ chối có lý do | NOT RUN | — |
| UC09-T04 | Từ chối thiếu lý do | NOT RUN | — |
| UC09-T05 | Người đề nghị tự duyệt | NOT RUN | — |
| UC09-T06 | Bấm lặp hoặc hai tab cùng duyệt | NOT RUN | — |
| UC09-T07 | Xung đột tồn đang giữ | NOT RUN | — |
| UC09-T08 | Khóa hoặc thế hệ đã hết hiệu lực | NOT RUN | — |
| UC10-T01 | Tạo nguyên liệu hợp lệ | PASS | — |
| UC10-T02 | Trùng mã | PASS | — |
| UC10-T03 | Thiếu dữ liệu bắt buộc | PASS | — |
| UC10-T04 | Sửa thông tin mô tả | PASS | — |
| UC10-T05 | Đổi đơn vị đã có lịch sử | PASS | — |
| UC10-T06 | Khóa và mở khóa | PASS | — |
| UC10-T07 | Xóa nguyên liệu có lịch sử | NOT RUN | — |
| UC10-T08 | Chỉ có quyền xem | NOT RUN | — |
| UC11-T01 | Tạo đơn với hồ sơ giao đủ | PASS | — |
| UC11-T02 | Hồ sơ thiếu số điện thoại | PASS | — |
| UC11-T03 | Thông tin riêng của đơn | PASS | — |
| UC11-T04 | Ngày giao ít hơn 7 ngày | PASS | — |
| UC11-T05 | Xác nhận đơn và chốt tiền | PASS | — |
| UC11-T06 | Xác nhận bản nháp muộn | NOT RUN | — |
| UC11-T07 | Phạm vi khách hàng | NOT RUN | — |
| UC11-T08 | Đóng form bằng bàn phím | PASS | Edge: Esc, focus, số đơn giữ nguyên. |
| UC12-T01 | Ghi sổ xuất đã giữ tồn | NOT RUN | — |
| UC12-T02 | Phiếu chưa xác nhận phân bổ | NOT RUN | — |
| UC12-T03 | Sai kho | NOT RUN | — |
| UC12-T04 | Lô mất điều kiện sau phân bổ | NOT RUN | — |
| UC12-T05 | Giữ tồn hết hạn | NOT RUN | — |
| UC12-T06 | Thao tác lặp | NOT RUN | — |
| UC12-T07 | Xác nhận giao một phần | NOT RUN | — |
| UC12-T08 | Giao vượt lượng đã xuất | NOT RUN | — |
| UC13-T01 | Phân bổ đúng nguồn QC | NOT RUN | — |
| UC13-T02 | Nguồn chưa chốt QC | NOT RUN | — |
| UC13-T03 | Vượt lượng QC còn lại | NOT RUN | — |
| UC13-T04 | Sai lô hoặc đơn vị | NOT RUN | — |
| UC13-T05 | Sai vị trí nguyên liệu | NOT RUN | — |
| UC13-T06 | Thiếu sức chứa hoặc vị trí khóa | NOT RUN | — |
| UC13-T07 | Mở lại phân bổ | NOT RUN | — |
| UC13-T08 | Phân bổ cũ hoặc ngoài scope | NOT RUN | — |
| UC14-T01 | Yêu cầu trả đúng lượng đã giao | NOT RUN | — |
| UC14-T02 | Trả vượt lượng giao | NOT RUN | — |
| UC14-T03 | Tiếp nhận vật lý vào cách ly | NOT RUN | — |
| UC14-T04 | QC hàng trả | NOT RUN | — |
| UC14-T05 | Tổng QC không khớp | NOT RUN | — |
| UC14-T06 | Hàng chưa định danh | NOT RUN | — |
| UC14-T07 | Không đủ quyền/scope | NOT RUN | — |
| UC14-T08 | Kiểm lại vượt quota | NOT RUN | — |
| UC15-T01 | Giữ tồn đúng FEFO | NOT RUN | — |
| UC15-T02 | Sai thứ tự FEFO | NOT RUN | — |
| UC15-T03 | Lô không đủ điều kiện | NOT RUN | — |
| UC15-T04 | Nguồn hoặc scope không hợp lệ | NOT RUN | — |
| UC15-T05 | Hai phiếu tranh cùng tồn | NOT RUN | — |
| UC15-T06 | Gia hạn giữ tồn | NOT RUN | — |
| UC15-T07 | Mở lại hoặc hủy giữ tồn | NOT RUN | — |
| UC15-T08 | Phiếu nguyên liệu quản lý lập và gửi | NOT RUN | — |
| UC16-T01 | Ghi sổ thành phẩm đạt QC | NOT RUN | — |
| UC16-T02 | Nhập từng phần | NOT RUN | — |
| UC16-T03 | Vượt lượng đạt chưa nhập | NOT RUN | — |
| UC16-T04 | Sức chứa đổi trước ghi sổ | NOT RUN | — |
| UC16-T05 | Không đủ quyền hoặc sai kho | NOT RUN | — |
| UC16-T06 | Ghi sổ lặp | NOT RUN | — |
| UC16-T07 | Hoàn thành từng phân công | NOT RUN | — |
| UC16-T08 | Không cộng hàng lỗi hoặc hàng trả | NOT RUN | — |
| UC17-T01 | Nhập lại phần QC đạt | NOT RUN | — |
| UC17-T02 | Chưa có kết luận QC | NOT RUN | — |
| UC17-T03 | Vượt lượng được phép | NOT RUN | — |
| UC17-T04 | Sai kho nguồn | NOT RUN | — |
| UC17-T05 | Sai lô gốc | NOT RUN | — |
| UC17-T06 | Kho hoặc vị trí không khả dụng | NOT RUN | — |
| UC17-T07 | Sai quyền ghi sổ | NOT RUN | — |
| UC17-T08 | Ghi sổ lặp | NOT RUN | — |
| UC18-T01 | Lập phương án xử lý lỗi | NOT RUN | — |
| UC18-T02 | Duyệt độc lập | NOT RUN | — |
| UC18-T03 | Tự duyệt bị chặn | NOT RUN | — |
| UC18-T04 | Từ chối hoặc thiếu lý do | NOT RUN | — |
| UC18-T05 | Thực hiện khi chưa duyệt | NOT RUN | — |
| UC18-T06 | Tái xử lý và QC lại | NOT RUN | — |
| UC18-T07 | Tiêu hủy hoặc trả nhà cung cấp | NOT RUN | — |
| UC18-T08 | Lượng xử lý vượt tồn | NOT RUN | — |
| UC19-T01 | Tạo kho hợp lệ | PASS | — |
| UC19-T02 | Tạo vị trí trong kho | PASS | — |
| UC19-T03 | Đơn vị sức chứa sai | PASS | — |
| UC19-T04 | Hạ sức chứa dưới lượng chiếm | NOT RUN | — |
| UC19-T05 | Khóa vị trí | NOT RUN | — |
| UC19-T06 | Mở khóa vị trí hợp lệ | NOT RUN | — |
| UC19-T07 | Vị trí ngưng sử dụng | NOT RUN | — |
| UC19-T08 | Sửa ngoài scope hoặc xóa có tồn | NOT RUN | — |
| UC20-T01 | Tạo lô dùng HSD mặc định | PASS | — |
| UC20-T02 | Nhập HSD thực tế | PASS | — |
| UC20-T03 | Ngày không hợp lệ | PASS | — |
| UC20-T04 | Mã lô trùng | PASS | — |
| UC20-T05 | Đổi HSD mặc định của SKU | NOT RUN | — |
| UC20-T06 | Không sửa hồi tố lô đã giao dịch | NOT RUN | — |
| UC20-T07 | Tra cứu tồn theo lô và HSD | NOT RUN | — |
| UC20-T08 | Khóa hoặc xóa lô có lịch sử | NOT RUN | — |
| UC21-T01 | Ghi sổ nguyên liệu đạt QC | NOT RUN | — |
| UC21-T02 | Nhập nhiều đợt | NOT RUN | — |
| UC21-T03 | Vượt lượng đạt còn lại | NOT RUN | — |
| UC21-T04 | Hàng không đạt QC | NOT RUN | — |
| UC21-T05 | Vị trí không đúng nhóm vật tư | NOT RUN | — |
| UC21-T06 | Sức chứa hoặc khóa thay đổi trước ghi sổ | NOT RUN | — |
| UC21-T07 | Sai quyền hoặc sai phạm vi kho | NOT RUN | — |
| UC21-T08 | Ghi sổ lặp hoặc tab cũ | NOT RUN | — |
| UC22-T01 | Lập yêu cầu từ kế hoạch đủ vật tư | NOT RUN | — |
| UC22-T02 | Gửi yêu cầu hợp lệ | NOT RUN | — |
| UC22-T03 | Kế hoạch thiếu và PO chưa được duyệt đủ | NOT RUN | — |
| UC22-T04 | Đủ tổng nhưng sai vật tư | NOT RUN | — |
| UC22-T05 | Nguồn không đúng trạng thái hoặc phạm vi | NOT RUN | — |
| UC22-T06 | Thừa, thiếu hoặc sai dòng snapshot | NOT RUN | — |
| UC22-T07 | Xóa phiếu nháp | NOT RUN | — |
| UC22-T08 | Phân công theo kho và người nhận | NOT RUN | — |
| UC23-T01 | Tiếp nhận phiếu đã gửi | NOT RUN | — |
| UC23-T02 | Chọn lô theo FEFO và tách lượng | NOT RUN | — |
| UC23-T03 | Loại lô không đủ điều kiện | NOT RUN | — |
| UC23-T04 | Thiếu tồn hoặc vượt hạn mức | NOT RUN | — |
| UC23-T05 | Nhận ngoài phân công hoặc sai người | NOT RUN | — |
| UC23-T06 | Lượng giữ hết hạn hoặc vị trí bị khóa | NOT RUN | — |
| UC23-T07 | Ghi sổ trùng hoặc stale | NOT RUN | — |
| UC23-T08 | Xuất từng phần | NOT RUN | — |
| UC24-T01 | Lưu và gửi QC | NOT RUN | — |
| UC24-T02 | Bắt buộc có lô | NOT RUN | — |
| UC24-T03 | Sai SKU của lô | NOT RUN | — |
| UC24-T04 | Lượng sai hoặc vượt mức của phân công | NOT RUN | — |
| UC24-T05 | Nhiều đợt kê khai cùng phân công | NOT RUN | — |
| UC24-T06 | Kế hoạch chưa duyệt hoặc ngoài xưởng | NOT RUN | — |
| UC24-T07 | Cập nhật sau khi chuyển QC | NOT RUN | — |
| UC24-T08 | Hoàn tất KHSX theo nhập kho thực tế | NOT RUN | — |
| UC25-T01 | Tạo SKU chai hoặc lon | NOT RUN | — |
| UC25-T02 | Dữ liệu bắt buộc và mã duy nhất | NOT RUN | — |
| UC25-T03 | Quy cách lốc, thùng, pallet | NOT RUN | — |
| UC25-T04 | Phiên bản quy cách có lịch sử | NOT RUN | — |
| UC25-T05 | Hạn mặc định và hạn thực tế của lô | NOT RUN | — |
| UC25-T06 | Giá theo đơn vị và snapshot | NOT RUN | — |
| UC25-T07 | Khóa SKU có lịch sử | NOT RUN | — |
| UC25-T08 | Tách quyền xem và sửa | NOT RUN | — |
| UC26-T01 | Nhận thiếu vật tư mà không có scope xưởng | NOT RUN | — |
| UC26-T02 | Lưu nháp và gửi duyệt | NOT RUN | — |
| UC26-T03 | Gợi ý giá nhà cung cấp | NOT RUN | — |
| UC26-T04 | Thiếu dữ liệu hoặc lượng/giá sai | NOT RUN | — |
| UC26-T05 | Vượt nhu cầu còn được mua | NOT RUN | — |
| UC26-T06 | Đơn vị và làm tròn VND | NOT RUN | — |
| UC26-T07 | Nguồn không vào hàng đợi mua | NOT RUN | — |
| UC26-T08 | Xóa nháp và giữ lịch sử đơn đã gửi | NOT RUN | — |
| UC27-T01 | Duyệt PO hợp lệ | NOT RUN | — |
| UC27-T02 | Từ chối có lý do | NOT RUN | — |
| UC27-T03 | Bắt buộc lý do từ chối | NOT RUN | — |
| UC27-T04 | Chặn tự duyệt | NOT RUN | — |
| UC27-T05 | Sai quyền hoặc ngoài phạm vi | NOT RUN | — |
| UC27-T06 | PO đã xử lý và phiên bản cũ | NOT RUN | — |
| UC27-T07 | Hai PO cạnh tranh quota | NOT RUN | — |
| UC27-T08 | Mở yêu cầu cấp NL đúng mức | NOT RUN | — |
| UC29-T01 | Tiếp nhận đúng PO và lô | NOT RUN | — |
| UC29-T02 | QC chia đạt và không đạt | NOT RUN | — |
| UC29-T03 | Toàn bộ lô không đạt | NOT RUN | — |
| UC29-T04 | Tổng lượng QC không khớp | NOT RUN | — |
| UC29-T05 | PO chưa duyệt hoặc lô sai vật tư | NOT RUN | — |
| UC29-T06 | Nhận nhiều đợt và chặn vượt PO | NOT RUN | — |
| UC29-T07 | Thiếu quyền hoặc không đúng kho | NOT RUN | — |
| UC29-T08 | Xác nhận lặp biên bản | NOT RUN | — |
| UC30-T01 | Cấp mã lô tự động | PASS | — |
| UC30-T02 | Không đổi vật tư hoặc mã lô cũ | PASS | — |
| UC30-T03 | Bắt buộc HSD theo vật tư | PASS | — |
| UC30-T04 | Thứ tự ngày và lô hết hạn | NOT RUN | — |
| UC30-T05 | Truy vết theo vị trí | NOT RUN | — |
| UC30-T06 | Sinh mã khi thao tác đồng thời | NOT RUN | — |
| UC30-T07 | Lô đã phát sinh chứng từ | NOT RUN | — |
| UC30-T08 | Người xem không được tạo hoặc sửa | NOT RUN | — |
