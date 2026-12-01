<?php
declare(strict_types=1);

/*
 * Runner kiểm thử WMS qua giao diện PHP trên quan_ly_kho_test.
 * Dùng qua tests/e2e/chay_kiem_thu.ps1 (nạp .env.test, mở php -S):
 *   php tests/kiem_thu_wms.php --nhom=1 [--lan-moi] [--chay-lai-fail]
 * Kết quả: docs/kiem_thu/ket_qua_lan_chay.json (ghi ngay sau mỗi ca, chạy tiếp được khi bị ngắt).
 * Kịch bản cũ tests/kich_ban_wms_danh_muc.php đã được thay bằng tests/kich_ban_wms_nhom*.php (thao tác chính qua HTML Form).
 */
require __DIR__ . '/e2e/khung.php';

/** Chạy một ca trình duyệt bằng Playwright + Microsoft Edge (tests/e2e/trinh_duyet.cjs). */
$trinhDuyet = static function (string $id, array $thamSo = []): string {
    $script = __DIR__ . '/e2e/trinh_duyet.cjs';
    if (!is_dir(__DIR__ . '/e2e/node_modules/playwright-core')) {
        throw new ThieuDieuKien('Cần trình duyệt: chưa cài playwright-core trong tests/e2e.');
    }
    // Tham số (có thể chứa phiên test) truyền qua biến môi trường, không qua dòng lệnh; không chép output thô vào kết quả.
    putenv('WMS_TRINH_DUYET_THAM_SO=' . json_encode($thamSo, JSON_UNESCAPED_UNICODE));
    $out = shell_exec('node ' . escapeshellarg($script) . ' ' . escapeshellarg($id) . ' 2>&1');
    putenv('WMS_TRINH_DUYET_THAM_SO');
    $line = '';
    foreach (array_reverse(explode("\n", trim((string) $out))) as $l) {
        if (str_starts_with(trim($l), '{"status"')) { $line = trim($l); break; }
    }
    $r = json_decode($line, true);
    if (!is_array($r)) {
        throw new ThieuDieuKien('Cần trình duyệt: không chạy được Edge qua Playwright (tiến trình node không trả kết quả hợp lệ).');
    }
    return match ($r['status'] ?? '') {
        'PASS' => (string) $r['actual'],
        'BLOCKED' => throw new ThieuDieuKien((string) $r['actual']),
        default => throw new KhongDat((string) ($r['actual'] ?? 'Lỗi trình duyệt')),
    };
};

$nhomFiles = [1 => 'nhom1', 2 => 'nhom2', 3 => 'nhom3', 4 => 'nhom4', 5 => 'nhom5'];
$chay = $nhom === 0 ? array_keys($nhomFiles) : [$nhom];
foreach ($chay as $n) {
    $file = __DIR__ . '/kich_ban_wms_' . $nhomFiles[$n] . '.php';
    if (!is_file($file)) {
        echo "Nhóm $n chưa có kịch bản.\n";
        continue;
    }
    echo "== Nhóm $n ==\n";
    require $file;
}
$dem = array_count_values(array_column($ketQua['ca'], 'trangThai'));
ksort($dem);
echo 'Tổng đã có kết quả: ', count($ketQua['ca']), ' — ', json_encode($dem, JSON_UNESCAPED_UNICODE), "\n";
