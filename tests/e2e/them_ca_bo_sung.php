<?php
declare(strict_types=1);

/*
 * Chèn ca bổ sung (tests/e2e/ca_bo_sung.json) vào cuối bảng UC trong docs/test_cases_wms.md.
 * Không sửa dòng ca gốc. Chạy lại an toàn (bỏ qua mã đã có). Cập nhật câu tổng số ca và đoạn "Cách đọc".
 */
$root = dirname(__DIR__, 2);
$file = $root . '/docs/test_cases_wms.md';
$md = (string) file_get_contents($file);
$cases = json_decode((string) file_get_contents(__DIR__ . '/ca_bo_sung.json'), true, 32, JSON_THROW_ON_ERROR);
$cell = static fn (string $s): string => str_replace(['|', "\n"], ['\\|', ' '], $s);
$lines = explode("\n", $md);
foreach ($cases as $c) {
    if (str_contains($md, '**' . $c['id'] . '**')) {
        continue;
    }
    $last = null;
    $inUc = false;
    foreach ($lines as $i => $line) {
        if (str_starts_with($line, '## ')) {
            $inUc = str_starts_with($line, '## ' . $c['uc'] . ' ');
        }
        if ($inUc && str_starts_with($line, '| **' . $c['uc'] . '-T')) {
            $last = $i;
        }
    }
    if ($last === null) {
        fwrite(STDERR, "Không tìm thấy bảng của {$c['uc']}\n");
        exit(1);
    }
    $row = '| **' . $c['id'] . '** ' . $cell($c['chucNang']) . ' (bổ sung) | ' . $cell($c['tienDieuKien']) . ' | ' . $cell($c['moTa'])
        . ' | ' . $cell($c['duLieu']) . ' | ' . $cell($c['mongMuon']) . ' Căn cứ: ' . $cell($c['canCu']) . ' |';
    array_splice($lines, $last + 1, 0, [$row]);
}
$md = implode("\n", $lines);
$original = 232;
$extra = preg_match_all('/^\| \*\*UC\d+-T\d+\*\* .*\(bổ sung\) \|/m', $md);
$md = preg_replace('/^Bộ kiểm thử gồm .*$/m',
    'Bộ kiểm thử gồm **29 UC, 8 ca gốc mỗi UC (232 ca gốc) và ' . $extra . ' ca bổ sung, tổng cộng ' . ($original + $extra) . ' ca**. '
    . 'Các ca bao phủ luồng nghiệp vụ, dữ liệu sai, phân quyền, trạng thái, kiểm tra kho/vị trí, cập nhật đồng thời và hành vi giao diện. '
    . 'Ca bổ sung có ghi "(bổ sung)" sau tên chức năng và nêu căn cứ ở cuối cột kết quả mong muốn.', $md, 1);
$md = str_replace('Các ca có thao tác ghi dùng Docker `warehouse_test` sau khi kiểm tra',
    'Các ca có thao tác ghi dùng SQL Server `quan_ly_kho_test` sau khi kiểm tra', $md);
$pointer = 'Kết quả lượt chạy tự động trên giao diện PHP: [báo cáo theo mã ca](ket_qua_kiem_thu_wms_php.md), '
    . '[dữ liệu máy đọc](kiem_thu/ket_qua_lan_chay.json) và [bảng Excel](kiem_thu/ket_qua_test_case_wms.xlsx).';
if (!str_contains($md, $pointer)) {
    $md = preg_replace('/(Các ca có thao tác ghi dùng SQL Server `quan_ly_kho_test`[^\n]*\n)/', "$1- $pointer\n", $md, 1);
}
file_put_contents($file, $md);
echo "Đã có $extra ca bổ sung, tổng " . ($original + $extra) . " ca.\n";
