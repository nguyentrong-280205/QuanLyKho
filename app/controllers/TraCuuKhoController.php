<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class TraCuuKhoController
{
    private const TON_KHO = [
        // Mặc định: mỗi mặt hàng (theo kho, đơn vị, chất lượng) một dòng, cộng dồn mọi lô/vị trí còn tồn.
        '0' => ['Tồn theo thành phẩm', '/inventory', 'q', 'warehouseId,itemCode,itemName,qualityBucket,unitId,lotCount,onHand,reserved,available,expiresOn'],
        'lot' => ['Tồn theo lô/vị trí', '/inventory', 'q', 'warehouseId,locationId,itemCode,itemName,lotCode,qualityBucket,availabilityReason,unitId,onHand,reserved,available,expiresOn'],
        'ledger' => ['Sổ biến động', '/inventory/ledger', 'ledger', 'createdAt,warehouseId,locationId,lotCode,expiresOn,qualityBucket,unitId,quantityDelta,qtyBefore,qtyAfter,receiptId,issueId,adjustmentId,returnReceptionId,dispositionId,transferId,postingId,reason'],
    ];

    private const BAO_CAO = [
        '0' => ['Hàng lỗi', '/reports/inventory', '', 'warehouseId,itemKind,itemId,unitId,qualityBucket,onHand'],
        '1' => ['Tồn theo kỳ', '/reports/inventory', 'requiredDates', 'warehouseId,itemKind,itemId,unitId,qualityBucket,openingBase,increasesBase,decreasesBase,closingBase'],
        '2' => ['Tổng hợp tồn', '/reports/inventory', '', 'warehouseId,itemKind,itemId,unitId,qualityBucket,onHand,reserved,available'],
        'movements' => ['Nhập / xuất / điều chỉnh', '/reports/movements', 'dates', 'createdAt,warehouseId,quantityDelta,qtyBefore,qtyAfter,receiptId,issueId,returnReceptionId,adjustmentId,dispositionId,transferId,reason'],
        'expiry' => ['Hạn sử dụng', '/reports/expiry', 'dates', 'warehouseId,locationId,lotCode,expiresOn,daysRemaining,qtyOnHand,qualityBucket'],
        '5' => ['Chênh lệch kiểm kê', '/reports/stocktake-variances', 'dates', 'stocktakeCode,warehouseId,locationId,itemId,lotId,qtySystem,qtyCounted,delta,varianceRatio,reason,status'],
        'alerts' => ['Cảnh báo', '/reports/alerts', 'type', 'type,warehouseId,itemKind,itemId,lotId,quantityBase,availableBase,thresholdBase,daysRemaining,idleDays'],
    ];

    private const LOAI_CANH_BAO = [
        'LOW_STOCK' => 'Tồn dưới ngưỡng', 'NEAR_EXPIRY' => 'Lô cận hạn',
        'EXPIRED' => 'Lô hết hạn', 'SLOW_MOVING' => 'Chậm luân chuyển',
    ];

    public function __construct(private readonly XacThuc $xacThuc)
    {
    }

    public function tonKho(YeuCau $request): PhanHoi
    {
        return $this->hienThi($request, 'inventory', 'Tra cứu kho', 'inventory.search', self::TON_KHO);
    }

    public function baoCao(YeuCau $request): PhanHoi
    {
        return $this->hienThi($request, 'reports', 'Báo cáo & Cảnh báo', 'reports.read', self::BAO_CAO);
    }

    private function hienThi(YeuCau $request, string $pagePath, string $title, string $permission, array $tabs): PhanHoi
    {
        try {
            $principal = $this->xacThuc->kiemTra($request);
        } catch (LoiHttp $error) {
            if ($error->status === 401) {
                return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/login');
            }
            throw $error;
        }
        XacThuc::requirePermission($principal, $permission);
        $request->docDuLieu();
        return $this->traCuu($request, $principal, $pagePath, $title, $tabs);
    }

    private function traCuu(YeuCau $request, stdClass $principal, string $pagePath, string $title, array $tabs): PhanHoi
    {
        $view = (string) ($request->query['view'] ?? '0');
        if (!isset($tabs[$view])) {
            $view = '0';
        }
        [, $endpoint, $filter, $columnList] = $tabs[$view];
        $columns = explode(',', $columnList);
        $alertTypes = self::LOAI_CANH_BAO;

        $filterFields = match ($filter) {
            'q' => ['q', 'qualityBucket'],
            'dates', 'requiredDates' => ['from', 'to'],
            'ledger' => ['lotCode', 'from', 'to'],
            'type' => ['type'],
            default => [],
        };
        $values = array_intersect_key($request->query, array_flip(['warehouseId', ...$filterFields]));
        foreach (['q', 'lotCode'] as $search) {
            if (isset($values[$search])) {
                $values[$search] = trim($values[$search]);
            }
        }
        $values = array_filter($values, static fn (string $value): bool => $value !== '');
        $page = $request->query['page'] ?? '1';
        $pageSize = 20;
        $query = $values + ['page' => $page, 'pageSize' => (string) $pageSize];
        if ($pagePath === 'reports' && $view === '0') {
            $query['status'] = 'FAILED';
        }

        $operations = new TruyVanGiaoDien();
        $warehouses = $operations->doc('/lookups/warehouses', [], $request, $principal)->data;
        $names = [];
        foreach ($warehouses as $warehouse) {
            $names[(string) $warehouse->id] = $warehouse->name;
        }
        $data = [];
        $missing = [];
        $total = 0;
        $message = null;
        $status = 200;
        if (isset($values['warehouseId']) && !isset($names[$values['warehouseId']])) {
            $message = 'Kho được chọn nằm ngoài phạm vi của tài khoản.';
            $status = 403;
        } elseif ($filter === 'requiredDates' && !isset($values['from'], $values['to'])) {
            $message = 'Chọn đủ ngày bắt đầu và kết thúc để xem tồn theo kỳ.';
        } else {
            try {
                if ($pagePath === 'inventory' && $view === '0') {
                    $groups = self::gopTheoMatHang($operations->docTatCa($endpoint, $values, $request, $principal)->rows);
                    $total = count($groups);
                    $data = array_slice($groups, (max(1, (int) $page) - 1) * $pageSize, $pageSize);
                } else {
                    $result = $operations->doc($endpoint, $query, $request, $principal);
                    $data = $result->data;
                    $total = $result->meta->total ?? count($data);
                    $missing = $result->configurationRequired ?? [];
                }
            } catch (LoiHttp $error) {
                if ($error->status !== 422) {
                    throw $error;
                }
                $message = $error->getMessage();
                $status = 422;
            }
        }
        $page = max(1, (int) $page);
        $last = max(1, (int) ceil($total / $pageSize));
        $logoutKey = YeuCau::maNgauNhien();
        $references = TenThamChieuGiaoDien::cho($request, $principal, $operations);
        $statusLabels = (new HopDongBieuMau())->statusLabels();
        return GiaoDienController::hienThi('inventory/tra_cuu', compact(
            'pagePath', 'title', 'principal', 'tabs', 'view', 'columns', 'filter', 'alertTypes', 'values',
            'warehouses', 'names', 'data', 'missing', 'total', 'message', 'page', 'last', 'logoutKey', 'references', 'statusLabels',
        ), $status);
    }

    /**
     * Gộp các dòng tồn theo lô/vị trí thành một dòng cho mỗi mặt hàng trong một kho (cùng đơn vị, cùng chất lượng).
     * Bỏ các lô đã hết (tồn và giữ đều 0); HSD là hạn gần nhất của các lô còn tồn.
     *
     * @param list<stdClass> $rows
     * @return list<stdClass>
     */
    private static function gopTheoMatHang(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $onHand = (string) ($row->onHand ?? '0');
            $reserved = (string) ($row->reserved ?? '0');
            if (bccomp($onHand, '0', 6) === 0 && bccomp($reserved, '0', 6) === 0) {
                continue;
            }
            $key = implode('|', [$row->warehouseId ?? '', $row->lotKind ?? '', $row->itemId ?? '', $row->unitId ?? '', $row->qualityBucket ?? '']);
            $group = $groups[$key] ??= (object) [
                'warehouseId' => $row->warehouseId ?? null, 'warehouseName' => $row->warehouseName ?? null,
                'itemCode' => $row->itemCode ?? null, 'itemName' => $row->itemName ?? null, 'qualityBucket' => $row->qualityBucket ?? null,
                'unitId' => $row->unitId ?? null, 'unitName' => $row->unitName ?? null,
                'onHand' => '0', 'reserved' => '0', 'available' => '0', 'expiresOn' => null, 'lots' => [],
            ];
            $group->onHand = bcadd($group->onHand, $onHand, 6);
            $group->reserved = bcadd($group->reserved, $reserved, 6);
            $group->available = bcadd($group->available, (string) ($row->available ?? '0'), 6);
            $group->lots[(string) ($row->lotId ?? '')] = true;
            $expires = $row->expiresOn ?? null;
            if ($expires !== null && $expires !== '' && ($group->expiresOn === null || strcmp((string) $expires, (string) $group->expiresOn) < 0)) {
                $group->expiresOn = $expires;
            }
        }
        $result = [];
        foreach ($groups as $group) {
            $group->lotCount = (string) count($group->lots);
            unset($group->lots);
            $result[] = $group;
        }
        usort($result, static fn (stdClass $a, stdClass $b): int => [(string) $a->warehouseName, (string) $a->itemCode] <=> [(string) $b->warehouseName, (string) $b->itemCode]);
        return $result;
    }
}
