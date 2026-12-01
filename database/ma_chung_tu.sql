-- Additive upgrade for MySQL/MariaDB. Select the application database first.
CREATE TABLE IF NOT EXISTS BoDemMaChungTu (
  tien_to VARCHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  so_cuoi BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (tien_to),
  CHECK (so_cuoi >= 0)
) ENGINE=InnoDB;

INSERT INTO BoDemMaChungTu (tien_to, so_cuoi) VALUES
  ('DH', 0),
  ('KHSX', 0),
  ('DMNL', 0),
  ('YCX', 0),
  ('YCN', 0),
  ('GN', 0),
  ('PN', 0),
  ('PX', 0),
  ('YCT', 0),
  ('KK', 0),
  ('CVT', 0)
ON DUPLICATE KEY UPDATE so_cuoi=BoDemMaChungTu.so_cuoi;
