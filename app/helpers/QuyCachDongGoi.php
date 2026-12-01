<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/shared/product-packaging.js.
$validatePackaging = function ($product = GiaTri::Thieu, $unitCode = GiaTri::Thieu, $factor = GiaTri::Thieu, $cartonsPerPallet = GiaTri::Thieu, $cartonFactor = GiaTri::Thieu) use (&$baseCode, &$fail) {
    $base = ($baseCode)(TuongThich::lay($product, 'container_type'));
    $whole = TuongThich::toan('**', SoNguyenLon::tao('10'), SoNguyenLon::tao('9'));
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang([$base, 'PACK', 'CARTON', 'PALLET']), 'includes', [$unitCode])))) {
        ($fail)(422, 'PRODUCT_UNIT_INCOMPATIBLE', 'Đơn vị đóng gói không phù hợp với chai/lon của thành phẩm.');
    }
    if (TuongThich::dung((TuongThich::dung($_giaTri1 = (TuongThich::bang($unitCode, $base))) ? (!TuongThich::bang($factor, $whole)) : $_giaTri1))) {
        ($fail)(422, 'BASE_PACKAGING_INVALID', 'Một chai/lon phải bằng một đơn vị cơ sở.');
    }
    if (TuongThich::dung((TuongThich::bang($unitCode, 'PALLET')))) {
        if (TuongThich::dung((TuongThich::dung($_giaTri2 = (TuongThich::dung($_giaTri3 = (!TuongThich::bang($cartonsPerPallet, GiaTri::Thieu))) ? (!TuongThich::bang($cartonFactor, GiaTri::Thieu)) : $_giaTri3)) ? (!TuongThich::bang(TuongThich::toan('*', TuongThich::chuyen('BigInt', [$cartonsPerPallet]), $cartonFactor), $factor)) : $_giaTri2))) {
            ($fail)(422, 'PALLET_FACTOR_INVALID', 'Hệ số pallet không khớp số thùng và hệ số thùng đã cấu hình.');
        }
    } else {
        if (TuongThich::dung((!TuongThich::bang($cartonsPerPallet, GiaTri::Thieu)))) {
            ($fail)(422, 'PALLET_UNIT_REQUIRED', 'Số thùng/pallet chỉ được dùng cho đơn vị Pallet.');
        }
    }
};
$_giaTri4 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri4, 'fail');
$baseCode = function ($containerType = GiaTri::Thieu) {
    return (TuongThich::dung((TuongThich::bang($containerType, 'CAN'))) ? 'CAN' : 'BOTTLE');
};
return (object) [
    'baseCode' => $baseCode,
    'validatePackaging' => $validatePackaging,
];
