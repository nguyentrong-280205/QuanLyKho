<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/reports/service.js.
$createReportService = function ($context = GiaTri::Thieu) use (&$fail, &$repo, &$camel, &$rowKey, &$d, &$businessDate, &$dateDays, &$scope, &$requireRow, &$ruleKey) {
    $dates = function ($req = GiaTri::Thieu) use (&$fail) {
        if (TuongThich::dung((TuongThich::dung($_giaTri1 = (TuongThich::dung($_giaTri2 = TuongThich::lay(TuongThich::lay($req, 'query'), 'from')) ? TuongThich::lay(TuongThich::lay($req, 'query'), 'to') : $_giaTri2)) ? TuongThich::toan('>', TuongThich::lay(TuongThich::lay($req, 'query'), 'from'), TuongThich::lay(TuongThich::lay($req, 'query'), 'to')) : $_giaTri1))) {
            ($fail)(422, 'DATE_RANGE_INVALID', 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
        }
    };
    $page = function ($rows = GiaTri::Thieu, $req_2 = GiaTri::Thieu, $c = GiaTri::Thieu, $describeOptions = GiaTri::Thieu) {
        $page_2 = (TuongThich::dung($_giaTri3 = TuongThich::lay(TuongThich::lay($req_2, 'query'), 'page')) ? $_giaTri3 : 1);
        $pageSize = (TuongThich::dung($_giaTri4 = TuongThich::lay(TuongThich::lay($req_2, 'query'), 'pageSize')) ? $_giaTri4 : 20);
        return (object) [
            'data' => TuongThich::goi(CacMoDun::lay('shared/reference-names'), 'describeRows', [$c, TuongThich::goi($rows, 'slice', [TuongThich::toan('*', TuongThich::toan('-', $page_2, 1), $pageSize), TuongThich::toan('*', $page_2, $pageSize)]), $describeOptions]),
            'meta' => (object) [
                'page' => $page_2,
                'pageSize' => $pageSize,
                'total' => TuongThich::lay($rows, 'length'),
            ],
        ];
    };
    $ledger = function ($req_3 = GiaTri::Thieu) use (&$dates, &$context, &$repo, &$camel) {
        ($dates)($req_3);
        return TuongThich::goi($context, 'read', [function ($c_2 = GiaTri::Thieu) use (&$req_3, &$repo, &$camel) {
            $page_3 = (TuongThich::dung($_giaTri5 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'page')) ? $_giaTri5 : 1);
            $pageSize_2 = (TuongThich::dung($_giaTri6 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'pageSize')) ? $_giaTri6 : 20);
            $_giaTri7 = TuongThich::goi($repo, 'ledger', [$c_2, TuongThich::lay($req_3, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_3, 'query')),
                'page' => $page_3,
                'pageSize' => $pageSize_2,
            ]]);
            $rows_2 = TuongThich::lay($_giaTri7, 'rows');
            $total = TuongThich::lay($_giaTri7, 'total');
            return (object) [
                'data' => TuongThich::goi(CacMoDun::lay('shared/reference-names'), 'describeRows', [$c_2, TuongThich::goi($rows_2, 'map', [$camel])]),
                'meta' => (object) [
                    'page' => $page_3,
                    'pageSize' => $pageSize_2,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $inventory = function ($req_4 = GiaTri::Thieu) use (&$dates, &$fail, &$context, &$page, &$repo, &$camel, &$rowKey, &$d, &$businessDate) {
        ($dates)($req_4);
        if (TuongThich::dung((!TuongThich::bang(!TuongThich::dung(!TuongThich::dung(TuongThich::lay(TuongThich::lay($req_4, 'query'), 'from'))), !TuongThich::dung(!TuongThich::dung(TuongThich::lay(TuongThich::lay($req_4, 'query'), 'to'))))))) {
            ($fail)(422, 'REPORT_PERIOD_REQUIRED', 'Báo cáo tồn theo kỳ cần đủ ngày bắt đầu và kết thúc.');
        }
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$req_4, &$page, &$repo, &$camel, &$rowKey, &$d, &$businessDate) {
            if (TuongThich::dung(TuongThich::lay(TuongThich::lay($req_4, 'query'), 'from'))) {
                return ($page)(TuongThich::goi(TuongThich::goi($repo, 'inventoryPeriod', [$c_3, TuongThich::lay($req_4, 'principal'), TuongThich::lay($req_4, 'query')]), 'map', [function ($r_3 = GiaTri::Thieu) use (&$camel, &$req_4) {
                    return (object) [
                        ...TuongThich::thuocTinh(($camel)($r_3)),
                        'itemKind' => (TuongThich::dung((TuongThich::bang(TuongThich::lay($r_3, 'lot_kind'), 'M'))) ? 'MATERIAL' : 'PRODUCT'),
                        'from' => TuongThich::lay(TuongThich::lay($req_4, 'query'), 'from'),
                        'to' => TuongThich::lay(TuongThich::lay($req_4, 'query'), 'to'),
                    ];
                }]), $req_4, $c_3);
            }
            $rows_3 = TuongThich::goi($repo, 'balances', [$c_3, TuongThich::lay($req_4, 'principal'), TuongThich::lay(TuongThich::lay($req_4, 'query'), 'warehouseId')]);
            $groups = new BangGiaTri();
            foreach (TuongThich::lap($rows_3) as $_giaTri8) {
                $r_4 = $_giaTri8;
                if (TuongThich::dung((TuongThich::dung($_giaTri9 = (TuongThich::dung($_giaTri10 = (TuongThich::dung($_giaTri11 = TuongThich::lay(TuongThich::lay($req_4, 'query'), 'itemId')) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($r_4, 'item_id')]), TuongThich::lay(TuongThich::lay($req_4, 'query'), 'itemId'))) : $_giaTri11)) ? $_giaTri10 : (TuongThich::dung($_giaTri12 = TuongThich::lay(TuongThich::lay($req_4, 'query'), 'lotId')) ? (!TuongThich::bang(TuongThich::chuyen('String', [(TuongThich::dung($_giaTri13 = TuongThich::lay($r_4, 'material_lot_id')) ? $_giaTri13 : TuongThich::lay($r_4, 'product_lot_id'))]), TuongThich::lay(TuongThich::lay($req_4, 'query'), 'lotId'))) : $_giaTri12))) ? $_giaTri9 : (TuongThich::dung($_giaTri14 = TuongThich::lay(TuongThich::lay($req_4, 'query'), 'status')) ? (!TuongThich::bang(TuongThich::lay($r_4, 'quality_bucket'), TuongThich::lay(TuongThich::lay($req_4, 'query'), 'status'))) : $_giaTri14)))) {
                    continue;
                }
                $k = TuongThich::toan('+', TuongThich::toan('+', ($rowKey)($r_4), ':'), TuongThich::lay($r_4, 'quality_bucket'));
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($groups, 'has', [$k])))) {
                    TuongThich::goi($groups, 'set', [$k, (object) [
                        'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($r_4, 'warehouse_id')]),
                        'itemKind' => (TuongThich::dung(TuongThich::lay($r_4, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT'),
                        'itemId' => TuongThich::chuyen('String', [TuongThich::lay($r_4, 'item_id')]),
                        'unitId' => TuongThich::chuyen('String', [TuongThich::lay($r_4, 'unit_id')]),
                        'qualityBucket' => TuongThich::lay($r_4, 'quality_bucket'),
                        'onHand' => SoNguyenLon::tao('0'),
                        'reserved' => SoNguyenLon::tao('0'),
                        'available' => SoNguyenLon::tao('0'),
                    ]]);
                }
                $g = TuongThich::goi($groups, 'get', [$k]);
                $qty = TuongThich::goi($d, 'parse', [TuongThich::lay($r_4, 'qty_on_hand')]);
                $reserved = TuongThich::goi($d, 'parse', [TuongThich::lay($r_4, 'active_reserved')]);
                TuongThich::gan($g, 'onHand', TuongThich::toan('+', TuongThich::lay($g, 'onHand'), $qty));
                TuongThich::gan($g, 'reserved', TuongThich::toan('+', TuongThich::lay($g, 'reserved'), $reserved));
                if (TuongThich::dung((TuongThich::dung($_giaTri15 = (TuongThich::dung($_giaTri16 = TuongThich::lay($r_4, 'eligible')) ? (TuongThich::bang(TuongThich::lay($r_4, 'quality_bucket'), 'DAT')) : $_giaTri16)) ? (TuongThich::dung($_giaTri17 = !TuongThich::dung(TuongThich::lay($r_4, 'expires_on'))) ? $_giaTri17 : TuongThich::toan('>=', TuongThich::lay($r_4, 'expires_on'), ($businessDate)())) : $_giaTri15))) {
                    TuongThich::gan($g, 'available', TuongThich::toan('+', TuongThich::lay($g, 'available'), TuongThich::toan('-', $qty, $reserved)));
                }
            }
            return ($page)(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::goi($groups, 'values', []))]), 'map', [function ($g_2 = GiaTri::Thieu) use (&$d) {
                return (object) [
                    ...TuongThich::thuocTinh($g_2),
                    'onHand' => TuongThich::goi($d, 'format', [TuongThich::lay($g_2, 'onHand')]),
                    'reserved' => TuongThich::goi($d, 'format', [TuongThich::lay($g_2, 'reserved')]),
                    'available' => TuongThich::goi($d, 'format', [TuongThich::lay($g_2, 'available')]),
                ];
            }]), $req_4, $c_3);
        }]);
    };
    $expiry = function ($req_5 = GiaTri::Thieu) use (&$dates, &$context, &$page, &$repo, &$camel, &$dateDays, &$businessDate) {
        ($dates)($req_5);
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$page, &$repo, &$req_5, &$camel, &$dateDays, &$businessDate) {
            return ($page)(TuongThich::goi(TuongThich::goi(TuongThich::goi($repo, 'balances', [$c_4, TuongThich::lay($req_5, 'principal'), TuongThich::lay(TuongThich::lay($req_5, 'query'), 'warehouseId')]), 'filter', [function ($r_5 = GiaTri::Thieu) use (&$req_5) {
                return (TuongThich::dung($_giaTri18 = (TuongThich::dung($_giaTri19 = (TuongThich::dung($_giaTri20 = TuongThich::lay($r_5, 'expires_on')) ? (TuongThich::dung($_giaTri21 = !TuongThich::dung(TuongThich::lay(TuongThich::lay($req_5, 'query'), 'from'))) ? $_giaTri21 : TuongThich::toan('>=', TuongThich::lay($r_5, 'expires_on'), TuongThich::lay(TuongThich::lay($req_5, 'query'), 'from'))) : $_giaTri20)) ? (TuongThich::dung($_giaTri22 = !TuongThich::dung(TuongThich::lay(TuongThich::lay($req_5, 'query'), 'to'))) ? $_giaTri22 : TuongThich::toan('<=', TuongThich::lay($r_5, 'expires_on'), TuongThich::lay(TuongThich::lay($req_5, 'query'), 'to'))) : $_giaTri19)) ? (TuongThich::dung($_giaTri23 = !TuongThich::dung(TuongThich::lay(TuongThich::lay($req_5, 'query'), 'itemId'))) ? $_giaTri23 : (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($r_5, 'item_id')]), TuongThich::lay(TuongThich::lay($req_5, 'query'), 'itemId')))) : $_giaTri18);
            }]), 'map', [function ($r_6 = GiaTri::Thieu) use (&$camel, &$dateDays, &$businessDate) {
                return (object) [
                    ...TuongThich::thuocTinh(($camel)($r_6)),
                    'daysRemaining' => ($dateDays)(TuongThich::lay($r_6, 'expires_on'), ($businessDate)()),
                    'expired' => TuongThich::toan('<', TuongThich::lay($r_6, 'expires_on'), ($businessDate)()),
                ];
            }]), $req_5, $c_4);
        }]);
    };
    $alertRules = function ($req_6 = GiaTri::Thieu) use (&$context, &$repo, &$camel) {
        return TuongThich::goi($context, 'read', [function ($c_5 = GiaTri::Thieu) use (&$repo, &$req_6, &$camel) {
            return (object) [
                'data' => TuongThich::goi(TuongThich::goi($repo, 'rules', [$c_5, TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'), TuongThich::lay(TuongThich::lay($req_6, 'query'), 'warehouseId')]), 'map', [$camel]),
            ];
        }]);
    };
    $configureAlert = function ($req_7 = GiaTri::Thieu) use (&$context, &$scope, &$requireRow, &$repo, &$fail, &$d, &$camel) {
        return TuongThich::goi($context, 'write', [$req_7, 'reports.configureAlert', function ($c_6 = GiaTri::Thieu) use (&$req_7, &$scope, &$requireRow, &$repo, &$fail, &$d, &$camel) {
            $b_2 = TuongThich::lay($req_7, 'body');
            ($scope)(TuongThich::lay($req_7, 'principal'), TuongThich::lay($b_2, 'warehouseId'));
            ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'Kho', (object) [
                'id' => TuongThich::lay($b_2, 'warehouseId'),
            ], (object) [
                'lock' => true,
            ]]));
            $material = (TuongThich::bang(TuongThich::lay($b_2, 'itemKind'), 'MATERIAL'));
            ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, (TuongThich::dung($material) ? 'NguyenLieu' : 'ThanhPham'), (object) [
                'id' => TuongThich::lay($b_2, 'itemId'),
            ]]));
            $criteria = (object) [
                'warehouse_id' => TuongThich::lay($b_2, 'warehouseId'),
                'material_id' => (TuongThich::dung($material) ? TuongThich::lay($b_2, 'itemId') : null),
                'product_id' => (TuongThich::dung($material) ? null : TuongThich::lay($b_2, 'itemId')),
            ];
            $prior = TuongThich::goi(TuongThich::goi($repo, 'find', [$c_6, 'CauHinhNghiepVu', $criteria, (object) [
                'lock' => true,
                'order' => 'revision',
            ]]), 'at', [TuongThich::am(1)]);
            $version = (TuongThich::dung($_giaTri24 = TuongThich::lay($prior, 'revision')) ? $_giaTri24 : 0);
            if (TuongThich::dung((!TuongThich::bang($version, TuongThich::lay($b_2, 'expectedVersion'))))) {
                ($fail)(409, 'STALE_CONFIGURATION', 'Cấu hình đã thay đổi.');
            }
            TuongThich::goi($d, 'parse', [TuongThich::lay($b_2, 'lowStockBase')]);
            $id = TuongThich::goi($repo, 'insert', [$c_6, 'CauHinhNghiepVu', (object) [
                ...TuongThich::thuocTinh($criteria),
                'revision' => TuongThich::toan('+', $version, 1),
                'low_stock_base' => TuongThich::lay($b_2, 'lowStockBase'),
                'near_expiry_days' => TuongThich::lay($b_2, 'nearExpiryDays'),
                'slow_moving_days' => TuongThich::lay($b_2, 'slowMovingDays'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_7, 'principal'), 'accountId'),
            ]]);
            $after = TuongThich::goi($repo, 'one', [$c_6, 'CauHinhNghiepVu', (object) [
                'id' => $id,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_7, 'principal'), 'reports.configureAlert', 'CauHinhNghiepVu', $id, $prior, $after, TuongThich::lay($req_7, 'correlationId')]);
            return ($camel)($after);
        }, 201]);
    };
    $alerts = function ($req_8 = GiaTri::Thieu) use (&$context, &$repo, &$businessDate, &$ruleKey, &$rowKey, &$d, &$dateDays, &$page) {
        return TuongThich::goi($context, 'read', [function ($c_7 = GiaTri::Thieu) use (&$repo, &$req_8, &$businessDate, &$ruleKey, &$rowKey, &$d, &$dateDays, &$page) {
            $rules = TuongThich::goi($repo, 'rules', [$c_7, TuongThich::lay(TuongThich::lay($req_8, 'principal'), 'accountId'), TuongThich::lay(TuongThich::lay($req_8, 'query'), 'warehouseId')]);
            $balances = TuongThich::goi($repo, 'balances', [$c_7, TuongThich::lay($req_8, 'principal'), TuongThich::lay(TuongThich::lay($req_8, 'query'), 'warehouseId')]);
            $today = ($businessDate)();
            $alerts_2 = TuongThich::mang([]);
            $configured = new TapGiaTri(TuongThich::goi($rules, 'map', [$ruleKey]));
            foreach (TuongThich::lap($rules) as $_giaTri25) {
                $rule = $_giaTri25;
                $ls = TuongThich::goi($balances, 'filter', [function ($r_7 = GiaTri::Thieu) use (&$rowKey, &$ruleKey, $rule) {
                    return (TuongThich::bang(($rowKey)($r_7), ($ruleKey)($rule)));
                }]);
                $available = TuongThich::goi(TuongThich::goi($ls, 'filter', [function ($r_8 = GiaTri::Thieu) use (&$today) {
                    return (TuongThich::dung($_giaTri26 = (TuongThich::dung($_giaTri27 = TuongThich::lay($r_8, 'eligible')) ? (TuongThich::bang(TuongThich::lay($r_8, 'quality_bucket'), 'DAT')) : $_giaTri27)) ? (TuongThich::dung($_giaTri28 = !TuongThich::dung(TuongThich::lay($r_8, 'expires_on'))) ? $_giaTri28 : TuongThich::toan('>=', TuongThich::lay($r_8, 'expires_on'), $today)) : $_giaTri26);
                }]), 'reduce', [function ($n = GiaTri::Thieu, $r_9 = GiaTri::Thieu) use (&$d) {
                    return TuongThich::toan('-', TuongThich::toan('+', $n, TuongThich::goi($d, 'parse', [TuongThich::lay($r_9, 'qty_on_hand')])), TuongThich::goi($d, 'parse', [TuongThich::lay($r_9, 'active_reserved')]));
                }, SoNguyenLon::tao('0')]);
                $base = (object) [
                    'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($rule, 'warehouse_id')]),
                    'itemKind' => (TuongThich::dung(TuongThich::lay($rule, 'material_id')) ? 'MATERIAL' : 'PRODUCT'),
                    'itemId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri29 = TuongThich::lay($rule, 'material_id')) ? $_giaTri29 : TuongThich::lay($rule, 'product_id'))]),
                    'configurationRevision' => TuongThich::lay($rule, 'revision'),
                ];
                if (TuongThich::dung(TuongThich::toan('<', $available, TuongThich::goi($d, 'parse', [TuongThich::lay($rule, 'low_stock_base')])))) {
                    TuongThich::goi($alerts_2, 'push', [(object) [
                        ...TuongThich::thuocTinh($base),
                        'type' => 'LOW_STOCK',
                        'availableBase' => TuongThich::goi($d, 'format', [$available]),
                        'thresholdBase' => TuongThich::lay($rule, 'low_stock_base'),
                    ]]);
                }
                foreach (TuongThich::lap($ls) as $_giaTri30) {
                    $r_10 = $_giaTri30;
                    if (TuongThich::dung((TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($r_10, 'qty_on_hand')]), SoNguyenLon::tao('0'))))) {
                        continue;
                    }
                    $days = (TuongThich::dung(TuongThich::lay($r_10, 'expires_on')) ? ($dateDays)(TuongThich::lay($r_10, 'expires_on'), $today) : null);
                    if (TuongThich::dung((TuongThich::dung($_giaTri31 = (!TuongThich::bang($days, null))) ? TuongThich::toan('<=', $days, TuongThich::lay($rule, 'near_expiry_days')) : $_giaTri31))) {
                        TuongThich::goi($alerts_2, 'push', [(object) [
                            ...TuongThich::thuocTinh($base),
                            'type' => (TuongThich::dung(TuongThich::toan('<', $days, 0)) ? 'EXPIRED' : 'NEAR_EXPIRY'),
                            'balanceId' => TuongThich::chuyen('String', [TuongThich::lay($r_10, 'id')]),
                            'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri32 = TuongThich::lay($r_10, 'material_lot_id')) ? $_giaTri32 : TuongThich::lay($r_10, 'product_lot_id'))]),
                            'expiresOn' => TuongThich::lay($r_10, 'expires_on'),
                            'daysRemaining' => $days,
                            'quantityBase' => TuongThich::lay($r_10, 'qty_on_hand'),
                        ]]);
                    }
                    if (TuongThich::dung(TuongThich::lay($r_10, 'last_movement_at'))) {
                        $lastVN = TuongThich::goi(TuongThich::goi(new NgayGio(TuongThich::toan('+', TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($r_10, 'last_movement_at')]), 'replace', [' ', 'T']), 'Z')]), TuongThich::toan('*', 7, 3600000))), 'toISOString', []), 'slice', [0, 10]);
                        $idle = ($dateDays)($today, $lastVN);
                        if (TuongThich::dung(TuongThich::toan('>=', $idle, TuongThich::lay($rule, 'slow_moving_days')))) {
                            TuongThich::goi($alerts_2, 'push', [(object) [
                                ...TuongThich::thuocTinh($base),
                                'type' => 'SLOW_MOVING',
                                'balanceId' => TuongThich::chuyen('String', [TuongThich::lay($r_10, 'id')]),
                                'idleDays' => $idle,
                                'thresholdDays' => TuongThich::lay($rule, 'slow_moving_days'),
                                'quantityBase' => TuongThich::lay($r_10, 'qty_on_hand'),
                            ]]);
                        }
                    }
                }
            }
            $missing = TuongThich::mang([...TuongThich::phanTu(TuongThich::goi(new BangGiaTri(TuongThich::goi(TuongThich::goi($balances, 'filter', [function ($r_11 = GiaTri::Thieu) use (&$configured, &$rowKey) {
                return !TuongThich::dung(TuongThich::goi($configured, 'has', [($rowKey)($r_11)]));
            }]), 'map', [function ($r_12 = GiaTri::Thieu) use (&$rowKey) {
                return TuongThich::mang([($rowKey)($r_12), (object) [
                    'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($r_12, 'warehouse_id')]),
                    'itemKind' => (TuongThich::dung(TuongThich::lay($r_12, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT'),
                    'itemId' => TuongThich::chuyen('String', [TuongThich::lay($r_12, 'item_id')]),
                ]]);
            }])), 'values', []))]);
            $filtered = (TuongThich::dung(TuongThich::lay(TuongThich::lay($req_8, 'query'), 'type')) ? TuongThich::goi($alerts_2, 'filter', [function ($r_13 = GiaTri::Thieu) use (&$req_8) {
                return (TuongThich::bang(TuongThich::lay($r_13, 'type'), TuongThich::lay(TuongThich::lay($req_8, 'query'), 'type')));
            }]) : $alerts_2);
            return (object) [
                ...TuongThich::thuocTinh(($page)($filtered, $req_8, $c_7, (object) [
                    'itemCode' => true,
                ])),
                'configurationRequired' => $missing,
            ];
        }]);
    };
    $variances = function ($req_9 = GiaTri::Thieu) use (&$dates, &$context, &$repo, &$camel, &$d) {
        ($dates)($req_9);
        return TuongThich::goi($context, 'read', [function ($c_8 = GiaTri::Thieu) use (&$req_9, &$repo, &$camel, &$d) {
            $page_4 = (TuongThich::dung($_giaTri33 = TuongThich::lay(TuongThich::lay($req_9, 'query'), 'page')) ? $_giaTri33 : 1);
            $pageSize_3 = (TuongThich::dung($_giaTri34 = TuongThich::lay(TuongThich::lay($req_9, 'query'), 'pageSize')) ? $_giaTri34 : 20);
            $_giaTri35 = TuongThich::goi($repo, 'variances', [$c_8, TuongThich::lay($req_9, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_9, 'query')),
                'page' => $page_4,
                'pageSize' => $pageSize_3,
            ]]);
            $rows_4 = TuongThich::lay($_giaTri35, 'rows');
            $total_2 = TuongThich::lay($_giaTri35, 'total');
            return (object) [
                'data' => TuongThich::goi(CacMoDun::lay('shared/reference-names'), 'describeRows', [$c_8, TuongThich::goi($rows_4, 'map', [function ($r_14 = GiaTri::Thieu) use (&$camel, &$d) {
                    return (object) [
                        ...TuongThich::thuocTinh(($camel)($r_14)),
                        'varianceRatio' => (TuongThich::dung((TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($r_14, 'qty_system')]), SoNguyenLon::tao('0')))) ? null : (object) [
                            'numerator' => TuongThich::lay($r_14, 'delta'),
                            'denominator' => TuongThich::lay($r_14, 'qty_system'),
                        ]),
                    ];
                }])]),
                'meta' => (object) [
                    'page' => $page_4,
                    'pageSize' => $pageSize_3,
                    'total' => $total_2,
                ],
            ];
        }]);
    };
    return (object) [
        'ledger' => $ledger,
        'inventory' => $inventory,
        'expiry' => $expiry,
        'alertRules' => $alertRules,
        'configureAlert' => $configureAlert,
        'alerts' => $alerts,
        'variances' => $variances,
    ];
};
$repo = CacMoDun::lay('modules/reports/repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri36 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri36, 'fail');
$requireRow = TuongThich::lay($_giaTri36, 'requireRow');
$scope = TuongThich::lay($_giaTri36, 'scope');
$businessDate = TuongThich::lay($_giaTri36, 'businessDate');
$rowKey = function ($r = GiaTri::Thieu) {
    return TuongThich::goi(TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay($r, 'warehouse_id')]), (TuongThich::dung(TuongThich::lay($r, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT'), TuongThich::chuyen('String', [TuongThich::lay($r, 'item_id')])]), 'join', [':']);
};
$ruleKey = function ($r_2 = GiaTri::Thieu) {
    return TuongThich::goi(TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay($r_2, 'warehouse_id')]), (TuongThich::dung(TuongThich::lay($r_2, 'material_id')) ? 'MATERIAL' : 'PRODUCT'), TuongThich::chuyen('String', [(TuongThich::dung($_giaTri37 = TuongThich::lay($r_2, 'material_id')) ? $_giaTri37 : TuongThich::lay($r_2, 'product_id'))])]), 'join', [':']);
};
$dateDays = function ($a = GiaTri::Thieu, $b = GiaTri::Thieu) {
    return TuongThich::goi(TuongThich::toanCuc('Math'), 'floor', [TuongThich::toan('/', TuongThich::toan('-', TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', $a, 'T00:00:00Z')]), TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', $b, 'T00:00:00Z')])), 86400000)]);
};
$camel = TuongThich::lay(CacMoDun::lay('shared/dto'), 'rowDto');
return (object) [
    'createReportService' => $createReportService,
];
