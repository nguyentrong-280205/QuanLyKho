# Hướng dẫn test giao diện theo từng luồng

Địa chỉ: http://localhost:8090 · Tài khoản `khach01`, `kehoach01`, `muahang01`, `giamdoc01`, `quanlykho01`, `nhanvienkho01`, `qc01`, `xuong01`, `kiemke01`, `kiemke02` · Mật khẩu `kho123456789`.

**Cách đọc**: mỗi luồng gồm các bước đánh số. Cột "Kết quả mong đợi" lấy từ lần chạy thật qua API trên DB đã seed. Tên menu lấy từ cấu hình điều hướng. **Tên nút cụ thể chưa được xác minh bằng trình duyệt**: nếu nút trên màn hình khác tên ghi ở đây thì ghi lại vào mục "Lệch" cuối mỗi luồng. Dấu `[ ]` để bạn tích khi đã test.

## 0. Chuẩn bị

### Tài khoản
| Tài khoản | Việc được làm |
|---|---|
| khach01 | Tạo đơn, **Đặt hàng**, xem đơn của mình, yêu cầu trả hàng |
| giamdoc01 (giám đốc) | Xác nhận/từ chối đơn; duyệt kế hoạch, đơn mua, phương án xử lý lỗi, điều chỉnh tồn |
| kehoach01 | Lập, sửa kế hoạch sản xuất |
| muahang01 | Lập, gửi đơn mua nguyên liệu |
| quanlykho01 (quản lý kho) | Lập và duyệt phân bổ phiếu nhập/xuất; tạo/chốt/hủy phiên kiểm kê; xác minh chênh lệch; lập và thực hiện phương án xử lý lỗi |
| nhanvienkho01 (nhân viên kho) | Ghi sổ nhập/xuất, xác nhận giao hàng |
| qc01 | Lập và xác nhận biên bản QC |
| xuong01 | Yêu cầu cấp nguyên liệu, đề nghị nhập thành phẩm |
| kiemke01, kiemke02 | Hội đồng kiểm kê: nhập số đếm, xác nhận hoàn tất đếm |

Nguyên tắc tách vai: người lập không tự duyệt; quản lý kho duyệt phân bổ nhưng **nhân viên mới ghi sổ**.

### Dữ liệu đã seed
| Mục | Giá trị |
|---|---|
| Sản phẩm | Thành phẩm mẫu 500 ml. 1 lốc = 6 chai, 1 thùng = 24 chai. Giá: 12.000 ₫/chai, 72.000 ₫/lốc, 288.000 ₫/thùng |
| Kho nguyên liệu | 3 lô: 500 kg, 300 kg, 200 kg |
| Kho thành phẩm | Lô `…-01`: 960 chai (40 thùng); lô `…-02`: 240 chai (10 thùng) |
| Kho hàng lỗi | Lô `…-04`: 30 chai lỗi "Móp vỏ chai"; lô `…-05`: 12 chai lỗi "Hở nắp, rò rỉ"; lô `…-01`: 1 chai lỗi "RO_RI"; lô `…-06`: 18 chai **đạt**, "Đã tái chế…, chờ bán giảm giá" |
| Đơn hàng | DH01 `NHAP`; DH02 `CHO_XAC_NHAN`; DH03 `XAC_NHAN` (4 thùng, chưa xuất); DH04 `HUY` (lý do: ngoài vùng phục vụ); DH05 `DA_GIAO` |
| Phiên kiểm kê | KK01 đến KK04 đã hoàn thành (tạo tồn đầu kỳ) |

Dữ liệu sẽ thay đổi sau mỗi lần test; mỗi luồng ghi rõ "điều kiện đầu".

### Quy ước mã lỗi thường gặp (để đối chiếu thông báo)
`FORBIDDEN` không có quyền · `INVALID_STATE` sai trạng thái · `STALE_VERSION` dữ liệu đã đổi, tải lại · `FEFO_REQUIRED` sai thứ tự lô · `ISSUE_SOURCE_QUOTA` vượt số lượng đơn · `STOCKTAKE_LOCKED` vị trí đang kiểm kê · `LOT_EXPIRED` lô hết hạn.

---

## Luồng A. Khách đặt hàng → giám đốc xác nhận hoặc từ chối

Trạng thái: `NHAP` → (Đặt hàng) `CHO_XAC_NHAN` → (giám đốc xác nhận) `XAC_NHAN`. Giám đốc từ chối: `HUY` (lý do không bắt buộc).

### A1. Xác nhận
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | customer | Menu **Đơn hàng** → tạo đơn: hạn giao, địa chỉ, người nhận, SĐT, 1 dòng (SP, đơn vị Thùng, quy cách, số lượng 2) | Đơn `NHAP`; có tạm tính 576.000 ₫ |
| 2 | customer | Mở đơn, bấm **Đặt hàng** | Đơn "Chờ xác nhận"; giá được chốt; **không có nút xác nhận** |
| 3 | customer | Thử xem DH khác không phải của mình | Không thấy |
| 4 | board | **Đơn hàng**, lọc "Chờ xác nhận" | Thấy đơn vừa đặt và DH02 |
| 5 | board | Mở đơn, bấm **Xác nhận đơn** | Đơn "Xác nhận" |
| 6 | customer | Xem lại đơn | Trạng thái "Xác nhận" |
| 7 | warehouse | **Xuất kho thành phẩm**, tìm đơn | Đơn xuất hiện (chỉ sau bước 5) |
| 8 | planner | **Kế hoạch sản xuất**, chọn đơn | Đơn xuất hiện (chỉ sau bước 5) |

### A2. Từ chối
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | board | Mở DH02, bấm **Từ chối đơn**, **bỏ trống** lý do | Từ chối được; đơn "Bị từ chối", không hiện "Lý do từ chối" |
| 2 | board | Lặp lại với một đơn khác, nhập lý do | Đơn "Bị từ chối"; hiện "Lý do từ chối: …" |
| 3 | customer | Xem đơn bị từ chối | Thấy trạng thái và lý do (nếu có) |

### A3. Phải bị chặn
- [ ] customer không thấy nút xác nhận/từ chối.
- [ ] planner, purchasing, warehouse, staff, qc, workshop không có menu hoặc nút xác nhận/từ chối đơn.
- [ ] Đơn `NHAP`/`CHO_XAC_NHAN`: warehouse không lập được phiếu xuất; planner không lập được kế hoạch.
- [ ] Xác nhận hoặc từ chối đơn đã `XAC_NHAN`/`HUY`: bị chặn.

Lệch giao diện: ………………

---

## Luồng B. Đủ hàng → xuất kho → giao hàng

**Điều kiện đầu**: DH03 (`XAC_NHAN`, 4 thùng = 96 chai); kho thành phẩm có 960 + 240 chai.

| # | Tài khoản | Menu | Thao tác | Kết quả mong đợi |
|---|---|---|---|---|
| 1 | warehouse | **Xuất kho thành phẩm** | Chọn DH03, kho thành phẩm, bấm gợi ý | Gợi ý theo FEFO (lô hết hạn sớm trước); không báo thiếu |
| 2 | warehouse | **Xuất kho thành phẩm** | Chọn nhân viên phụ trách → lập phiếu | Phiếu `DA_PHAN_BO`; chưa giữ tồn |
| 3 | warehouse | **Xuất kho thành phẩm** | **Duyệt phân bổ** | Phiếu `DA_XAC_NHAN`; tồn giữ chỗ 96 chai |
| 4 | warehouse | **Tra cứu tồn và sổ kho** | Xem lô vừa giữ | "Giữ" = 96, "Khả dụng" giảm tương ứng |
| 5 | staff | **Xuất kho thành phẩm** | Mở phiếu được giao → **Ghi sổ** | Phiếu `HOAN_THANH`; tồn giảm 96; sinh phiếu giao hàng |
| 6 | staff | **Giao hàng thành công** | Mở phiếu giao → nhập số lượng giao = 96, thời điểm giao (sau thời điểm xuất kho) → xác nhận | Đơn `DA_GIAO` |
| 7 | customer | **Đơn hàng** | Xem DH03 | "Đã giao" |

**Giao từng phần**: ở bước 6 nhập giao 48 → đơn vẫn `DANG_GIAO`; giao thêm 48 → `DA_GIAO`.

### Phải bị chặn
- [ ] customer, staff, board, qc lập phiếu xuất: không có quyền.
- [ ] Xuất 5 thùng cho đơn 4 thùng: `ISSUE_SOURCE_QUOTA`.
- [ ] Chọn lô mới trước lô cũ: lập nháp được, **duyệt phân bổ bị `FEFO_REQUIRED`**.
- [ ] staff ghi sổ khi phiếu chưa duyệt: `INVALID_STATE`.
- [ ] warehouse tự ghi sổ: bị chặn. board duyệt hoặc ghi sổ phiếu xuất: bị chặn.
- [ ] Ghi sổ lần 2: bị chặn.
- [ ] Giao vượt lượng đã xuất: bị chặn.
- [ ] Nhập thời điểm giao trước thời điểm xuất kho: `DELIVERY_DATE_INVALID`.

Lệch giao diện: ………………

---

## Luồng C. Không đủ hàng → sản xuất → nhập kho → giao

**Điều kiện đầu**: tạo đơn lớn (ví dụ 100 thùng = 2.400 chai, nhiều hơn tồn 1.200 chai), đặt hàng và giám đốc xác nhận (Luồng A1).

```
Đơn → Kế hoạch (planner) → giám đốc duyệt → [thiếu NL] Đơn mua (purchasing) → giám đốc duyệt
→ NCC giao NL (staff) → QC NL (qc) → Nhập NL (warehouse duyệt, staff ghi sổ)
→ Cấp NL cho xưởng (workshop yêu cầu, warehouse duyệt, staff ghi sổ, workshop nhận)
→ Xưởng sản xuất → đề nghị nhập TP (workshop) → QC TP (qc)
→ Nhập TP (warehouse duyệt, staff ghi sổ) → Luồng B
```

### C1. Kế hoạch sản xuất
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | planner | **Kế hoạch sản xuất** → tạo kế hoạch từ đơn: xưởng, SP, số lượng, BOM, ngày, vật tư | Kế hoạch `CHO_DUYET` |
| 2 | planner | Sửa kế hoạch khi còn `CHO_DUYET` | Cho phép |
| 3 | planner | Tự duyệt kế hoạch | Không có nút/bị chặn |
| 4 | board | Mở kế hoạch → **Duyệt** | `DA_DUYET` |
| 4b | board | Hoặc **Từ chối**, nhập lý do | Trả về planner; **giải phóng hạn mức đơn** để lập kế hoạch khác |

Chặn: tổng số lượng kế hoạch vượt đơn quá 5% → `ORDER_QUOTA_EXCEEDED`. Kế hoạch được phép đổi vật tư so với BOM miễn tổng không vượt.

### C2. Mua nguyên liệu (khi kế hoạch thiếu NL)
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | purchasing | **Đơn mua nguyên liệu** → tạo: kế hoạch, NCC, vật tư, số lượng, đơn giá | Nháp |
| 2 | purchasing | **Gửi duyệt** | Chờ giám đốc |
| 3 | board | **Duyệt** hoặc **Từ chối** | `DA_DUYET`; từ chối giải phóng hạn mức mua |

Người duyệt đơn mua là **giám đốc**, không phải nhà cung cấp (hệ thống không có bước nhà cung cấp).

### C3. Giao và QC nguyên liệu
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | warehouse | **Danh mục / Lô hàng**: tạo lô nguyên liệu (ngày sản xuất, hạn dùng) | Lô mới |
| 2 | staff | **Giao nguyên liệu từ NCC**: chọn đơn mua, kho, lô, số lượng | Đợt giao `CHO_QC` |
| 3 | qc | **QC nguyên liệu**: nhập kiểm/đạt/loại → **Xác nhận** | `DA_XAC_NHAN` |

### C4. Nhập kho nguyên liệu
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | warehouse | **Nhập kho nguyên liệu**: chọn nguồn QC, kho, vị trí → lập → **Duyệt phân bổ** | `DA_XAC_NHAN` |
| 2 | staff | **Ghi sổ** | `HOAN_THANH`; tồn NL tăng đúng số lượng **đạt** |

Chặn: nhập vượt lượng đạt → `QC_RECEIPT_QUOTA`.

### C5. Cấp nguyên liệu cho xưởng
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | workshop | **Yêu cầu cấp nguyên liệu**: tạo và gửi theo kế hoạch đã duyệt | Chờ xử lý |
| 2 | warehouse | **Xuất kho nguyên liệu**: phân công nhân viên, lập phiếu theo FEFO, duyệt | `DA_XAC_NHAN` |
| 3 | staff | **Xuất kho nguyên liệu**: ghi sổ | Tồn NL giảm |
| 4 | workshop | Xác nhận đã nhận | Hoàn tất cấp |

### C6. Nhập thành phẩm
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | workshop | **Yêu cầu nhập thành phẩm**: đề nghị theo lô | Chờ QC |
| 2 | qc | **QC thành phẩm** → đạt/loại → **Xác nhận** | `DA_XAC_NHAN` |
| 3 | warehouse | **Nhập kho thành phẩm**: lập phiếu phần **đạt** vào kho thành phẩm → duyệt | `DA_XAC_NHAN` |
| 4 | staff | **Ghi sổ** | Tồn TP tăng; kế hoạch tự `HOAN_THANH` khi đủ sản lượng |

Sau đó làm tiếp **Luồng B** cho đơn lớn.

Lệch giao diện: ………………

---

## Luồng D. QC loại hàng

### D1. Nguyên liệu bị loại
Ví dụ NCC giao 5 kg: QC đạt 3, loại 2.

| # | Thao tác | Kết quả mong đợi |
|---|---|---|
| 1 | qc lập biên bản có số loại nhưng **không ghi lý do** | Bị chặn (`QC_REASON_REQUIRED`) |
| 2 | qc ghi lý do → Xác nhận | Đạt 3, loại 2; hàng loại chưa vào tồn |
| 3 | Nhập 4 kg (nhiều hơn 3 kg đạt) | `QC_RECEIPT_QUOTA` |
| 4 | Nhập 3 kg đạt | Tồn NL +3 |
| 5 | Nhập 2 kg loại vào kho | Bị chặn (`MATERIAL_REJECT_RETURNED_TO_SUPPLIER`): nhân viên trả hàng cho NCC lúc giao, không nhập kho |
| 6 | Lập phương án xử lý (trả NCC/tái chế/huỷ) cho 2 kg loại | Bị chặn, cùng lý do |
| 7 | NCC giao bù 2 kg → QC → nhập | Đơn mua `NHAN_MOT_PHAN` → `HOAN_THANH` khi đủ |
| 8 | Giao thêm khi đơn mua đã đủ | `INVALID_STATE` |

### D2. Thành phẩm bị loại → kho hàng lỗi
Ví dụ sản xuất 120 chai: QC đạt 100, loại 20.

| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | qc | **QC thành phẩm**: loại 20, **ghi lý do** (đây là mô tả lỗi) | Không có lý do thì bị chặn |
| 2 | warehouse + staff | **Nhập kho thành phẩm**: nhập 100 đạt | Tồn +100; nhập 101 bị chặn |
| 3 | warehouse | **Tiếp nhận hàng lỗi**: nhập 20 loại vào **kho thành phẩm** | Bị chặn (`WAREHOUSE_TYPE`) |
| 4 | warehouse | **Tiếp nhận hàng lỗi**: nhập 20 vào **kho hàng lỗi**, chọn nhân viên | Được |
| 5 | warehouse | Tự ghi sổ | Bị chặn (cần nhân viên được giao) |
| 6 | staff | Ghi sổ | Tồn nhóm "Không đạt" (`FAILED`) = 20 ở kho hàng lỗi |

Lệch giao diện: ………………

---

## Luồng E. Xử lý hàng lỗi (tái chế / huỷ / trả nhà cung cấp)

Trạng thái: lập → **Gửi duyệt** → giám đốc quyết định → **Thực hiện**. Menu: **Xử lý lỗi / tái xử lý**.

**Điều kiện đầu**: có hàng lỗi chưa xử lý (ví dụ lô "Móp vỏ chai": 30 chai).

| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | warehouse | Lập phương án: tái chế 20, huỷ 10 | Lập tổng > 30 thì bị chặn (`REJECTED_QUOTA`) |
| 2 | warehouse | **Gửi duyệt** | Chờ giám đốc |
| 3 | customer, staff, qc, warehouse | Tự duyệt | Bị chặn |
| 4 | board | **Từ chối** không lý do | Bị chặn (từ chối cần lý do) |
| 5 | board | **Từ chối** có lý do | Phương án bị từ chối; hạn mức được giải phóng, lập lại được |
| 6 | warehouse | Thực hiện phương án chưa duyệt hoặc bị từ chối | Bị chặn |
| 7 | board | **Duyệt** phương án mới | Được duyệt |
| 8 | warehouse | **Thực hiện** | Tái chế: "Không đạt" giảm 20, "Cách ly" tăng 20, tạo đợt tái xử lý chờ QC. Huỷ: "Không đạt" giảm 10 |

### E2. QC lô tái chế
| # | Thao tác | Kết quả mong đợi |
|---|---|---|
| 1 | qc lập QC cho đợt tái xử lý: đạt 15, loại 5 | Tồn chưa đổi cho đến khi nhập |
| 2 | warehouse nhập hàng tái chế đạt vào **kho thành phẩm** | Bị chặn (`SOURCE_WAREHOUSE_MISMATCH`) |
| 3 | warehouse nhập vào **kho hàng lỗi** | 15 đạt (nhóm đạt), 5 chuyển "Không đạt" |
| 4 | Huỷ phần còn lỗi | "Không đạt" về 0 |

Quy ước đã chốt: hàng lỗi và hàng tái chế chỉ nằm ở kho hàng lỗi.

Lệch giao diện: ………………

---

## Luồng F. Mô tả lỗi và xuất bán hàng ở kho hàng lỗi (FEFO)

| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | warehouse | **Tra cứu tồn và sổ kho**, xem dòng kho hàng lỗi | Mỗi dòng có mô tả "Hàng lỗi: Móp vỏ chai" / "Hàng lỗi: Hở nắp, rò rỉ" / "Hàng lỗi: RO_RI"; lô 6 (đạt) hiện "Hàng lỗi: Đã tái chế…" |
| 2 | warehouse | Xem dòng kho thành phẩm | **Không** có mô tả lỗi |
| 3 | warehouse | Tạo và xác nhận một đơn mới (customer đặt, board xác nhận), vào **Xuất kho thành phẩm**, chọn **kho hàng lỗi**, bấm gợi ý | Chỉ gợi ý lô còn **đạt** (18 chai, lô 6); hàng "Không đạt" không được gợi ý; có mô tả lỗi ở lô; nếu đơn lớn hơn thì báo phần thiếu |
| 4 | warehouse → staff | Lập, duyệt, ghi sổ, giao | Tồn đạt ở kho hàng lỗi giảm đúng |

**Cần bạn quyết**: hiện hàng lỗi vẫn bán được nếu có tồn đạt và không có bước giám đốc hay cảnh báo riêng.

Lệch giao diện: ………………

---

## Luồng G. Kiểm kê (UC07, UC08, UC09)

Trạng thái phiên: `NHAP` → (chốt) `DANG_DEM` → (nộp vòng đếm) `CHO_XAC_NHAN` → (hội đồng xác nhận) `DA_XAC_NHAN` (nếu có chênh lệch) → `HOAN_THANH`. Không chênh lệch: hoàn thành ngay sau xác nhận. Menu: **Kiểm kê kho**.

> Người đếm tự đếm hàng ngoài kho rồi **chỉ nhập số** vào hệ thống. Khi test hãy nhập số đơn giản.

### G1. Tạo và chốt phiên (UC07)
| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | warehouse | **Kiểm kê kho** → tạo phiên: kho thành phẩm, 1 vị trí, hai thành viên (council, council2) | Phiên `NHAP` |
| 2 | board, staff, council, customer, qc | Thử tạo phiên | Bị chặn |
| 3 | warehouse | Tạo phiên trùng vị trí hoặc trùng thành viên | `DUPLICATE_SCOPE` |
| 4 | warehouse | **Chốt** (cutoff) | Phiên `DANG_DEM`; hệ thống chụp tồn và **khóa vị trí** (hạn 60 phút) |
| 5 | council | Thử nhập số khi phiên còn `NHAP` | Bị chặn |

### G2. Khóa vị trí
| # | Thao tác | Kết quả mong đợi |
|---|---|---|
| 1 | warehouse lập phiếu xuất từ vị trí đang kiểm kê | `STOCKTAKE_LOCKED` |
| 2 | Xem gợi ý xuất kho | Không gợi ý hàng ở vị trí khóa |
| 3 | Phiếu xuất đã duyệt **trước** khi chốt, ghi sổ **sau** khi chốt | `STOCKTAKE_LOCKED` (`AC-KK04`) |
| 4 | warehouse **Gia hạn khóa** thêm 30 phút | Được; thêm hơn 60 phút/lần hoặc quá 240 phút từ lúc chốt thì `LEASE_RENEW_LIMIT` |
| 5 | **Hủy phiên** không lý do | Bị chặn |
| 6 | **Hủy phiên** có lý do | Phiên hủy, vị trí mở khóa, xuất kho được trở lại |

### G3. Nhập số đếm (council)
Điều kiện: phiên `DANG_DEM`. Hệ thống: lô 1 (kho thành phẩm) 960 chai, lô 2 240 chai.

| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | warehouse, board, staff, customer, qc | Thử nhập số đếm | Bị chặn |
| 2 | council | Nhập số đếm vòng 1, nhưng **bỏ sót** một dòng vị trí | Bị chặn (phải đếm hoặc xác nhận trống mọi vị trí) |
| 3 | council | Nhập chai lẻ **1,5** | Bị chặn (phải là số nguyên) |
| 4 | council | Đếm theo **thùng/lốc/pallet** của lô đã đăng ký | Dùng quy cách gắn với lô, lưu đúng số bao gói đã nhập |
| 5 | council | Không ghi tình trạng hàng | Bị chặn |
| 6 | council | Nhập số lô 1 = **40 thùng + 0 chai lẻ**, lô 2 = **10 thùng** → **Nộp** | Vòng 1 `DA_NOP`; phiên `CHO_XAC_NHAN` |
| 7 | council2 | Nộp phiên của council | Bị chặn |

Kiểm tra quy đổi (`AC-KK01`): đếm **2 thùng + 3 chai lẻ** ở một lô → hệ thống ghi **51 chai** (1 thùng = 24).

Hai lô khác nhau luôn là hai dòng riêng, không gộp (`AC-KK02`).

### G4. Vòng đếm lại
- Nếu số vòng 1 **khớp** hệ thống: hội đồng xác nhận là xong, phiên `HOAN_THANH`.
- Nếu **có lệch**: bắt buộc **người khác** đếm lại.

| # | Tài khoản | Thao tác | Kết quả mong đợi |
|---|---|---|---|
| 1 | council | Xác nhận khi có lệch mà chưa đếm lại | Bị chặn (`INDEPENDENT_RECOUNT_REQUIRED`) |
| 2 | council | Tự đếm lại vòng 2 | Bị chặn (người đếm lại phải khác người đếm đầu) |
| 3 | council2 | Nhập số vòng 2 → **Nộp** | Vòng 2 `DA_NOP` |
| 4 | council | **Xác nhận hoàn tất** | Phiên `DA_XAC_NHAN`; hệ thống tạo dòng chênh lệch (so số vòng cuối với tồn hệ thống) |
| 5 | warehouse, board, staff | Thử xác nhận | Bị chặn |

Lưu ý: hệ thống **không** so vòng 1 với vòng 2; lấy số vòng cuối làm số chính thức.

### G5. Xác minh chênh lệch (UC08, warehouse)
| # | Thao tác | Kết quả mong đợi |
|---|---|---|
| 1 | Mở dòng chênh lệch → **Xác minh**, nhập lý do, **tải ảnh/PDF bằng chứng**, chọn "Đề nghị điều chỉnh" | Đề nghị `CHO_DUYET`. **Thiếu bằng chứng hoặc lý do: bị chặn** (lỗi 422) |
| 2 | Tải tệp `.exe` làm bằng chứng | Bị chặn (chỉ PNG/JPEG/PDF) |
| 3 | Xác minh dòng **không** chênh lệch | Bị chặn |
| 4 | customer, board, staff, council, qc xác minh | Bị chặn |
| 5 | Kiểm tra tồn | **Chưa đổi** (`AC-KK05`) |

### G6. Duyệt điều chỉnh (UC09, board)
| # | Thao tác | Kết quả mong đợi |
|---|---|---|
| 1 | warehouse, customer, staff, council, planner duyệt | Bị chặn |
| 2 | board **Từ chối** không lý do | Bị chặn |
| 3 | board **Từ chối** có lý do | Đề nghị `TU_CHOI`; tồn không đổi; phiên `HOAN_THANH` |
| 4 | board **Duyệt** | Tồn điều chỉnh đúng số chênh lệch; **sổ cái** ghi trước/sau (ví dụ 960 → 950) |
| 5 | board duyệt lần 2 cùng đề nghị | Bị chặn (`AC-KK06`) |

### G7. Các tình huống đặc biệt khi kiểm kê
| Tình huống | Cách thử | Kết quả mong đợi |
|---|---|---|
| Tồn hệ thống 0, đếm thấy hàng (`AC-KK09`) | Đếm lô đang 0 tồn, nhập 5 | Chênh lệch **+5**; sau duyệt tồn = 5 |
| Hàng rò rỉ (`AC-KK03`) | Thêm một dòng cùng lô, nhóm **Không đạt**, 1 chai, ghi tình trạng "Rò rỉ" | Dòng riêng nhóm "Không đạt". Sau duyệt **chuyển sang kho hàng lỗi** (không nằm ở kho thành phẩm), có mô tả lỗi, không tăng khả dụng |
| Lô hết hạn (`AC-KK10`) | Đếm một lô quá hạn | Có tồn nhưng **khả dụng = 0**; gợi ý xuất không chọn; lập phiếu xuất bị `LOT_EXPIRED` |
| Hàng để nhầm vị trí (`AC-KK07`) | Phiên 2 vị trí: lô A đếm 0 ở vị trí 1 và 51 ở vị trí 2 | Hai đề nghị **+51** và **−51**; tổng tồn không đổi **nếu duyệt cả hai**. Chỉ duyệt một thì tổng lệch (hệ thống chưa gộp hai đề nghị) |

Lệch giao diện: ………………

---

## Luồng H. Kiểm tra phân quyền tổng quát

Với mỗi tài khoản, đăng nhập và đối chiếu menu bên trái:

| Tài khoản | Menu kỳ vọng |
|---|---|
| customer | Đơn hàng, Giao hàng thành công, Yêu cầu trả hàng |
| board | Tổng quan kho, Đơn hàng, Kế hoạch sản xuất, Đơn mua, Báo cáo, Kiểm kê (duyệt), Xử lý lỗi |
| planner | Kế hoạch sản xuất, Đơn hàng (nguồn) |
| purchasing | Đơn mua nguyên liệu |
| warehouse | Nhập/xuất kho NL và TP, Kiểm kê, Lô hàng, Vị trí, Xử lý lỗi, Tra cứu tồn |
| staff | Các màn ghi sổ nhập/xuất, Giao hàng |
| qc | QC nguyên liệu, thành phẩm, hàng trả; Giao nguyên liệu từ NCC |
| workshop | Yêu cầu cấp NL, Yêu cầu nhập TP |
| council | Kiểm kê (nhập số, xác nhận) |

- [ ] Gõ trực tiếp địa chỉ một màn không thuộc quyền (ví dụ customer vào `/materials/receipts`): bị chặn hoặc chuyển về trang đăng nhập/403.
- [ ] Chưa đăng nhập: mọi trang chuyển về `/login`.

---

## Luồng I. Ghi nhận khi test

| Màn hình | Tài khoản | Bước | Kỳ vọng | Thực tế | Ghi chú/ảnh |
|---|---|---|---|---|---|
| | | | | | |

### Điều mình muốn bạn chú ý trên giao diện
1. "Hàng lỗi: …" có hiện ở **Tra cứu tồn** và gợi ý xuất kho khi chọn kho hàng lỗi không.
2. Nhãn "Chờ xác nhận" của đơn hàng ở màn giám đốc có đúng không (trước đây bị trùng nhãn với kiểm kê).
3. Màn nhập số đếm có hiện sẵn **tồn hệ thống** cho người đếm không (nếu có, cần ẩn).
4. Màn xác minh có ô **tải bằng chứng** không; lỗi thiếu bằng chứng có thông báo dễ hiểu không.
5. Nộp phiên đếm dùng `expectedVersion` của **phiên đếm**, không phải của phiên kiểm kê; nếu giao diện báo "dữ liệu đã thay đổi" khi nộp thì báo lại.

### Điểm hệ thống còn mở (không phải lỗi giao diện)
1. Kế hoạch sản xuất kẹt (110/120) sau khi QC loại hàng và huỷ; xưởng không thể sản xuất bù (`PRODUCTION_QUOTA_EXCEEDED`).
2. Nguyên liệu bị loại không có xử lý trong hệ thống (chỉ trả NCC bên ngoài).
3. Hàng lỗi vẫn bán được nếu có tồn đạt ở kho hàng lỗi.
4. Hàng nhầm vị trí tạo hai đề nghị riêng, chưa gộp.
