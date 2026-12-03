-- Bổ sung cho database đã có dữ liệu (kho_xampp, quan_ly_kho_test, hosting) theo commit 85e0046
-- "Bổ sung luồng đơn hàng chờ giám đốc xác nhận, mô tả hàng lỗi...". cau_truc.sql chỉ áp dụng cho cài mới.
-- Gồm: trạng thái đơn CHO_XAC_NHAN, cột DonHang.rejection_reason, cột LoThanhPham.defect_note,
-- quyền orders.confirm cấp cho vai trò giám đốc (vai trò đang có quyền plans.decide).
-- Chạy lại an toàn. Sao lưu database trước khi chạy. Chạy bằng tài khoản có quyền ALTER trên đúng database đích.
-- Chạy được trên MariaDB (XAMPP, hosting) và MySQL 8 (Docker).

-- MySQL 8 không có ADD COLUMN IF NOT EXISTS nên kiểm tra qua information_schema.
SET @lenh := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'DonHang' AND COLUMN_NAME = 'rejection_reason') > 0, 'DO 0',
  'ALTER TABLE `DonHang` ADD COLUMN `rejection_reason` VARCHAR(1000) NULL AFTER `rounding_revision`');
PREPARE lenh FROM @lenh;
EXECUTE lenh;
DEALLOCATE PREPARE lenh;

SET @lenh := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'LoThanhPham' AND COLUMN_NAME = 'defect_note') > 0, 'DO 0',
  'ALTER TABLE `LoThanhPham` ADD COLUMN `defect_note` VARCHAR(500) NULL AFTER `first_received_at`');
PREPARE lenh FROM @lenh;
EXECUTE lenh;
DEALLOCATE PREPARE lenh;

-- Bỏ ràng buộc trạng thái cũ (chưa có CHO_XAC_NHAN). Tên ràng buộc tự sinh khác nhau giữa các database nên tra theo nội dung.
-- Lưu ý: MariaDB đặt tên CHECK theo từng bảng (CONSTRAINT_1, _2… lặp ở nhiều bảng) và CHECK_CONSTRAINTS có cột TABLE_NAME;
-- MySQL 8 đặt tên duy nhất trong schema và không có cột này → dựng câu truy vấn theo loại máy chủ.
SET @co_cot_bang := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'information_schema' AND TABLE_NAME = 'CHECK_CONSTRAINTS' AND COLUMN_NAME = 'TABLE_NAME');
SET @rang_buoc_cu := NULL;
SET @lenh := IF(@co_cot_bang > 0,
  'SELECT CONSTRAINT_NAME INTO @rang_buoc_cu FROM information_schema.CHECK_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ''DonHang''
       AND CHECK_CLAUSE LIKE ''%DANG_GIAO%'' AND CHECK_CLAUSE NOT LIKE ''%CHO_XAC_NHAN%'' LIMIT 1',
  'SELECT tc.CONSTRAINT_NAME INTO @rang_buoc_cu FROM information_schema.TABLE_CONSTRAINTS tc
     JOIN information_schema.CHECK_CONSTRAINTS cc ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
     WHERE tc.CONSTRAINT_SCHEMA = DATABASE() AND tc.TABLE_NAME = ''DonHang'' AND tc.CONSTRAINT_TYPE = ''CHECK''
       AND cc.CHECK_CLAUSE LIKE ''%DANG_GIAO%'' AND cc.CHECK_CLAUSE NOT LIKE ''%CHO_XAC_NHAN%'' LIMIT 1');
PREPARE lenh FROM @lenh;
EXECUTE lenh;
DEALLOCATE PREPARE lenh;
SET @lenh := IF(@rang_buoc_cu IS NULL, 'DO 0', CONCAT('ALTER TABLE `DonHang` DROP CONSTRAINT `', @rang_buoc_cu, '`'));
PREPARE lenh FROM @lenh;
EXECUTE lenh;
DEALLOCATE PREPARE lenh;

-- Thêm ràng buộc mới nếu chưa có (kiểm tra đúng tên trên đúng bảng, không khớp theo nội dung để tránh nhầm bảng khác).
SET @da_co_moi := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'DonHang' AND CONSTRAINT_TYPE = 'CHECK'
    AND CONSTRAINT_NAME = 'DonHang_status_check'
);
SET @lenh := IF(@da_co_moi > 0, 'DO 0',
  'ALTER TABLE `DonHang` ADD CONSTRAINT `DonHang_status_check` CHECK (`status` IN (''NHAP'',''CHO_XAC_NHAN'',''XAC_NHAN'',''DANG_GIAO'',''DA_GIAO'',''HUY''))');
PREPARE lenh FROM @lenh;
EXECUTE lenh;
DEALLOCATE PREPARE lenh;

-- Quyền giám đốc xác nhận/từ chối đơn khách đặt.
INSERT INTO `Quyen` (`code`)
SELECT 'orders.confirm' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `Quyen` WHERE `code` = 'orders.confirm');

INSERT INTO `VaiTro_Quyen` (`role_id`, `permission_id`)
SELECT DISTINCT vq.`role_id`, moi.`id`
FROM `VaiTro_Quyen` vq
JOIN `Quyen` duyet ON duyet.`id` = vq.`permission_id` AND duyet.`code` = 'plans.decide'
JOIN `Quyen` moi ON moi.`code` = 'orders.confirm'
WHERE NOT EXISTS (
  SELECT 1 FROM `VaiTro_Quyen` x WHERE x.`role_id` = vq.`role_id` AND x.`permission_id` = moi.`id`
);
