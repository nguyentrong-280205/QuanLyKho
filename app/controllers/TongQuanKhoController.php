<?php
declare(strict_types=1);

namespace Kho;

use DateTimeImmutable;
use DateTimeZone;
use stdClass;

final class TongQuanKhoController
{
    private const TI_LE = 6;

    public function __construct(private readonly XacThuc $xacThuc)
    {
    }

    public function hienThi(YeuCau $request): PhanHoi
    {
        try {
            $principal = $this->xacThuc->kiemTra($request);
        } catch (LoiHttp $error) {
            if ($error->status === 401) {
                return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/login');
            }
            throw $error;
        }
        XacThuc::requirePermission($principal, 'reports.read');
        $request->docDuLieu();
        return $this->tongQuan($request, $principal);
    }

    private function tongQuan(YeuCau $request, stdClass $principal): PhanHoi
    {
        $ops = new TruyVanGiaoDien();
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $start = $today->modify('-6 days');
        $range = ['from' => $start->format('Y-m-d'), 'to' => $today->format('Y-m-d')];

        $inventory = self::duLieuTheoTrang($ops, '/reports/inventory', [], $request, $principal)->rows;
        $movements = self::duLieuTheoTrang($ops, '/reports/movements', $range, $request, $principal)->rows;
        $alerts = self::duLieuTheoTrang($ops, '/reports/alerts', [], $request, $principal);
        $warehouses = $ops->doc('/lookups/warehouses', [], $request, $principal)->data;
        $units = array_values(array_filter(
            $ops->doc('/lookups/units', [], $request, $principal)->data,
            static fn (stdClass $unit): bool => $unit->dimension !== 'CAPACITY_VOLUME'
        ));
        $unitId = $request->query['unitId'] ?? '';
        $unitLabel = '';
        foreach ($units as $unit) {
            if ((string) $unit->id === $unitId) {
                $unitLabel = $unit->name;
                break;
            }
        }

        $dates = [];
        for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
            $dates[$day->format('Y-m-d')] = ['label' => $day->format('d/m'), 'imports' => '0', 'exports' => '0', 'stock' => '0'];
        }
        $buckets = array_fill_keys(['DAT', 'QUARANTINE', 'FAILED', 'EXPIRED'], '0');
        $total = '0';
        $items = [];
        foreach ($inventory as $row) {
            if (bccomp($row->onHand, '0', self::TI_LE) > 0) {
                $items[$row->itemKind . ':' . $row->itemId] = true;
            }
            if ($unitLabel === '' || (string) $row->unitId !== $unitId) {
                continue;
            }
            $total = bcadd($total, $row->onHand, self::TI_LE);
            $buckets[$row->qualityBucket] = bcadd($buckets[$row->qualityBucket] ?? '0', $row->onHand, self::TI_LE);
        }
        $receipts = $issues = [];
        foreach ($movements as $row) {
            $date = (new DateTimeImmutable($row->createdAt))->setTimezone($today->getTimezone())->format('Y-m-d');
            if ($date === $range['to']) {
                if ($row->receiptId !== null) {
                    $receipts[$row->receiptId] = true;
                }
                if ($row->issueId !== null) {
                    $issues[$row->issueId] = true;
                }
            }
            if ($unitLabel === '' || (string) $row->unitId !== $unitId || !isset($dates[$date])) {
                continue;
            }
            $key = bccomp($row->quantityDelta, '0', self::TI_LE) < 0 ? 'exports' : 'imports';
            $dates[$date][$key] = bcadd($dates[$date][$key], ltrim($row->quantityDelta, '-'), self::TI_LE);
        }
        $stock = $total;
        foreach (array_reverse(array_keys($dates)) as $date) {
            $dates[$date]['stock'] = $stock;
            $stock = bcadd(bcsub($stock, $dates[$date]['imports'], self::TI_LE), $dates[$date]['exports'], self::TI_LE);
        }
        $low = array_values(array_filter($alerts->rows, static fn (stdClass $row): bool => $row->type === 'LOW_STOCK'));
        $expiry = array_values(array_filter($alerts->rows, static fn (stdClass $row): bool => in_array($row->type, ['EXPIRED', 'NEAR_EXPIRY'], true)));
        $kpis = [
            'Mặt hàng có tồn' => count($items), 'Phiếu nhập hôm nay' => count($receipts), 'Phiếu xuất hôm nay' => count($issues),
            'Cảnh báo hạn sử dụng' => count($expiry), 'Cảnh báo tồn thấp' => count($low),
        ];
        $title = 'Tổng quan kho';
        $pagePath = 'dashboard';
        $logoutKey = YeuCau::maNgauNhien();
        $missing = count($alerts->missing);
        $activity = array_slice($movements, 0, 8);
        return GiaoDienController::hienThi('dashboard/trang_chu', compact(
            'title', 'pagePath', 'principal', 'logoutKey', 'start', 'today', 'units', 'unitId', 'unitLabel',
            'kpis', 'low', 'expiry', 'warehouses', 'activity', 'dates', 'buckets', 'total', 'missing',
        ));
    }

    private static function duLieuTheoTrang(TruyVanGiaoDien $ops, string $path, array $filters, YeuCau $request, stdClass $principal): stdClass
    {
        $all = $ops->docTatCa($path, $filters, $request, $principal);
        return (object) ['rows' => $all->rows, 'missing' => $all->result->configurationRequired ?? []];
    }
}
