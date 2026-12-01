<?php
declare(strict_types=1);

namespace Kho;

use stdClass;
use Throwable;

/**
 * Chuyển từ frontend/src/features/referenceNames.js.
 * Chỉ đọc các endpoint mà phiên hiện hành được phép đọc (không mở rộng phạm vi),
 * cache trong một request.
 */
final class TenThamChieuGiaoDien
{
    public const NHAN = [
        'MATERIAL' => 'Nguyên liệu', 'PRODUCT' => 'Thành phẩm', 'FINISHED' => 'Thành phẩm',
        'CONTROLLED' => 'Hàng lỗi', 'DAT' => 'Đạt', 'QUARANTINE' => 'Chờ kiểm tra', 'FAILED' => 'Không đạt',
        'EXPIRED' => 'Hết hạn', 'UNKNOWN' => 'Chưa xác định', 'LOW_STOCK' => 'Tồn dưới ngưỡng',
        'NEAR_EXPIRY' => 'Gần hết hạn', 'SLOW_MOVING' => 'Chậm luân chuyển', 'DRY' => 'Khô ráo',
        'COUNT' => 'Số lượng', 'MASS' => 'Khối lượng', 'CAPACITY_VOLUME' => 'Thể tích',
        'PET' => 'Chai nhựa PET', 'GLASS' => 'Chai thủy tinh', 'CAN' => 'Lon',
        'RETURN' => 'Hàng trả', 'REJECTED' => 'Hàng lỗi vật lý', 'SALE' => 'Xuất bán',
        'REWORK' => 'Tái xử lý', 'SUPPLIER_RETURN' => 'Trả nhà cung cấp', 'DISPOSAL' => 'Tiêu hủy',
        'APPROVE' => 'Phê duyệt', 'REJECT' => 'Từ chối', 'FROZEN_SCOPE' => 'Khóa phạm vi kiểm kê',
        'PLANNING' => 'Kế hoạch sản xuất', 'PURCHASING' => 'Mua hàng', 'WORKSHOP' => 'Xưởng',
        'VND' => 'VND',
    ];

    /** @var array<int, self> */
    private static array $phien = [];
    private ?array $danhMuc = null;

    private function __construct(
        private readonly TruyVanGiaoDien $ops,
        private readonly YeuCau $request,
        private readonly stdClass $principal,
    ) {
    }

    public static function cho(YeuCau $request, stdClass $principal, ?TruyVanGiaoDien $ops = null): self
    {
        return self::$phien[spl_object_id($request)] ??= new self($ops ?? new TruyVanGiaoDien(), $request, $principal);
    }

    /** Dùng cho kiểm thử không cần CSDL: dựng danh mục sẵn. */
    public static function tuDanhMuc(array $catalog): self
    {
        $self = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $self->danhMuc = $catalog;
        return $self;
    }

    public static function nhan(mixed $value, array $status = []): string
    {
        if (!is_string($value)) {
            return is_scalar($value) ? (string) $value : '—';
        }
        return self::NHAN[$value] ?? $status[$value] ?? $value;
    }

    public static function tenBanGhi(mixed $row, string $fallback = 'Chưa có thông tin'): string
    {
        if (!is_object($row)) {
            return $fallback;
        }
        foreach (['name', 'displayName', 'materialName', 'productName', 'code'] as $key) {
            if (isset($row->{$key}) && $row->{$key} !== '') {
                return (string) $row->{$key};
            }
        }
        return $fallback;
    }

    private function co(string ...$grants): bool
    {
        return (bool) array_intersect($grants, $this->principal->permissions ?? []);
    }

    private function tai(string $path): array
    {
        try {
            return $this->ops->docTatCa($path, [], $this->request, $this->principal)->rows;
        } catch (LoiHttp) {
            return [];
        }
    }

    public function danhMuc(): array
    {
        if ($this->danhMuc !== null) {
            return $this->danhMuc;
        }
        $catalog = [];
        $warehouseReaders = ['receipts.allocate', 'receipts.postMaterial', 'receipts.postProduct', 'receipts.postReturn',
            'issues.allocate', 'issues.postMaterial', 'issues.postSale', 'stocktakes.create', 'returnReceptions.post',
            'unknownReturns.resolve', 'reports.read', 'reports.configureAlerts', 'inventory.search'];
        $paths = [];
        if ($this->co('materials.read')) {
            $paths['materials'] = '/materials';
        } elseif ($this->co('purchases.create', 'materialRequests.create', 'plans.create')) {
            $paths['materials'] = '/lookups/materials';
        }
        if ($this->co('products.read')) {
            $paths['products'] = '/products';
        } elseif ($this->co('orders.create', 'plans.create', 'productRequests.create', 'returnReceptions.post')) {
            $paths['products'] = '/lookups/products';
        }
        if ($this->co('warehouses.read')) {
            $paths['warehouses'] = '/warehouses';
        } elseif ($this->co(...$warehouseReaders)) {
            $paths['warehouses'] = '/lookups/warehouses';
        }
        if ($this->co('materials.read', 'products.write', 'warehouses.write', 'materialLots.write', 'productLots.write',
            'orders.create', 'purchases.create', 'stocktakes.count', 'materialQc.write', 'productQc.write', 'returnQc.write',
            'receipts.allocate', 'issues.allocate', 'returnReceptions.post', 'unknownReturns.resolve', 'reports.read')) {
            $paths['units'] = '/lookups/units';
        }
        if ($this->co('materialLots.read')) {
            $paths['materialLots'] = '/material-lots';
        }
        if ($this->co('productLots.read')) {
            $paths['productLots'] = '/product-lots';
        } elseif ($this->co('productRequests.create', 'productLots.write')) {
            // Xưởng không có productLots.read nhưng được đọc lookup lô (UC24) → vẫn hiện mã lô trên chi tiết yêu cầu nhập TP.
            $paths['productLots'] = '/lookups/product-lots';
        }
        if ($this->co('plans.create')) {
            $paths['workshops'] = '/lookups/workshops';
        }
        if ($this->co('purchases.create')) {
            $paths['suppliers'] = '/lookups/suppliers';
        }
        foreach ($paths as $key => $path) {
            $catalog[$key] = $this->tai($path);
        }
        if (($catalog['warehouses'] ?? []) !== []
            && $this->co('warehouses.read', 'receipts.read', 'receipts.allocate', 'issues.read', 'issues.allocate')) {
            foreach ($catalog['warehouses'] as $warehouse) {
                if (isset($warehouse->locations) && is_array($warehouse->locations)) {
                    continue;
                }
                try {
                    $result = $this->ops->doc('/warehouses/{id}/locations', [], $this->request, $this->principal, ['id' => (string) $warehouse->id]);
                    $warehouse->locations = is_array($result->data ?? null) ? $result->data : (is_array($result) ? $result : []);
                } catch (Throwable) {
                    $warehouse->locations = [];
                }
            }
        }
        return $this->danhMuc = $catalog;
    }

    public function tim(string $key, mixed $id): ?stdClass
    {
        foreach ($this->danhMuc()[$key] ?? [] as $row) {
            if (isset($row->id) && (string) $row->id === (string) $id) {
                return $row;
            }
        }
        return null;
    }

    public function viTri(mixed $id): ?stdClass
    {
        foreach ($this->danhMuc()['warehouses'] ?? [] as $warehouse) {
            foreach ($warehouse->locations ?? [] as $location) {
                if ((string) ($location->id ?? '') === (string) $id) {
                    return $location;
                }
            }
        }
        return null;
    }

    /** resolve($key, $value, $row): xxxName trong dòng → tra danh mục → xxxCode → "Chưa có thông tin". */
    public function resolve(string $key, mixed $value, array|object $row = [], array $status = []): string
    {
        $row = (object) $row;
        if ($value === null || $value === '') {
            return '—';
        }
        if (!is_scalar($value)) {
            return '—';
        }
        $base = preg_replace('/Id$/', '', $key);
        $direct = $row->{$base . 'Name'} ?? null;
        if (str_ends_with($key, 'Id') && is_string($direct) && $direct !== '') {
            return $direct;
        }
        switch ($key) {
            case 'warehouseId':
                return self::tenBanGhi($this->tim('warehouses', $value), 'Kho chưa có tên trong phạm vi được cấp');
            case 'locationId':
                return self::tenBanGhi($this->viTri($value), 'Vị trí chưa có tên trong phạm vi được cấp');
            case 'unitId': case 'baseUnitId': case 'capacityUnitId':
                return (string) ($row->unitName ?? self::tenBanGhi($this->tim('units', $value), 'Đơn vị chưa có tên'));
            case 'materialId':
                return self::tenBanGhi($this->tim('materials', $value), 'Nguyên liệu chưa có tên');
            case 'productId':
                return self::tenBanGhi($this->tim('products', $value), 'Thành phẩm chưa có tên');
            case 'workshopId':
                return self::tenBanGhi($this->tim('workshops', $value), 'Xưởng chưa có tên');
            case 'supplierId':
                return self::tenBanGhi($this->tim('suppliers', $value), 'Nhà cung cấp chưa có tên');
            case 'itemId':
                $kind = $row->itemKind ?? $row->lotKind ?? null;
                if (isset($row->itemName) && $row->itemName !== '') {
                    return (string) $row->itemName;
                }
                return self::tenBanGhi($this->tim(in_array($kind, ['PRODUCT', 'FINISHED'], true) ? 'products' : 'materials', $value), 'Mặt hàng chưa có tên');
            case 'lotId': case 'materialLotId': case 'productLotId':
                $product = $key === 'productLotId' || in_array($row->lotKind ?? $row->itemKind ?? null, ['PRODUCT', 'FINISHED'], true);
                if (isset($row->lotCode) && $row->lotCode !== '') {
                    return (string) $row->lotCode;
                }
                return (string) ($this->tim($product ? 'productLots' : 'materialLots', $value)->code ?? 'Lô chưa có thông tin');
        }
        if (str_ends_with($key, 'Id')) {
            $code = $row->{$base . 'Code'} ?? null;
            return is_string($code) && $code !== '' ? $code : 'Chưa có thông tin';
        }
        return self::nhan($value, $status);
    }

    /** Những khóa được hiển thị bằng tên thay vì số. */
    public static function laKhoaThamChieu(string $key): bool
    {
        return in_array($key, ['warehouseId', 'locationId', 'unitId', 'baseUnitId', 'capacityUnitId', 'materialId',
            'productId', 'workshopId', 'supplierId', 'itemId', 'lotId', 'materialLotId', 'productLotId'], true);
    }
}
