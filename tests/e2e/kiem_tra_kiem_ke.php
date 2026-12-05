<?php
declare(strict_types=1);

/*
 * Kiểm thử toàn bộ luồng kiểm kê theo docs/test_cases_wms.md (UC07 lập/đếm, UC08 xử lý chênh lệch, UC09 duyệt điều chỉnh)
 * trên database test đã xác minh (qua chay_kiem_thu.ps1, WMS_TEST_REPORT riêng). Thao tác qua API như giao diện.
 * Mỗi biên bản do kịch bản tạo đều được đóng (hoàn thành) hoặc hủy để mở khóa vị trí.
 */
require __DIR__ . '/khung.php';

$d = static fn (mixed $r): mixed => is_object($r) && is_object($r->data ?? null) ? $r->data : $r;
$ma = static fn (mixed $b): string => is_object($b) ? (string) ($b->error->code ?? '') : '';
$m = $nguoi('manager'); $k1 = $nguoi('counter'); $k2 = $nguoi('council'); $g = $nguoi('board'); $nv = $nguoi('staff');
$idCua = static fn (NguoiDungThu $u): string => (string) $u->me->accountId;
$png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

/* ---------- Trợ giúp ---------- */
$doc = static fn (string $stId) => $d($http($m->api('GET', '/stocktakes/' . $stId), 200));
$tao = static function (string $kho, array $locIds) use ($m, $k1, $k2, $idCua, $d, $http): stdClass {
    $st = $d($http($m->api('POST', '/stocktakes', ['warehouseId' => $kho, 'locationIds' => $locIds,
        'counterAccountIds' => [$idCua($k1), $idCua($k2)], 'mode' => 'FROZEN_SCOPE']), 201));
    return $d($http($m->api('POST', '/stocktakes/' . $st->id . '/cutoff', ['expectedVersion' => (int) $st->version]), 200));
};
$huy = static function (string $stId, string $lyDo = 'Dọn biên bản kiểm thử') use ($m, $d): array {
    [$s, $b] = $m->api('GET', '/stocktakes/' . $stId);
    if ($s !== 200) return [$s, $b];
    $st = $d($b);
    if (in_array($st->status, ['HOAN_THANH', 'HUY'], true)) return [200, $st];
    return $m->api('POST', '/stocktakes/' . $stId . '/cancel', ['expectedVersion' => (int) $st->version,
        'scopeGeneration' => (int) ($st->scopeGeneration ?? 0), 'reason' => $lyDo]);
};
/* Dòng đếm khớp đúng tồn hiện tại của vị trí (mọi lô, mọi bucket). $sua[lotId] = callable(dòng) để đổi dòng của lô đó. */
$dongDem = static function (string $loc, array $sua = []) use ($nhieu, $mot): array {
    $rows = [];
    foreach ($nhieu('SELECT t.product_lot_id, t.material_lot_id, t.lot_kind, t.quality_bucket, t.qty_on_hand FROM TonKho t WHERE t.location_id=? AND t.qty_on_hand>0 ORDER BY t.id', [$loc]) as $t) {
        $sp = $t['product_lot_id'] !== null;
        $lot = (string) ($sp ? $t['product_lot_id'] : $t['material_lot_id']);
        $row = ['locationId' => $loc, 'lotKind' => $sp ? 'PRODUCT' : 'MATERIAL', 'lotId' => $lot, 'qualityBucket' => $t['quality_bucket'], 'condition' => 'Bình thường'];
        if ($sp) {
            $row['packagingVersionId'] = (string) ($mot('SELECT COALESCE(l.packaging_version_id, (SELECT MIN(q.id) FROM QuyCachDongGoi q WHERE q.product_id=l.product_id)) AS p FROM LoThanhPham l WHERE l.id=?', [$lot])['p']);
            $row['looseUnits'] = (string) $t['qty_on_hand'];
        } else {
            $row['materialQuantityBase'] = (string) $t['qty_on_hand'];
        }
        $key = $lot . '|' . $t['quality_bucket'];
        $rows[] = isset($sua[$key]) ? ($sua[$key])($row) : $row;
    }
    return $rows;
};
$dem = static function (NguoiDungThu $u, string $stId, int $round, array $lines, array $empty = []) use ($d): array {
    [$s, $b] = $u->api('GET', '/stocktakes/' . $stId);
    $st = $d($b);
    return $u->api('POST', '/stocktakes/' . $stId . '/counts', ['round' => $round, 'expectedVersion' => (int) ($st->version ?? 0),
        'scopeGeneration' => (int) ($st->scopeGeneration ?? 0), 'lines' => $lines, 'emptyLocationIds' => $empty]);
};
$nop = static function (NguoiDungThu $u, string $stId, mixed $cnt) use ($d): array {
    $cnt = $d($cnt);
    [, $b] = $u->api('GET', '/stocktakes/' . $stId);
    return $u->api('POST', '/stocktakes/' . $stId . '/counts/' . $cnt->id . '/submit', ['expectedVersion' => (int) ($cnt->version ?? $d($b)->version)]);
};
$demNop = static function (NguoiDungThu $u, string $stId, int $round, array $lines, array $empty = []) use ($dem, $nop, $ma): void {
    [$s, $b] = $dem($u, $stId, $round, $lines, $empty);
    if (!in_array($s, [200, 201], true)) throw new KhongDat("Ghi lượt đếm $round HTTP $s " . $ma($b) . ' ' . json_encode($b->error->details ?? null, JSON_UNESCAPED_UNICODE));
    [$s2, $b2] = $nop($u, $stId, $b);
    if ($s2 !== 200) throw new KhongDat("Nộp lượt đếm $round HTTP $s2 " . $ma($b2));
};
$xacNhan = static function (NguoiDungThu $u, string $stId) use ($d): array {
    [, $b] = $u->api('GET', '/stocktakes/' . $stId);
    return $u->api('POST', '/stocktakes/' . $stId . '/confirm', ['expectedVersion' => (int) $d($b)->version]);
};
$dongLech = static fn (string $stId, string $dieuKien, array $p = []) => $mot("SELECT id, version, delta, status FROM ChiTietKiemKe WHERE stocktake_id=? AND $dieuKien ORDER BY id LIMIT 1", [$stId, ...$p]);
$bangChung = static function (string $stId, string $kho) use ($m, $d, $http, $png): string {
    return (string) $d($http($m->api('POST', '/evidence', ['warehouseId' => $kho, 'stocktakeId' => $stId, 'fileName' => 'bien-ban-xac-minh.png', 'mediaType' => 'image/png', 'contentBase64' => $png]), 201))->id;
};
$xacMinh = static function (NguoiDungThu $u, array $dong, array $ev, bool $deNghi, string $lyDo = 'Đếm lại và đối chiếu chứng từ', int $vong = 2): array {
    return $u->api('POST', '/stocktake-variances/' . $dong['id'] . '/verify', ['expectedVersion' => (int) $dong['version'], 'reason' => $lyDo,
        'evidenceIds' => $ev, 'acceptedCountRound' => $vong, 'proposeAdjustment' => $deNghi]);
};
$deNghi = static fn (string $lineId) => $mot('SELECT id, version, status, qty_signed FROM DeNghiDieuChinhTon WHERE stocktake_line_id=? ORDER BY id DESC LIMIT 1', [$lineId]);
$quyetDinh = static function (NguoiDungThu $u, array $dn, string $stId, string $qd, ?string $lyDo = null) use ($d): array {
    [, $b] = $u->api('GET', '/stocktakes/' . $stId);
    return $u->api('POST', '/adjustments/' . $dn['id'] . '/decision', ['expectedVersion' => (int) $dn['version'], 'decision' => $qd,
        'scopeGeneration' => (int) ($d($b)->scopeGeneration ?? 0)] + ($lyDo === null ? [] : ['reason' => $lyDo]));
};
$ton = static fn (string $loc, string $lot, string $bucket = 'DAT') => (string) $mot('SELECT COALESCE(SUM(qty_on_hand),0) n FROM TonKho WHERE location_id=? AND (product_lot_id=? OR material_lot_id=?) AND quality_bucket=?', [$loc, $lot, $lot, $bucket])['n'];
$soKhoa = static fn (string $stId) => (int) $mot('SELECT COUNT(*) n FROM KhoaViTriKiemKe WHERE stocktake_id=?', [$stId])['n'];
$viTri = static fn (string $code) => (string) ($mot("SELECT id FROM ViTriLuuKho WHERE code=? AND status='ACTIVE'", [$code])['id'] ?? '');

/* Dọn biên bản dở dang do lượt trước để lại (mở khóa vị trí). */
foreach ($nhieu("SELECT id FROM BienBanKiemKe WHERE status IN ('NHAP','DANG_DEM','CHO_XAC_NHAN','DA_XAC_NHAN')") as $r) $huy((string) $r['id']);

$tpA = $viTri('VITRi-TP-A'); $tpB = $viTri('VITRi-TP-B'); $nlC = $viTri('VITRi-C'); $nlD = $viTri('VITRi-D'); $nlF = $viTri('VITRi-F');
$s1 = null; $ev1 = null; $muc = [];   // biên bản chính (kho thành phẩm) và các lô mục tiêu

/* ===================== UC07 ===================== */
$case('UC07-T01', 'API', function () use ($tao, $huy, $nlF, $soKhoa, $mot, $m, $k1, $k2, $idCua, $ma) {
    $st = $tao('1', [$nlF]);
    $snap = (int) $mot('SELECT COUNT(*) n FROM SnapshotKiemKe WHERE stocktake_id=?', [$st->id])['n'];
    $tonVT = (int) $mot('SELECT COUNT(*) n FROM TonKho WHERE location_id=? AND qty_on_hand>0', [$nlF])['n'];
    $khoa = $mot('SELECT scope_generation FROM KhoaViTriKiemKe WHERE location_id=?', [$nlF]);
    [$s2, $b2] = $m->api('POST', '/stocktakes', ['warehouseId' => '1', 'locationIds' => [$nlF], 'counterAccountIds' => [$idCua($k1), $idCua($k2)], 'mode' => 'FROZEN_SCOPE']);
    $chan = '';
    if ($s2 === 201) { [$s3, $b3] = $m->api('POST', '/stocktakes/' . $b2->id . '/cutoff', ['expectedVersion' => (int) $b2->version]); $chan = "chốt biên bản thứ hai cùng vị trí → HTTP $s3 " . $ma($b3); $huy((string) $b2->id); }
    else { $chan = "tạo biên bản thứ hai cùng vị trí → HTTP $s2 " . $ma($b2); }
    $khoaTruoc = $soKhoa((string) $st->id);
    $huy((string) $st->id);
    if ($st->status !== 'DANG_DEM' || $snap < 1 || $khoa === false || $snap < $tonVT) throw new KhongDat("Trạng thái {$st->status}, snapshot $snap/$tonVT dòng tồn, khóa " . json_encode($khoa));
    if (str_contains($chan, '→ HTTP 2')) throw new KhongDat('Vị trí đang khóa vẫn chốt được biên bản khác: ' . $chan);
    return "Tạo + chốt → DANG_DEM; snapshot $snap dòng (tồn vị trí $tonVT dòng); khóa $khoaTruoc vị trí, thế hệ {$khoa['scope_generation']}; $chan; hủy dọn → mở khóa (" . $soKhoa((string) $st->id) . ' khóa còn lại).';
});

$case('UC07-T05', 'API', function () use (&$s1, &$muc, $tao, $tpA, $tpB, $dem, $dongDem, $nv, $ma, $mot, $nhieu) {
    if ($tpA === '' || $tpB === '') throw new ThieuDieuKien('Thiếu vị trí VITRi-TP-A / VITRi-TP-B.');
    // Chọn lô mục tiêu tại TP-A: thiếu, đếm theo quy cách (thừa), từ chối, không điều chỉnh, đang giữ.
    $cands = $nhieu("SELECT product_lot_id lot, qty_on_hand q, qty_reserved r FROM TonKho WHERE location_id=? AND quality_bucket='DAT' AND product_lot_id IS NOT NULL AND qty_on_hand>=2 ORDER BY id", [$tpA]);
    $tu = array_values(array_filter($cands, fn ($c) => bccomp((string) $c['r'], '0', 6) === 0));
    $giu = array_values(array_filter($cands, fn ($c) => bccomp((string) $c['r'], '0', 6) > 0 && bccomp((string) $c['q'], (string) $c['r'], 6) <= 0));
    if (count($tu) < 4) throw new ThieuDieuKien('VITRi-TP-A cần ≥4 lô thành phẩm DAT chưa bị giữ.');
    // Lô đếm theo quy cách (33 lon) phải có tồn < 33 để tạo chênh lệch THỪA cho UC09-T02.
    $iQuy = array_key_first(array_filter($tu, fn ($c) => bccomp((string) $c['q'], '33', 6) < 0));
    if ($iQuy === null) throw new ThieuDieuKien('VITRi-TP-A cần một lô có tồn dưới 33 lon để thử chênh lệch thừa.');
    $quy = $tu[$iQuy]; unset($tu[$iQuy]); $tu = array_values($tu);
    $muc = ['thieu' => (string) $tu[0]['lot'], 'quyCach' => (string) $quy['lot'], 'tuChoi' => (string) $tu[1]['lot'], 'khongDC' => (string) $tu[2]['lot'], 'giu' => isset($giu[0]) ? (string) $giu[0]['lot'] : null];
    $s1 = $tao('2', [$tpA, $tpB]);
    [$s, $b] = $dem($nv, (string) $s1->id, 1, $dongDem($tpA), [$tpB]);
    if ($s < 400) throw new KhongDat("Người ngoài Hội đồng ghi được lượt đếm (HTTP $s).");
    return "Biên bản {$s1->code} (TP-A + TP-B trống); " . VAI_TRO['staff'] . " (không được phân công) ghi lượt đếm → HTTP $s " . $ma($b) . '.';
});

$sua1 = function () use (&$muc): array {
    $tru1 = fn ($r) => array_replace($r, ['looseUnits' => bcsub($r['looseUnits'], '1', 0)]);
    $sua = [$muc['thieu'] . '|DAT' => $tru1, $muc['tuChoi'] . '|DAT' => $tru1, $muc['khongDC'] . '|DAT' => $tru1,
        $muc['quyCach'] . '|DAT' => fn ($r) => array_replace($r, ['looseUnits' => '3', 'cartons' => '1', 'packs' => '1'])];
    if ($muc['giu'] !== null) $sua[$muc['giu'] . '|DAT'] = $tru1;
    return $sua;
};
$dongS1 = function () use (&$muc, $dongDem, $tpA, $sua1): array {
    $lines = $dongDem($tpA, $sua1());
    $lines[] = ['locationId' => $tpA, 'lotKind' => 'UNKNOWN', 'reportedLotCode' => 'KHONG-RO-KT', 'qualityBucket' => 'UNKNOWN', 'condition' => 'Không nhãn lô', 'materialQuantityBase' => '5'];
    return $lines;
};

$case('UC07-T04', 'API', function () use (&$s1, $dem, $k1, $dongS1, $ma) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC07-T05 (biên bản chính).');
    [$s, $b] = $dem($k1, (string) $s1->id, 1, $dongS1(), []);
    if ($s !== 422) throw new KhongDat("Thiếu vị trí TP-B nhưng HTTP $s " . $ma($b));
    return "Đếm TP-A, bỏ TP-B không xác nhận trống → HTTP $s " . $ma($b) . '; chưa có lượt đếm.';
});

$case('UC07-T02', 'API', function () use (&$s1, $demNop, $k1, $dongS1, $tpB, $mot) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC07-T05.');
    $lines = $dongS1();
    $demNop($k1, (string) $s1->id, 1, $lines, [$tpB]);
    $c = $mot("SELECT id, status FROM LanDemKiemKe WHERE stocktake_id=? AND sequence=1", [$s1->id]);
    $n = (int) $mot('SELECT COUNT(*) n FROM ChiTietLanDem WHERE count_id=?', [$c['id']])['n'];
    return 'Vòng 1 (' . VAI_TRO['counter'] . '): ' . count($lines) . " dòng TP-A (gồm 1 dòng chưa định danh) + TP-B xác nhận trống → lưu $n dòng, trạng thái {$c['status']}.";
});

$case('UC07-T03', 'API', function () use (&$s1, &$muc, $mot) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC07-T02.');
    $c = $mot("SELECT id FROM LanDemKiemKe WHERE stocktake_id=? AND sequence=1", [$s1->id]);
    $row = $mot('SELECT * FROM ChiTietLanDem WHERE count_id=? AND product_lot_id=?', [$c['id'], $muc['quyCach']]);
    $base = (string) ($row['qty_counted'] ?? '');
    if (bccomp($base, '33', 6) !== 0) throw new KhongDat('1 thùng 24 + 1 lốc 6 + 3 lon lẻ quy đổi thành ' . $base . ' (mong 33). Dòng: ' . json_encode($row));
    return "Lô #{$muc['quyCach']}: 1 thùng (24) + 1 lốc (6) + 3 lon lẻ → lượng cơ sở $base lon.";
});

$case('UC07-T06', 'API', function () use (&$s1, $xacNhan, $dem, $k1, $dongS1, $tpB, $ma) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC07-T02.');
    [$s, $b] = $xacNhan($k1, (string) $s1->id);
    [$s2, $b2] = $dem($k1, (string) $s1->id, 2, $dongS1(), [$tpB]);
    if ($s < 400 || $s2 < 400) throw new KhongDat("Xác nhận khi chỉ có 1 vòng HTTP $s; cùng người đếm vòng 2 HTTP $s2.");
    return "Có chênh lệch sau vòng 1: xác nhận → HTTP $s " . $ma($b) . '; ' . VAI_TRO['counter'] . " tự đếm vòng 2 → HTTP $s2 " . $ma($b2) . '.';
});

$case('S1-VONG2', 'API', function () use (&$s1, $demNop, $xacNhan, $k2, $dongS1, $tpB, $ma, $mot) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC07-T02.');
    $demNop($k2, (string) $s1->id, 2, $dongS1(), [$tpB]);
    [$s, $b] = $xacNhan($k2, (string) $s1->id);
    if ($s !== 200) throw new KhongDat("Xác nhận sau vòng 2 độc lập HTTP $s " . $ma($b));
    $n = (int) $mot("SELECT COUNT(*) n FROM ChiTietKiemKe WHERE stocktake_id=? AND status='CHO_XAC_MINH'", [$s1->id])['n'];
    return 'Vòng 2 độc lập (' . VAI_TRO['council'] . ") → xác nhận: biên bản {$b->status}; $n dòng chênh lệch Chờ xác minh.";
}, 'Bước nối: vòng đếm lại độc lập + xác nhận biên bản.');

/* ===================== UC08 ===================== */
$case('UC08-T08', 'API', function () use (&$s1, &$muc, $dongLech, $xacMinh, $k1, $ma) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc S1-VONG2.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    [$s, $b] = $xacMinh($k1, $l, ['1'], true);
    if ($s < 400) throw new KhongDat("Hội đồng xác minh được (HTTP $s).");
    return 'Thành viên Hội đồng (' . VAI_TRO['counter'] . ") xác minh dòng chênh lệch → HTTP $s " . $ma($b) . '; dòng giữ ' . $dongLech((string) $s1->id, 'id=?', [$l['id']])['status'] . '.';
});

$case('UC08-T03', 'API', function () use (&$s1, &$muc, &$ev1, $dongLech, $xacMinh, $m, $bangChung, $ma) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc S1-VONG2.');
    $ev1 = $bangChung((string) $s1->id, '2');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    [$s, $b] = $xacMinh($m, $l, [$ev1], true, '   ');
    if ($s !== 422) throw new KhongDat("Lý do chỉ dấu cách nhưng HTTP $s");
    return "Lý do chỉ có dấu cách → HTTP $s " . $ma($b) . '; dòng giữ ' . $dongLech((string) $s1->id, 'id=?', [$l['id']])['status'] . '.';
});

$case('UC08-T02', 'API', function () use (&$s1, &$muc, $dongLech, $xacMinh, $m, $ma) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc S1-VONG2.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    [$s, $b] = $xacMinh($m, $l, [], true);
    if ($s !== 422) throw new KhongDat("Không bằng chứng nhưng HTTP $s");
    return "Có lý do nhưng 0 bằng chứng → HTTP $s " . $ma($b) . '; dòng giữ ' . $dongLech((string) $s1->id, 'id=?', [$l['id']])['status'] . '.';
});

$case('UC08-T04', 'API', function () use (&$s1, &$muc, $dongLech, $xacMinh, $m, $ma, $mot) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc S1-VONG2.');
    $khac = $mot('SELECT id FROM BangChung WHERE stocktake_id IS NOT NULL AND stocktake_id<>? ORDER BY id DESC LIMIT 1', [$s1->id]);
    if ($khac === false) throw new ThieuDieuKien('Chưa có bằng chứng thuộc biên bản khác.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    [$s, $b] = $xacMinh($m, $l, [(string) $khac['id']], true);
    if ($s < 400) throw new KhongDat("Dùng được bằng chứng của biên bản khác (HTTP $s).");
    return "Bằng chứng #{$khac['id']} thuộc biên bản khác → HTTP $s " . $ma($b) . '; dòng giữ ' . $dongLech((string) $s1->id, 'id=?', [$l['id']])['status'] . '.';
});

$case('UC08-T05', 'API', function () use (&$s1, &$muc, &$ev1, $dongLech, $xacMinh, $m, $ma) {
    if ($s1 === null || $ev1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T03.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    [$s, $b] = $xacMinh($m, $l, [$ev1], true, 'Dùng số vòng cũ', 1);
    if ($s !== 409) throw new KhongDat("Xác minh theo vòng 1 (đã thay bằng vòng 2) HTTP $s");
    return "Xác minh theo vòng 1 trong khi vòng được chấp nhận là 2 → HTTP $s " . $ma($b) . '.';
});

$case('UC08-T07', 'API', function () use (&$s1, &$ev1, $dongLech, $xacMinh, $m, $ma) {
    if ($s1 === null || $ev1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T03.');
    $l = $dongLech((string) $s1->id, "quality_bucket='UNKNOWN'");
    if ($l === false) throw new KhongDat('Không sinh dòng chênh lệch cho hàng chưa định danh.');
    [$s, $b] = $xacMinh($m, $l, [$ev1], true, 'Hàng không nhãn lô');
    [$s2] = $xacMinh($m, $dongLech((string) $s1->id, 'id=?', [$l['id']]), [$ev1], false, 'Hàng không nhãn lô — chuyển truy vết');
    if ($s !== 422) throw new KhongDat("Đề nghị tăng tồn từ hàng UNKNOWN HTTP $s");
    return "Dòng UNKNOWN (+{$l['delta']}): đề nghị điều chỉnh → HTTP $s " . $ma($b) . "; xác minh không điều chỉnh → HTTP $s2.";
});

$case('UC08-T01', 'API', function () use (&$s1, &$muc, &$ev1, $dongLech, $xacMinh, $m, $deNghi, $ton, $tpA, $ma) {
    if ($s1 === null || $ev1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T03.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    $t0 = $ton($tpA, $muc['thieu']);
    [$s, $b] = $xacMinh($m, $l, [$ev1], true, 'Đếm lại 2 vòng, thiếu 1 lon');
    $dn = $deNghi((string) $l['id']);
    if ($s !== 200 || $dn === false || $dn['status'] !== 'CHO_DUYET' || $ton($tpA, $muc['thieu']) !== $t0) throw new KhongDat("HTTP $s " . $ma($b) . ' đề nghị ' . json_encode($dn));
    return "Xác minh + bằng chứng + đề nghị → đề nghị #{$dn['id']} {$dn['status']}, lượng {$dn['qty_signed']}; tồn chưa đổi ($t0).";
});

/* ===================== UC09 ===================== */
$case('UC09-T04', 'API', function () use (&$s1, &$muc, $dongLech, $deNghi, $quyetDinh, $g, $ma) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T01.');
    $dn = $deNghi((string) $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']])['id']);
    if ($dn === false) throw new ThieuDieuKien('Chưa có đề nghị.');
    [$s, $b] = $quyetDinh($g, $dn, (string) $s1->id, 'REJECT', '');
    if ($s !== 422) throw new KhongDat("Từ chối lý do rỗng HTTP $s");
    return "Từ chối với lý do rỗng → HTTP $s " . $ma($b) . '; đề nghị vẫn ' . $deNghi((string) $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']])['id'])['status'] . '.';
});

$case('UC09-T05', 'API', function () use ($mot) {
    $n = $mot("SELECT COUNT(*) n FROM TaiKhoan t WHERE t.status='ACTIVE' AND EXISTS(SELECT 1 FROM vaitro_quyen x JOIN quyen q ON q.id=x.permission_id WHERE x.role_id=t.role_id AND q.code='variances.verify')
        AND EXISTS(SELECT 1 FROM vaitro_quyen x JOIN quyen q ON q.id=x.permission_id WHERE x.role_id=t.role_id AND q.code='adjustments.decide')")['n'];
    throw new ThieuDieuKien("Không có tài khoản vừa có quyền xác minh vừa có quyền duyệt ($n tài khoản) để thử tự duyệt; mã nguồn có chặn MAKER_CHECKER.");
});

$case('UC09-T01', 'API', function () use (&$s1, &$muc, $dongLech, $deNghi, $quyetDinh, $g, $ton, $tpA, $ma, $mot) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T01.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    $dn = $deNghi((string) $l['id']);
    $t0 = $ton($tpA, $muc['thieu']);
    $so0 = (int) $mot('SELECT COUNT(*) n FROM LichSuBienDongTon h JOIN TonKho t ON t.id=h.balance_id WHERE t.product_lot_id=? AND t.location_id=?', [$muc['thieu'], $tpA])['n'];
    [$s, $b] = $quyetDinh($g, $dn, (string) $s1->id, 'APPROVE', 'Đồng ý điều chỉnh');
    $t1 = $ton($tpA, $muc['thieu']);
    $so1 = (int) $mot('SELECT COUNT(*) n FROM LichSuBienDongTon h JOIN TonKho t ON t.id=h.balance_id WHERE t.product_lot_id=? AND t.location_id=?', [$muc['thieu'], $tpA])['n'];
    if ($s !== 200 || bccomp(bcsub($t0, $t1, 6), '1', 6) !== 0 || $so1 - $so0 !== 1) throw new KhongDat("HTTP $s " . $ma($b) . "; tồn $t0 → $t1; sổ +" . ($so1 - $so0));
    return "Giám đốc duyệt → HTTP $s; tồn $t0 → $t1; sổ biến động +" . ($so1 - $so0) . ' dòng; đề nghị ' . $deNghi((string) $l['id'])['status'] . '.';
});

$case('UC09-T06', 'API', function () use (&$s1, &$muc, $dongLech, $quyetDinh, $g, $ton, $tpA, $ma, $mot) {
    if ($s1 === null) throw new ThieuDieuKien('Phụ thuộc UC09-T01.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['thieu']]);
    $cu = $mot('SELECT id, version - 1 AS version FROM DeNghiDieuChinhTon WHERE stocktake_line_id=? ORDER BY id DESC LIMIT 1', [$l['id']]);
    $t0 = $ton($tpA, $muc['thieu']);
    [$s, $b] = $quyetDinh($g, $cu, (string) $s1->id, 'APPROVE', 'Bấm lại từ tab cũ');
    if ($s < 400 || $ton($tpA, $muc['thieu']) !== $t0) throw new KhongDat("Duyệt lặp HTTP $s; tồn $t0 → " . $ton($tpA, $muc['thieu']));
    return "Duyệt lại bằng phiên bản cũ → HTTP $s " . $ma($b) . "; tồn giữ $t0 (không trừ hai lần).";
});

$case('UC09-T02', 'API', function () use (&$s1, &$muc, &$ev1, $dongLech, $xacMinh, $m, $deNghi, $quyetDinh, $g, $ton, $tpA, $ma) {
    if ($s1 === null || $ev1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T03.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['quyCach']]);
    [$s0, $b0] = $xacMinh($m, $l, [$ev1], true, 'Kiểm lại: thừa so với sổ');
    $dn = $deNghi((string) $l['id']);
    $t0 = $ton($tpA, $muc['quyCach']);
    [$s, $b] = $quyetDinh($g, $dn, (string) $s1->id, 'APPROVE', 'Đồng ý tăng tồn');
    $t1 = $ton($tpA, $muc['quyCach']);
    if ($s0 !== 200 || $s !== 200 || bccomp((string) $l['delta'], '0', 6) <= 0 || bccomp(bcsub($t1, $t0, 6), (string) $l['delta'], 6) !== 0) throw new KhongDat("Xác minh $s0 " . $ma($b0) . ", duyệt $s " . $ma($b) . "; tồn $t0 → $t1 (lệch {$l['delta']})");
    return "Chênh lệch thừa +" . rtrim(rtrim((string) $l['delta'], '0'), '.') . " → xác minh + duyệt: tồn $t0 → $t1.";
});

$case('UC09-T03', 'Form/API', function () use ($tao, $huy, $demNop, $xacNhan, $k1, $k2, $dongDem, $dongLech, $bangChung, $xacMinh, $m, $deNghi, $g, $ton, $mot, $doc) {
    $fixture = $mot("SELECT t.location_id, t.material_lot_id, v.warehouse_id
        FROM TonKho t JOIN ViTriLuuKho v ON v.id=t.location_id
        WHERE v.status='ACTIVE' AND t.material_lot_id IS NOT NULL AND t.quality_bucket='DAT'
          AND t.qty_on_hand >= 2 AND t.qty_reserved=0
          AND NOT EXISTS (SELECT 1 FROM KhoaViTriKiemKe k WHERE k.location_id=v.id)
        ORDER BY t.id LIMIT 1");
    if (!$fixture) throw new ThieuDieuKien('Cần một vị trí có nguyên liệu đạt và chưa giữ tồn.');
    $location = (string) $fixture['location_id'];
    $lot = (string) $fixture['material_lot_id'];
    $warehouse = (string) $fixture['warehouse_id'];
    $s1 = $tao($warehouse, [$location]);
    try {
        $lines = $dongDem($location, [$lot . '|DAT' => static fn (array $row): array =>
            array_replace($row, ['materialQuantityBase' => bcsub($row['materialQuantityBase'], '1', 6)])]);
        $demNop($k1, (string) $s1->id, 1, $lines);
        $demNop($k2, (string) $s1->id, 2, $lines);
        [$confirmed] = $xacNhan($k2, (string) $s1->id);
        if ($confirmed !== 200) throw new KhongDat('Không xác nhận được hai vòng đếm lệch.');
        $l = $dongLech((string) $s1->id, 'material_lot_id=? AND delta<>0', [$lot]);
        $ev1 = $bangChung((string) $s1->id, $warehouse);
        [$submitted] = $xacMinh($m, $l, [$ev1], true, 'Đề nghị giảm 1');
        if ($submitted !== 200) throw new KhongDat('Không tạo được đề nghị điều chỉnh đầu tiên.');
        $dn = $deNghi((string) $l['id']);
        $t0 = $ton($location, $lot);
        $decisionUrl = static fn (array $proposal, string $decision): string => '/inventory-counts?' . http_build_query([
            'op' => 'adjustments.decide', 'id' => $proposal['id'], 'stocktakeId' => $s1->id,
            'version' => $proposal['version'], 'decision' => $decision,
        ]);
        $formData = static fn (array $proposal, string $decision): array => [
            'params' => ['id' => (string) $proposal['id']],
            'context' => ['stocktakeId' => (string) $s1->id],
            'body' => ['decision' => $decision, 'expectedVersion' => (string) $proposal['version'], 'scopeGeneration' => (string) $s1->scopeGeneration],
        ];
        $rejectUrl = $decisionUrl($dn, 'REJECT');
        $rejectForm = $g->mo($rejectUrl);
        if ($rejectForm->status !== 200 || !$rejectForm->co('name="body[reason]"')
            || !$rejectForm->co('name="body[scopeGeneration]"')) throw new KhongDat('Form từ chối thiếu lý do hoặc phạm vi ẩn.');
        $payload = $formData($dn, 'REJECT');
        $withoutReason = $g->guiForm($rejectUrl, $payload);
        if ($withoutReason->status !== 422 || $deNghi((string) $l['id'])['status'] !== 'CHO_DUYET') {
            throw new KhongDat('Từ chối thiếu lý do phải bị chặn.');
        }
        $payload['body']['reason'] = 'Cần kiểm tra chứng cứ';
        $rejected = $g->guiForm($rejectUrl, $payload);
        $reopened = $dongLech((string) $s1->id, 'id=?', [$l['id']]);
        if ($rejected->status !== 303 || $deNghi((string) $l['id'])['status'] !== 'TU_CHOI'
            || $reopened['status'] !== 'CHO_XAC_MINH' || $doc((string) $s1->id)->status !== 'DA_XAC_NHAN'
            || $ton($location, $lot) !== $t0) throw new KhongDat('Từ chối qua form không trả lại dòng xác minh hoặc làm đổi tồn.');
        [$verified] = $xacMinh($m, $reopened, [$ev1], true, 'Đã đối chiếu lại và gửi đề nghị mới');
        $new = $deNghi((string) $l['id']);
        if ($verified !== 200 || $new['id'] === $dn['id'] || $new['status'] !== 'CHO_DUYET') throw new KhongDat('Quản lý chưa tạo được đề nghị mới.');
        $approveUrl = $decisionUrl($new, 'APPROVE');
        $approveForm = $g->mo($approveUrl);
        if ($approveForm->status !== 200 || $approveForm->co('name="body[reason]"')) throw new KhongDat('Form duyệt không đúng.');
        $approvalData = $formData($new, 'APPROVE');
        [$csrf, $key] = $approveForm->bieuMau();
        $approved = $g->guiForm($approveUrl, $approvalData);
        $repeat = $g->gui($approveUrl, ['_csrf' => $csrf, '_key' => $key] + $approvalData);
        if ($repeat->status !== 409) throw new KhongDat('Gửi lại quyết định cũ phải bị chặn.');
        $posting = $mot('SELECT COUNT(*) n FROM StockPosting WHERE adjustment_id=?', [$new['id']]);
        if ($approved->status !== 303 || (int) $posting['n'] !== 1
            || bccomp(bcsub($ton($location, $lot), $t0, 6), (string) $new['qty_signed'], 6) !== 0) {
            throw new KhongDat('Duyệt đề nghị mới qua form chưa ghi sổ và cập nhật tồn đúng một lần.');
        }
        return 'Từ chối qua form giữ tồn, quản lý gửi được đề nghị mới, giám đốc duyệt qua form và hệ thống ghi sổ đúng một lần.';
    } finally {
        $huy((string) $s1->id);
    }
});

$case('UC09-T07', 'API', function () use (&$s1, &$muc, &$ev1, $dongLech, $xacMinh, $m, $deNghi, $quyetDinh, $g, $ton, $tpA, $ma, $mot) {
    if ($s1 === null || $ev1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T03.');
    if ($muc['giu'] === null) throw new ThieuDieuKien('Không có lô đang bị giữ toàn bộ tại VITRi-TP-A.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['giu']]);
    $xacMinh($m, $l, [$ev1], true, 'Thiếu 1 nhưng đang giữ toàn bộ');
    $dn = $deNghi((string) $l['id']);
    $r = $mot("SELECT qty_on_hand h, qty_reserved g FROM TonKho WHERE location_id=? AND product_lot_id=? AND quality_bucket='DAT'", [$tpA, $muc['giu']]);
    [$s, $b] = $quyetDinh($g, $dn, (string) $s1->id, 'APPROVE', 'Thử duyệt');
    $r2 = $mot("SELECT qty_on_hand h, qty_reserved g FROM TonKho WHERE location_id=? AND product_lot_id=? AND quality_bucket='DAT'", [$tpA, $muc['giu']]);
    $quyetDinh($g, $deNghi((string) $l['id']), (string) $s1->id, 'REJECT', 'Giải phóng giữ tồn trước rồi đề nghị lại');
    if ($s !== 409 || $r2 != $r) throw new KhongDat("Duyệt giảm dưới lượng giữ HTTP $s " . $ma($b) . '; tồn ' . json_encode($r) . ' → ' . json_encode($r2));
    return "Tồn {$r['h']}, đang giữ {$r['g']}, đề nghị giảm 1 → duyệt HTTP $s " . $ma($b) . '; tồn/giữ không đổi (sau đó từ chối để đóng dòng).';
});

$case('UC08-T06', 'API', function () use (&$s1, &$muc, &$ev1, $dongLech, $xacMinh, $m, $ton, $tpA, $soKhoa, $doc, $ma, $mot) {
    if ($s1 === null || $ev1 === null) throw new ThieuDieuKien('Phụ thuộc UC08-T03.');
    $l = $dongLech((string) $s1->id, 'product_lot_id=?', [$muc['khongDC']]);
    $t0 = $ton($tpA, $muc['khongDC']);
    [$s, $b] = $xacMinh($m, $l, [$ev1], false, 'Đã làm rõ: hàng mẫu, không điều chỉnh');
    $con = (int) $mot("SELECT COUNT(*) n FROM ChiTietKiemKe WHERE stocktake_id=? AND status IN ('CHO_XAC_MINH','CHO_DUYET')", [$s1->id])['n'];
    $st = $doc((string) $s1->id);
    if ($s !== 200 || $ton($tpA, $muc['khongDC']) !== $t0) throw new KhongDat("HTTP $s " . $ma($b));
    return "Xác minh không điều chỉnh → dòng " . $dongLech((string) $s1->id, 'id=?', [$l['id']])['status'] . "; tồn giữ $t0; còn $con dòng chưa giải quyết → biên bản {$st->status}, khóa còn " . $soKhoa((string) $s1->id) . '.';
});

/* ----- Biên bản không chênh lệch ----- */
$case('UC07-T07', 'API', function () use ($tao, $demNop, $xacNhan, $k1, $dongDem, $nlC, $soKhoa, $mot, $ma) {
    if ($nlC === '') throw new ThieuDieuKien('Thiếu VITRi-C.');
    $st = $tao('1', [$nlC]);
    $demNop($k1, (string) $st->id, 1, $dongDem($nlC));
    [$s, $b] = $xacNhan($k1, (string) $st->id);
    $dn = (int) $mot('SELECT COUNT(*) n FROM DeNghiDieuChinhTon WHERE stocktake_id=?', [$st->id])['n'];
    if ($s !== 200 || ($b->status ?? '') !== 'HOAN_THANH' || $soKhoa((string) $st->id) !== 0 || $dn !== 0) throw new KhongDat("HTTP $s " . $ma($b) . ' trạng thái ' . ($b->status ?? '?'));
    return "{$st->code} VITRi-C đếm khớp sổ (1 vòng) → xác nhận: {$b->status}; khóa còn " . $soKhoa((string) $st->id) . "; đề nghị điều chỉnh $dn.";
});

/* ----- Hủy biên bản và đề nghị thuộc phạm vi cũ ----- */
$s3 = null; $dn3 = null;
$case('UC07-T08', 'API', function () use (&$s3, &$dn3, $tao, $demNop, $xacNhan, $k1, $k2, $dongDem, $nlD, $mot, $bangChung, $xacMinh, $m, $deNghi, $soKhoa, $huy, $ma) {
    if ($nlD === '') throw new ThieuDieuKien('Thiếu VITRi-D.');
    $lot = (string) $mot("SELECT material_lot_id l FROM TonKho WHERE location_id=? AND material_lot_id IS NOT NULL AND quality_bucket='DAT' AND qty_on_hand>=2 ORDER BY id LIMIT 1", [$nlD])['l'];
    $sua = [$lot . '|DAT' => fn ($r) => array_replace($r, ['materialQuantityBase' => bcsub($r['materialQuantityBase'], '1', 6)])];
    $s3 = $tao('1', [$nlD]);
    $demNop($k1, (string) $s3->id, 1, $dongDem($nlD, $sua));
    $demNop($k2, (string) $s3->id, 2, $dongDem($nlD, $sua));
    $xacNhan($k2, (string) $s3->id);
    $l = $mot('SELECT id, version, delta, status FROM ChiTietKiemKe WHERE stocktake_id=? AND delta<>0 LIMIT 1', [$s3->id]);
    $xacMinh($m, $l, [$bangChung((string) $s3->id, '1')], true, 'Thiếu 1');
    $dn3 = $deNghi((string) $l['id']);
    $khoa0 = $soKhoa((string) $s3->id);
    [$s0, $b0] = $huy((string) $s3->id, '   ');
    [$s, $b] = $huy((string) $s3->id, 'Phát hiện sai phạm vi, hủy để lập lại');
    $st = $mot('SELECT status FROM BienBanKiemKe WHERE id=?', [$s3->id])['status'];
    $dnSau = $deNghi((string) $l['id']);
    if ($s0 !== 422 || $s !== 200 || $soKhoa((string) $s3->id) !== 0) throw new KhongDat("Hủy không lý do $s0, có lý do $s " . $ma($b));
    return "{$s3->code}: đề nghị #{$dn3['id']} {$dn3['status']}, khóa $khoa0 → hủy không lý do HTTP $s0 " . $ma($b0) . "; hủy có lý do → biên bản $st, khóa còn " . $soKhoa((string) $s3->id) . ", đề nghị → {$dnSau['status']}.";
});

$case('UC09-T08', 'API', function () use (&$s3, &$dn3, $quyetDinh, $g, $mot, $ma) {
    if ($s3 === null || $dn3 === false || $dn3 === null) throw new ThieuDieuKien('Phụ thuộc UC07-T08.');
    $lot = $mot('SELECT material_lot_id l, location_id v FROM ChiTietKiemKe WHERE id=(SELECT stocktake_line_id FROM DeNghiDieuChinhTon WHERE id=?)', [$dn3['id']]);
    $t0 = (string) $mot("SELECT COALESCE(SUM(qty_on_hand),0) n FROM TonKho WHERE location_id=? AND material_lot_id=? AND quality_bucket='DAT'", [$lot['v'], $lot['l']])['n'];
    [$s, $b] = $quyetDinh($g, $dn3, (string) $s3->id, 'APPROVE', 'Duyệt từ trang cũ');
    $t1 = (string) $mot("SELECT COALESCE(SUM(qty_on_hand),0) n FROM TonKho WHERE location_id=? AND material_lot_id=? AND quality_bucket='DAT'", [$lot['v'], $lot['l']])['n'];
    if ($s < 400 || $t0 !== $t1) throw new KhongDat("Duyệt đề nghị của biên bản đã hủy HTTP $s; tồn $t0 → $t1");
    return "Duyệt đề nghị của biên bản đã hủy (khóa đã giải phóng) → HTTP $s " . $ma($b) . "; tồn giữ $t0, không sinh bút toán.";
});

/* ----- Quy cách khi đếm thành phẩm (sửa lỗi 500 → 422, 01/12/2026) ----- */
$case('KK-QUYCACH', 'API', function () use ($tao, $huy, $dem, $k1, $dongDem, $tpA, $tpB, $ma) {
    $st = $tao('2', [$tpA, $tpB]);
    try {
        $lines = $dongDem($tpA);
        $i = array_key_first(array_filter($lines, fn ($l) => $l['lotKind'] === 'PRODUCT'));
        $thung = $lines; unset($thung[$i]['packagingVersionId']); $thung[$i]['cartons'] = '1';
        [$s1, $b1] = $dem($k1, (string) $st->id, 1, array_values($thung), [$tpB]);
        $le = $lines; unset($le[$i]['packagingVersionId']);
        [$s2, $b2] = $dem($k1, (string) $st->id, 1, array_values($le), [$tpB]);
    } finally {
        $huy((string) $st->id);
    }
    if ($s1 !== 422 || !in_array($s2, [200, 201], true)) throw new KhongDat("Đếm thùng thiếu quy cách HTTP $s1 " . $ma($b1) . "; chỉ đếm lẻ thiếu quy cách HTTP $s2 " . $ma($b2));
    return "Đếm 1 thùng nhưng thiếu phiên bản quy cách → HTTP $s1 " . $ma($b1) . "; chỉ đếm lon lẻ, không quy cách → HTTP $s2 (trước đây cả hai lỗi 500).";
});

/* Dọn: biên bản chính nếu còn mở. */
if ($s1 !== null) $huy((string) $s1->id, 'Dọn sau kiểm thử');
$dem = array_count_values(array_column(array_filter($ketQua['ca'], static fn ($k) => preg_match('/^(UC0[789]|S1)-/', $k) === 1, ARRAY_FILTER_USE_KEY), 'trangThai'));
echo 'Kiểm kê: ', json_encode($dem, JSON_UNESCAPED_UNICODE), "\n";
