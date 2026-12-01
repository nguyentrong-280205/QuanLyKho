<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

/** Phạm vi ô tìm kiếm chung trên header, chuyển từ HeaderSearch.jsx. */
final class TimKiemChung
{
    /** [đường dẫn, nhãn, quyền truy cập trang, quyền đọc bắt buộc, ẩn với xưởng] */
    private const PHAM_VI = [
        ['/orders', 'Đơn hàng', ['orders.read'], [], false],
        ['/production-plans', 'Kế hoạch sản xuất', ['plans.create', 'plans.read', 'plans.decide'], [], true],
        ['/materials/receipts', 'Phiếu nhập nguyên liệu', ['receipts.postMaterial', 'receipts.allocate'], ['receipts.read', 'receipts.postMaterial'], false],
        ['/materials/issues', 'Phiếu xuất nguyên liệu', ['issues.postMaterial', 'issues.allocate'], ['issues.read', 'issues.postMaterial'], false],
        ['/finished-goods/receipts', 'Phiếu nhập thành phẩm', ['receipts.postProduct', 'receipts.allocate'], ['receipts.read', 'receipts.postProduct'], false],
        ['/finished-goods/issues', 'Phiếu xuất thành phẩm', ['issues.postSale', 'issues.allocate'], ['issues.read', 'issues.postSale'], false],
        ['/inventory', 'Tồn kho và lô hàng', ['inventory.search'], [], false],
        ['/materials/catalog', 'Danh mục nguyên liệu', ['materials.read'], [], false],
        ['/finished-goods/catalog', 'Danh mục thành phẩm', ['products.read'], [], false],
    ];

    /** @return array<string, string> đường dẫn => nhãn, chỉ gồm phạm vi người dùng được truy cập */
    public static function phamVi(stdClass $principal): array
    {
        $permissions = $principal->permissions ?? [];
        $workshop = in_array('materialRequests.create', $permissions, true);
        $result = [];
        foreach (self::PHAM_VI as [$path, $label, $access, $read, $hiddenForWorkshop]) {
            if (!array_intersect($access, $permissions) || ($workshop && $hiddenForWorkshop)
                || ($read !== [] && !array_intersect($read, $permissions))) {
                continue;
            }
            $result[$path] = $label;
        }
        return $result;
    }
}
