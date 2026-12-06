-- Local fake data only. Select a new quan_ly_kho_demo and load cau_truc.sql first.
-- Set @demo_hash to an Argon2id hash generated locally with PHP password_hash().
USE `quan_ly_kho_demo`;
SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET SESSION time_zone = '+00:00';

DELIMITER //
CREATE PROCEDURE `php_warehouse_seed_demo_once`() SQL SECURITY INVOKER
BEGIN
    DECLARE `da_khoa` BOOLEAN DEFAULT FALSE;
    DECLARE `bat_dau` DATE;
    DECLARE `khach` BIGINT;
    DECLARE `quan_ly` BIGINT;
    DECLARE `xuong` BIGINT;
    DECLARE `loai_kg` BIGINT;
    DECLARE `loai_chai` BIGINT;
    DECLARE `loai_loc` BIGINT;
    DECLARE `loai_thung` BIGINT;
    DECLARE `thanh_pham` BIGINT;
    DECLARE `nguyen_lieu` BIGINT;
    DECLARE `dinh_muc` BIGINT;
    DECLARE `nha_cung_cap` BIGINT;
    DECLARE `phan_quyen` LONGTEXT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        IF `da_khoa` THEN
            DO RELEASE_LOCK('quan_ly_kho_demo.seed');
        END IF;
        RESIGNAL;
    END;

    IF DATABASE() <> 'quan_ly_kho_demo' OR @demo_hash IS NULL OR CHAR_LENGTH(@demo_hash) < 80 OR
       NOT REGEXP_LIKE(@demo_hash, '^[$]argon2id[$]v=19[$]m=65536,t=3,p=1[$]', 'c') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Prepare a dedicated demo database and a local Argon2id hash';
    END IF;
    SET `da_khoa` = IFNULL(GET_LOCK('quan_ly_kho_demo.seed', 0), 0);
    IF NOT `da_khoa` THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Demo seed is already running';
    END IF;

    START TRANSACTION;
    IF EXISTS (SELECT 1 FROM `VaiTroQuyen`) OR EXISTS (SELECT 1 FROM `TaiKhoan`) OR
       EXISTS (SELECT 1 FROM `Quyen`) OR EXISTS (SELECT 1 FROM `KhachHang`) OR
       EXISTS (SELECT 1 FROM `DonViTinh`) OR EXISTS (SELECT 1 FROM `XuongSanXuat`) OR
       EXISTS (SELECT 1 FROM `AuditLog`) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Demo database already contains data';
    END IF;

    SET `bat_dau` = DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR);
    SET `phan_quyen` = '[
      {"role":"customer","rights":["orders.create","orders.read","orders.submit","returnRequests.create"]},
      {"role":"planner","rights":["plans.create","plans.read"]},
      {"role":"purchasing","rights":["purchases.create","purchases.read","purchases.submit"]},
      {"role":"board","rights":["orders.confirm","plans.decide","reports.read","adjustments.decide","purchases.decide","dispositions.decide"]},
      {"role":"warehouse","rights":["reports.read","inventory.search","variances.verify","materials.read","materials.write","dispositions.create","dispositions.execute","warehouses.read","warehouses.write","productLots.read","productLots.write","products.read","products.write","materialLots.read","materialLots.write","receipts.read","receipts.allocate","receipts.confirmAllocation","issues.read","issues.allocate","issues.confirmAllocation","reservations.read","reservations.release","reservations.renew","stocktakes.create","stocktakes.cancel","stocktakes.renew","reports.configureAlerts","unknownReturns.resolve"]},
      {"role":"staff","rights":["inventory.search","issues.postSale","issues.postMaterial","receipts.postProduct","receipts.postReturn","receipts.postMaterial","deliveries.confirm","returnReceptions.post"]},
      {"role":"qc","rights":["productQc.read","productQc.write","returnQc.read","returnQc.write","materialQc.read","materialQc.write"]},
      {"role":"workshop","rights":["materialRequests.create","materialRequests.read","materialRequests.submit","productRequests.create","productRequests.read","productRequests.submit"]},
      {"role":"council","rights":["stocktakes.count","stocktakes.confirm"]}
    ]';

    INSERT INTO `VaiTroQuyen` (`code`,`name`) VALUES
      ('customer','Khách hàng'),('planner','Bộ phận lập kế hoạch'),('purchasing','Bộ phận mua hàng'),
      ('board','Ban giám đốc'),('warehouse','Bộ phận quản lý kho'),('staff','Nhân viên kho'),
      ('qc','Bộ phận QC'),('workshop','Xưởng sản xuất'),('council','Hội đồng kiểm kê');
    INSERT INTO `Quyen` (`code`)
      SELECT DISTINCT `m`.`action_code`
      FROM JSON_TABLE(`phan_quyen`, '$[*]' COLUMNS (
        NESTED PATH '$.rights[*]' COLUMNS (`action_code` VARCHAR(100) PATH '$')
      )) AS `m`;
    INSERT INTO `VaiTro_Quyen` (`role_id`,`permission_id`)
      SELECT `r`.`id`,`q`.`id`
      FROM JSON_TABLE(`phan_quyen`, '$[*]' COLUMNS (
        `role_code` VARCHAR(50) PATH '$.role',
        NESTED PATH '$.rights[*]' COLUMNS (`action_code` VARCHAR(100) PATH '$')
      )) AS `m`
      JOIN `VaiTroQuyen` `r` ON `r`.`code` = `m`.`role_code`
      JOIN `Quyen` `q` ON `q`.`code` = `m`.`action_code`;

    INSERT INTO `KhachHang` (`code`,`name`,`phone`,`address`,`updated_at`)
      VALUES ('PHP-DEMO-KH','Khách hàng mẫu','0900000000','Địa chỉ mẫu dùng để kiểm thử',UTC_TIMESTAMP(3));
    SET `khach` = LAST_INSERT_ID();
    INSERT INTO `TaiKhoan` (`code`,`login`,`password_hash`,`display_name`,`role_id`,`customer_id`,`updated_at`)
      SELECT CONCAT('PHP_DEMO_',`code`), CASE `code` WHEN 'customer' THEN 'khach01' WHEN 'planner' THEN 'kehoach01' WHEN 'purchasing' THEN 'muahang01' WHEN 'board' THEN 'giamdoc01' WHEN 'warehouse' THEN 'quanlykho01' WHEN 'staff' THEN 'truongthinh' WHEN 'qc' THEN 'qc01' WHEN 'workshop' THEN 'xuong01' WHEN 'council' THEN 'kiemke01' END, @demo_hash, `name`, `id`,
             IF(`code`='customer',`khach`,NULL), UTC_TIMESTAMP(3)
      FROM `VaiTroQuyen`;
    INSERT INTO `TaiKhoan` (`code`,`login`,`password_hash`,`display_name`,`role_id`,`updated_at`)
      SELECT 'PHP_DEMO_council2','kiemke02',@demo_hash,'Thành viên kiểm kê thứ hai',`id`,UTC_TIMESTAMP(3)
      FROM `VaiTroQuyen` WHERE `code`='council';
    INSERT INTO `TaiKhoan` (`code`,`login`,`password_hash`,`display_name`,`role_id`,`updated_at`)
      SELECT CONCAT('PHP_DEMO_staff_',`l`.`login`),`l`.`login`,@demo_hash,`l`.`ten`,`v`.`id`,UTC_TIMESTAMP(3)
      FROM `VaiTroQuyen` `v` JOIN (SELECT 'nguyentrong' AS `login`,'Nguyễn Trọng' AS `ten` UNION ALL SELECT 'giathinh','Gia Thịnh') `l`
      WHERE `v`.`code`='staff';
    UPDATE `TaiKhoan` SET `display_name`='Trường Thịnh' WHERE `login`='truongthinh';
    SELECT `id` INTO `quan_ly` FROM `TaiKhoan` WHERE `login`='quanlykho01';

    INSERT INTO `DonViTinh` (`code`,`name`,`dimension`,`discrete`,`scale`) VALUES
      ('BOTTLE','Chai','COUNT',1,0),('CAN','Lon','COUNT',1,0),('PIECE','Cái','COUNT',1,0),
      ('PACK','Lốc','COUNT',1,0),('CARTON','Thùng','COUNT',1,0),('PALLET','Pallet','COUNT',1,0),
      ('KG','Kilôgam','MASS',0,6),('L','Lít','VOLUME',0,6),('M3','Mét khối','CAPACITY_VOLUME',0,6);
    SELECT `id` INTO `loai_chai` FROM `DonViTinh` WHERE `code`='BOTTLE';
    SELECT `id` INTO `loai_loc` FROM `DonViTinh` WHERE `code`='PACK';
    SELECT `id` INTO `loai_thung` FROM `DonViTinh` WHERE `code`='CARTON';
    SELECT `id` INTO `loai_kg` FROM `DonViTinh` WHERE `code`='KG';
    INSERT INTO `Kho` (`code`,`name`,`type`,`capacity`,`capacity_unit_id`,`created_by_id`) VALUES
      ('DEMO-NL','Kho nguyên liệu mẫu','MATERIAL',5000,`loai_kg`,`quan_ly`),
      ('DEMO-TP','Kho thành phẩm mẫu','FINISHED',5000,`loai_kg`,`quan_ly`),
      ('DEMO-HL','Kho hàng lỗi mẫu','CONTROLLED',1000,`loai_kg`,`quan_ly`);
    INSERT INTO `ViTriLuuKho` (`warehouse_id`,`code`,`name`,`capacity`,`capacity_unit_id`,`created_by_id`)
      SELECT `id`,CONCAT(`code`,'-A'),CONCAT(`name`,' / A'),`capacity`,`capacity_unit_id`,`quan_ly` FROM `Kho`;
    INSERT INTO `XuongSanXuat` (`code`,`name`) VALUES ('DEMO-XSX','Xưởng mẫu');
    SET `xuong` = LAST_INSERT_ID();
    INSERT INTO `TaiKhoan_Kho` (`account_id`,`warehouse_id`)
      SELECT `a`.`id`,`k`.`id` FROM `TaiKhoan` `a` CROSS JOIN `Kho` `k` WHERE `a`.`customer_id` IS NULL;
    INSERT INTO `TaiKhoan_Xuong` (`account_id`,`workshop_id`)
      SELECT `id`,`xuong` FROM `TaiKhoan` WHERE `login` IN ('kehoach01','giamdoc01','xuong01','qc01','quanlykho01');

    INSERT INTO `ThanhPham` (`code`,`name`,`base_unit_id`,`container_type`,`volume_ml`,`shelf_life_days`,`created_by_id`)
      VALUES ('DEMO-PET','Thành phẩm mẫu 500 ml',`loai_chai`,'PET',500,365,`quan_ly`);
    SET `thanh_pham` = LAST_INSERT_ID();
    INSERT INTO `NguyenLieu` (`code`,`name`,`base_unit_id`,`requires_expiry`,`created_by_id`)
      VALUES ('DEMO-NGUYENLIEU','Nguyên liệu mẫu',`loai_kg`,1,`quan_ly`);
    SET `nguyen_lieu` = LAST_INSERT_ID();
    INSERT INTO `QuyCachDongGoi` (`product_id`,`unit_id`,`revision`,`units_per_pack`,`effective_from`,`created_by_id`) VALUES
      (`thanh_pham`,`loai_chai`,1,1,`bat_dau`,`quan_ly`),
      (`thanh_pham`,`loai_loc`,1,6,`bat_dau`,`quan_ly`),
      (`thanh_pham`,`loai_thung`,1,24,`bat_dau`,`quan_ly`);
    INSERT INTO `GiaBanThanhPham` (`product_id`,`unit_id`,`revision`,`unit_price`,`effective_at`,`created_by_id`) VALUES
      (`thanh_pham`,`loai_chai`,1,12000,UTC_TIMESTAMP(3),`quan_ly`),
      (`thanh_pham`,`loai_loc`,1,72000,UTC_TIMESTAMP(3),`quan_ly`),
      (`thanh_pham`,`loai_thung`,1,288000,UTC_TIMESTAMP(3),`quan_ly`);
    INSERT INTO `HeSoChiemCho` (`product_id`,`material_id`,`capacity_unit_id`,`revision`,`factor_per_base`,`effective_at`) VALUES
      (`thanh_pham`,NULL,`loai_kg`,1,0.5,UTC_TIMESTAMP(3)), (NULL,`nguyen_lieu`,`loai_kg`,1,1,UTC_TIMESTAMP(3));
    INSERT INTO `DinhMuc` (`product_id`,`revision`,`output_qty_base`,`effective_from`,`created_by_id`)
      VALUES (`thanh_pham`,1,24,`bat_dau`,`quan_ly`);
    SET `dinh_muc` = LAST_INSERT_ID();
    INSERT INTO `ChiTietDinhMuc` (`bom_id`,`material_id`,`unit_id`,`qty_per_output`)
      VALUES (`dinh_muc`,`nguyen_lieu`,`loai_kg`,1);
    INSERT INTO `NhaCungCap` (`code`,`name`) VALUES ('DEMO-NCC','Nhà cung cấp mẫu');
    SET `nha_cung_cap` = LAST_INSERT_ID();
    INSERT INTO `BaoGiaNguyenLieu` (`supplier_id`,`material_id`,`unit_id`,`revision`,`unit_price`,`effective_at`)
      VALUES (`nha_cung_cap`,`nguyen_lieu`,`loai_kg`,1,12000,UTC_TIMESTAMP(3));
    INSERT INTO `LichNangLucXuong` (`workshop_id`,`product_id`,`business_date`,`capacity_base`)
      WITH RECURSIVE `lich` (`so_ngay`) AS (SELECT 0 UNION ALL SELECT `so_ngay`+1 FROM `lich` WHERE `so_ngay`<60)
      SELECT `xuong`,`thanh_pham`,DATE_ADD(`bat_dau`,INTERVAL `so_ngay` DAY),9600
      FROM `lich` WHERE WEEKDAY(DATE_ADD(`bat_dau`,INTERVAL `so_ngay` DAY)) < 5;
    INSERT INTO `AuditLog` (`actor_kind`,`action`,`target_type`,`target_id`,`after`,`correlation_id`)
      VALUES ('SYSTEM','demo.support.seed','Kho',0,JSON_OBJECT('fixture','PHP_DEMO','noOpeningStock',true),UUID());
    COMMIT;
    DO RELEASE_LOCK('quan_ly_kho_demo.seed');
END//
DELIMITER ;

CALL `php_warehouse_seed_demo_once`();
DROP PROCEDURE `php_warehouse_seed_demo_once`;
SET @demo_hash = NULL;
