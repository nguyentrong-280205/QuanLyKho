<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/shared/dto.js.
$timestamp = function ($value = GiaTri::Thieu) {
    return (TuongThich::dung((TuongThich::dung($_giaTri1 = (TuongThich::bang(TuongThich::kieu($value), 'string'))) ? TuongThich::goi(TuongThich::mau('^\\d{4}-\\d\\d-\\d\\d \\d\\d:\\d\\d:\\d\\d', ''), 'test', [$value]) : $_giaTri1)) ? TuongThich::toan('+', TuongThich::goi($value, 'replace', [' ', 'T']), 'Z') : $value);
};
$rowDto = function ($row = GiaTri::Thieu) use (&$timestamp) {
    return TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [$row]), 'map', [function ($_giaTri2 = GiaTri::Thieu) use (&$timestamp) {
        $_giaTri3 = $_giaTri2;
        $key = TuongThich::lay($_giaTri3, 0);
        $value_2 = TuongThich::lay($_giaTri3, 1);
        return TuongThich::mang([TuongThich::goi($key, 'replace', [TuongThich::mau('_([a-z])', 'g'), function ($_ = GiaTri::Thieu, $letter = GiaTri::Thieu) {
            return TuongThich::goi($letter, 'toUpperCase', []);
        }]), (TuongThich::dung((TuongThich::bang($value_2, null))) ? null : (TuongThich::dung((TuongThich::dung($_giaTri4 = (TuongThich::bang($key, 'id'))) ? $_giaTri4 : TuongThich::goi($key, 'endsWith', ['_id']))) ? TuongThich::chuyen('String', [$value_2]) : (TuongThich::dung(TuongThich::goi($key, 'endsWith', ['_at'])) ? ($timestamp)($value_2) : $value_2)))]);
    }])]);
};
return (object) [
    'timestamp' => $timestamp,
    'rowDto' => $rowDto,
];
