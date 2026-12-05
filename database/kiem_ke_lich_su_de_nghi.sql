-- Cho phép lưu nhiều lần xác minh và đề nghị sau khi từ chối.
-- Chọn database của ứng dụng trước khi chạy.
SET @wms_change = IF(EXISTS (
  SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'XuLyChenhLech' AND INDEX_NAME = 'IX_XuLyChenhLech_line_history'
), 'DO 0', 'ALTER TABLE XuLyChenhLech ADD INDEX IX_XuLyChenhLech_line_history (stocktake_line_id)');
PREPARE wms_stmt FROM @wms_change; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_change = IF(EXISTS (
  SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'XuLyChenhLech' AND INDEX_NAME = 'IX_XuLyChenhLech_68' AND NON_UNIQUE = 0
), 'ALTER TABLE XuLyChenhLech DROP INDEX IX_XuLyChenhLech_68', 'DO 0');
PREPARE wms_stmt FROM @wms_change; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_change = IF(EXISTS (
  SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'DeNghiDieuChinhTon' AND INDEX_NAME = 'IX_DeNghiDieuChinhTon_line_history'
), 'DO 0', 'ALTER TABLE DeNghiDieuChinhTon ADD INDEX IX_DeNghiDieuChinhTon_line_history (stocktake_line_id)');
PREPARE wms_stmt FROM @wms_change; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_change = IF(EXISTS (
  SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'DeNghiDieuChinhTon' AND INDEX_NAME = 'IX_DeNghiDieuChinhTon_69' AND NON_UNIQUE = 0
), 'ALTER TABLE DeNghiDieuChinhTon DROP INDEX IX_DeNghiDieuChinhTon_69', 'DO 0');
PREPARE wms_stmt FROM @wms_change; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;
