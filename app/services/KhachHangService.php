<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/customers/service.js.
$clean = function ($row = GiaTri::Thieu) use (&$clean) {
    return TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [$row]), 'map', [function ($_giaTri1 = GiaTri::Thieu) use (&$clean) {
        $_giaTri2 = $_giaTri1;
        $k = TuongThich::lay($_giaTri2, 0);
        $v = TuongThich::lay($_giaTri2, 1);
        return TuongThich::mang([TuongThich::goi($k, 'replace', [TuongThich::mau('_([a-z])', 'g'), function ($_ = GiaTri::Thieu, $x = GiaTri::Thieu) {
            return TuongThich::goi($x, 'toUpperCase', []);
        }]), (TuongThich::dung(TuongThich::goi(TuongThich::toanCuc('Array'), 'isArray', [$v])) ? TuongThich::goi($v, 'map', [$clean]) : (TuongThich::dung((TuongThich::dung($_giaTri3 = (TuongThich::bang($k, 'id'))) ? $_giaTri3 : TuongThich::goi($k, 'endsWith', ['_id']))) ? TuongThich::chuyen('String', [$v]) : $v))]);
    }])]);
};
$createLookupService = function ($context = GiaTri::Thieu) use (&$requireRow, &$base, &$fail, &$repo, &$clean) {
    return (object) [
        'lookup' => function ($kind = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$context, &$requireRow, &$base, &$fail, &$repo, &$clean) {
            return TuongThich::goi($context, 'read', [function ($c = GiaTri::Thieu) use (&$req, &$requireRow, &$base, &$fail, &$kind, &$repo, &$clean) {
                if (TuongThich::dung(TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'))) {
                    $customer = ($requireRow)(TuongThich::goi($base, 'one', [$c, 'KhachHang', (object) [
                        'id' => TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'),
                    ]]));
                    if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($customer, 'status'), 'ACTIVE')))) {
                        ($fail)(403, 'CUSTOMER_LOCKED', 'Khách hàng đã khóa.');
                    }
                }
                $rows = GiaTri::Thieu;
                if (TuongThich::dung((TuongThich::bang($kind, 'units')))) {
                    ($rows = TuongThich::goi($repo, 'units', [$c]));
                } else {
                    if (TuongThich::dung((TuongThich::bang($kind, 'workshops')))) {
                        ($rows = TuongThich::goi($repo, 'workshops', [$c, TuongThich::lay(TuongThich::lay($req, 'principal'), 'accountId')]));
                    } else {
                        if (TuongThich::dung((TuongThich::bang($kind, 'orders')))) {
                            ($rows = TuongThich::goi($repo, 'orders', [$c]));
                        } else {
                            if (TuongThich::dung((TuongThich::dung($_giaTri4 = (TuongThich::bang($kind, 'planLines'))) ? (!TuongThich::bang(TuongThich::lay(TuongThich::lay($req, 'query'), 'purpose'), 'PRODUCT')) : $_giaTri4))) {
                                ($rows = TuongThich::mang([]));
                                $eligible = new BangGiaTri();
                                foreach (TuongThich::lap(TuongThich::goi($repo, 'planLines', [$c, TuongThich::lay(TuongThich::lay($req, 'principal'), 'accountId')])) as $_giaTri5) {
                                    $line = $_giaTri5;
                                    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($eligible, 'has', [TuongThich::chuyen('String', [TuongThich::lay($line, 'plan_id')])])))) {
                                        $plan = ($requireRow)(TuongThich::goi($base, 'one', [$c, 'KeHoachSanXuat', (object) [
                                            'id' => TuongThich::lay($line, 'plan_id'),
                                        ]]));
                                        TuongThich::goi($eligible, 'set', [TuongThich::chuyen('String', [TuongThich::lay($line, 'plan_id')]), TuongThich::goi(CacMoDun::lay('modules/production/material-release-gate'), 'canRequestMaterials', [$c, $plan, TuongThich::lay($req, 'principal')])]);
                                    }
                                    if (TuongThich::dung(TuongThich::goi($eligible, 'get', [TuongThich::chuyen('String', [TuongThich::lay($line, 'plan_id')])]))) {
                                        TuongThich::goi($rows, 'push', [$line]);
                                    }
                                }
                            } else {
                                if (TuongThich::dung((TuongThich::bang($kind, 'planLines')))) {
                                    ($rows = TuongThich::goi($repo, 'planLines', [$c, TuongThich::lay(TuongThich::lay($req, 'principal'), 'accountId')]));
                                    // Yêu cầu nhập thành phẩm: đánh dấu phân công mà xưởng đã xác nhận nhận nguyên liệu (03/12/2026).
                                    // Không lọc bỏ ở đây vì danh sách còn dùng để hiện tên phân công của phiếu cũ; form chỉ cho chọn dòng đã nhận.
                                    foreach (TuongThich::lap($rows) as $dongKh) {
                                        TuongThich::gan($dongKh, 'materials_received', NhanNguyenLieuXuong::daNhan($c, (string) TuongThich::lay($dongKh, 'id')));
                                        // Sản lượng còn lại chưa báo hoàn thành = sản lượng phân công − tổng đã lập yêu cầu nhập TP (form tự điền, sửa được).
                                        $daBao = TuongThich::goi(CacMoDun::lay('modules/production/request-repository'), 'requested', [$c, 'productRequests', TuongThich::lay($dongKh, 'id')]);
                                        $daBao = is_scalar($daBao) ? (string) $daBao : '0';
                                        $conLai = bcsub((string) TuongThich::lay($dongKh, 'qty_base'), is_numeric($daBao) ? $daBao : '0', 6);
                                        TuongThich::gan($dongKh, 'remaining_completed_base', bccomp($conLai, '0', 6) > 0 ? $conLai : '0');
                                    }
                                } else {
                                    ($rows = TuongThich::goi($repo, 'catalog', [$c, $kind]));
                                }
                            }
                        }
                    }
                }
                if (TuongThich::dung((TuongThich::bang($kind, 'planLines')))) {
                    foreach (TuongThich::lap($rows) as $_giaTri6) {
                        $row_2 = $_giaTri6;
                        TuongThich::gan($row_2, 'name', TuongThich::goi(TuongThich::mang([TuongThich::lay($row_2, 'plan_code'), TuongThich::lay($row_2, 'product_code'), TuongThich::lay($row_2, 'product_name'), TuongThich::lay($row_2, 'workshop_name')]), 'join', [' — ']));
                        TuongThich::gan($row_2, 'demands', TuongThich::goi($base, 'find', [$c, 'NhuCauNguyenLieuKHSX', (object) [
                            'plan_line_id' => TuongThich::lay($row_2, 'id'),
                        ]]));
                        $decimal = CacMoDun::lay('shared/decimal');
                        $requests = CacMoDun::lay('modules/production/request-repository');
                        foreach (TuongThich::lap(TuongThich::lay($row_2, 'demands')) as $_giaTri7) {
                            $demand = $_giaTri7;
                            $material = ($requireRow)(TuongThich::goi($base, 'one', [$c, 'NguyenLieu', (object) [
                                'id' => TuongThich::lay($demand, 'material_id'),
                            ]]));
                            $unit = ($requireRow)(TuongThich::goi($base, 'one', [$c, 'DonViTinh', (object) [
                                'id' => TuongThich::lay($demand, 'unit_id'),
                            ]]));
                            $requested = TuongThich::goi($requests, 'requested', [$c, 'materialRequests', TuongThich::lay($demand, 'id')]);
                            TuongThich::gan($demand, 'material_code', TuongThich::lay($material, 'code'));
                            TuongThich::gan($demand, 'material_name', TuongThich::lay($material, 'name'));
                            TuongThich::gan($demand, 'unit_name', TuongThich::lay($unit, 'name'));
                            TuongThich::gan($demand, 'requested_base', $requested);
                            $remaining = TuongThich::toan('-', TuongThich::goi($decimal, 'parse', [TuongThich::lay($demand, 'qty_required')]), TuongThich::goi($decimal, 'parse', [$requested]));
                            TuongThich::gan($demand, 'remaining_base', TuongThich::goi($decimal, 'format', [(TuongThich::dung(TuongThich::toan('>', $remaining, SoNguyenLon::tao('0'))) ? $remaining : SoNguyenLon::tao('0'))]));
                        }
                    }
                }
                if (TuongThich::dung((TuongThich::bang($kind, 'suppliers')))) {
                    foreach (TuongThich::lap($rows) as $_giaTri8) {
                        $r = $_giaTri8;
                        TuongThich::gan($r, 'quotes', TuongThich::goi(CacMoDun::lay('modules/purchasing/supplier-repository'), 'currentQuotes', [$c, TuongThich::lay($r, 'id')]));
                    }
                }
                if (TuongThich::dung((TuongThich::bang($kind, 'products')))) {
                    foreach (TuongThich::lap($rows) as $_giaTri9) {
                        $r_2 = $_giaTri9;
                        TuongThich::gan($r_2, 'packaging', TuongThich::goi(CacMoDun::lay('modules/warehouse/repository'), 'packaging', [$c, TuongThich::lay($r_2, 'id')]));
                    }
                }
                return (object) [
                    'data' => TuongThich::goi($rows, 'map', [$clean]),
                ];
            }]);
        },
    ];
};
$repo = CacMoDun::lay('modules/customers/repository');
$base = CacMoDun::lay('shared/business-repository');
$_giaTri10 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri10, 'fail');
$requireRow = TuongThich::lay($_giaTri10, 'requireRow');
return (object) [
    'createLookupService' => $createLookupService,
];
