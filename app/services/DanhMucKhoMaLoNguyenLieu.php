<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/warehouse/material-lot-codes.js.
$prefix = function ($material = GiaTri::Thieu) use (&$prefixes) {
    $known = TuongThich::lay($prefixes, TuongThich::lay($material, 'code'));
    if (TuongThich::dung($known)) {
        return TuongThich::toan('+', TuongThich::toan('+', 'LO-', $known), '-');
    }
    $slug = TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::goi((TuongThich::dung($_giaTri1 = TuongThich::lay($material, 'name')) ? $_giaTri1 : ''), 'normalize', ['NFD']), 'replace', [TuongThich::mau('[\\u0300-\\u036f]', 'g'), '']), 'replace', [TuongThich::mau('[đĐ]', 'g'), 'D']), 'toUpperCase', []), 'replace', [TuongThich::mau('[^A-Z0-9]+', 'g'), '-']), 'replace', [TuongThich::mau('^-+|-+$', 'g'), '']), 'slice', [0, 22]), 'replace', [TuongThich::mau('-+$', ''), '']);
    return TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'LO-', (TuongThich::dung($_giaTri2 = $slug) ? $_giaTri2 : 'NGUYEN-LIEU')), '-'), TuongThich::chuyen('String', [TuongThich::lay($material, 'id')])), '-');
};
$next = function ($c = GiaTri::Thieu, $material_2 = GiaTri::Thieu) use (&$prefix) {
    $c->execute('SELECT id FROM NguyenLieu WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE id=?', [$material_2->id]);
    $_giaTri3 = TuongThich::goi($c, 'execute', ['SELECT code FROM LoNguyenLieu WITH(UPDLOCK,HOLDLOCK) WHERE material_id=?', TuongThich::mang([TuongThich::lay($material_2, 'id')])]);
    $rows = TuongThich::lay($_giaTri3, 0);
    $start = ($prefix)($material_2);
    $largest = SoNguyenLon::tao('0');
    foreach (TuongThich::lap($rows) as $_giaTri4) {
        $row = $_giaTri4;
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay($row, 'code'), 'startsWith', [$start])))) {
            continue;
        }
        $suffix = TuongThich::goi(TuongThich::lay($row, 'code'), 'slice', [TuongThich::lay($start, 'length')]);
        if (TuongThich::dung(TuongThich::goi(TuongThich::mau('^\\d+$', ''), 'test', [$suffix]))) {
            $n = TuongThich::chuyen('BigInt', [$suffix]);
            if (TuongThich::dung(TuongThich::toan('>', $n, $largest))) {
                ($largest = $n);
            }
        }
    }
    $code = TuongThich::toan('+', $start, TuongThich::goi(TuongThich::chuyen('String', [TuongThich::toan('+', $largest, SoNguyenLon::tao('1'))]), 'padStart', [2, '0']));
    if (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($code, 'length'), 50))) {
        throw TuongThich::chuyen('Error', ['MATERIAL_LOT_CODE_EXHAUSTED']);
    }
    return $code;
};
$prefixes = TuongThich::goi(TuongThich::toanCuc('Object'), 'freeze', [(object) [
    'NVL001' => 'VO-LON-250ML',
    'NVL002' => 'VO-LON-330ML',
    'NVL003' => 'NAP-LON',
    'NVL004' => 'VO-CHAI-PET-350ML',
    'NVL005' => 'VO-CHAI-PET-450ML',
    'NVL006' => 'VO-CHAI-PET-500ML',
    'NVL007' => 'VO-CHAI-PET-15L',
    'NVL008' => 'NAP-CHAI',
    'NVL009' => 'NHAN-CHAI',
    'NVL010' => 'THUNG-CARTON',
    'NVL011' => 'DUONG',
    'NVL012' => 'NUOC-XU-LY',
    'NVL013' => 'HUONG-COLA',
    'NVL014' => 'HUONG-CAM',
    'NVL015' => 'HUONG-CHANH',
    'NVL016' => 'HUONG-DAU',
    'NVL017' => 'TANG-LUC',
    'NVL018' => 'TRA-CHIET-XUAT',
    'NVL019' => 'HUONG-DAO',
    'NVL020' => 'CO2-THUC-PHAM',
]]);
return (object) [
    'prefix' => $prefix,
    'prefixes' => $prefixes,
    'next' => $next,
];
