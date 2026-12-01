<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/purchasing/request-source.js.
$requestSource = function ($c = GiaTri::Thieu, $plan = GiaTri::Thieu, $principal = GiaTri::Thieu) use (&$repo, &$d) {
    $free = new BangGiaTri();
    $shortages = new BangGiaTri();
    $demands = TuongThich::mang([]);
    foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietKeHoachSanXuat', (object) [
        'plan_id' => TuongThich::lay($plan, 'id'),
    ]])) as $_giaTri1) {
        $line = $_giaTri1;
        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'NhuCauNguyenLieuKHSX', (object) [
            'plan_line_id' => TuongThich::lay($line, 'id'),
        ]])) as $_giaTri2) {
            $n = $_giaTri2;
            $usage = TuongThich::goi($repo, 'demandUsage', [$c, TuongThich::lay($n, 'id')]);
            $gross = TuongThich::toan('-', TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($n, 'qty_required')]), TuongThich::goi($d, 'parse', [TuongThich::lay($usage, 'issued')])), TuongThich::goi($d, 'parse', [TuongThich::lay($usage, 'held')]));
            $remaining = (TuongThich::dung(TuongThich::toan('>', $gross, SoNguyenLon::tao('0'))) ? $gross : SoNguyenLon::tao('0'));
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($free, 'has', [TuongThich::lay($n, 'material_id')])))) {
                TuongThich::goi($free, 'set', [TuongThich::lay($n, 'material_id'), TuongThich::goi($d, 'parse', [TuongThich::lay(TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'planningAvailability', [$c, TuongThich::lay($n, 'material_id'), $principal, TuongThich::lay($plan, 'id')]), 'availableBase')])]);
            }
            $available = TuongThich::goi($free, 'get', [TuongThich::lay($n, 'material_id')]);
            $assigned = (TuongThich::dung(TuongThich::toan('<', $remaining, $available)) ? $remaining : $available);
            $missing = TuongThich::toan('-', $remaining, $assigned);
            TuongThich::goi($free, 'set', [TuongThich::lay($n, 'material_id'), TuongThich::toan('-', $available, $assigned)]);
            $material = TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
                'id' => TuongThich::lay($n, 'material_id'),
            ]]);
            $unit = TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                'id' => TuongThich::lay($n, 'unit_id'),
            ]]);
            $open = TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::goi(CacMoDun::lay('modules/purchasing/repository'), 'openApproved', [$c, TuongThich::lay($n, 'id')])]), TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'pendingPurchase', [$c, TuongThich::lay($n, 'id')])]));
            $demand = (object) [
                'id' => TuongThich::chuyen('String', [TuongThich::lay($n, 'id')]),
                'materialId' => TuongThich::chuyen('String', [TuongThich::lay($n, 'material_id')]),
                'materialCode' => TuongThich::lay($material, 'code'),
                'materialName' => TuongThich::lay($material, 'name'),
                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($n, 'unit_id')]),
                'unitName' => TuongThich::lay($unit, 'name'),
                'shortageBase' => TuongThich::goi($d, 'format', [$missing]),
                'openPurchaseBase' => TuongThich::goi($d, 'format', [$open]),
                'purchaseRequiredBase' => TuongThich::goi($d, 'format', [(TuongThich::dung(TuongThich::toan('>', $missing, $open)) ? TuongThich::toan('-', $missing, $open) : SoNguyenLon::tao('0'))]),
            ];
            if (TuongThich::dung(TuongThich::toan('>', $missing, SoNguyenLon::tao('0')))) {
                TuongThich::goi($demands, 'push', [$demand]);
            }
            if (TuongThich::dung(TuongThich::toan('>', $missing, SoNguyenLon::tao('0')))) {
                $old = TuongThich::goi($shortages, 'get', [TuongThich::lay($demand, 'materialId')]);
                if (TuongThich::dung($old)) {
                    TuongThich::gan($old, 'shortageBase', TuongThich::goi($d, 'format', [TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::lay($old, 'shortageBase')]), $missing)]));
                } else {
                    TuongThich::goi($shortages, 'set', [TuongThich::lay($demand, 'materialId'), (object) [
                        'materialId' => TuongThich::lay($demand, 'materialId'),
                        'materialName' => TuongThich::lay($material, 'name'),
                        'unitId' => TuongThich::lay($demand, 'unitId'),
                        'unitName' => TuongThich::lay($unit, 'name'),
                        'shortageBase' => TuongThich::goi($d, 'format', [$missing]),
                    ]]);
                }
            }
        }
    }
    return (object) [
        'id' => TuongThich::chuyen('String', [TuongThich::lay($plan, 'id')]),
        'code' => TuongThich::lay($plan, 'code'),
        'requestType' => 'MATERIAL_SHORTAGE',
        'materialShortages' => TuongThich::mang([...TuongThich::phanTu(TuongThich::goi($shortages, 'values', []))]),
        'lines' => TuongThich::mang([(object) [
            'materialDemands' => $demands,
        ]]),
        'observedAt' => TuongThich::goi(new NgayGio(), 'toISOString', []),
    ];
};
$repo = CacMoDun::lay('modules/production/repository');
$d = CacMoDun::lay('shared/decimal');
return (object) [
    'requestSource' => $requestSource,
];
