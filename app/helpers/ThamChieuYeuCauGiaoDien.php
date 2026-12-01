<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

/**
 * Thông tin phân công (kế hoạch, thành phẩm, xưởng, lịch) cho danh sách/chi tiết yêu cầu cấp NL
 * và yêu cầu nhập TP. Thay cho truy vấn SQL trực tiếp: chỉ đọc qua API với $principal hiện hành,
 * theo thứ tự ưu tiên:
 *  1. /lookups/plan-lines (vai trò xưởng: materialRequests.create / productRequests.create);
 *  2. /material-assignments (vai trò kho: issues.allocate / issues.postMaterial) — theo mã yêu cầu cấp NL;
 *  3. /production-plans/{id} (plans.read / plans.decide) — khi biết kế hoạch;
 * còn lại hiển thị tên xưởng qua danh mục và "Phân công #id".
 */
final class ThamChieuYeuCauGiaoDien
{
    public function __construct(
        private readonly TruyVanGiaoDien $ops,
        private readonly YeuCau $request,
        private readonly stdClass $principal,
    ) {
    }

    private function co(string ...$grants): bool
    {
        return (bool) array_intersect($grants, $this->principal->permissions);
    }

    /** @return array<string, stdClass> theo planLineId */
    public function phanCong(string $purpose): array
    {
        $map = [];
        if ($this->co($purpose === 'PRODUCT' ? 'productRequests.create' : 'materialRequests.create')) {
            try {
                foreach ($this->ops->doc('/lookups/plan-lines', ['purpose' => $purpose], $this->request, $this->principal)->data as $line) {
                    $map[(string) $line->id] = (object) [
                        'planCode' => $line->planCode ?? null, 'productCode' => $line->productCode ?? null,
                        'productName' => $line->productName ?? null, 'workshopName' => $line->workshopName ?? null,
                        'startDate' => $line->startDate ?? null, 'endDate' => $line->endDate ?? null,
                    ];
                }
            } catch (LoiHttp) {
            }
        }
        return $map;
    }

    /** @return array<string, stdClass> theo mã yêu cầu cấp nguyên liệu */
    public function phieuKho(): array
    {
        if (!$this->co('issues.allocate', 'issues.postMaterial')) {
            return [];
        }
        $map = [];
        try {
            foreach ($this->ops->docTatCa('/material-assignments', [], $this->request, $this->principal)->rows as $entry) {
                $map[(string) $entry->id] = (object) [
                    'planCode' => $entry->planCode ?? null, 'productCode' => $entry->productCode ?? null,
                    'productName' => $entry->productName ?? null, 'workshopName' => $entry->workshopName ?? null,
                    'startDate' => $entry->startDate ?? null, 'endDate' => $entry->endDate ?? null,
                ];
            }
        } catch (LoiHttp) {
        }
        return $map;
    }

    /** Ghép thông tin cho từng dòng danh sách: [requestId => stdClass]. */
    public function choDanhSach(array $rows, string $purpose): array
    {
        $lines = $this->phanCong($purpose);
        $requests = $purpose === 'MATERIAL' && $lines === [] ? $this->phieuKho() : [];
        $names = TenThamChieuGiaoDien::cho($this->request, $this->principal, $this->ops);
        $result = [];
        foreach ($rows as $row) {
            $info = $lines[(string) ($row->planLineId ?? '')] ?? $requests[(string) ($row->id ?? '')] ?? null;
            if ($info === null) {
                $workshop = isset($row->workshopId) ? $names->resolve('workshopId', $row->workshopId, $row) : null;
                $info = (object) ['planCode' => null, 'productCode' => null, 'productName' => null,
                    'workshopName' => $workshop === 'Xưởng chưa có tên' ? null : $workshop, 'startDate' => null, 'endDate' => null];
            }
            $result[(string) $row->id] = $info;
        }
        return $result;
    }

    public static function nhanPhanCong(?stdClass $info, mixed $planLineId): string
    {
        if ($info !== null && ($info->planCode ?? null) !== null) {
            return implode(' — ', array_filter([$info->planCode, $info->productCode ?? null, $info->productName ?? null]));
        }
        return 'Phân công #' . (is_scalar($planLineId) ? $planLineId : '');
    }
}
