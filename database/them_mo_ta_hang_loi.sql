-- Mô tả lỗi mẫu cho lô thành phẩm (hiển thị ở kho hàng lỗi để phân biệt hàng X lỗi, hàng Y lỗi).
-- Chạy sau cau_truc.sql; bỏ qua nếu cột đã có.
ALTER TABLE `LoThanhPham` ADD COLUMN IF NOT EXISTS `defect_note` VARCHAR(500) NULL AFTER `first_received_at`;
