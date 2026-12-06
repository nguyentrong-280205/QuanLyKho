<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

// Chuyển từ backend/src/modules/warehouse/repository.js.
$packaging = function ($c = GiaTri::Thieu, $productId = GiaTri::Thieu) {
    $_giaTri1 = TuongThich::goi($c, 'execute', ['SELECT p.id,p.unit_id,p.units_per_pack,p.revision,p.effective_from,p.cartons_per_pallet,p.carton_factor_snapshot,u.code AS unit_code FROM QuyCachDongGoi p JOIN DonViTinh u ON u.id=p.unit_id WHERE p.product_id=? ORDER BY p.revision,p.id', TuongThich::mang([$productId])]);
    $rows = TuongThich::lay($_giaTri1, 0);
    return $rows;
};
$lotPackaging = static function (PhienTruyVan $db, string $productId, string $packagingId): ?stdClass {
    $sql = 'SELECT p.revision, p.units_per_pack, p.unit_id, t.base_unit_id, u.name AS pack_unit_name, base.name AS base_unit_name
        FROM QuyCachDongGoi p
        JOIN ThanhPham t ON t.id=p.product_id
        JOIN DonViTinh u ON u.id=p.unit_id
        JOIN DonViTinh base ON base.id=t.base_unit_id
        WHERE p.product_id=? AND p.id=?';
    $pack = $db->execute($sql, [$productId, $packagingId])->lay(0)->lay(0);
    return $pack instanceof stdClass ? $pack : null;
};
$prices = function ($c_2 = GiaTri::Thieu, $productId_2 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT id,unit_id,unit_price,revision,effective_at FROM GiaBanThanhPham WHERE product_id=? ORDER BY revision,id', TuongThich::mang([$productId_2])]), 0);
};
$latestPriceRevision = function ($c_3 = GiaTri::Thieu, $product = GiaTri::Thieu, $unit = GiaTri::Thieu) {
    return TuongThich::chuyen('Number', [TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_3, 'execute', ['SELECT COALESCE(MAX(revision),0) AS revision FROM GiaBanThanhPham WHERE product_id=? AND unit_id=?', TuongThich::mang([$product, $unit])]), 0), 0), 'revision')]);
};
$lockProductLotCodes = static function (PhienTruyVan $db): void {
    // Mọi lượt cấp/đổi mã lô TP lấy cùng một khóa trước khi đọc mã hoặc khóa lô.
    $db->execute('SELECT TOP 1 id FROM ThanhPham WITH (UPDLOCK,HOLDLOCK,ROWLOCK) ORDER BY id');
};
$productLotCodeExists = static function (PhienTruyVan $db, string $code, ?string $exceptId = null): bool {
    $sql = 'SELECT TOP 1 id FROM LoThanhPham WHERE UPPER(code)=UPPER(?)';
    $params = [$code];
    if ($exceptId !== null) {
        $sql .= ' AND id<>?';
        $params[] = $exceptId;
    }
    return $db->execute($sql, $params)->lay(0)->lay(0) instanceof stdClass;
};
$nextProductLotCode = static function (PhienTruyVan $db, stdClass $product) use ($productLotCodeExists): string {
    $sku = substr(strtoupper($product->code), 0, 18);
    $prefix = 'LO-TP-' . $sku . '-' . $product->id . '-';
    $rows = $db->execute('SELECT code FROM LoThanhPham WHERE product_id=?', [$product->id])->lay(0);
    $last = '0';
    foreach ($rows as $row) {
        if (str_starts_with(strtoupper($row->code), $prefix)) {
            $suffix = substr($row->code, strlen($prefix));
            if (ctype_digit($suffix) && bccomp($suffix, $last, 0) > 0) {
                $last = $suffix;
            }
        }
    }
    do {
        $last = bcadd($last, '1', 0);
        $code = $prefix . str_pad($last, 2, '0', STR_PAD_LEFT);
        if (strlen($code) > 50) {
            throw new LoiHttp(409, 'PRODUCT_LOT_CODE_EXHAUSTED', 'Không còn mã lô khả dụng cho thành phẩm này.');
        }
    } while ($productLotCodeExists($db, $code));
    return $code;
};
$used = function ($c_4 = GiaTri::Thieu, $entity = GiaTri::Thieu, $id = GiaTri::Thieu, bool $lock = true) {
    foreach (DuLieuNghiepVu::bangThamChieu($c_4, $entity->table) as $ref) {
        if ($entity->table === 'Kho' && strcasecmp($ref->table_name, 'TaiKhoan_Kho') === 0) {
            continue;
        }
        if (DuLieuNghiepVu::coThamChieu($c_4, $ref, $id, $lock)) {
            return true;
        }
    }
    return false;
};
$occupancy = function ($c_5 = GiaTri::Thieu, $warehouseId = GiaTri::Thieu, $locationId = GiaTri::Thieu) {
    $_giaTri7 = TuongThich::goi($c_5, 'execute', ['SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_CATALOG=DB_NAME() AND TABLE_SCHEMA=\'dbo\' AND TABLE_NAME IN (\'TonKho\',\'TiepNhanChuaDinhDanh\')']);
    $_giaTri8 = TuongThich::lay($_giaTri7, 0);
    $schema = TuongThich::lay($_giaTri8, 0);
    if (TuongThich::dung((TuongThich::bang(TuongThich::chuyen('Number', [TuongThich::lay($schema, 'n')]), 0)))) {
        return SoNguyenLon::tao('0');
    }
    if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('Number', [TuongThich::lay($schema, 'n')]), 2)))) {
        throw new LoiHttp(503, 'MIGRATION_REQUIRED', 'Schema sức chứa chưa đầy đủ.');
    }
    return TuongThich::goi(CacMoDun::lay('modules/inventory/repository'), 'occupied', [$c_5, $warehouseId, $locationId]);
};
$storedConditions = function ($c_6 = GiaTri::Thieu, $locationId_2 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_6, 'execute', ['SELECT DISTINCT n.storage_condition FROM TonKho t JOIN LoNguyenLieu l ON l.id=t.material_lot_id JOIN NguyenLieu n ON n.id=l.material_id WHERE t.location_id=? AND t.qty_on_hand>0', TuongThich::mang([$locationId_2])]), 0);
};
$base = CacMoDun::lay('shared/business-repository');
$entities = (object) [
    'materials' => (object) [
        'table' => 'NguyenLieu',
        'fields' => (object) [
            'code' => 'code',
            'name' => 'name',
            'baseUnitId' => 'base_unit_id',
            'requiresExpiry' => 'requires_expiry',
            'storageCondition' => 'storage_condition',
            'status' => 'status',
        ],
    ],
    'products' => (object) [
        'table' => 'ThanhPham',
        'fields' => (object) [
            'code' => 'code',
            'name' => 'name',
            'baseUnitId' => 'base_unit_id',
            'containerType' => 'container_type',
            'volumeMl' => 'volume_ml',
            'shelfLifeDays' => 'shelf_life_days',
            'description' => 'description',
        ],
    ],
    'warehouses' => (object) [
        'table' => 'Kho',
        'fields' => (object) [
            'code' => 'code',
            'name' => 'name',
            'type' => 'type',
            'capacity' => 'capacity',
            'capacityUnitId' => 'capacity_unit_id',
        ],
        'scoped' => true,
    ],
    'materialLots' => (object) [
        'table' => 'LoNguyenLieu',
        'fields' => (object) [
            'code' => 'code',
            'itemId' => 'material_id',
            'manufacturedOn' => 'manufactured_on',
            'expiresOn' => 'expires_on',
        ],
        'itemColumn' => 'material_id',
    ],
    'productLots' => (object) [
        'table' => 'LoThanhPham',
        'fields' => (object) [
            'code' => 'code',
            'itemId' => 'product_id',
            'manufacturedOn' => 'manufactured_on',
            'expiresOn' => 'expires_on',
            'packagingVersionId' => 'packaging_version_id',
        ],
        'itemColumn' => 'product_id',
    ],
    'locations' => (object) [
        'table' => 'ViTriLuuKho',
        'fields' => (object) [
            'code' => 'code',
            'name' => 'name',
            'area' => 'area',
            'capacity' => 'capacity',
            'capacityUnitId' => 'capacity_unit_id',
            'storageRule' => 'storage_rule',
        ],
    ],
];
foreach (TuongThich::lap(TuongThich::goi(TuongThich::toanCuc('Object'), 'values', [$entities])) as $_giaTri9) {
    $entity_2 = $_giaTri9;
    TuongThich::gan(TuongThich::lay($entity_2, 'fields'), 'status', 'status');
}
return (object) [
    ...TuongThich::thuocTinh($base),
    'grantWarehouseScope' => static function (PhienTruyVan $db, string $accountId, string $warehouseId): void {
        $db->execute('INSERT INTO TaiKhoan_Kho(account_id, warehouse_id) VALUES (?, ?)', [$accountId, $warehouseId]);
    },
    'entities' => $entities,
    'packaging' => $packaging,
    'lotPackaging' => $lotPackaging,
    'prices' => $prices,
    'latestPriceRevision' => $latestPriceRevision,
    'used' => $used,
    'lockProductLotCodes' => $lockProductLotCodes,
    'productLotCodeExists' => $productLotCodeExists,
    'nextProductLotCode' => $nextProductLotCode,
    'occupancy' => $occupancy,
    'storedConditions' => $storedConditions,
];
