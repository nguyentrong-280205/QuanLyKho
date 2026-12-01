<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/material-status.js.
$materialStatus = function ($c = GiaTri::Thieu, $lines = GiaTri::Thieu, $principal = GiaTri::Thieu, $planId = GiaTri::Thieu) use (&$d, &$forecast, &$repo) {
    $planId = (($_giaTri1 = $planId) === GiaTri::Thieu ? '0' : $_giaTri1);
    $totals = new BangGiaTri();
    foreach (TuongThich::lap($lines) as $_giaTri2) {
        $line = $_giaTri2;
        if (TuongThich::dung(TuongThich::lay(TuongThich::lay($line, 'materialDemands'), 'length'))) {
            foreach (TuongThich::lap(TuongThich::lay($line, 'materialDemands')) as $_giaTri3) {
                $m = $_giaTri3;
                $previous = (TuongThich::dung($_giaTri4 = TuongThich::goi($totals, 'get', [TuongThich::lay($m, 'materialId')])) ? $_giaTri4 : (object) [
                    'materialId' => TuongThich::lay($m, 'materialId'),
                    'unitId' => TuongThich::lay($m, 'unitId'),
                    'required' => SoNguyenLon::tao('0'),
                ]);
                $rest = TuongThich::toan('-', TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($m, 'requiredBase')]), TuongThich::goi($d, 'parse', [TuongThich::lay($m, 'issuedBase')])), TuongThich::goi($d, 'parse', [TuongThich::lay($m, 'heldForDemandBase')]));
                TuongThich::gan($previous, 'required', TuongThich::toan('+', TuongThich::lay($previous, 'required'), (TuongThich::dung(TuongThich::toan('>', $rest, SoNguyenLon::tao('0'))) ? $rest : SoNguyenLon::tao('0'))));
                TuongThich::goi($totals, 'set', [TuongThich::lay($m, 'materialId'), $previous]);
            }
        } else {
            foreach (TuongThich::lap(TuongThich::lay($line, 'materials')) as $_giaTri5) {
                $m_2 = $_giaTri5;
                $previous_2 = (TuongThich::dung($_giaTri6 = TuongThich::goi($totals, 'get', [TuongThich::lay($m_2, 'materialId')])) ? $_giaTri6 : (object) [
                    'materialId' => TuongThich::lay($m_2, 'materialId'),
                    'unitId' => TuongThich::lay($m_2, 'unitId'),
                    'required' => SoNguyenLon::tao('0'),
                ]);
                TuongThich::gan($previous_2, 'required', TuongThich::toan('+', TuongThich::lay($previous_2, 'required'), TuongThich::goi($d, 'parse', [TuongThich::lay($m_2, 'quantityBase')])));
                TuongThich::goi($totals, 'set', [TuongThich::lay($m_2, 'materialId'), $previous_2]);
            }
        }
    }
    $shortages = TuongThich::mang([]);
    foreach (TuongThich::lap(TuongThich::goi($totals, 'values', [])) as $_giaTri7) {
        $m_3 = $_giaTri7;
        $available = TuongThich::goi($d, 'parse', [TuongThich::lay(TuongThich::goi($forecast, 'planningAvailability', [$c, TuongThich::lay($m_3, 'materialId'), $principal, $planId]), 'availableBase')]);
        $shortage = (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($m_3, 'required'), $available)) ? TuongThich::toan('-', TuongThich::lay($m_3, 'required'), $available) : SoNguyenLon::tao('0'));
        if (TuongThich::dung(TuongThich::toan('>', $shortage, SoNguyenLon::tao('0')))) {
            $item = TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
                'id' => TuongThich::lay($m_3, 'materialId'),
            ]]);
            $unit = TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                'id' => TuongThich::lay($m_3, 'unitId'),
            ]]);
            TuongThich::goi($shortages, 'push', [(object) [
                'materialId' => TuongThich::lay($m_3, 'materialId'),
                'materialName' => (TuongThich::dung($_giaTri8 = TuongThich::lay($item, 'name')) ? $_giaTri8 : TuongThich::lay($m_3, 'materialId')),
                'unitId' => TuongThich::lay($m_3, 'unitId'),
                'unitName' => (TuongThich::dung($_giaTri9 = TuongThich::lay($unit, 'name')) ? $_giaTri9 : TuongThich::lay($m_3, 'unitId')),
                'shortageBase' => TuongThich::goi($d, 'format', [$shortage]),
            ]]);
        }
    }
    return (object) [
        'materialStatus' => (TuongThich::dung(TuongThich::lay($shortages, 'length')) ? 'THIEU_NGUYEN_VAT_LIEU' : 'DU_NGUYEN_VAT_LIEU'),
        'materialShortages' => $shortages,
        'materialObservedAt' => TuongThich::goi(new NgayGio(), 'toISOString', []),
    ];
};
$repo = CacMoDun::lay('modules/production/repository');
$d = CacMoDun::lay('shared/decimal');
$forecast = CacMoDun::lay('modules/production/forecast-repository');
return (object) [
    'materialStatus' => $materialStatus,
];
