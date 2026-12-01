<?php
declare(strict_types=1);

/*
 * Xuất báo cáo từ docs/test_cases_wms.md + docs/kiem_thu/ket_qua_lan_chay.json:
 * - docs/ket_qua_kiem_thu_wms_php.md
 * - docs/kiem_thu/du_lieu_bao_cao.json (đầu vào cho xuat_excel.py)
 * Không cần CSDL.
 */
$root = dirname(__DIR__, 2);
$md = (string) file_get_contents($root . '/docs/test_cases_wms.md');
$run = json_decode((string) @file_get_contents($root . '/docs/kiem_thu/ket_qua_lan_chay.json'), true) ?: ['ca' => []];
$old = json_decode((string) @file_get_contents($root . '/docs/kiem_thu/ket_qua_29_11.json'), true) ?: [];
$safety = json_decode((string) @file_get_contents($root . '/docs/kiem_thu/an_toan.json'), true) ?: [];
$nonDb = json_decode((string) @file_get_contents($root . '/docs/kiem_thu/kiem_thu_khong_csdl.json'), true) ?: [];
$bugs = json_decode((string) @file_get_contents(__DIR__ . '/loi_phat_hien.json'), true) ?: [];
$extra = array_column(json_decode((string) @file_get_contents(__DIR__ . '/ca_bo_sung.json'), true) ?: [], null, 'id');

$cases = [];
$uc = $ucTitle = $role = '';
foreach (explode("\n", $md) as $line) {
    if (preg_match('/^## (UC\d+) – (.+)$/u', $line, $m)) {
        [$uc, $ucTitle, $role] = [$m[1], trim($m[2]), ''];
        continue;
    }
    if ($uc !== '' && preg_match('/^\*\*Vai trò\*\* (.+)$/u', $line, $m)) {
        $role = trim($m[1]);
        continue;
    }
    if ($uc === '' || !preg_match('/^\| \*\*(UC\d+-T\d+)\*\* (.*)$/u', $line, $m)) {
        continue;
    }
    $cells = array_map(static fn ($c) => trim(str_replace('\\|', '|', $c)), preg_split('/(?<!\\\\)\|/', rtrim($m[2], " |")));
    [$name, $pre, $desc, $data, $expect] = array_pad($cells, 5, '');
    $added = str_contains($name, '(bổ sung)');
    $basis = '';
    if ($added && preg_match('/^(.*) Căn cứ: (.+)$/su', $expect, $b)) {
        [$expect, $basis] = [trim($b[1]), trim($b[2])];
    }
    $r = $run['ca'][$m[1]] ?? null;
    $cases[] = [
        'ma' => $m[1], 'uc' => $uc, 'ucTen' => $ucTitle, 'nguon' => $added ? 'Bổ sung' : 'Gốc', 'chucNang' => $name,
        'vaiTro' => $added ? ($extra[$m[1]]['vaiTro'] ?? $role) : $role, 'tienDieuKien' => $pre, 'moTa' => $desc, 'duLieu' => $data,
        'mongMuon' => $expect, 'canCu' => $basis,
        'trangThai' => $r['trangThai'] ?? 'NOT RUN', 'thucTe' => $r['thucTe'] ?? 'Chưa chạy trong lượt này.',
        'cach' => $r['cach'] ?? '', 'bangChung' => isset($r['thoiDiem']) ? 'docs/kiem_thu/ket_qua_lan_chay.json (' . $r['thoiDiem'] . ')'
            . (is_file($root . '/docs/kiem_thu/anh/' . $m[1] . '.png') ? '; docs/kiem_thu/anh/' . $m[1] . '.png' : '') : '',
        'ghiChu' => trim(($r['ghiChu'] ?? '') . (isset($r['lanTruoc']) ? ' Lần trước: ' . $r['lanTruoc']['trangThai'] . ' — ' . mb_substr($r['lanTruoc']['thucTe'], 0, 300) : '')),
        'cu' => $added ? null : ($old[$m[1]] ?? 'NOT RUN'),
    ];
}
$states = ['PASS', 'FAIL', 'BLOCKED', 'CẦN XÁC NHẬN', 'NOT RUN'];
$count = static function (array $rows) use ($states): array {
    $c = array_fill_keys($states, 0);
    foreach ($rows as $r) $c[$r['trangThai']]++;
    return $c;
};
$goc = array_filter($cases, static fn ($c) => $c['nguon'] === 'Gốc');
$bs = array_filter($cases, static fn ($c) => $c['nguon'] === 'Bổ sung');
$cGoc = $count($goc);
$cBs = $count($bs);
$date = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('d/m/Y');

$o = "# Kết quả kiểm thử WMS trên giao diện PHP\n\n";
$o .= "Ngày $date. Lượt chạy `" . ($run['lanChay'] ?? '?') . "`. Kịch bản trong [docs/test_cases_wms.md](test_cases_wms.md). "
    . "Dữ liệu máy đọc: [kiem_thu/ket_qua_lan_chay.json](kiem_thu/ket_qua_lan_chay.json); bảng Excel: [kiem_thu/ket_qua_test_case_wms.xlsx](kiem_thu/ket_qua_test_case_wms.xlsx). "
    . "Báo cáo lượt 29/11/2026 được lưu tại [kiem_thu/ket_qua_kiem_thu_wms_php_29_11.md](kiem_thu/ket_qua_kiem_thu_wms_php_29_11.md).\n\n";
$o .= sprintf("Ca gốc (%d): **%d PASS**, **%d FAIL**, **%d BLOCKED**, **%d CẦN XÁC NHẬN**, **%d NOT RUN**.  \n",
    count($goc), $cGoc['PASS'], $cGoc['FAIL'], $cGoc['BLOCKED'], $cGoc['CẦN XÁC NHẬN'], $cGoc['NOT RUN']);
$o .= sprintf("Ca bổ sung (%d): **%d PASS**, **%d FAIL**, **%d BLOCKED**, **%d CẦN XÁC NHẬN**, **%d NOT RUN**.\n\n",
    count($bs), $cBs['PASS'], $cBs['FAIL'], $cBs['BLOCKED'], $cBs['CẦN XÁC NHẬN'], $cBs['NOT RUN']);
$o .= "## Môi trường\n\n";
$o .= "- Site test: `php -S` loopback (PHP " . PHP_VERSION . " XAMPP) với router `public/router.php` và biến môi trường riêng của tiến trình nạp từ `.env.test` (`tests/e2e/chay_kiem_thu.ps1`). Không dùng Apache, không sửa `.env`/`httpd.conf`.\n";
$o .= "- Cơ sở dữ liệu: SQL Server instance HTTT01, database `quan_ly_kho_test`, login `warehouse_test_app`. Database `kho` không được kết nối hay ghi.\n";
$o .= "- Thao tác chính của các ca đi qua HTML Form (lấy `_csrf`, `_key` từ trang); API và SQL chỉ dùng để dựng dữ liệu và đối chiếu. Ca cần trình duyệt chạy bằng Microsoft Edge có sẵn qua `playwright-core` (`tests/e2e/trinh_duyet.cjs`), ảnh tại `docs/kiem_thu/anh/`.\n";
$o .= "- PHP CLI không bật extension `intl`; không sửa `php.ini` (ứng dụng có đường dự phòng khi thiếu `Normalizer`).\n\n";
$o .= "## Kiểm tra an toàn\n\n";
$o .= '- (a) Bộ chặn `KetNoi::kiemTraTest()`: **' . ($safety['a_boChanTest']['ketQua'] ?? 'chưa chạy') . '** — database `'
    . ($safety['a_boChanTest']['database'] ?? '?') . '`, login `' . ($safety['a_boChanTest']['login'] ?? '?') . "`, marker khớp `TEST_INSTANCE_ID`.\n";
$o .= '- (b) `SELECT TOP 1 1 FROM kho.dbo.TaiKhoan` bằng login test: **' . ($safety['b_docKho']['ketQua'] ?? 'chưa chạy') . '** ('
    . ($safety['b_docKho']['loi'] ?? '') . ").\n\n";
$o .= "## Kiểm thử không cần CSDL và tích hợp\n\n| Lệnh | Kết quả | Ghi chú |\n| --- | --- | --- |\n";
foreach ($nonDb as $t) $o .= "| `{$t['lenh']}` | {$t['ketQua']} | {$t['ghiChu']} |\n";
$o .= "\n## Dữ liệu thử đã tạo trong quan_ly_kho_test\n\n";
foreach ($run['duLieuThu'] ?? [] as $d) $o .= "- $d\n";
if (($run['duLieuThu'] ?? []) === []) $o .= "- Chưa có.\n";
$o .= "\n## Lỗi phát hiện\n\n";
foreach ($bugs as $bug) $o .= "- **{$bug['ma']}** ({$bug['ca']}, {$bug['mucDo']}): {$bug['moTa']}\n";
if ($bugs === []) $o .= "- Chưa có.\n";
$o .= "\n## Đối chiếu từng mã ca\n\n| Mã | Ca kiểm thử | Nguồn | Trạng thái | Kết quả thực tế / nguyên nhân |\n| --- | --- | --- | --- | --- |\n";
$cell = static fn (string $s): string => str_replace(["|", "\n"], ['\\|', ' '], $s);
foreach ($cases as $c) {
    $o .= "| {$c['ma']} | " . $cell(trim(str_replace('(bổ sung)', '', $c['chucNang']))) . " | {$c['nguon']} | {$c['trangThai']} | " . $cell($c['thucTe']) . " |\n";
}
file_put_contents($root . '/docs/ket_qua_kiem_thu_wms_php.md', $o);

$perUc = [];
foreach ($cases as $c) {
    $perUc[$c['uc']]['ten'] = $c['ucTen'];
    $perUc[$c['uc']][$c['nguon']][$c['trangThai']] = ($perUc[$c['uc']][$c['nguon']][$c['trangThai']] ?? 0) + 1;
}
file_put_contents($root . '/docs/kiem_thu/du_lieu_bao_cao.json', json_encode([
    'ngay' => $date, 'lanChay' => $run['lanChay'] ?? '', 'moiTruong' => $run['moiTruong'] ?? '', 'trangThai' => $states,
    'ca' => $cases, 'theoUc' => $perUc, 'tongGoc' => $cGoc, 'tongBoSung' => $cBs, 'cu' => array_count_values($old),
    'khongCsdl' => $nonDb, 'anToan' => $safety, 'duLieuThu' => $run['duLieuThu'] ?? [], 'loi' => $bugs,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
printf("Gốc %s | Bổ sung %s\n", json_encode($cGoc, JSON_UNESCAPED_UNICODE), json_encode($cBs, JSON_UNESCAPED_UNICODE));
