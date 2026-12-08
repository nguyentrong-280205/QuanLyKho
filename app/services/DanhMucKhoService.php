<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/warehouse/service.js.
$serialize = function ($row = GiaTri::Thieu, $entity = GiaTri::Thieu) {
    $result = (object) [
        'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
        'version' => TuongThich::chuyen('Number', [TuongThich::lay($row, 'version')]),
        'status' => TuongThich::lay($row, 'status'),
    ];
    foreach (TuongThich::lap(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [TuongThich::lay($entity, 'fields')])) as $_giaTri1) {
        $_giaTri2 = $_giaTri1;
        $key = TuongThich::lay($_giaTri2, 0);
        $column = TuongThich::lay($_giaTri2, 1);
        if (TuongThich::dung((TuongThich::dung($_giaTri3 = (!TuongThich::bang(TuongThich::lay($row, $column), null))) ? (!TuongThich::bang(TuongThich::lay($row, $column), GiaTri::Thieu)) : $_giaTri3))) {
            TuongThich::gan($result, $key, (TuongThich::dung((TuongThich::bang($key, 'requiresExpiry'))) ? TuongThich::chuyen('Boolean', [TuongThich::lay($row, $column)]) : (TuongThich::dung(TuongThich::goi($key, 'endsWith', ['Id'])) ? TuongThich::chuyen('String', [TuongThich::lay($row, $column)]) : TuongThich::lay($row, $column))));
        }
    }
    if (TuongThich::dung(TuongThich::lay($entity, 'itemColumn'))) {
        TuongThich::gan($result, 'itemKind', (TuongThich::dung((TuongThich::bang(TuongThich::lay($entity, 'itemColumn'), 'material_id'))) ? 'MATERIAL' : 'PRODUCT'));
    }
    return $result;
};
$createWarehouseService = function ($context = GiaTri::Thieu) use (&$serialize, &$repo, &$fail, &$requireRow, &$d, &$businessDate, &$now, &$expectVersion, &$scope, &$expectState) {
    $result_2 = function ($c = GiaTri::Thieu, $kind = GiaTri::Thieu, $row_2 = GiaTri::Thieu) use (&$serialize, &$repo) {
        $value = ($serialize)($row_2, TuongThich::lay(TuongThich::lay($repo, 'entities'), $kind));
        if (TuongThich::dung((TuongThich::dung($_giaTri4 = (TuongThich::bang($kind, 'materialLots'))) ? $_giaTri4 : (TuongThich::bang($kind, 'productLots'))))) {
            TuongThich::gan($value, 'itemName', TuongThich::lay(TuongThich::goi($repo, 'one', [$c, (TuongThich::dung((TuongThich::bang($kind, 'materialLots'))) ? 'NguyenLieu' : 'ThanhPham'), (object) [
                'id' => TuongThich::lay($value, 'itemId'),
            ]]), 'name'));
        }
        if (TuongThich::dung((TuongThich::bang($kind, 'products')))) {
            TuongThich::gan($value, 'packaging', TuongThich::goi(TuongThich::goi($repo, 'packaging', [$c, TuongThich::lay($row_2, 'id')]), 'map', [function ($p = GiaTri::Thieu) {
                return (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($p, 'id')]),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($p, 'unit_id')]),
                    'unitCode' => TuongThich::lay($p, 'unit_code'),
                    'unitsPerPack' => TuongThich::lay($p, 'units_per_pack'),
                    'revision' => TuongThich::lay($p, 'revision'),
                    'effectiveFrom' => TuongThich::lay($p, 'effective_from'),
                    ...TuongThich::thuocTinh((TuongThich::dung((!TuongThich::bang(TuongThich::lay($p, 'cartons_per_pallet'), null))) ? (object) [
                        'cartonsPerPallet' => TuongThich::chuyen('Number', [TuongThich::lay($p, 'cartons_per_pallet')]),
                        'cartonFactorSnapshot' => TuongThich::lay($p, 'carton_factor_snapshot'),
                    ] : (object) [])),
                ];
            }]));
            TuongThich::gan($value, 'salesPrices', TuongThich::goi(TuongThich::goi($repo, 'prices', [$c, TuongThich::lay($row_2, 'id')]), 'map', [function ($p_2 = GiaTri::Thieu) {
                return (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($p_2, 'id')]),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($p_2, 'unit_id')]),
                    'unitPrice' => TuongThich::lay($p_2, 'unit_price'),
                    'revision' => TuongThich::lay($p_2, 'revision'),
                    'effectiveAt' => TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($p_2, 'effective_at')]), 'replace', [' ', 'T']), 'Z'),
                ];
            }]));
        }
        return $value;
    };
    $list = function ($kind_2 = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$context, &$repo, &$result_2) {
        return TuongThich::goi($context, 'read', [function ($c_2 = GiaTri::Thieu) use (&$repo, &$kind_2, &$req, &$result_2) {
            $entity_2 = TuongThich::lay(TuongThich::lay($repo, 'entities'), $kind_2);
            $page = (TuongThich::dung($_giaTri5 = TuongThich::lay(TuongThich::lay($req, 'query'), 'page')) ? $_giaTri5 : 1);
            $pageSize = (TuongThich::dung($_giaTri6 = TuongThich::lay(TuongThich::lay($req, 'query'), 'pageSize')) ? $_giaTri6 : 20);
            $_giaTri7 = TuongThich::goi($repo, 'page', [$c_2, TuongThich::lay($entity_2, 'table'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ], (object) [
                'scopeIds' => (TuongThich::dung(TuongThich::lay($entity_2, 'scoped')) ? TuongThich::lay(TuongThich::lay($req, 'principal'), 'warehouseIds') : GiaTri::Thieu),
                'itemColumn' => TuongThich::lay($entity_2, 'itemColumn'),
                'search' => (TuongThich::dung(TuongThich::lay($entity_2, 'itemColumn')) ? TuongThich::mang(['code']) : TuongThich::mang(['code', 'name'])),
            ]]);
            $rows = TuongThich::lay($_giaTri7, 'rows');
            $total = TuongThich::lay($_giaTri7, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($r = GiaTri::Thieu) use (&$result_2, &$c_2, &$kind_2) {
                    return ($result_2)($c_2, $kind_2, $r);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $validate = function ($c_3 = GiaTri::Thieu, $kind_3 = GiaTri::Thieu, $data = GiaTri::Thieu, $before = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo, &$d, &$businessDate) {
        if (TuongThich::dung((TuongThich::dung($_giaTri8 = (!TuongThich::bang(TuongThich::lay($data, 'code'), GiaTri::Thieu))) ? !TuongThich::dung(TuongThich::goi(TuongThich::mau('^[A-Za-z0-9][A-Za-z0-9_.-]{0,49}$', ''), 'test', [TuongThich::lay($data, 'code')])) : $_giaTri8))) {
            ($fail)(422, 'CODE_INVALID', 'Mã chỉ gồm chữ/số, dấu gạch, chấm hoặc gạch dưới.');
        }
        if (TuongThich::dung((TuongThich::dung($_giaTri9 = (!TuongThich::bang(TuongThich::lay($data, 'name'), GiaTri::Thieu))) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($data, 'name'), 'trim', [])) : $_giaTri9))) {
            ($fail)(422, 'NAME_REQUIRED', 'Tên không được trống.');
        }
        if (TuongThich::dung(TuongThich::lay($data, 'baseUnitId'))) {
            $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'DonViTinh', (object) [
                'id' => TuongThich::lay($data, 'baseUnitId'),
            ]]));
            if (TuongThich::dung((TuongThich::dung($_giaTri10 = (TuongThich::bang($kind_3, 'products'))) ? (TuongThich::dung($_giaTri11 = !TuongThich::dung(TuongThich::lay($unit, 'discrete'))) ? $_giaTri11 : (!TuongThich::bang(TuongThich::lay($unit, 'dimension'), 'COUNT'))) : $_giaTri10))) {
                ($fail)(422, 'UNIT_INVALID', 'Thành phẩm phải có đơn vị cơ sở rời.');
            }
        }
        if (TuongThich::dung((TuongThich::bang($kind_3, 'products')))) {
            $containerType = (TuongThich::dung($_giaTri12 = TuongThich::lay($data, 'containerType')) ? $_giaTri12 : TuongThich::lay($before, 'container_type'));
            $unit_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'DonViTinh', (object) [
                'id' => (TuongThich::dung($_giaTri13 = TuongThich::lay($data, 'baseUnitId')) ? $_giaTri13 : TuongThich::lay($before, 'base_unit_id')),
            ]]));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($unit_2, 'code'), TuongThich::goi(CacMoDun::lay('shared/product-packaging'), 'baseCode', [$containerType]))))) {
                ($fail)(422, 'PRODUCT_BASE_UNIT_INVALID', 'Thành phẩm dạng lon dùng đơn vị Lon; chai PET/thủy tinh dùng Chai.');
            }
        }
        if (TuongThich::dung(TuongThich::goi(TuongThich::mang(['warehouses', 'locations']), 'includes', [$kind_3]))) {
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($data, 'capacity'), GiaTri::Thieu)))) {
                TuongThich::goi($d, 'parse', [TuongThich::lay($data, 'capacity')]);
            }
            if (TuongThich::dung(TuongThich::lay($data, 'capacityUnitId'))) {
                $u = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'DonViTinh', (object) [
                    'id' => TuongThich::lay($data, 'capacityUnitId'),
                ]]));
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['MASS', 'CAPACITY_VOLUME']), 'includes', [TuongThich::lay($u, 'dimension')])))) {
                    ($fail)(422, 'CAPACITY_UNIT_INVALID', 'FS05 chỉ cho KG/M3 tương thích.');
                }
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri14 = (TuongThich::dung($_giaTri15 = $before) ? (TuongThich::dung($_giaTri16 = (TuongThich::dung($_giaTri17 = TuongThich::lay($data, 'capacityUnitId')) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($data, 'capacityUnitId')]), TuongThich::chuyen('String', [TuongThich::lay($before, 'capacity_unit_id')]))) : $_giaTri17)) ? $_giaTri16 : (TuongThich::dung($_giaTri18 = TuongThich::lay($data, 'type')) ? (!TuongThich::bang(TuongThich::lay($data, 'type'), TuongThich::lay($before, 'type'))) : $_giaTri18)) : $_giaTri15)) ? TuongThich::goi($repo, 'used', [$c_3, TuongThich::lay(TuongThich::lay($repo, 'entities'), $kind_3), TuongThich::lay($before, 'id')]) : $_giaTri14))) {
                ($fail)(409, 'CAPACITY_IN_USE', 'Kho đã có vị trí/lịch sử: không sửa đơn vị, loại hoặc sức chứa hồi tố.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri19 = (TuongThich::dung($_giaTri20 = $before) ? (!TuongThich::bang(TuongThich::lay($data, 'capacity'), GiaTri::Thieu)) : $_giaTri20)) ? TuongThich::toan('>', TuongThich::goi($repo, 'occupancy', [$c_3, (TuongThich::dung($_giaTri21 = TuongThich::lay($before, 'warehouse_id')) ? $_giaTri21 : TuongThich::lay($before, 'id')), (TuongThich::dung(TuongThich::lay($before, 'warehouse_id')) ? TuongThich::lay($before, 'id') : GiaTri::Thieu)]), TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($data, 'capacity')]), TuongThich::goi($d, 'ten', [9]))) : $_giaTri19))) {
                ($fail)(409, 'CAPACITY_BELOW_OCCUPIED', 'Không được giảm sức chứa thấp hơn phần chiếm chỗ thực tế.');
            }
        }
        if (TuongThich::dung(TuongThich::lay($data, 'volumeMl'))) {
            TuongThich::goi($d, 'positive', [TuongThich::lay($data, 'volumeMl')]);
        }
        if (TuongThich::dung(TuongThich::goi($kind_3, 'endsWith', ['Lots']))) {
            $product = (TuongThich::bang($kind_3, 'productLots'));
            $itemId = (TuongThich::dung($_giaTri22 = TuongThich::lay($data, 'itemId')) ? $_giaTri22 : TuongThich::lay($before, (TuongThich::dung($product) ? 'product_id' : 'material_id')));
            $item = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, (TuongThich::dung($product) ? 'ThanhPham' : 'NguyenLieu'), (object) [
                'id' => $itemId,
            ]]));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($item, 'status'), 'ACTIVE')))) {
                ($fail)(409, 'ITEM_LOCKED', 'Danh mục đã khóa.');
            }
            $manufactured = (TuongThich::dung($_giaTri23 = TuongThich::lay($data, 'manufacturedOn')) ? $_giaTri23 : TuongThich::lay($before, 'manufactured_on'));
            $expires = (TuongThich::dung((TuongThich::bang(TuongThich::lay($data, 'expiresOn'), GiaTri::Thieu))) ? TuongThich::lay($before, 'expires_on') : TuongThich::lay($data, 'expiresOn'));
            if (TuongThich::dung((TuongThich::dung($_giaTri24 = (TuongThich::dung($_giaTri25 = $product) ? $_giaTri25 : TuongThich::lay($item, 'requires_expiry'))) ? !TuongThich::dung($expires) : $_giaTri24))) {
                ($fail)(422, 'EXPIRY_REQUIRED', 'Lô phải có hạn sử dụng.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri26 = $expires) ? TuongThich::toan('<', $expires, $manufactured) : $_giaTri26))) {
                ($fail)(422, 'EXPIRY_INVALID', 'HSD phải từ ngày sản xuất trở đi.');
            }
            if (TuongThich::dung(TuongThich::toan('>', $manufactured, ($businessDate)()))) {
                ($fail)(422, 'MANUFACTURE_DATE_INVALID', 'Ngày sản xuất không được ở tương lai.');
            }
            if (TuongThich::dung($product)) {
                // Thiếu phiên bản quy cách → lỗi nhập liệu 422 (trước đây truy vấn thiếu điều kiện gây lỗi 500).
                if (!TuongThich::dung(TuongThich::lay($data, 'packagingVersionId')) && !TuongThich::dung(TuongThich::lay($before, 'packaging_version_id'))) {
                    ($fail)(422, 'PACKAGING_REQUIRED', 'Chọn phiên bản quy cách cho lô thành phẩm.');
                }
                $p_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'QuyCachDongGoi', (object) [
                    'id' => (TuongThich::dung($_giaTri27 = TuongThich::lay($data, 'packagingVersionId')) ? $_giaTri27 : TuongThich::lay($before, 'packaging_version_id')),
                    'product_id' => $itemId,
                ]]));
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($p_3, 'effective_from'), $manufactured))) {
                    ($fail)(422, 'PACKAGING_NOT_EFFECTIVE', 'Quy cách chưa hiệu lực ở ngày sản xuất.');
                }
            }
        }
    };
    $extras = function ($c_4 = GiaTri::Thieu, $kind_4 = GiaTri::Thieu, $id = GiaTri::Thieu, $data_2 = GiaTri::Thieu, $principal = GiaTri::Thieu) use (&$requireRow, &$repo, &$d, &$fail, &$now, &$businessDate) {
        if (TuongThich::dung((!TuongThich::bang($kind_4, 'products')))) {
            return GiaTri::Thieu;
        }
        $product_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ThanhPham', (object) [
            'id' => $id,
        ]]));
        if (TuongThich::dung(TuongThich::lay($data_2, 'packaging'))) {
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($data_2, 'packaging'))]), 'sort', [function ($a = GiaTri::Thieu, $b = GiaTri::Thieu) {
                return TuongThich::toan('-', TuongThich::chuyen('Number', [(TuongThich::bang(TuongThich::lay($a, 'unitCode'), 'PALLET'))]), TuongThich::chuyen('Number', [(TuongThich::bang(TuongThich::lay($b, 'unitCode'), 'PALLET'))]));
            }])) as $_giaTri28) {
                $p_4 = $_giaTri28;
                $unit_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'DonViTinh', (object) [
                    'code' => TuongThich::lay($p_4, 'unitCode'),
                ]]));
                $factor = TuongThich::goi($d, 'positive', [TuongThich::lay($p_4, 'unitsPerPack'), 9]);
                if (TuongThich::dung((TuongThich::dung($_giaTri29 = (!TuongThich::bang(TuongThich::lay($unit_3, 'dimension'), 'COUNT'))) ? $_giaTri29 : TuongThich::toan('%', $factor, TuongThich::goi($d, 'ten', [9]))))) {
                    ($fail)(422, 'PACKAGING_INVALID', 'Quy cách chai/lon phải là số nguyên dương.');
                }
                TuongThich::goi(CacMoDun::lay('shared/product-packaging'), 'validatePackaging', [$product_2, TuongThich::lay($unit_3, 'code'), $factor, TuongThich::lay($p_4, 'cartonsPerPallet')]);
                $existing = TuongThich::goi($repo, 'one', [$c_4, 'QuyCachDongGoi', (object) [
                    'product_id' => $id,
                    'unit_id' => TuongThich::lay($unit_3, 'id'),
                    'revision' => TuongThich::lay($p_4, 'revision'),
                ]]);
                if (TuongThich::dung($existing)) {
                    if (TuongThich::dung((TuongThich::dung($_giaTri30 = (TuongThich::dung($_giaTri31 = (!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($existing, 'units_per_pack'), 9]), $factor))) ? $_giaTri31 : (!TuongThich::bang(TuongThich::lay($existing, 'effective_from'), TuongThich::lay($p_4, 'effectiveFrom'))))) ? $_giaTri30 : (TuongThich::dung($_giaTri32 = (!TuongThich::bang(TuongThich::lay($p_4, 'cartonsPerPallet'), GiaTri::Thieu))) ? (TuongThich::dung($_giaTri33 = (TuongThich::bang(TuongThich::lay($existing, 'cartons_per_pallet'), null))) ? $_giaTri33 : (!TuongThich::bang(TuongThich::chuyen('Number', [TuongThich::lay($existing, 'cartons_per_pallet')]), TuongThich::lay($p_4, 'cartonsPerPallet')))) : $_giaTri32)))) {
                        ($fail)(409, 'PACKAGING_IMMUTABLE', 'Quy cách đã lưu là bất biến; hãy thêm phiên bản mới.');
                    }
                    continue;
                }
                $effective = $p_4->effectiveFrom;
                $today = $businessDate();
                if ($effective < $today) {
                    $fail(422, 'PACKAGING_EFFECTIVE_DATE_PAST', 'Ngày hiệu lực của quy cách mới phải từ hôm nay (' . NgayGio::hienThi($today) . ') trở đi.');
                }
                $versions = ($repo->find)($c_4, 'QuyCachDongGoi', (object) [
                    'product_id' => $id, 'unit_id' => $unit_3->id,
                ]);
                foreach ($versions as $version) {
                    $revisionOrder = bccomp((string) $p_4->revision, (string) $version->revision, 0);
                    if ($revisionOrder > 0 && $effective < $version->effective_from) {
                        $fail(422, 'PACKAGING_EFFECTIVE_DATE_ORDER', 'Ngày hiệu lực phải từ ngày của phiên bản '
                            . $version->revision . ' (' . NgayGio::hienThi($version->effective_from) . ') trở đi.');
                    }
                    if ($revisionOrder < 0 && $effective > $version->effective_from) {
                        $fail(422, 'PACKAGING_EFFECTIVE_DATE_ORDER', 'Ngày hiệu lực không được sau ngày của phiên bản '
                            . $version->revision . ' (' . NgayGio::hienThi($version->effective_from) . ').');
                    }
                }
                $pallet = (object) [];
                if (TuongThich::dung((TuongThich::bang(TuongThich::lay($unit_3, 'code'), 'PALLET')))) {
                    if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($p_4, 'cartonsPerPallet')))) {
                        ($fail)(422, 'PALLET_CARTONS_REQUIRED', 'Cần cấu hình số thùng trên một pallet cho phiên bản mới.');
                    }
                    $cartonUnit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'DonViTinh', (object) [
                        'code' => 'CARTON',
                    ]]));
                    $carton = TuongThich::goi(TuongThich::goi(TuongThich::goi($repo, 'find', [$c_4, 'QuyCachDongGoi', (object) [
                        'product_id' => $id,
                        'unit_id' => TuongThich::lay($cartonUnit, 'id'),
                    ], (object) [
                        'order' => 'revision',
                    ]]), 'filter', [function ($r_2 = GiaTri::Thieu) use ($p_4) {
                        return TuongThich::toan('<=', TuongThich::lay($r_2, 'effective_from'), TuongThich::lay($p_4, 'effectiveFrom'));
                    }]), 'at', [TuongThich::am(1)]);
                    if (TuongThich::dung(!TuongThich::dung($carton))) {
                        ($fail)(422, 'CARTON_PACKAGING_REQUIRED', 'Cần lưu quy cách Thùng có hiệu lực trước khi tạo quy cách Pallet.');
                    }
                    TuongThich::goi(CacMoDun::lay('shared/product-packaging'), 'validatePackaging', [$product_2, TuongThich::lay($unit_3, 'code'), $factor, TuongThich::lay($p_4, 'cartonsPerPallet'), TuongThich::goi($d, 'positive', [TuongThich::lay($carton, 'units_per_pack'), 9])]);
                    ($pallet = (object) [
                        'cartons_per_pallet' => TuongThich::lay($p_4, 'cartonsPerPallet'),
                        'carton_factor_snapshot' => TuongThich::lay($carton, 'units_per_pack'),
                    ]);
                }
                TuongThich::goi($repo, 'insert', [$c_4, 'QuyCachDongGoi', (object) [
                    'product_id' => $id,
                    'unit_id' => TuongThich::lay($unit_3, 'id'),
                    'revision' => TuongThich::lay($p_4, 'revision'),
                    'units_per_pack' => TuongThich::lay($p_4, 'unitsPerPack'),
                    'effective_from' => TuongThich::lay($p_4, 'effectiveFrom'),
                    'created_by_id' => TuongThich::lay($principal, 'accountId'),
                    ...TuongThich::thuocTinh($pallet),
                ]]);
            }
        }
        if (TuongThich::dung(TuongThich::lay($data_2, 'salesPrices'))) {
            foreach (TuongThich::lap(TuongThich::lay($data_2, 'salesPrices')) as $_giaTri34) {
                $price = $_giaTri34;
                TuongThich::goi($d, 'parse', [TuongThich::lay($price, 'unitPrice')]);
                $product_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ThanhPham', (object) [
                    'id' => $id,
                ]]));
                $allowed = (TuongThich::dung($_giaTri35 = (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($price, 'unitId')]), TuongThich::chuyen('String', [TuongThich::lay($product_3, 'base_unit_id')])))) ? $_giaTri35 : TuongThich::lay(TuongThich::goi($repo, 'find', [$c_4, 'QuyCachDongGoi', (object) [
                    'product_id' => $id,
                    'unit_id' => TuongThich::lay($price, 'unitId'),
                ]]), 'length'));
                if (TuongThich::dung(!TuongThich::dung($allowed))) {
                    ($fail)(422, 'PRICE_UNIT_INVALID', 'Đơn vị giá phải thuộc SKU/quy cách.');
                }
                TuongThich::goi($repo, 'insert', [$c_4, 'GiaBanThanhPham', (object) [
                    'product_id' => $id,
                    'unit_id' => TuongThich::lay($price, 'unitId'),
                    'revision' => TuongThich::toan('+', TuongThich::goi($repo, 'latestPriceRevision', [$c_4, $id, TuongThich::lay($price, 'unitId')]), 1),
                    'unit_price' => TuongThich::lay($price, 'unitPrice'),
                    'effective_at' => ($now)(),
                    'created_by_id' => TuongThich::lay($principal, 'accountId'),
                ]]);
            }
        }
    };
    $mutate = function ($kind_5 = GiaTri::Thieu, $action = GiaTri::Thieu, $req_2 = GiaTri::Thieu) use (&$repo, &$context, &$requireRow, &$expectVersion, &$scope, &$expectState, &$now, &$fail, &$validate, &$extras, &$result_2) {
        $entity_3 = TuongThich::lay(TuongThich::lay($repo, 'entities'), $kind_5);
        $operation = TuongThich::toan('+', TuongThich::toan('+', $kind_5, '.'), $action);
        return TuongThich::goi($context, 'write', [$req_2, $operation, function ($c_5 = GiaTri::Thieu) use (&$req_2, &$action, &$requireRow, &$repo, &$entity_3, &$expectVersion, &$scope, &$expectState, &$now, &$kind_5, &$fail, &$validate, &$extras, &$operation, &$result_2) {
            $before_2 = GiaTri::Thieu;
            $id_2 = TuongThich::lay(TuongThich::lay($req_2, 'params'), 'id');
            $productLot = $kind_5 === 'productLots';
            $body = TuongThich::lay($req_2, 'body');
            if ($productLot && ($action === 'create' || ($action === 'update' && isset($body->code)))) {
                ($repo->lockProductLotCodes)($c_5);
            }
            if (TuongThich::dung((!TuongThich::bang($action, 'create')))) {
                ($before_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, TuongThich::lay($entity_3, 'table'), (object) [
                    'id' => $id_2,
                ], (object) [
                    'lock' => true,
                ]])));
                ($expectVersion)($before_2, TuongThich::lay(TuongThich::lay($req_2, 'body'), 'expectedVersion'));
                if (TuongThich::dung(TuongThich::lay($entity_3, 'scoped'))) {
                    ($scope)(TuongThich::lay($req_2, 'principal'), $id_2);
                }
            }
            if (TuongThich::dung((TuongThich::bang($action, 'lock')))) {
                ($expectState)($before_2, TuongThich::mang(['ACTIVE']));
                TuongThich::goi($repo, 'update', [$c_5, TuongThich::lay($entity_3, 'table'), (object) [
                    'id' => $id_2,
                ], (object) [
                    'status' => 'LOCKED',
                    'version' => TuongThich::toan('+', TuongThich::chuyen('Number', [TuongThich::lay($before_2, 'version')]), 1),
                    'updated_at' => ($now)(),
                ]]);
            } else {
                if (TuongThich::dung((TuongThich::bang($action, 'unlock')))) {
                    ($expectState)($before_2, TuongThich::mang(['LOCKED']));
                    TuongThich::goi($repo, 'update', [$c_5, TuongThich::lay($entity_3, 'table'), (object) [
                        'id' => $id_2,
                    ], (object) [
                        'status' => 'ACTIVE',
                        'version' => TuongThich::toan('+', TuongThich::chuyen('Number', [TuongThich::lay($before_2, 'version')]), 1),
                        'updated_at' => ($now)(),
                    ]]);
                } else {
                    if (TuongThich::dung($before_2)) {
                        ($expectState)($before_2, TuongThich::mang(['ACTIVE']));
                    }
                    $data_3 = (object) [
                        ...TuongThich::thuocTinh(TuongThich::lay($req_2, 'body')),
                    ];
                    if (TuongThich::dung((TuongThich::bang($kind_5, 'materialLots')))) {
                        if (TuongThich::dung((TuongThich::dung($_giaTri36 = (TuongThich::dung($_giaTri37 = $before_2) ? (!TuongThich::bang(TuongThich::lay($data_3, 'itemId'), GiaTri::Thieu)) : $_giaTri37)) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($data_3, 'itemId')]), TuongThich::chuyen('String', [TuongThich::lay($before_2, 'material_id')]))) : $_giaTri36))) {
                            ($fail)(409, 'MATERIAL_LOT_IMMUTABLE', 'Một lô chỉ thuộc một nguyên liệu và không được đổi nguyên liệu sau khi tạo.');
                        }
                        if (TuongThich::dung((TuongThich::dung($_giaTri38 = (TuongThich::dung($_giaTri39 = $before_2) ? (!TuongThich::bang(TuongThich::lay($data_3, 'code'), GiaTri::Thieu)) : $_giaTri39)) ? (!TuongThich::bang(TuongThich::lay($data_3, 'code'), TuongThich::lay($before_2, 'code'))) : $_giaTri38))) {
                            ($fail)(409, 'MATERIAL_LOT_CODE_IMMUTABLE', 'Mã lô được tạo theo nguyên liệu và không được sửa.');
                        }
                        if (TuongThich::dung(!TuongThich::dung($before_2))) {
                            $material = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'NguyenLieu', (object) [
                                'id' => TuongThich::lay($data_3, 'itemId'),
                            ]]));
                            TuongThich::gan($data_3, 'code', TuongThich::goi(CacMoDun::lay('modules/warehouse/material-lot-codes'), 'next', [$c_5, $material]));
                        }
                    }
                    if ($productLot && $action === 'create') {
                        $product = ($requireRow)(($repo->one)($c_5, 'ThanhPham', (object) ['id' => $data_3->itemId]));
                        $data_3->code ??= ($repo->nextProductLotCode)($c_5, $product);
                        $data_3->expiresOn ??= TuongThich::goi(CacMoDun::lay('shared/lot-expiry'), 'defaultExpiry', [
                            $data_3->manufacturedOn, (int) $product->shelf_life_days,
                        ]);
                    }
                    ($validate)($c_5, $kind_5, $data_3, $before_2);
                    if (TuongThich::dung($before_2)) {
                        $immutable = (TuongThich::dung(TuongThich::goi($kind_5, 'endsWith', ['Lots'])) ? TuongThich::mang($productLot
                            ? ['code', 'itemId', 'manufacturedOn', 'expiresOn', 'packagingVersionId']
                            : ['itemId', 'manufacturedOn', 'expiresOn', 'packagingVersionId']) : TuongThich::mang(['baseUnitId', 'containerType', 'volumeMl']));
                        if (TuongThich::dung((TuongThich::dung($_giaTri42 = TuongThich::goi($immutable, 'some', [function ($k = GiaTri::Thieu) use (&$data_3, &$before_2, &$entity_3) {
                            if ($k === 'volumeMl' && isset($data_3->volumeMl)) {
                                return !TuongThich::bang(
                                    SoThapPhan::parse($data_3->volumeMl),
                                    SoThapPhan::parse((string) $before_2->volume_ml),
                                );
                            }
                            return (TuongThich::dung($_giaTri43 = (!TuongThich::bang(TuongThich::lay($data_3, $k), GiaTri::Thieu))) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($data_3, $k)]), TuongThich::chuyen('String', [TuongThich::lay($before_2, TuongThich::lay(TuongThich::lay($entity_3, 'fields'), $k))]))) : $_giaTri43);
                        }])) ? TuongThich::goi($repo, 'used', [$c_5, $entity_3, TuongThich::lay($before_2, 'id')]) : $_giaTri42))) {
                            ($fail)(409, 'HISTORY_IMMUTABLE', 'Không sửa định danh/quy đổi đã phát sinh lịch sử.');
                        }
                    }
                    if ($productLot && isset($data_3->code)
                        && ($action === 'create' || $data_3->code !== $before_2->code)
                        && ($repo->productLotCodeExists)($c_5, $data_3->code, $action === 'update' ? (string) $id_2 : null)) {
                        ($fail)(409, 'DUPLICATE_CODE', 'Mã lô thành phẩm đã tồn tại.');
                    }
                    $values = TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [TuongThich::lay($entity_3, 'fields')]), 'filter', [function ($_giaTri44 = GiaTri::Thieu) use (&$data_3) {
                        $_giaTri45 = $_giaTri44;
                        $key_2 = TuongThich::lay($_giaTri45, 0);
                        return (TuongThich::dung($_giaTri46 = (!TuongThich::bang($key_2, 'status'))) ? (!TuongThich::bang(TuongThich::lay($data_3, $key_2), GiaTri::Thieu)) : $_giaTri46);
                    }]), 'map', [function ($_giaTri47 = GiaTri::Thieu) use (&$data_3) {
                        $_giaTri48 = $_giaTri47;
                        $key_3 = TuongThich::lay($_giaTri48, 0);
                        $col = TuongThich::lay($_giaTri48, 1);
                        return TuongThich::mang([$col, (TuongThich::dung((TuongThich::bang(TuongThich::kieu(TuongThich::lay($data_3, $key_3)), 'string'))) ? TuongThich::goi(TuongThich::lay($data_3, $key_3), 'trim', []) : TuongThich::lay($data_3, $key_3))]);
                    }])]);
                    if (TuongThich::dung((TuongThich::bang($action, 'create')))) {
                        ($id_2 = TuongThich::goi($repo, 'insert', [$c_5, TuongThich::lay($entity_3, 'table'), (object) [
                            ...TuongThich::thuocTinh($values),
                            'created_by_id' => TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'accountId'),
                        ]]));
                        if (TuongThich::dung(TuongThich::lay($entity_3, 'scoped'))) {
                            TuongThich::goi($repo, 'grantWarehouseScope', [
                                $c_5, TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'accountId'), $id_2,
                            ]);
                        }
                    } else {
                        TuongThich::goi($repo, 'update', [$c_5, TuongThich::lay($entity_3, 'table'), (object) [
                            'id' => $id_2,
                        ], (object) [
                            ...TuongThich::thuocTinh($values),
                            'version' => TuongThich::toan('+', TuongThich::chuyen('Number', [TuongThich::lay($before_2, 'version')]), 1),
                            'updated_at' => ($now)(),
                        ]]);
                    }
                    ($extras)($c_5, $kind_5, $id_2, $data_3, TuongThich::lay($req_2, 'principal'));
                }
            }
            $after = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, TuongThich::lay($entity_3, 'table'), (object) [
                'id' => $id_2,
            ]]));
            TuongThich::goi($repo, 'audit', [$c_5, TuongThich::lay($req_2, 'principal'), $operation, TuongThich::lay($entity_3, 'table'), $id_2, $before_2, $after, TuongThich::lay($req_2, 'correlationId')]);
            return ($result_2)($c_5, $kind_5, $after);
        }, (TuongThich::dung((TuongThich::bang($action, 'create'))) ? 201 : 200)]);
    };
    $locations = function ($req_3 = GiaTri::Thieu) use (&$scope, &$context, &$repo, &$d, &$fail, &$serialize) {
        ($scope)(TuongThich::lay($req_3, 'principal'), TuongThich::lay(TuongThich::lay($req_3, 'params'), 'id'));
        return TuongThich::goi($context, 'read', [function ($c_6 = GiaTri::Thieu) use (&$repo, &$req_3, &$d, &$fail, &$serialize) {
            $data_4 = TuongThich::mang([]);
            $retired = new TapGiaTri(TuongThich::goi(TuongThich::goi($repo, 'find', [$c_6, 'PhieuChuyenViTri', (object) [
                'warehouse_id' => TuongThich::lay(TuongThich::lay($req_3, 'params'), 'id'),
            ]]), 'map', [function ($r_3 = GiaTri::Thieu) {
                return TuongThich::chuyen('String', [TuongThich::lay($r_3, 'source_location_id')]);
            }]));
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_6, 'ViTriLuuKho', (object) [
                'warehouse_id' => TuongThich::lay(TuongThich::lay($req_3, 'params'), 'id'),
            ]])) as $_giaTri49) {
                $r_4 = $_giaTri49;
                $occupied = TuongThich::goi($repo, 'occupancy', [$c_6, TuongThich::lay($r_4, 'warehouse_id'), TuongThich::lay($r_4, 'id')]);
                $remaining = TuongThich::toan('-', TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($r_4, 'capacity')]), TuongThich::goi($d, 'ten', [9])), $occupied);
                if (TuongThich::dung(TuongThich::toan('<', $remaining, SoNguyenLon::tao('0')))) {
                    ($fail)(409, 'CAPACITY_INCONSISTENT', 'Vị trí đang vượt sức chứa, cần đối soát.');
                }
                TuongThich::goi($data_4, 'push', [(object) [
                    ...TuongThich::thuocTinh(($serialize)($r_4, TuongThich::lay(TuongThich::lay($repo, 'entities'), 'locations'))),
                    'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($r_4, 'warehouse_id')]),
                    'retired' => TuongThich::goi($retired, 'has', [TuongThich::chuyen('String', [TuongThich::lay($r_4, 'id')])]),
                    'occupiedCapacity' => TuongThich::goi($d, 'format', [$occupied, 15]),
                    'heldCapacity' => '0.000000000000000',
                    'remainingCapacity' => TuongThich::goi($d, 'format', [$remaining, 15]),
                ]]);
            }
            return (object) [
                'data' => $data_4,
            ];
        }]);
    };
    $createLocation = function ($req_4 = GiaTri::Thieu) use (&$scope, &$context, &$requireRow, &$repo, &$fail, &$validate, &$serialize, &$d) {
        ($scope)(TuongThich::lay($req_4, 'principal'), TuongThich::lay(TuongThich::lay($req_4, 'params'), 'id'));
        return TuongThich::goi($context, 'write', [$req_4, 'warehouses.createLocation', function ($c_7 = GiaTri::Thieu) use (&$scope, &$req_4, &$requireRow, &$repo, &$fail, &$validate, &$serialize, &$d) {
            ($scope)(TuongThich::lay($req_4, 'principal'), TuongThich::lay(TuongThich::lay($req_4, 'params'), 'id'));
            $warehouse = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'Kho', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_4, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($warehouse, 'status'), 'ACTIVE')))) {
                ($fail)(409, 'WAREHOUSE_LOCKED', 'Kho đã khóa.');
            }
            ($validate)($c_7, 'locations', TuongThich::lay($req_4, 'body'));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($req_4, 'body'), 'capacityUnitId')]), TuongThich::chuyen('String', [TuongThich::lay($warehouse, 'capacity_unit_id')]))))) {
                ($fail)(422, 'CAPACITY_UNIT_MISMATCH', 'Vị trí và kho phải cùng đơn vị sức chứa.');
            }
            $values_2 = TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [TuongThich::lay(TuongThich::lay(TuongThich::lay($repo, 'entities'), 'locations'), 'fields')]), 'filter', [function ($_giaTri50 = GiaTri::Thieu) use (&$req_4) {
                $_giaTri51 = $_giaTri50;
                $k_2 = TuongThich::lay($_giaTri51, 0);
                return (TuongThich::dung($_giaTri52 = (!TuongThich::bang($k_2, 'status'))) ? (!TuongThich::bang(TuongThich::lay(TuongThich::lay($req_4, 'body'), $k_2), GiaTri::Thieu)) : $_giaTri52);
            }]), 'map', [function ($_giaTri53 = GiaTri::Thieu) use (&$req_4) {
                $_giaTri54 = $_giaTri53;
                $k_3 = TuongThich::lay($_giaTri54, 0);
                $col_2 = TuongThich::lay($_giaTri54, 1);
                return TuongThich::mang([$col_2, TuongThich::lay(TuongThich::lay($req_4, 'body'), $k_3)]);
            }])]);
            $id_3 = TuongThich::goi($repo, 'insert', [$c_7, 'ViTriLuuKho', (object) [
                ...TuongThich::thuocTinh($values_2),
                'warehouse_id' => TuongThich::lay($warehouse, 'id'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_4, 'principal'), 'accountId'),
            ]]);
            $after_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'ViTriLuuKho', (object) [
                'id' => $id_3,
            ]]));
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_4, 'principal'), 'warehouses.createLocation', 'ViTriLuuKho', $id_3, null, $after_2, TuongThich::lay($req_4, 'correlationId')]);
            return (object) [
                ...TuongThich::thuocTinh(($serialize)($after_2, TuongThich::lay(TuongThich::lay($repo, 'entities'), 'locations'))),
                'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($warehouse, 'id')]),
                'occupiedCapacity' => '0.000000000000000',
                'heldCapacity' => '0.000000000000000',
                'remainingCapacity' => TuongThich::goi($d, 'format', [TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($after_2, 'capacity')]), TuongThich::goi($d, 'ten', [9])), 15]),
            ];
        }, 201]);
    };
    $read = function ($kind_6 = GiaTri::Thieu, $req_5 = GiaTri::Thieu) use (&$repo, &$scope, &$context, &$result_2, &$requireRow) {
        if (TuongThich::dung(TuongThich::lay(TuongThich::lay(TuongThich::lay($repo, 'entities'), $kind_6), 'scoped'))) {
            ($scope)(TuongThich::lay($req_5, 'principal'), TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'));
        }
        return TuongThich::goi($context, 'read', [function ($c_8 = GiaTri::Thieu) use (&$result_2, &$kind_6, &$requireRow, &$repo, &$req_5) {
            $entity = TuongThich::lay($repo->entities, $kind_6);
            $id = (string) TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id');
            $row = ($requireRow)(($repo->one)($c_8, $entity->table, (object) ['id' => $id]));
            $record = ($result_2)($c_8, $kind_6, $row);
            if ($kind_6 === 'productLots') {
                $record->hasHistory = ($repo->used)($c_8, $entity, $id, false);
            }
            return $record;
        }]);
    };
    $updateLocation = function ($req_6 = GiaTri::Thieu) use (&$context, &$scope, &$requireRow, &$repo, &$expectState, &$expectVersion, &$fail, &$validate, &$now, &$serialize, &$d) {
        return TuongThich::goi($context, 'write', [$req_6, 'warehouses.updateLocation', function ($c_9 = GiaTri::Thieu) use (&$scope, &$req_6, &$requireRow, &$repo, &$expectState, &$expectVersion, &$fail, &$validate, &$now, &$serialize, &$d) {
            ($scope)(TuongThich::lay($req_6, 'principal'), TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'));
            $warehouse_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_9, 'Kho', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            $before_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_9, 'ViTriLuuKho', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'locationId'),
                'warehouse_id' => TuongThich::lay($warehouse_2, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($warehouse_2, TuongThich::mang(['ACTIVE']));
            ($expectVersion)($before_3, TuongThich::lay(TuongThich::lay($req_6, 'body'), 'expectedVersion'));
            ($expectState)($before_3, TuongThich::mang(['ACTIVE']));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'status'), GiaTri::Thieu)))) {
                ($fail)(422, 'LOCATION_STATUS_COMMAND_REQUIRED', 'Dùng thao tác Khóa hoặc Mở khóa để đổi trạng thái vị trí.');
            }
            ($validate)($c_9, 'locations', TuongThich::lay($req_6, 'body'), $before_3);
            TuongThich::goi(CacMoDun::lay('modules/stocktake/lifecycle'), 'recover', [$c_9, $req_6, TuongThich::lay($warehouse_2, 'id')]);
            if (TuongThich::dung(TuongThich::goi($repo, 'one', [$c_9, 'KhoaViTriKiemKe', (object) [
                'location_id' => TuongThich::lay($before_3, 'id'),
            ]]))) {
                ($fail)(409, 'STOCKTAKE_LOCKED', 'Chưa được sửa vị trí trong phạm vi đang kiểm kê.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri55 = (!TuongThich::bang(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'storageRule'), GiaTri::Thieu))) ? TuongThich::goi(TuongThich::goi($repo, 'storedConditions', [$c_9, TuongThich::lay($before_3, 'id')]), 'some', [function ($m = GiaTri::Thieu) use (&$req_6) {
                return (TuongThich::dung($_giaTri56 = TuongThich::goi(TuongThich::lay($m, 'storage_condition'), 'trim', [], true)) ? (!TuongThich::bang(TuongThich::goi(TuongThich::goi(TuongThich::lay($m, 'storage_condition'), 'trim', []), 'toUpperCase', []), TuongThich::goi(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'storageRule'), 'trim', []), 'toUpperCase', []))) : $_giaTri56);
            }]) : $_giaTri55))) {
                ($fail)(422, 'STORAGE_CONDITION_MISMATCH', 'Điều kiện mới không phù hợp nguyên liệu đang lưu tại vị trí.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri57 = TuongThich::lay(TuongThich::lay($req_6, 'body'), 'capacityUnitId')) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($req_6, 'body'), 'capacityUnitId')]), TuongThich::chuyen('String', [TuongThich::lay($warehouse_2, 'capacity_unit_id')]))) : $_giaTri57))) {
                ($fail)(422, 'CAPACITY_UNIT_MISMATCH', 'Vị trí và kho phải cùng đơn vị sức chứa.');
            }
            $values_3 = TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [TuongThich::lay(TuongThich::lay(TuongThich::lay($repo, 'entities'), 'locations'), 'fields')]), 'filter', [function ($_giaTri58 = GiaTri::Thieu) use (&$req_6) {
                $_giaTri59 = $_giaTri58;
                $k_4 = TuongThich::lay($_giaTri59, 0);
                return (TuongThich::dung($_giaTri60 = (!TuongThich::bang($k_4, 'status'))) ? (!TuongThich::bang(TuongThich::lay(TuongThich::lay($req_6, 'body'), $k_4), GiaTri::Thieu)) : $_giaTri60);
            }]), 'map', [function ($_giaTri61 = GiaTri::Thieu) use (&$req_6) {
                $_giaTri62 = $_giaTri61;
                $k_5 = TuongThich::lay($_giaTri62, 0);
                $col_3 = TuongThich::lay($_giaTri62, 1);
                return TuongThich::mang([$col_3, TuongThich::lay(TuongThich::lay($req_6, 'body'), $k_5)]);
            }])]);
            TuongThich::goi($repo, 'update', [$c_9, 'ViTriLuuKho', (object) [
                'id' => TuongThich::lay($before_3, 'id'),
            ], (object) [
                ...TuongThich::thuocTinh($values_3),
                'version' => TuongThich::toan('+', TuongThich::lay($before_3, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_3 = TuongThich::goi($repo, 'one', [$c_9, 'ViTriLuuKho', (object) [
                'id' => TuongThich::lay($before_3, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_9, TuongThich::lay($req_6, 'principal'), 'warehouses.updateLocation', 'ViTriLuuKho', TuongThich::lay($before_3, 'id'), $before_3, $after_3, TuongThich::lay($req_6, 'correlationId')]);
            $occupied_2 = TuongThich::goi($repo, 'occupancy', [$c_9, TuongThich::lay($warehouse_2, 'id'), TuongThich::lay($after_3, 'id')]);
            return (object) [
                ...TuongThich::thuocTinh(($serialize)($after_3, TuongThich::lay(TuongThich::lay($repo, 'entities'), 'locations'))),
                'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($warehouse_2, 'id')]),
                'occupiedCapacity' => TuongThich::goi($d, 'format', [$occupied_2, 15]),
                'heldCapacity' => '0.000000000000000',
                'remainingCapacity' => TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($after_3, 'capacity')]), TuongThich::goi($d, 'ten', [9])), $occupied_2), 15]),
            ];
        }]);
    };
    $locationCommand = function ($action_2 = GiaTri::Thieu, $req_7 = GiaTri::Thieu) use (&$context, &$fail, &$scope, &$requireRow, &$repo, &$expectState, &$expectVersion, &$now, &$serialize, &$d) {
        return TuongThich::goi($context, 'write', [$req_7, TuongThich::toan('+', TuongThich::toan('+', 'warehouses.', $action_2), 'Location'), function ($c_10 = GiaTri::Thieu) use (&$action_2, &$fail, &$scope, &$req_7, &$requireRow, &$repo, &$expectState, &$expectVersion, &$now, &$serialize, &$d) {
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['lock', 'unlock']), 'includes', [$action_2])))) {
                ($fail)(422, 'INVALID_OPERATION', 'Thao tác vị trí không hợp lệ.');
            }
            ($scope)(TuongThich::lay($req_7, 'principal'), TuongThich::lay(TuongThich::lay($req_7, 'params'), 'id'));
            $warehouse_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'Kho', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_7, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($warehouse_3, TuongThich::mang(['ACTIVE']));
            $before_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'ViTriLuuKho', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_7, 'params'), 'locationId'),
                'warehouse_id' => TuongThich::lay($warehouse_3, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($before_4, TuongThich::lay(TuongThich::lay($req_7, 'body'), 'expectedVersion'));
            ($expectState)($before_4, TuongThich::mang([(TuongThich::dung((TuongThich::bang($action_2, 'lock'))) ? 'ACTIVE' : 'LOCKED')]));
            TuongThich::goi(CacMoDun::lay('modules/stocktake/lifecycle'), 'recover', [$c_10, $req_7, TuongThich::lay($warehouse_3, 'id')]);
            if (TuongThich::dung(TuongThich::goi($repo, 'one', [$c_10, 'KhoaViTriKiemKe', (object) [
                'location_id' => TuongThich::lay($before_4, 'id'),
            ], (object) [
                'lock' => true,
            ]]))) {
                ($fail)(409, 'STOCKTAKE_LOCKED', 'Chưa được đổi trạng thái vị trí trong phạm vi đang kiểm kê.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri63 = (TuongThich::bang($action_2, 'unlock'))) ? TuongThich::goi($repo, 'one', [$c_10, 'PhieuChuyenViTri', (object) [
                'source_location_id' => TuongThich::lay($before_4, 'id'),
                'status' => 'HOAN_THANH',
            ]]) : $_giaTri63))) {
                ($fail)(409, 'LOCATION_RETIRED', 'Vị trí cũ đã ngưng sử dụng sau chuyển tồn; giữ khóa để bảo toàn lịch sử.');
            }
            TuongThich::goi($repo, 'update', [$c_10, 'ViTriLuuKho', (object) [
                'id' => TuongThich::lay($before_4, 'id'),
            ], (object) [
                'status' => (TuongThich::dung((TuongThich::bang($action_2, 'lock'))) ? 'LOCKED' : 'ACTIVE'),
                'version' => TuongThich::toan('+', TuongThich::lay($before_4, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_4 = TuongThich::goi($repo, 'one', [$c_10, 'ViTriLuuKho', (object) [
                'id' => TuongThich::lay($before_4, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_10, TuongThich::lay($req_7, 'principal'), TuongThich::toan('+', TuongThich::toan('+', 'warehouses.', $action_2), 'Location'), 'ViTriLuuKho', TuongThich::lay($before_4, 'id'), $before_4, $after_4, TuongThich::lay($req_7, 'correlationId')]);
            $occupied_3 = TuongThich::goi($repo, 'occupancy', [$c_10, TuongThich::lay($warehouse_3, 'id'), TuongThich::lay($after_4, 'id')]);
            return (object) [
                ...TuongThich::thuocTinh(($serialize)($after_4, TuongThich::lay(TuongThich::lay($repo, 'entities'), 'locations'))),
                'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($warehouse_3, 'id')]),
                'occupiedCapacity' => TuongThich::goi($d, 'format', [$occupied_3, 15]),
                'heldCapacity' => '0.000000000000000',
                'remainingCapacity' => TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($after_4, 'capacity')]), TuongThich::goi($d, 'ten', [9])), $occupied_3), 15]),
            ];
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'mutate' => $mutate,
        'locations' => $locations,
        'createLocation' => $createLocation,
        'updateLocation' => $updateLocation,
        'locationCommand' => $locationCommand,
    ];
};
$repo = CacMoDun::lay('modules/warehouse/repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri64 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri64, 'fail');
$requireRow = TuongThich::lay($_giaTri64, 'requireRow');
$expectVersion = TuongThich::lay($_giaTri64, 'expectVersion');
$expectState = TuongThich::lay($_giaTri64, 'expectState');
$scope = TuongThich::lay($_giaTri64, 'scope');
$businessDate = TuongThich::lay($_giaTri64, 'businessDate');
$now = TuongThich::lay($_giaTri64, 'now');
return (object) [
    'createWarehouseService' => $createWarehouseService,
    'serialize' => $serialize,
];
