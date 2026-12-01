-- Phân công nhân viên kho thực hiện phiếu nhập kho (áp dụng cho phiếu nhập thành phẩm FINISHED).
-- User yêu cầu ngày 01/12/2026: quản lý kho lập phiếu nhập thành phẩm phải chọn nhân viên; phiếu gửi đến đúng
-- nhân viên được giao, nhân viên xác nhận đã nhập xong (ghi sổ) thì tồn kho thành phẩm mới tăng.
-- Chỉ THÊM bảng mới, không sửa/xóa dữ liệu hoặc bảng hiện có. Chạy lại an toàn (IF NOT EXISTS).
-- Quyền: user ứng dụng được cấp SELECT/INSERT/UPDATE/DELETE ở mức database nên tự có quyền trên bảng này.

CREATE TABLE IF NOT EXISTS `PhanCongNhapKho` (
  `receipt_id` BIGINT NOT NULL,
  `staff_id` BIGINT NOT NULL,
  `warehouse_id` BIGINT NOT NULL,
  `assigned_by_id` BIGINT NOT NULL,
  `assigned_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (`receipt_id`, `staff_id`),
  KEY `PhanCongNhapKho_staff_idx` (`staff_id`, `warehouse_id`, `receipt_id`),
  KEY `PhanCongNhapKho_warehouse_fk` (`warehouse_id`),
  KEY `PhanCongNhapKho_assigner_fk` (`assigned_by_id`),
  CONSTRAINT `PhanCongNhapKho_receipt_fk` FOREIGN KEY (`receipt_id`) REFERENCES `PhieuNhapKho` (`id`),
  CONSTRAINT `PhanCongNhapKho_staff_fk` FOREIGN KEY (`staff_id`) REFERENCES `TaiKhoan` (`id`),
  CONSTRAINT `PhanCongNhapKho_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `Kho` (`id`),
  CONSTRAINT `PhanCongNhapKho_assigner_fk` FOREIGN KEY (`assigned_by_id`) REFERENCES `TaiKhoan` (`id`)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
