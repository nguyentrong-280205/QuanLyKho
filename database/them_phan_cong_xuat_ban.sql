-- Phân công nhân viên giao hàng cho phiếu xuất kho thành phẩm (SALE) — yêu cầu ngày 01/12/2026.
-- Quản lý xác nhận phiếu xuất phải chọn nhân viên; phiếu gửi đến đúng nhân viên, nhân viên bấm "Giao hàng thành công"
-- thì ghi sổ xuất (trừ tồn lô) và ghi nhận giao đủ. Chỉ THÊM bảng mới; chạy lại an toàn (IF NOT EXISTS).
-- Quyền: user ứng dụng có SELECT/INSERT/UPDATE/DELETE ở mức database nên tự có quyền trên bảng này.

CREATE TABLE IF NOT EXISTS `PhanCongXuatBan` (
  `issue_id` BIGINT NOT NULL,
  `staff_id` BIGINT NOT NULL,
  `warehouse_id` BIGINT NOT NULL,
  `assigned_by_id` BIGINT NOT NULL,
  `assigned_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (`issue_id`, `staff_id`),
  KEY `PhanCongXuatBan_staff_idx` (`staff_id`, `warehouse_id`, `issue_id`),
  KEY `PhanCongXuatBan_warehouse_fk` (`warehouse_id`),
  KEY `PhanCongXuatBan_assigner_fk` (`assigned_by_id`),
  CONSTRAINT `PhanCongXuatBan_issue_fk` FOREIGN KEY (`issue_id`) REFERENCES `PhieuXuatKho` (`id`),
  CONSTRAINT `PhanCongXuatBan_staff_fk` FOREIGN KEY (`staff_id`) REFERENCES `TaiKhoan` (`id`),
  CONSTRAINT `PhanCongXuatBan_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `Kho` (`id`),
  CONSTRAINT `PhanCongXuatBan_assigner_fk` FOREIGN KEY (`assigned_by_id`) REFERENCES `TaiKhoan` (`id`)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
