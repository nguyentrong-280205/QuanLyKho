<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/customers/source-service.js.
$createSourceLookupService = function ($context = GiaTri::Thieu) use (&$repo, &$d, &$qc) {
    $lookup = function ($kind = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$context, &$repo, &$d, &$qc) {
        return TuongThich::goi($context, 'read', [function ($c = GiaTri::Thieu) use (&$req, &$kind, &$repo, &$d, &$qc) {
            $actor = TuongThich::lay(TuongThich::lay($req, 'principal'), 'accountId');
            $data = TuongThich::mang([]);
            if (TuongThich::dung((TuongThich::bang($kind, 'material-deliveries')))) {
                foreach (TuongThich::lap(TuongThich::goi($repo, 'materialDeliveries', [$c, $actor])) as $_giaTri1) {
                    $row = $_giaTri1;
                    TuongThich::goi($data, 'push', [(object) [
                        'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
                        'code' => TuongThich::lay($row, 'code'),
                        'status' => TuongThich::lay($row, 'status'),
                        'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'warehouse_id')]),
                        'purchaseId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'purchase_id')]),
                        'lines' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c, 'ChiTietGiaoNL', (object) [
                            'delivery_id' => TuongThich::lay($row, 'id'),
                        ]]), 'map', [function ($l = GiaTri::Thieu) {
                            return (object) [
                                'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                                'lotId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'material_lot_id')]),
                                'quantityBase' => TuongThich::lay($l, 'qty_received'),
                                'purchaseLineId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'purchase_line_id')]),
                            ];
                        }]),
                    ]]);
                }
            } else {
                if (TuongThich::dung((TuongThich::bang($kind, 'approved-plans')))) {
                    if (TuongThich::dung(TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'))) {
                        TuongThich::goi(CacMoDun::lay('shared/business-context'), 'fail', [403, 'FORBIDDEN', 'Chỉ tài khoản nội bộ có quyền mua hàng được nhận yêu cầu.']);
                    }
                    foreach (TuongThich::lap(TuongThich::goi(CacMoDun::lay('modules/production/repository'), 'queueCandidates', [$c, TuongThich::lay($req, 'principal'), 'PURCHASING'])) as $_giaTri2) {
                        $row_2 = $_giaTri2;
                        $source = TuongThich::goi(CacMoDun::lay('modules/purchasing/request-source'), 'requestSource', [$c, $row_2, TuongThich::lay($req, 'principal')]);
                        if (TuongThich::dung(TuongThich::lay(TuongThich::lay($source, 'materialShortages'), 'length'))) {
                            TuongThich::goi($data, 'push', [(object) [
                                'id' => TuongThich::lay($source, 'id'),
                                'code' => TuongThich::lay($source, 'code'),
                                'demands' => TuongThich::lay(TuongThich::lay(TuongThich::lay($source, 'lines'), 0), 'materialDemands'),
                            ]]);
                        }
                    }
                } else {
                    if (TuongThich::dung((TuongThich::bang($kind, 'warehouses')))) {
                        foreach (TuongThich::lap(TuongThich::lay(TuongThich::lay($req, 'principal'), 'warehouseIds')) as $_giaTri3) {
                            $id = $_giaTri3;
                            $r = TuongThich::goi($repo, 'one', [$c, 'Kho', (object) [
                                'id' => $id,
                                'status' => 'ACTIVE',
                            ]]);
                            if (TuongThich::dung(!TuongThich::dung($r))) {
                                continue;
                            }
                            $unit = TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                                'id' => TuongThich::lay($r, 'capacity_unit_id'),
                            ]]);
                            TuongThich::goi($data, 'push', [(object) [
                                'id' => TuongThich::chuyen('String', [TuongThich::lay($r, 'id')]),
                                'code' => TuongThich::lay($r, 'code'),
                                'name' => TuongThich::lay($r, 'name'),
                                'type' => TuongThich::lay($r, 'type'),
                                'capacity' => TuongThich::lay($r, 'capacity'),
                                'occupiedCapacity' => TuongThich::goi($d, 'format', [TuongThich::goi(CacMoDun::lay('modules/warehouse/repository'), 'occupancy', [$c, $id]), 15]),
                                'capacityUnitId' => TuongThich::chuyen('String', [TuongThich::lay($r, 'capacity_unit_id')]),
                                'capacityUnitCode' => TuongThich::lay($unit, 'code'),
                                'locations' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c, 'ViTriLuuKho', (object) [
                                    'warehouse_id' => $id,
                                    'status' => 'ACTIVE',
                                ]]), 'map', [function ($l_2 = GiaTri::Thieu) {
                                    return (object) [
                                        'id' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'id')]),
                                        'code' => TuongThich::lay($l_2, 'code'),
                                        'name' => TuongThich::lay($l_2, 'name'),
                                    ];
                                }]),
                            ]]);
                        }
                    } else {
                        if (TuongThich::dung((TuongThich::bang($kind, 'product-lots')))) {
                            $products = TuongThich::goi(CacMoDun::lay('modules/customers/repository'), 'catalog', [$c, 'products']);
                            foreach (TuongThich::lap($products) as $_giaTri4) {
                                $p = $_giaTri4;
                                foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'LoThanhPham', (object) [
                                    'product_id' => TuongThich::lay($p, 'id'),
                                    'status' => 'ACTIVE',
                                ]])) as $_giaTri5) {
                                    $l_3 = $_giaTri5;
                                    TuongThich::goi($data, 'push', [(object) [
                                        'id' => TuongThich::chuyen('String', [TuongThich::lay($l_3, 'id')]),
                                        'code' => TuongThich::lay($l_3, 'code'),
                                        'productId' => TuongThich::chuyen('String', [TuongThich::lay($p, 'id')]),
                                        'unitId' => TuongThich::chuyen('String', [TuongThich::lay($p, 'base_unit_id')]),
                                        'packagingVersionId' => TuongThich::chuyen('String', [TuongThich::lay($l_3, 'packaging_version_id')]),
                                        'expiresOn' => TuongThich::lay($l_3, 'expires_on'),
                                    ]]);
                                }
                            }
                        } else {
                            if (TuongThich::dung((TuongThich::dung($_giaTri6 = (TuongThich::bang($kind, 'count-lots'))) ? $_giaTri6 : (TuongThich::bang($kind, 'material-lots'))))) {
                                foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang(['NguyenLieu', 'LoNguyenLieu', 'MATERIAL', 'material_id']), ...TuongThich::phanTu((TuongThich::dung((TuongThich::bang($kind, 'count-lots'))) ? TuongThich::mang([TuongThich::mang(['ThanhPham', 'LoThanhPham', 'PRODUCT', 'product_id'])]) : TuongThich::mang([])))])) as $_giaTri7) {
                                    $_giaTri8 = $_giaTri7;
                                    $table = TuongThich::lay($_giaTri8, 0);
                                    $lotTable = TuongThich::lay($_giaTri8, 1);
                                    $lotKind = TuongThich::lay($_giaTri8, 2);
                                    $itemKey = TuongThich::lay($_giaTri8, 3);
                                    foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, $table, (object) []])) as $_giaTri9) {
                                        $item = $_giaTri9;
                                        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, $lotTable, (object) [
                                            $itemKey => TuongThich::lay($item, 'id'),
                                        ]])) as $_giaTri10) {
                                            $lot = $_giaTri10;
                                            TuongThich::goi($data, 'push', [(object) [
                                                'id' => TuongThich::chuyen('String', [TuongThich::lay($lot, 'id')]),
                                                'code' => TuongThich::toan('+', TuongThich::toan('+', TuongThich::lay($lot, 'code'), ' / '), TuongThich::lay($item, 'code')),
                                                'lotKind' => $lotKind,
                                                'itemId' => TuongThich::chuyen('String', [TuongThich::lay($item, 'id')]),
                                                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($item, 'base_unit_id')]),
                                                'packagingVersionId' => (TuongThich::dung(TuongThich::lay($lot, 'packaging_version_id')) ? TuongThich::chuyen('String', [TuongThich::lay($lot, 'packaging_version_id')]) : GiaTri::Thieu),
                                            ]]);
                                        }
                                    }
                                }
                            } else {
                                if (TuongThich::dung((TuongThich::bang($kind, 'alert-items')))) {
                                    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang(['NguyenLieu', 'MATERIAL']), TuongThich::mang(['ThanhPham', 'PRODUCT'])])) as $_giaTri11) {
                                        $_giaTri12 = $_giaTri11;
                                        $table_2 = TuongThich::lay($_giaTri12, 0);
                                        $itemKind = TuongThich::lay($_giaTri12, 1);
                                        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, $table_2, (object) [
                                            'status' => 'ACTIVE',
                                        ]])) as $_giaTri13) {
                                            $r_2 = $_giaTri13;
                                            TuongThich::goi($data, 'push', [(object) [
                                                'id' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'id')]),
                                                'code' => TuongThich::lay($r_2, 'code'),
                                                'name' => TuongThich::lay($r_2, 'name'),
                                                'itemKind' => $itemKind,
                                                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'base_unit_id')]),
                                            ]]);
                                        }
                                    }
                                } else {
                                    if (TuongThich::dung((TuongThich::bang($kind, 'approved-purchases')))) {
                                        foreach (TuongThich::lap(TuongThich::goi($repo, 'approved', [$c, 'purchases', $actor])) as $_giaTri14) {
                                            $r_3 = $_giaTri14;
                                            TuongThich::goi($data, 'push', [(object) [
                                                'id' => TuongThich::chuyen('String', [TuongThich::lay($r_3, 'id')]),
                                                'code' => TuongThich::lay($r_3, 'code'),
                                                'lines' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c, 'ChiTietDonMuaNguyenLieu', (object) [
                                                    'purchase_id' => TuongThich::lay($r_3, 'id'),
                                                ]]), 'map', [function ($l_4 = GiaTri::Thieu) use (&$repo, &$c) {
                                                    // Tên nguyên liệu + đơn vị để ô "Dòng đơn mua" hiện đúng mặt hàng được mua.
                                                    $nl = TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) ['id' => TuongThich::lay($l_4, 'material_id')]]);
                                                    $dv = TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) ['id' => TuongThich::lay($l_4, 'unit_id')]]);
                                                    return (object) [
                                                        'id' => TuongThich::chuyen('String', [TuongThich::lay($l_4, 'id')]),
                                                        'materialId' => TuongThich::chuyen('String', [TuongThich::lay($l_4, 'material_id')]),
                                                        ...($nl instanceof \stdClass ? ['materialName' => TuongThich::lay($nl, 'name')] : []),
                                                        'quantityBase' => TuongThich::lay($l_4, 'qty_base'),
                                                        'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l_4, 'unit_id')]),
                                                        ...($dv instanceof \stdClass ? ['unitName' => TuongThich::lay($dv, 'name')] : []),
                                                    ];
                                                }]),
                                            ]]);
                                        }
                                    } else {
                                        if (TuongThich::dung((TuongThich::bang($kind, 'count-members')))) {
                                            foreach (TuongThich::lap(TuongThich::goi($repo, 'counters', [$c, $actor])) as $_giaTri15) {
                                                $row_3 = $_giaTri15;
                                                TuongThich::goi($data, 'push', [(object) [
                                                    'id' => TuongThich::chuyen('String', [TuongThich::lay($row_3, 'id')]),
                                                    'name' => TuongThich::lay($row_3, 'username'),
                                                    'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($row_3, 'warehouse_id')]),
                                                ]]);
                                            }
                                        } else {
                                            if (TuongThich::dung((TuongThich::bang($kind, 'rework-batches')))) {
                                                foreach (TuongThich::lap(TuongThich::goi($repo, 'reworks', [$c, $actor])) as $_giaTri16) {
                                                    $row_4 = $_giaTri16;
                                                    $type = TuongThich::lay((object) [
                                                        'MATERIAL' => 'materialQc',
                                                        'PRODUCT' => 'productQc',
                                                        'RETURN' => 'returnQc',
                                                    ], TuongThich::lay($row_4, 'source_qc_type'));
                                                    $inspected = TuongThich::goi($qc, 'inspected', [$c, $type, TuongThich::lay($row_4, 'id'), true]);
                                                    TuongThich::goi($data, 'push', [(object) [
                                                        'id' => TuongThich::chuyen('String', [TuongThich::lay($row_4, 'id')]),
                                                        'code' => MaChungTu::theoId('DotTaiXuLy', $row_4->id),
                                                        'sourceQcType' => TuongThich::lay($row_4, 'source_qc_type'),
                                                        'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($row_4, 'warehouse_id')]),
                                                        'locationId' => TuongThich::chuyen('String', [TuongThich::lay($row_4, 'location_id')]),
                                                        'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri17 = TuongThich::lay($row_4, 'material_lot_id')) ? $_giaTri17 : TuongThich::lay($row_4, 'product_lot_id'))]),
                                                        'quantityProcessedBase' => TuongThich::lay($row_4, 'qty_processed'),
                                                        'remainingBase' => TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($row_4, 'qty_processed')]), TuongThich::goi($d, 'parse', [$inspected]))]),
                                                        'status' => TuongThich::lay($row_4, 'status'),
                                                    ]]);
                                                }
                                            } else {
                                                if (TuongThich::dung((TuongThich::bang($kind, 'qc-sources')))) {
                                                    $allowed = TuongThich::lay(TuongThich::lay($req, 'principal'), 'permissions');
                                                    // Tên hiển thị cho nguồn QC (người QC có thể không có quyền đọc danh mục lô): mã lô + mặt hàng.
                                                    $moTaLo = static function ($c, $repo, string $bangLo, string $bangHang, string $khoa, mixed $lotId): array {
                                                        $lo = TuongThich::dung($lotId) ? TuongThich::goi($repo, 'one', [$c, $bangLo, (object) ['id' => $lotId]]) : null;
                                                        $hang = $lo ? TuongThich::goi($repo, 'one', [$c, $bangHang, (object) ['id' => TuongThich::lay($lo, $khoa)]]) : null;
                                                        return ['lotCode' => $lo ? TuongThich::lay($lo, 'code') : null,
                                                            'itemName' => $hang ? trim(TuongThich::lay($hang, 'code') . ' — ' . TuongThich::lay($hang, 'name')) : null];
                                                    };
                                                    if (TuongThich::dung(TuongThich::goi($allowed, 'includes', ['materialQc.write']))) {
                                                        foreach (TuongThich::lap(TuongThich::goi($repo, 'materialDeliveries', [$c, $actor])) as $_giaTri18) {
                                                            $r_4 = $_giaTri18;
                                                            $lines = TuongThich::mang([]);
                                                            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietGiaoNL', (object) [
                                                                'delivery_id' => TuongThich::lay($r_4, 'id'),
                                                            ]])) as $_giaTri19) {
                                                                $l_5 = $_giaTri19;
                                                                TuongThich::goi($lines, 'push', [(object) [
                                                                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l_5, 'id')]),
                                                                    'lotId' => TuongThich::chuyen('String', [TuongThich::lay($l_5, 'material_lot_id')]),
                                                                    ...($moTaLo)($c, $repo, 'LoNguyenLieu', 'NguyenLieu', 'material_id', TuongThich::lay($l_5, 'material_lot_id')),
                                                                    'quantityBase' => TuongThich::lay($l_5, 'qty_received'),
                                                                    'remainingBase' => TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($l_5, 'qty_received')]), TuongThich::goi($d, 'parse', [TuongThich::goi($qc, 'inspected', [$c, 'materialQc', TuongThich::lay($l_5, 'id')])]))]),
                                                                ]]);
                                                            }
                                                            TuongThich::goi($data, 'push', [(object) [
                                                                'id' => TuongThich::chuyen('String', [TuongThich::lay($r_4, 'id')]),
                                                                'kind' => 'MATERIAL',
                                                                'code' => TuongThich::lay($r_4, 'code'),
                                                                // GN = đợt Giao Nhận nguyên liệu từ nhà cung cấp theo đơn mua.
                                                                'name' => TuongThich::lay($r_4, 'code') . ' — giao nguyên liệu từ NCC (đơn mua '
                                                                    . (TuongThich::lay(TuongThich::goi($repo, 'one', [$c, 'DonMuaNguyenLieu', (object) ['id' => TuongThich::lay($r_4, 'purchase_id')]]), 'code') ?? '?') . ')',
                                                                'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($r_4, 'warehouse_id')]),
                                                                'lines' => $lines,
                                                            ]]);
                                                        }
                                                    }
                                                    if (TuongThich::dung(TuongThich::goi($allowed, 'includes', ['productQc.write']))) {
                                                        foreach (TuongThich::lap(TuongThich::goi($repo, 'productRequests', [$c, $actor])) as $_giaTri20) {
                                                            $r_5 = $_giaTri20;
                                                            $lines_2 = TuongThich::mang([]);
                                                            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietYeuCauNhapTP', (object) [
                                                                'request_id' => TuongThich::lay($r_5, 'id'),
                                                            ]])) as $_giaTri21) {
                                                                $l_6 = $_giaTri21;
                                                                TuongThich::goi($lines_2, 'push', [(object) [
                                                                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l_6, 'id')]),
                                                                    'lotId' => TuongThich::chuyen('String', [TuongThich::lay($l_6, 'product_lot_id')]),
                                                                    ...($moTaLo)($c, $repo, 'LoThanhPham', 'ThanhPham', 'product_id', TuongThich::lay($l_6, 'product_lot_id')),
                                                                    'quantityBase' => TuongThich::lay($l_6, 'qty_completed'),
                                                                    'remainingBase' => TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($l_6, 'qty_completed')]), TuongThich::goi($d, 'parse', [TuongThich::goi($qc, 'inspected', [$c, 'productQc', TuongThich::lay($l_6, 'id')])]))]),
                                                                ]]);
                                                            }
                                                            TuongThich::goi($data, 'push', [(object) [
                                                                'id' => TuongThich::chuyen('String', [TuongThich::lay($r_5, 'id')]),
                                                                'kind' => 'PRODUCT',
                                                                'code' => TuongThich::lay($r_5, 'code'),
                                                                'name' => TuongThich::lay($r_5, 'code') . ' — yêu cầu nhập thành phẩm',
                                                                'lines' => $lines_2,
                                                            ]]);
                                                        }
                                                    }
                                                    if (TuongThich::dung(TuongThich::goi($allowed, 'includes', ['returnQc.write']))) {
                                                        foreach (TuongThich::lap(TuongThich::goi($repo, 'returnReceptions', [$c, $actor])) as $_giaTri22) {
                                                            $r_6 = $_giaTri22;
                                                            $lines_3 = TuongThich::mang([]);
                                                            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietTiepNhanTra', (object) [
                                                                'reception_id' => TuongThich::lay($r_6, 'id'),
                                                            ]])) as $_giaTri23) {
                                                                $l_7 = $_giaTri23;
                                                                TuongThich::goi($lines_3, 'push', [(object) [
                                                                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l_7, 'id')]),
                                                                    'lotId' => TuongThich::chuyen('String', [TuongThich::lay($l_7, 'product_lot_id')]),
                                                                    ...($moTaLo)($c, $repo, 'LoThanhPham', 'ThanhPham', 'product_id', TuongThich::lay($l_7, 'product_lot_id')),
                                                                    'quantityBase' => TuongThich::lay($l_7, 'qty_base'),
                                                                    'remainingBase' => TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($l_7, 'qty_base')]), TuongThich::goi($d, 'parse', [TuongThich::goi($qc, 'inspected', [$c, 'returnQc', TuongThich::lay($l_7, 'id')])]))]),
                                                                ]]);
                                                            }
                                                            TuongThich::goi($data, 'push', [(object) [
                                                                'id' => TuongThich::chuyen('String', [TuongThich::lay($r_6, 'id')]),
                                                                'kind' => 'RETURN',
                                                                'code' => MaChungTu::theoId('TiepNhanTra', $r_6->id),
                                                                'name' => MaChungTu::theoId('TiepNhanTra', $r_6->id) . ' — tiếp nhận hàng trả',
                                                                'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($r_6, 'warehouse_id')]),
                                                                'lines' => $lines_3,
                                                            ]]);
                                                        }
                                                    }
                                                } else {
                                                    if (TuongThich::dung((TuongThich::bang($kind, 'allocation-sources')))) {
                                                        if (TuongThich::dung((TuongThich::dung($_giaTri24 = TuongThich::goi(TuongThich::lay(TuongThich::lay($req, 'principal'), 'permissions'), 'includes', ['receipts.allocate'])) ? $_giaTri24 : TuongThich::goi(TuongThich::lay(TuongThich::lay($req, 'principal'), 'permissions'), 'includes', ['dispositions.create'])))) {
                                                            foreach (TuongThich::lap(TuongThich::mang(['materialQc', 'productQc', 'returnQc'])) as $_giaTri25) {
                                                                $type_2 = $_giaTri25;
                                                                foreach (TuongThich::lap(TuongThich::goi($repo, 'qcLines', [$c, $actor, $type_2])) as $_giaTri26) {
                                                                    $r_7 = $_giaTri26;
                                                                    $material = (TuongThich::bang($type_2, 'materialQc'));
                                                                    $lot_2 = TuongThich::goi($repo, 'one', [$c, (TuongThich::dung($material) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
                                                                        'id' => (TuongThich::dung($_giaTri27 = TuongThich::lay($r_7, 'material_lot_id')) ? $_giaTri27 : TuongThich::lay($r_7, 'product_lot_id')),
                                                                    ]]);
                                                                    $item_2 = TuongThich::goi($repo, 'one', [$c, (TuongThich::dung($material) ? 'NguyenLieu' : 'ThanhPham'), (object) [
                                                                        'id' => (TuongThich::dung($_giaTri28 = TuongThich::lay($lot_2, 'material_id')) ? $_giaTri28 : TuongThich::lay($lot_2, 'product_id')),
                                                                    ]]);
                                                                    TuongThich::goi($data, 'push', [(object) [
                                                                        'id' => TuongThich::chuyen('String', [TuongThich::lay($r_7, 'id')]),
                                                                        'code' => TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'QC ', TuongThich::lay($r_7, 'id')), ' / lô '), TuongThich::lay($lot_2, 'code')),
                                                                        'family' => 'RECEIPT',
                                                                        'kind' => TuongThich::lay((object) [
                                                                            'materialQc' => 'MATERIAL',
                                                                            'productQc' => 'FINISHED',
                                                                            'returnQc' => 'RETURN',
                                                                        ], $type_2),
                                                                        'sourceQcType' => TuongThich::lay((object) [
                                                                            'materialQc' => 'MATERIAL',
                                                                            'productQc' => 'PRODUCT',
                                                                            'returnQc' => 'RETURN',
                                                                        ], $type_2),
                                                                        'lotKind' => (TuongThich::dung($material) ? 'MATERIAL' : 'PRODUCT'),
                                                                        'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri29 = TuongThich::lay($r_7, 'material_lot_id')) ? $_giaTri29 : TuongThich::lay($r_7, 'product_lot_id'))]),
                                                                        'itemId' => TuongThich::chuyen('String', [TuongThich::lay($item_2, 'id')]),
                                                                        'unitId' => TuongThich::chuyen('String', [TuongThich::lay($item_2, 'base_unit_id')]),
                                                                        // Tự điền form nhập kho: tên đơn vị cơ sở + quy cách đã đăng ký của lô (chỉ để hiển thị).
                                                                        ...(static function () use ($repo, $c, $item_2, $lot_2): array {
                                                                            $base = TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) ['id' => TuongThich::lay($item_2, 'base_unit_id')]]);
                                                                            $baseName = (string) (TuongThich::lay($base, 'name') ?? '');
                                                                            $extra = ['unitName' => $baseName];
                                                                            $packId = TuongThich::lay($lot_2, 'packaging_version_id');
                                                                            if (TuongThich::dung($packId)) {
                                                                                $pack = TuongThich::goi($repo, 'one', [$c, 'QuyCachDongGoi', (object) ['id' => $packId]]);
                                                                                $packUnit = TuongThich::dung($pack) ? TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) ['id' => TuongThich::lay($pack, 'unit_id')]]) : null;
                                                                                $extra['packagingVersionId'] = (string) $packId;
                                                                                $extra['packagingLabel'] = TuongThich::dung($pack)
                                                                                    ? (string) TuongThich::lay($packUnit, 'name') . ' × ' . SoLuongHienThi::dinhDang((string) TuongThich::lay($pack, 'units_per_pack')) . ' ' . mb_strtolower($baseName, 'UTF-8') . ' — v' . TuongThich::lay($pack, 'revision')
                                                                                    : '#' . $packId;
                                                                            }
                                                                            return $extra;
                                                                        })(),
                                                                        'inspectedBase' => TuongThich::lay($r_7, 'qty_inspected'),
                                                                        'acceptedBase' => TuongThich::lay($r_7, 'qty_accepted'),
                                                                        'rejectedBase' => TuongThich::lay($r_7, 'qty_rejected'),
                                                                        // Lượng còn chờ: trừ phần đã nằm trên phiếu đã gửi/đã ghi sổ (phiếu đang soạn không tính để sửa phiếu vẫn chọn lại được).
                                                                        ...(static function () use ($c, $type_2, $r_7): array {
                                                                            $truong = ['materialQc' => 'material_qc_line_id', 'productQc' => 'product_qc_line_id', 'returnQc' => 'return_qc_line_id'][$type_2];
                                                                            $rows = TuongThich::lay(TuongThich::goi($c, 'execute', ["SELECT COALESCE(SUM(CASE WHEN h.kind<>'REJECTED' THEN l.qty_base ELSE 0 END),0) AS dat,"
                                                                                . " COALESCE(SUM(CASE WHEN h.kind='REJECTED' THEN l.qty_base ELSE 0 END),0) AS loi FROM ChiTietPhieuNhap l"
                                                                                . " JOIN PhieuNhapKho h ON h.id=l.receipt_id AND l.generation=h.allocation_generation WHERE l.$truong=? AND h.status IN ('DA_XAC_NHAN','HOAN_THANH')",
                                                                                TuongThich::mang([(string) TuongThich::lay($r_7, 'id')])]), 0);
                                                                            $da = ['dat' => '0', 'loi' => '0'];
                                                                            foreach (is_iterable($rows) ? $rows : [] as $x) $da = ['dat' => (string) TuongThich::lay($x, 'dat'), 'loi' => (string) TuongThich::lay($x, 'loi')];
                                                                            return ['remainingAcceptedBase' => bcsub((string) TuongThich::lay($r_7, 'qty_accepted'), $da['dat'], 6),
                                                                                'remainingRejectedBase' => bcsub((string) TuongThich::lay($r_7, 'qty_rejected'), $da['loi'], 6)];
                                                                        })(),
                                                                        'reworkBatchId' => (TuongThich::dung(TuongThich::lay($r_7, 'rework_batch_id')) ? TuongThich::chuyen('String', [TuongThich::lay($r_7, 'rework_batch_id')]) : GiaTri::Thieu),
                                                                    ]]);
                                                                }
                                                            }
                                                        }
                                                        if (TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req, 'principal'), 'permissions'), 'includes', ['issues.allocate']))) {
                                                            $items = new BangGiaTri();
                                                            $units = new BangGiaTri();
                                                            $describe = function ($lines_4 = GiaTri::Thieu, $sale = GiaTri::Thieu) use (&$items, &$repo, &$c, &$units) {
                                                                $output = TuongThich::mang([]);
                                                                $field = (TuongThich::dung($sale) ? 'product' : 'material');
                                                                $table_3 = (TuongThich::dung($sale) ? 'ThanhPham' : 'NguyenLieu');
                                                                foreach (TuongThich::lap($lines_4) as $_giaTri30) {
                                                                    $line = $_giaTri30;
                                                                    $key = TuongThich::toan('+', TuongThich::toan('+', $field, ':'), TuongThich::lay($line, TuongThich::toan('+', $field, '_id')));
                                                                    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($items, 'has', [$key])))) {
                                                                        TuongThich::goi($items, 'set', [$key, TuongThich::goi($repo, 'one', [$c, $table_3, (object) [
                                                                            'id' => TuongThich::lay($line, TuongThich::toan('+', $field, '_id')),
                                                                        ]])]);
                                                                    }
                                                                    $item_3 = TuongThich::goi($items, 'get', [$key]);
                                                                    $unitId = TuongThich::chuyen('String', [TuongThich::lay($item_3, 'base_unit_id')]);
                                                                    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($units, 'has', [$unitId])))) {
                                                                        TuongThich::goi($units, 'set', [$unitId, TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                                                                            'id' => $unitId,
                                                                        ]])]);
                                                                    }
                                                                    TuongThich::goi($output, 'push', [(object) [
                                                                        'id' => TuongThich::chuyen('String', [TuongThich::lay($line, 'id')]),
                                                                        TuongThich::toan('+', $field, 'Id') => TuongThich::chuyen('String', [TuongThich::lay($item_3, 'id')]),
                                                                        TuongThich::toan('+', $field, 'Code') => TuongThich::lay($item_3, 'code'),
                                                                        TuongThich::toan('+', $field, 'Name') => TuongThich::lay($item_3, 'name'),
                                                                        'quantityBase' => TuongThich::lay($line, 'qty_base'),
                                                                        'unitId' => $unitId,
                                                                        'unitName' => TuongThich::lay(TuongThich::goi($units, 'get', [$unitId]), 'name'),
                                                                        ...TuongThich::thuocTinh((TuongThich::dung(!TuongThich::dung($sale)) ? (object) [
                                                                            'demandId' => TuongThich::chuyen('String', [TuongThich::lay($line, 'demand_id')]),
                                                                        ] : (object) [])),
                                                                    ]]);
                                                                }
                                                                return $output;
                                                            };
                                                            foreach (TuongThich::lap(TuongThich::goi(CacMoDun::lay('modules/customers/repository'), 'orders', [$c])) as $_giaTri31) {
                                                                $r_8 = $_giaTri31;
                                                                TuongThich::goi($data, 'push', [(object) [
                                                                    'id' => TuongThich::chuyen('String', [TuongThich::lay($r_8, 'id')]),
                                                                    'code' => TuongThich::lay($r_8, 'code'),
                                                                    'family' => 'ISSUE',
                                                                    'kind' => 'SALE',
                                                                    'lines' => ($describe)(TuongThich::lay($r_8, 'lines'), true),
                                                                ]]);
                                                            }
                                                            foreach (TuongThich::lap(TuongThich::goi($repo, 'materialIssues', [$c, $actor])) as $_giaTri32) {
                                                                $r_9 = $_giaTri32;
                                                                TuongThich::goi($data, 'push', [(object) [
                                                                    'id' => TuongThich::chuyen('String', [TuongThich::lay($r_9, 'id')]),
                                                                    'code' => TuongThich::lay($r_9, 'code'),
                                                                    'family' => 'ISSUE',
                                                                    'kind' => 'MATERIAL',
                                                                    'lines' => ($describe)(TuongThich::goi($repo, 'find', [$c, 'ChiTietYeuCauXuatNL', (object) [
                                                                        'request_id' => TuongThich::lay($r_9, 'id'),
                                                                    ]]), false),
                                                                ]]);
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            if (TuongThich::dung((TuongThich::bang($kind, 'warehouses')))) {
                foreach (TuongThich::lap($data) as $_giaTri33) {
                    $warehouse = $_giaTri33;
                    $_giaTri34 = TuongThich::goi($c, 'execute', ['SELECT p.location_id,p.material_id FROM ViTriNguyenLieuDuocPhep p JOIN ViTriLuuKho v ON v.id=p.location_id WHERE v.warehouse_id=?', TuongThich::mang([TuongThich::lay($warehouse, 'id')])]);
                    $rules = TuongThich::lay($_giaTri34, 0);
                    TuongThich::gan($warehouse, 'materialLocationRulesEnabled', TuongThich::toan('>', TuongThich::lay($rules, 'length'), 0));
                    foreach (TuongThich::lap(TuongThich::lay($warehouse, 'locations')) as $_giaTri35) {
                        $location = $_giaTri35;
                        TuongThich::gan($location, 'allowedMaterialIds', TuongThich::goi(TuongThich::goi($rules, 'filter', [function ($r_10 = GiaTri::Thieu) use ($location) {
                            return (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($r_10, 'location_id')]), TuongThich::lay($location, 'id')));
                        }]), 'map', [function ($r_11 = GiaTri::Thieu) {
                            return TuongThich::chuyen('String', [TuongThich::lay($r_11, 'material_id')]);
                        }]));
                    }
                }
            }
            return (object) [
                'data' => $data,
            ];
        }]);
    };
    return (object) [
        'lookup' => $lookup,
    ];
};
$repo = CacMoDun::lay('modules/customers/source-repository');
$qc = CacMoDun::lay('modules/qc/repository');
$d = CacMoDun::lay('shared/decimal');
return (object) [
    'createSourceLookupService' => $createSourceLookupService,
];
