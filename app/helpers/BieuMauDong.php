<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

/**
 * Cơ chế biểu mẫu động của bản PHP, chuyển từ Fields.jsx:
 * - chọn cấu hình trường đúng thao tác (kể cả cấu hình bổ sung không có trong cau_hinh.json);
 * - trường transient (ui[...]) không gửi lên API;
 * - copy: chọn bản ghi nguồn thì điền các trường đích, chạy được cả phía server (không cần JS).
 */
final class BieuMauDong
{
    /** Trường lượt đếm kiểm kê, theo countFields trong StocktakePanel.jsx. */
    private const TRUONG_DEM = [
        ['name' => 'round', 'label' => 'Vòng đếm', 'type' => 'integer'],
        ['name' => 'emptyLocationIds', 'label' => 'Xác nhận vị trí trống', 'type' => 'multi', 'lookup' => '/count-locations', 'optional' => true],
        ['name' => 'lines', 'label' => 'Kết quả đếm thực tế', 'type' => 'array', 'fields' => [
            ['name' => 'locationId', 'label' => 'Vị trí', 'type' => 'select', 'lookup' => '/count-locations'],
            ['name' => 'lotKind', 'label' => 'Loại hàng', 'type' => 'select', 'options' => ['MATERIAL', 'PRODUCT', 'UNKNOWN']],
            ['name' => 'lotId', 'label' => 'Lô đã đăng ký', 'type' => 'select', 'lookup' => '/lookups/count-lots', 'filterLocalFrom' => ['lotKind' => 'lotKind'], 'optional' => true],
            ['name' => 'reportedLotCode', 'label' => 'Mã lô khai báo nếu chưa định danh', 'type' => 'text', 'optional' => true],
            ['name' => 'qualityBucket', 'label' => 'Chất lượng thực tế', 'type' => 'select', 'options' => ['DAT', 'QUARANTINE', 'FAILED', 'EXPIRED', 'UNKNOWN']],
            ['name' => 'packagingVersionId', 'label' => 'Phiên bản quy cách', 'type' => 'packaging', 'optional' => true],
            ['name' => 'pallets', 'label' => 'Pallet nguyên', 'type' => 'decimal', 'optional' => true],
            ['name' => 'cartons', 'label' => 'Thùng lẻ', 'type' => 'decimal', 'optional' => true],
            ['name' => 'packs', 'label' => 'Lốc lẻ', 'type' => 'decimal', 'optional' => true],
            ['name' => 'looseUnits', 'label' => 'Chai/lon lẻ', 'type' => 'decimal', 'optional' => true],
            ['name' => 'materialQuantityBase', 'label' => 'Lượng NL / hàng chưa định danh', 'type' => 'decimal', 'optional' => true],
            ['name' => 'condition', 'label' => 'Tình trạng', 'type' => 'textarea'],
        ]],
    ];

    private const TRUONG_XAC_MINH = [
        ['name' => 'acceptedCountRound', 'label' => 'Vòng đếm được chấp nhận', 'type' => 'select', 'lookup' => '/stocktake-rounds'],
        ['name' => 'reason', 'label' => 'Lý do / kết luận xác minh', 'type' => 'textarea'],
        ['name' => 'evidenceIds', 'label' => 'Bằng chứng xác minh', 'type' => 'evidence', 'stocktakeField' => '_stocktakeId', 'warehouseField' => '_evidenceWarehouse'],
        ['name' => 'proposeAdjustment', 'label' => 'Đề nghị điều chỉnh tồn', 'type' => 'checkbox'],
    ];

    /** Biểu mẫu vị trí theo ResourcePage.jsx (~dòng 1300–1360). React không có ô storageRule. */
    private const TRUONG_VI_TRI = [
        ['name' => 'code', 'label' => 'Mã vị trí', 'type' => 'text'],
        ['name' => 'name', 'label' => 'Tên vị trí', 'type' => 'text'],
        ['name' => 'capacity', 'label' => 'Sức chứa', 'type' => 'decimal'],
        ['name' => 'capacityUnitId', 'label' => 'Đơn vị sức chứa', 'type' => 'select', 'lookup' => '/lookups/units', 'dimension' => ['MASS', 'CAPACITY_VOLUME']],
        ['name' => 'area', 'label' => 'Khu vực', 'type' => 'text', 'optional' => true],
    ];

    private const TRUONG_PHAN_CONG = [
        ['name' => 'warehouseId', 'label' => 'Kho xuất nguyên liệu', 'type' => 'select', 'lookup' => '/lookups/warehouses'],
        ['name' => 'staffIds', 'label' => 'Nhân viên thực hiện', 'type' => 'multi', 'lookup' => '/material-assignment-options', 'filterFrom' => ['warehouseId' => 'warehouseId']],
    ];

    private const TRUONG_BANG_CHUNG = [
        ['name' => 'warehouseId', 'label' => 'Kho', 'type' => 'select', 'lookup' => '/lookups/warehouses'],
        ['name' => 'stocktakeId', 'label' => 'Biên bản kiểm kê', 'type' => 'hidden'],
        ['name' => 'issueId', 'label' => 'Phiếu xuất', 'type' => 'hidden'],
    ];

    /**
     * Cấu hình trường cho thao tác đang mở. Chỉ lấy fields của đúng hành động
     * (hoặc của resource khác khi thao tác thuộc về resource đó, ví dụ materialDeliveries.create trên trang Đơn mua).
     */
    public static function truong(HopDongBieuMau $contract, array $resource, string $selection, string $path): array
    {
        $extra = match ($selection) {
            'stocktakes.count' => self::TRUONG_DEM,
            'variances.verify' => self::TRUONG_XAC_MINH,
            'warehouses.createLocation', 'warehouses.updateLocation' => self::TRUONG_VI_TRI,
            'materialAssignments.assign' => self::TRUONG_PHAN_CONG,
            'evidence.create' => self::TRUONG_BANG_CHUNG,
            default => null,
        };
        if ($extra !== null) {
            return $extra;
        }
        if ($selection === 'materialDeliveries.create') {
            return $contract->resource('materialDeliveries')['fields'];
        }
        $endpoint = $resource['endpoint'];
        if ($path === $endpoint || $path === $endpoint . '/{id}') {
            return $resource['fields'] ?? [];
        }
        foreach ($resource['actions'] ?? [] as $action) {
            if ($path === $endpoint . '/{id}/' . $action['name'] && isset($action['fields'])) {
                return $action['fields'];
            }
        }
        return [];
    }

    public static function theoTen(array $fields): array
    {
        return array_column($fields, null, 'name');
    }

    /** Ghép giá trị ui[...] (transient) vào body theo cùng cấu trúc, để xử lý copy phía server. */
    public static function hopNhat(array $body, array $ui): array
    {
        foreach ($ui as $key => $value) {
            if (is_array($value) && is_array($body[$key] ?? null)) {
                $body[$key] = self::hopNhat($body[$key], $value);
            } elseif (!array_key_exists($key, $body)) {
                $body[$key] = $value;
            }
        }
        return $body;
    }

    private static function chuoi(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function lay(mixed $record, string $key): mixed
    {
        return is_object($record) ? ($record->{$key} ?? null) : (is_array($record) ? ($record[$key] ?? null) : null);
    }

    /** Ánh xạ loại QC nguồn sang loại phiếu nhập (Fields.jsx: receipt-qc với kind REJECTED). */
    public static function loaiPhieuQc(string $sourceQcType): string
    {
        return ['MATERIAL' => 'MATERIAL', 'PRODUCT' => 'FINISHED', 'RETURN' => 'RETURN'][$sourceQcType] ?? '';
    }

    /** Các bản ghi ứng viên của một trường (dùng để tìm bản ghi đã chọn khi copy). */
    public static function ungVien(array $f, array $root, array $row, array $lookups, array $resource): array
    {
        $type = $f['type'] ?? '';
        $records = $lookups[$f['lookup'] ?? ''] ?? [];
        $kind = $resource['listParams']['kind'] ?? self::chuoi($root['kind'] ?? '');
        switch ($type) {
            case 'receipt-qc':
                return array_values(array_filter($records, static fn ($r): bool => self::lay($r, 'family') === 'RECEIPT'
                    && ($kind === 'REJECTED' ? bccomp((string) (self::lay($r, 'remainingRejectedBase') ?? self::lay($r, 'rejectedBase') ?? '0'), '0', 6) > 0
                        : self::lay($r, 'kind') === $kind && bccomp((string) (self::lay($r, 'remainingAcceptedBase') ?? self::lay($r, 'acceptedBase') ?? '0'), '0', 6) > 0)));
            case 'child-select':
                $parentValue = self::chuoi($root[$f['parent']] ?? '');
                foreach ($records as $r) {
                    if ((string) self::lay($r, 'id') === $parentValue) {
                        return array_values((array) (self::lay($r, $f['collection']) ?? []));
                    }
                }
                return [];
            case 'delivery-line':
                $lines = [];
                foreach ($records as $r) {
                    if ((string) self::lay($r, 'orderId') === self::chuoi($root['orderId'] ?? '')) {
                        array_push($lines, ...array_values((array) (self::lay($r, 'lines') ?? [])));
                    }
                }
                return $lines;
            case 'record-line':
                return array_values((array) (self::lay($root['_record'] ?? null, $f['collection'] ?? 'lines') ?? []));
        }
        return array_values(array_filter($records, static function ($r) use ($f): bool {
            foreach ($f['filter'] ?? [] as $key => $value) {
                if (self::lay($r, $key) !== $value) {
                    return false;
                }
            }
            return true;
        }));
    }

    /** Bản ghi đang được chọn cho trường $f. */
    public static function daChon(array $f, mixed $value, array $root, array $row, array $lookups, array $resource): mixed
    {
        $value = self::chuoi($value);
        if ($value === '') {
            return null;
        }
        $key = $f['valueKey'] ?? 'id';
        foreach (self::ungVien($f, $root, $row, $lookups, $resource) as $record) {
            if ((string) self::lay($record, $key) === $value) {
                return $record;
            }
        }
        return null;
    }

    /** Giá trị copy của một bản ghi đã chọn: [đích => giá trị]. */
    public static function giaTriCopy(array $f, mixed $chosen): array
    {
        if ($chosen === null) {
            return [];
        }
        $copy = [];
        foreach ($f['copy'] ?? [] as $target => $source) {
            $value = self::lay($chosen, $source);
            if ($value !== null) {
                $copy[$target] = is_scalar($value) ? (string) $value : $value;
            }
        }
        if (($f['type'] ?? '') === 'receipt-qc') {
            // Lượng QC tính theo đơn vị cơ sở → đơn vị nhập cố định = đơn vị cơ sở, không gửi quy cách (quy cách của lô chỉ hiển thị).
            $copy += ['lotId' => (string) self::lay($chosen, 'lotId'), 'lotKind' => (string) self::lay($chosen, 'lotKind'), 'unitId' => (string) self::lay($chosen, 'unitId'), 'packagingVersionId' => ''];
        }
        if (($f['type'] ?? '') === 'stock-balance') {
            $copy += ['lotId' => (string) self::lay($chosen, 'lotId'), 'locationId' => (string) self::lay($chosen, 'locationId'), 'unitId' => (string) self::lay($chosen, 'unitId')];
        }
        return $copy;
    }

    /** Tên các trường là đích copy ở cùng cấp (hiển thị chỉ đọc + ô ẩn). */
    public static function dichCopy(array $fields): array
    {
        $targets = [];
        foreach ($fields as $f) {
            foreach (array_keys($f['copy'] ?? []) as $target) {
                $targets[$target] = $f['name'];
            }
            if (($f['type'] ?? '') === 'stock-balance') {
                $targets += ['lotId' => $f['name'], 'locationId' => $f['name']];
            }
            if (($f['type'] ?? '') === 'receipt-qc') {
                $targets += ['lotId' => $f['name'], 'lotKind' => $f['name'], 'unitId' => $f['name'], 'packagingVersionId' => $f['name']];
            }
        }
        return $targets;
    }

    /**
     * Áp dụng copy phía server: với mỗi trường có copy và đã chọn giá trị, ghi đè các trường đích
     * (ở cùng cấp). Chạy cho cấp gốc và từng dòng của trường mảng.
     */
    public static function apDungCopy(array $fields, array &$values, array $lookups, array $resource, ?array &$root = null, bool $isRoot = true): void
    {
        if ($isRoot) {
            $root = &$values;
        }
        foreach ($fields as $f) {
            $name = $f['name'];
            if (($f['type'] ?? '') === 'array' && isset($f['fields']) && is_array($values[$name] ?? null)) {
                foreach ($values[$name] as $index => $row) {
                    if (!is_array($row)) {
                        $row = (array) $row;
                    }
                    self::apDungCopy($f['fields'], $row, $lookups, $resource, $root, false);
                    $values[$name][$index] = $row;
                }
                continue;
            }
            if (!isset($f['copy']) && !in_array($f['type'] ?? '', ['receipt-qc', 'stock-balance'], true)) {
                continue;
            }
            $chosen = self::daChon($f, $values[$name] ?? null, $root, $values, $lookups, $resource);
            foreach (self::giaTriCopy($f, $chosen) as $target => $value) {
                $values[$target] = $value;
            }
        }
    }

    /** Lô thành phẩm: hạn mặc định = NSX + hạn dùng (ngày), như defaultProductExpiry trong productCatalog.js. */
    public static function hanMacDinh(string $manufacturedOn, mixed $days): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $manufacturedOn, new \DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d') !== $manufacturedOn || !is_numeric($days) || (int) $days < 1) {
            return '';
        }
        return $date->modify('+' . (int) $days . ' days')->format('Y-m-d');
    }

    /** Lấy danh sách phiên bản quy cách từ danh mục thành phẩm (lookups /lookups/products hoặc /products). */
    public static function quyCach(array $lookups): array
    {
        $products = $lookups['/lookups/products'] ?? $lookups['/products'] ?? [];
        $units = array_column(array_map(static fn ($u) => (array) $u, $lookups['/lookups/units'] ?? []), null, 'id');
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        $rows = [];
        foreach ($products as $product) {
            $base = $units[(string) ($product->baseUnitId ?? '')]['name'] ?? 'đơn vị cơ sở';
            foreach ($product->packaging ?? [] as $pack) {
                $unitName = $pack->unitName ?? ($units[(string) $pack->unitId]['name'] ?? $pack->unitCode ?? 'Quy cách');
                $rows[] = (object) [
                    'id' => (string) $pack->id, 'productId' => (string) $product->id, 'unitId' => (string) $pack->unitId,
                    'productName' => $product->name ?? '', 'effectiveFrom' => $pack->effectiveFrom ?? null,
                    'current' => empty($pack->effectiveFrom) || $pack->effectiveFrom <= $today,
                    'label' => $unitName . ' × ' . SoLuongHienThi::dinhDang((string) $pack->unitsPerPack) . ' '
                        . mb_strtolower((string) $base, 'UTF-8') . ' — v' . $pack->revision,
                ];
            }
        }
        return $rows;
    }
}
