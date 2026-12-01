<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/shared/lot-expiry.js.
$defaultExpiry = function ($manufacturedOn = GiaTri::Thieu, $shelfLifeDays = GiaTri::Thieu) {
    if (TuongThich::dung((TuongThich::dung($_giaTri1 = (TuongThich::dung($_giaTri2 = !TuongThich::dung(TuongThich::goi(TuongThich::mau('^\\d{4}-\\d\\d-\\d\\d$', ''), 'test', [(TuongThich::dung($_giaTri3 = $manufacturedOn) ? $_giaTri3 : '')]))) ? $_giaTri2 : !TuongThich::dung(TuongThich::goi(TuongThich::toanCuc('Number'), 'isSafeInteger', [$shelfLifeDays])))) ? $_giaTri1 : TuongThich::toan('<', $shelfLifeDays, 1)))) {
        return GiaTri::Thieu;
    }
    $date = new NgayGio(TuongThich::toan('+', $manufacturedOn, 'T00:00:00.000Z'));
    if (TuongThich::dung((TuongThich::dung($_giaTri4 = !TuongThich::dung(TuongThich::goi(TuongThich::toanCuc('Number'), 'isFinite', [TuongThich::goi($date, 'getTime', [])]))) ? $_giaTri4 : (!TuongThich::bang(TuongThich::goi(TuongThich::goi($date, 'toISOString', []), 'slice', [0, 10]), $manufacturedOn))))) {
        return GiaTri::Thieu;
    }
    TuongThich::goi($date, 'setUTCDate', [TuongThich::toan('+', TuongThich::goi($date, 'getUTCDate', []), $shelfLifeDays)]);
    if (TuongThich::dung((TuongThich::dung($_giaTri5 = !TuongThich::dung(TuongThich::goi(TuongThich::toanCuc('Number'), 'isFinite', [TuongThich::goi($date, 'getTime', [])]))) ? $_giaTri5 : TuongThich::toan('>', TuongThich::goi($date, 'getUTCFullYear', []), 9999)))) {
        return GiaTri::Thieu;
    }
    return TuongThich::goi(TuongThich::goi($date, 'toISOString', []), 'slice', [0, 10]);
};
return (object) [
    'defaultExpiry' => $defaultExpiry,
];
