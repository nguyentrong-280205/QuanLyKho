<?php
declare(strict_types=1);

namespace Kho;

use DateTimeImmutable;
use stdClass;
use Throwable;

final class ViecChoXuLy
{
    private const SO_NGAY_NHAC_GIAO_HANG = 3;

    public static function choNguoiDung(stdClass $principal): array
    {
        $queues = require KHO_ROOT . '/app/views/layouts/viec_cho_xu_ly.php';
        foreach ($queues as $path => $items) {
            $queues[$path] = array_values(array_filter($items, static function (array $item) use ($principal): bool {
                if (!in_array($item[0], $principal->permissions, true)) {
                    return false;
                }
                $read = HopDongBieuMau::quyenDoc($item[1]);
                return $read === null
                    ? $principal->customerId === null
                    : (bool) array_intersect($read, $principal->permissions);
            }));
        }
        return array_filter($queues);
    }

    public static function phanCongCapNguyenLieu(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal): array
    {
        $sources = $ops->doc('/lookups/plan-lines', ['purpose' => 'MATERIAL'], $request, $principal)->data;
        foreach ($sources as $source) {
            $source->canCreateRequest = !empty($source->demands);
            foreach ($source->demands ?? [] as $demand) {
                if (bccomp($demand->remainingBase, $demand->qtyRequired, 6) < 0) {
                    $source->canCreateRequest = false;
                    break;
                }
            }
        }
        return $sources;
    }

    public static function nhacNhapThanhPham(stdClass $principal): array
    {
        if ($principal->customerId !== null
            || !in_array('productRequests.read', $principal->permissions, true)
            || !in_array('productRequests.create', $principal->permissions, true)) {
            return [];
        }

        $today = new DateTimeImmutable(NguCanhNghiepVu::businessDate());
        $cutoff = $today->modify('+' . self::SO_NGAY_NHAC_GIAO_HANG . ' days')->format('Y-m-d');
        $repo = CacMoDun::lay('modules/production/request-repository');
        $rows = ($repo->productRequestReminders)(new PhienTruyVan(KetNoi::pdo()), (string) $principal->accountId, $cutoff);
        foreach ($rows as $row) {
            $due = new DateTimeImmutable($row->due_date);
            $row->daysRemaining = (int) $today->diff($due)->format('%r%a');
            $row->dueLabel = $due->format('d/m/Y');
        }
        return $rows;
    }

    public static function dem(YeuCau $request, stdClass $principal): array
    {
        $ops = new TruyVanGiaoDien();
        $cache = [];
        $rows = static function (string $endpoint, array $query = []) use ($ops, $request, $principal, &$cache): array {
            $key = $endpoint . '?' . http_build_query($query);
            return $cache[$key] ??= $ops->docTatCa($endpoint, $query, $request, $principal)->rows;
        };
        $counts = [];
        foreach (self::choNguoiDung($principal) as $path => $items) {
            foreach ($items as $index => $item) {
                [, $endpoint, $query] = $item;
                try {
                    $counts[$path][$index] = match ($item[5] ?? 'list') {
                        'list' => (int) $ops->doc($endpoint, ['page' => '1', 'pageSize' => '1'] + $query, $request, $principal)->meta->total,
                        'planning' => count(DonHangChoLapKeHoach::danhSach()),
                        'material-plan' => count(array_filter(
                            self::phanCongCapNguyenLieu($ops, $request, $principal),
                            static fn (stdClass $source): bool => $source->canCreateRequest,
                        )),
                        'product-deadline' => count(self::nhacNhapThanhPham($principal)),
                        'purchase-source' => ViecChoXuLyRepository::demDonMuaChoGiao($rows($endpoint)),
                        'qc' => self::demChoQc($rows, $endpoint, $query['kind']),
                        'receipt-source' => ViecChoXuLyRepository::demNguonNhap($rows($endpoint), $query['kind'], $rows('/lookups/warehouses')),
                        'disposition-source' => ViecChoXuLyRepository::demHangLoiChoDeXuat($rows($endpoint), $principal),
                        'sale-source' => ViecChoXuLyRepository::demDonChoXuat($rows($endpoint), $principal),
                        'delivery' => count(array_filter($rows($endpoint), static function (stdClass $delivery): bool {
                            return self::coLuongCon($delivery->lines ?? [], 'quantityDispatchedBase', 'quantityDeliveredBase');
                        })),
                        'return-source' => self::demChoNhanHangTra($ops, $request, $principal),
                        'stocktake-count' => self::demChoKiemDem($rows($endpoint, ['status' => 'DANG_DEM']), $principal),
                        'stocktake-variance' => self::demKiemKeCoBuocCho($rows($endpoint, ['status' => 'DA_XAC_NHAN']), 'variances', 'CHO_XAC_MINH', $principal),
                        'stocktake-adjustment' => self::demKiemKeCoBuocCho($rows($endpoint, ['status' => 'DA_XAC_NHAN']), 'adjustments', 'CHO_DUYET', $principal),
                    };
                } catch (Throwable $error) {
                    error_log('Lỗi đếm hàng chờ ' . $path . ' ' . $endpoint . ' ' . $error::class . ' ' . $request->correlationId);
                    $counts[$path][$index] = null;
                }
            }
        }
        return $counts;
    }

    private static function coLuongCon(array $lines, string $quantity, ?string $used = null): bool
    {
        foreach ($lines as $line) {
            if (bccomp((string) ($line->$quantity ?? '0'), (string) ($used === null ? '0' : ($line->$used ?? '0')), 6) > 0) {
                return true;
            }
        }
        return false;
    }

    private static function demChoQc(callable $rows, string $endpoint, string $kind): int
    {
        $pending = [];
        foreach ($rows('/lookups/qc-sources') as $source) {
            if ($source->kind === $kind && self::coLuongCon($source->lines, 'remainingBase')) {
                $pending['source:' . $source->id] = true;
            }
        }
        foreach ($rows('/lookups/rework-batches') as $source) {
            if ($source->sourceQcType === $kind && self::coLuongCon([$source], 'remainingBase')) {
                $pending['rework:' . $source->id] = true;
            }
        }
        foreach ($rows($endpoint, ['status' => 'NHAP']) as $draft) {
            $key = isset($draft->reworkBatchId)
                ? 'rework:' . $draft->reworkBatchId
                : (isset($draft->sourceId) ? 'source:' . $draft->sourceId : 'draft:' . $draft->id);
            $pending[$key] = true;
        }
        return count($pending);
    }

    private static function demChoNhanHangTra(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal): int
    {
        $total = 0;
        foreach (['DA_GUI', 'TIEP_NHAN_MOT_PHAN'] as $status) {
            $total += (int) $ops->doc('/return-requests', [
                'status' => $status, 'page' => '1', 'pageSize' => '1',
            ], $request, $principal)->meta->total;
        }
        return $total;
    }

    private static function demChoKiemDem(array $rows, stdClass $principal): int
    {
        $total = 0;
        foreach ($rows as $row) {
            if (!self::kiemKeConHieuLuc($row) || !in_array($principal->accountId, $row->members ?? [], true)) {
                continue;
            }
            $rounds = array_values(array_filter($row->counts ?? [], static fn (stdClass $round): bool =>
                (string) $round->scopeGeneration === (string) $row->scopeGeneration));
            if ($rounds === []) {
                $total++;
                continue;
            }
            $last = end($rounds);
            $total += (int) ($last->status === 'NHAP' && (string) $last->counterId === $principal->accountId);
        }
        return $total;
    }

    private static function kiemKeConHieuLuc(stdClass $row): bool
    {
        return isset($row->lockExpiresAt) && strtotime($row->lockExpiresAt) > time();
    }

    private static function demKiemKeCoBuocCho(array $rows, string $collection, string $status, stdClass $principal): int
    {
        return count(array_filter($rows, static function (stdClass $row) use ($collection, $status, $principal): bool {
            if (!self::kiemKeConHieuLuc($row)) {
                return false;
            }
            foreach ($row->$collection ?? [] as $item) {
                if ($item->status === $status && (string) $item->scopeGeneration === (string) $row->scopeGeneration
                    && ($item->proposerId ?? null) !== $principal->accountId) {
                    return true;
                }
            }
            return false;
        }));
    }
}
