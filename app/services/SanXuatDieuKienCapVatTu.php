<?php
declare(strict_types=1);

namespace Kho;

$canRequestMaterials = static function (PhienTruyVan $session, object $plan, object $principal, ?object $options = null): bool {
    if (!in_array($plan->status, ['DA_DUYET', 'DANG_THUC_HIEN'], true)) {
        return false;
    }

    $repo = CacMoDun::lay('modules/purchasing/repository');
    $purchases = ($repo->releasePurchases)($session, (string) $plan->id, $options->lock ?? false);
    $postedByDemand = [];
    foreach ($purchases as $purchase) {
        $posted = (string) $purchase->qty_posted;
        $allocated = (string) $purchase->qty_allocated;
        $credited = bccomp($posted, $allocated, 6) < 0 ? $posted : $allocated;
        $postedByDemand[$purchase->demand_id] = bcadd($postedByDemand[$purchase->demand_id] ?? '0', $credited, 6);
    }

    $lines = ($repo->find)($session, 'ChiTietKeHoachSanXuat', (object) ['plan_id' => $plan->id]);
    foreach ($lines as $line) {
        $demands = ($repo->find)($session, 'NhuCauNguyenLieuKHSX', (object) ['plan_line_id' => $line->id]);
        foreach ($demands as $demand) {
            $posted = $postedByDemand[$demand->id] ?? '0';
            if (bccomp($posted, (string) $demand->shortage, 6) < 0
                || (isset($postedByDemand[$demand->id]) && bccomp($posted, '0', 6) === 0)) {
                return false;
            }
        }
    }

    $source = CacMoDun::lay('modules/purchasing/request-source');
    $current = ($source->requestSource)($session, $plan, $principal);
    return $current->materialShortages->phanTu() === [];
};

$assertCanRequestMaterials = static function (PhienTruyVan $session, object $plan, object $principal) use ($canRequestMaterials): void {
    if (!$canRequestMaterials($session, $plan, $principal, (object) ['lock' => true])) {
        $context = CacMoDun::lay('shared/business-context');
        ($context->fail)(409, 'MATERIAL_PURCHASE_APPROVAL_REQUIRED',
            'Chưa thể lập hoặc gửi yêu cầu cấp nguyên liệu. Kế hoạch cần được duyệt, phần mua bổ sung cần được nhân viên kho xác nhận nhập kho và tồn khả dụng phải đủ.');
    }
};

return (object) [
    'canRequestMaterials' => $canRequestMaterials,
    'assertCanRequestMaterials' => $assertCanRequestMaterials,
];
