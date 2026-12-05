-- Chạy trên cơ sở dữ liệu MySQL/MariaDB của ứng dụng đã chọn.
UPDATE TaiKhoan
SET display_name = LTRIM(SUBSTRING(TRIM(display_name), 6))
WHERE LOWER(LEFT(TRIM(display_name), 5)) = 'demo '
  AND CHAR_LENGTH(TRIM(display_name)) > 5;
