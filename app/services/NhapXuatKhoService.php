<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/inventory/service.js.
$receiptConfig = function ($row = GiaTri::Thieu) use (&$receiptKinds) {
    if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($row, 'kind'), 'REJECTED')))) {
        return TuongThich::lay($receiptKinds, TuongThich::lay($row, 'kind'));
    }
    return TuongThich::lay($receiptKinds, TuongThich::lay((object) [
    'MATERIAL' => 'MATERIAL',
    'PRODUCT' => 'FINISHED',
    'RETURN' => 'RETURN',
], TuongThich::lay($row, 'source_qc_type')));
};
$createInventoryService = function ($context = GiaTri::Thieu) use (&$repo, &$docs, &$scope, &$fail, &$requireRow, &$expectState, &$businessDate, &$receiptConfig, &$qc, &$d, &$stock, &$now, &$progress, &$expectVersion, &$policy) {
    $allowedKinds = function ($family = GiaTri::Thieu, $req = GiaTri::Thieu) {
        $p = TuongThich::lay(TuongThich::lay($req, 'principal'), 'permissions');
        if (TuongThich::dung((TuongThich::dung($_giaTri1 = (TuongThich::dung($_giaTri2 = TuongThich::goi($p, 'includes', [TuongThich::toan('+', $family, '.read')])) ? $_giaTri2 : TuongThich::goi($p, 'includes', [TuongThich::toan('+', $family, '.allocate')]))) ? $_giaTri1 : TuongThich::goi($p, 'includes', [TuongThich::toan('+', $family, '.confirmAllocation')])))) {
            return (TuongThich::dung((TuongThich::bang($family, 'receipts'))) ? TuongThich::mang(['MATERIAL', 'FINISHED', 'RETURN', 'REJECTED']) : TuongThich::mang(['MATERIAL', 'SALE']));
        }
        return TuongThich::goi(TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [(TuongThich::dung((TuongThich::bang($family, 'receipts'))) ? (object) [
            'MATERIAL' => 'receipts.postMaterial',
            'FINISHED' => 'receipts.postProduct',
            'RETURN' => 'receipts.postReturn',
            'REJECTED' => 'dispositions.execute',
        ] : (object) [
            'MATERIAL' => 'issues.postMaterial',
            'SALE' => 'issues.postSale',
        ])]), 'filter', [function ($_giaTri3 = GiaTri::Thieu) use (&$p) {
            $_giaTri4 = $_giaTri3;
            $permission = TuongThich::lay($_giaTri4, 1);
            return TuongThich::goi($p, 'includes', [$permission]);
        }]), 'map', [function ($_giaTri5 = GiaTri::Thieu) {
            $_giaTri6 = $_giaTri5;
            $kind = TuongThich::lay($_giaTri6, 0);
            return $kind;
        }]);
    };
    $allowedKindsGoc = $allowedKinds;
    $allowedKinds = function ($family = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$allowedKindsGoc) {
        $kinds = ($allowedKindsGoc)($family, $req);
        // Tiếp nhận hàng lỗi do nhân viên kho được giao ghi sổ (receipts.postReturn) — 01/12/2026.
        if ($family === 'receipts' && TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req, 'principal'), 'permissions'), 'includes', ['receipts.postReturn']))
            && !TuongThich::dung(TuongThich::goi($kinds, 'includes', ['REJECTED']))) {
            TuongThich::goi($kinds, 'push', ['REJECTED']);
        }
        return $kinds;
    };
    $lines = function ($c = GiaTri::Thieu, $family_2 = GiaTri::Thieu, $row_2 = GiaTri::Thieu) use (&$repo, &$docs) {
        return TuongThich::goi($repo, 'find', [$c, TuongThich::lay(TuongThich::lay($docs, $family_2), 'line'), (object) [
            TuongThich::lay(TuongThich::lay($docs, $family_2), 'fk') => TuongThich::lay($row_2, 'id'),
            'generation' => TuongThich::lay($row_2, 'allocation_generation'),
        ]]);
    };
    $assertReadable = function ($c_2 = GiaTri::Thieu, $family_3 = GiaTri::Thieu, $row_3 = GiaTri::Thieu, $req_2 = GiaTri::Thieu) use (&$scope, &$allowedKinds, &$fail) {
        ($scope)(TuongThich::lay($req_2, 'principal'), TuongThich::lay($row_3, 'warehouse_id'));
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(($allowedKinds)($family_3, $req_2), 'includes', [TuongThich::lay($row_3, 'kind')])))) {
            ($fail)(403, 'DOCUMENT_KIND_FORBIDDEN', 'Không có quyền đọc loại chứng từ này.');
        }
        if (TuongThich::dung((TuongThich::dung($_giaTri7 = (TuongThich::dung($_giaTri8 = (TuongThich::dung($_giaTri9 = (TuongThich::bang($family_3, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_3, 'kind'), 'MATERIAL')) : $_giaTri9)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'permissions'), 'includes', ['issues.allocate'])) : $_giaTri8)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'permissions'), 'includes', ['issues.confirmAllocation'])) : $_giaTri7))) {
            if (TuongThich::dung(TuongThich::goi(TuongThich::mang(['NHAP', 'DA_PHAN_BO']), 'includes', [TuongThich::lay($row_3, 'status')]))) {
                ($fail)(404, 'NOT_FOUND', 'Không tìm thấy phiếu đã gửi trong phạm vi truy cập.');
            }
            TuongThich::goi(CacMoDun::lay('modules/production/assignment-repository'), 'assertAssignment', [$c_2, TuongThich::lay($row_3, 'material_request_id'), TuongThich::lay($row_3, 'warehouse_id'), TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'accountId')]);
        }
        if ($lopPC = PhanCongNhapKho::lop((string) $family_3, (string) TuongThich::lay($row_3, 'kind'))) {
            $lopPC::kiemTraNhanVien($c_2, $row_3, TuongThich::lay($req_2, 'principal'));
        }
    };
    $result = function ($c_3 = GiaTri::Thieu, $family_4 = GiaTri::Thieu, $row_4 = GiaTri::Thieu, $req_3 = GiaTri::Thieu) use (&$assertReadable, &$repo, &$lines) {
        ($assertReadable)($c_3, $family_4, $row_4, $req_3);
        $status = TuongThich::lay($row_4, 'status');
        $expires = TuongThich::lay($row_4, 'expires_at');
        if ($family_4 === 'issues' && $status === 'DA_XAC_NHAN' && is_string($expires)
            && new \DateTimeImmutable($expires) <= new \DateTimeImmutable()) {
            $status = 'HET_HAN';
        }
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row_4, 'id')]),
            'code' => TuongThich::lay($row_4, 'code'),
            'kind' => TuongThich::lay($row_4, 'kind'),
            'sourceQcType' => TuongThich::lay($row_4, 'source_qc_type'),
            'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($row_4, 'warehouse_id')]),
            'warehouseName' => TuongThich::lay(TuongThich::goi($repo, 'one', [$c_3, 'Kho', (object) [
                'id' => TuongThich::lay($row_4, 'warehouse_id'),
            ]]), 'name'),
            'status' => $status,
            'version' => TuongThich::lay($row_4, 'version'),
            'allocationVersion' => TuongThich::lay($row_4, 'allocation_generation'),
            'coordinatorId' => TuongThich::chuyen('String', [TuongThich::lay($row_4, 'created_by_id')]),
            'postedAt' => (TuongThich::dung(TuongThich::lay($row_4, 'posted_at')) ? TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($row_4, 'posted_at')]), 'replace', [' ', 'T']), 'Z') : null),
            'onHandChanged' => (TuongThich::bang(TuongThich::lay($row_4, 'status'), 'HOAN_THANH')),
            'capacitySnapshot' => TuongThich::lay($row_4, 'capacity_snapshot'),
            ...(($family_4 === 'receipts' && in_array((string) TuongThich::lay($row_4, 'kind'), [PhanCongNhapKho::LOAI, PhanCongNhapHangTra::LOAI, PhanCongNhapHangLoi::LOAI, PhanCongNhapNguyenLieu::LOAI], true)) ? (static function (array $staff): array {
                return [
                    'staffIds' => array_column($staff, 'id'),
                    'assignedStaffNames' => $staff === [] ? 'Chưa phân công (mọi nhân viên của kho)' : implode(', ', array_column($staff, 'name')),
                ];
            })(PhanCongNhapKho::danhSach($c_3, TuongThich::lay($row_4, 'id'))) : []),
            ...(($family_4 === 'issues' && (string) TuongThich::lay($row_4, 'kind') === PhanCongXuatBan::LOAI) ? (static function (array $staff): array {
                return [
                    'staffIds' => array_column($staff, 'id'),
                    'deliveryStaffNames' => $staff === [] ? 'Chưa chọn' : implode(', ', array_column($staff, 'name')),
                ];
            })(PhanCongXuatBan::danhSach($c_3, TuongThich::lay($row_4, 'id'))) : []),
            'expiresAt' => (TuongThich::dung(TuongThich::lay($row_4, 'expires_at')) ? TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($row_4, 'expires_at')]), 'replace', [' ', 'T']), 'Z') : null),
            'sourceId' => (TuongThich::dung(TuongThich::lay($row_4, 'order_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row_4, 'order_id')]) : (TuongThich::dung(TuongThich::lay($row_4, 'material_request_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row_4, 'material_request_id')]) : GiaTri::Thieu)),
            ...(($family_4 === 'issues' && TuongThich::dung(TuongThich::lay($row_4, 'order_id'))) ? (static function (mixed $don): array {
                return $don instanceof \stdClass ? ['sourceCode' => TuongThich::lay($don, 'code')] : [];
            })(TuongThich::goi($repo, 'one', [$c_3, 'DonHang', (object) ['id' => TuongThich::lay($row_4, 'order_id')]])) : []),
            'lines' => TuongThich::goi(TuongThich::goi(CacMoDun::lay('shared/reference-names'), 'describeRows', [$c_3, TuongThich::goi(($lines)($c_3, $family_4, $row_4), 'map', [function ($l = GiaTri::Thieu) use (&$row_4) {
                return (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                    'sourceLineId' => (TuongThich::dung(TuongThich::lay($l, 'order_line_id')) ? TuongThich::chuyen('String', [TuongThich::lay($l, 'order_line_id')]) : (TuongThich::dung(TuongThich::lay($l, 'material_request_line_id')) ? TuongThich::chuyen('String', [TuongThich::lay($l, 'material_request_line_id')]) : GiaTri::Thieu)),
                    'qcLineId' => (TuongThich::dung(TuongThich::lay($l, 'material_qc_line_id')) ? TuongThich::chuyen('String', [TuongThich::lay($l, 'material_qc_line_id')]) : (TuongThich::dung(TuongThich::lay($l, 'product_qc_line_id')) ? TuongThich::chuyen('String', [TuongThich::lay($l, 'product_qc_line_id')]) : (TuongThich::dung(TuongThich::lay($l, 'return_qc_line_id')) ? TuongThich::chuyen('String', [TuongThich::lay($l, 'return_qc_line_id')]) : GiaTri::Thieu))),
                    'lotKind' => (TuongThich::dung(TuongThich::lay($l, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT'),
                    'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri10 = TuongThich::lay($l, 'material_lot_id')) ? $_giaTri10 : TuongThich::lay($l, 'product_lot_id'))]),
                    'locationId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'location_id')]),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'unit_id')]),
                    'packagingVersionId' => (TuongThich::dung(TuongThich::lay($l, 'packaging_version_id')) ? TuongThich::chuyen('String', [TuongThich::lay($l, 'packaging_version_id')]) : GiaTri::Thieu),
                    'quantity' => TuongThich::lay($l, 'qty_input'),
                    'quantityBase' => TuongThich::lay($l, 'qty_base'),
                    'qualityBucket' => (TuongThich::dung((TuongThich::bang(TuongThich::lay($row_4, 'kind'), 'REJECTED'))) ? 'FAILED' : 'DAT'),
                ];
            }])]), 'map', [function ($l_2 = GiaTri::Thieu) {
                return (object) [
                    ...TuongThich::thuocTinh($l_2),
                    'sourceLineName' => TuongThich::lay($l_2, 'itemName'),
                ];
            }]),
        ];
    };
    $list = function ($family_5 = GiaTri::Thieu, $req_4 = GiaTri::Thieu) use (&$context, &$repo, &$docs, &$allowedKinds, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$req_4, &$repo, &$docs, &$family_5, &$allowedKinds, &$result) {
            $page = (TuongThich::dung($_giaTri11 = TuongThich::lay(TuongThich::lay($req_4, 'query'), 'page')) ? $_giaTri11 : 1);
            $pageSize = (TuongThich::dung($_giaTri12 = TuongThich::lay(TuongThich::lay($req_4, 'query'), 'pageSize')) ? $_giaTri12 : 20);
            $_giaTri13 = TuongThich::goi($repo, 'page', [$c_4, TuongThich::lay(TuongThich::lay($docs, $family_5), 'header'), TuongThich::lay($req_4, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_4, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
                'allowedKinds' => ($allowedKinds)($family_5, $req_4),
            ]]);
            $rows = TuongThich::lay($_giaTri13, 'rows');
            $total = TuongThich::lay($_giaTri13, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($r = GiaTri::Thieu) use (&$result, &$c_4, &$family_5, &$req_4) {
                    return ($result)($c_4, $family_5, $r, $req_4);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($family_6 = GiaTri::Thieu, $req_5 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo, &$docs) {
        return TuongThich::goi($context, 'read', [function ($c_5 = GiaTri::Thieu) use (&$result, &$family_6, &$requireRow, &$repo, &$docs, &$req_5) {
            return ($result)($c_5, $family_6, ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, TuongThich::lay(TuongThich::lay($docs, $family_6), 'header'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
            ]])), $req_5);
        }]);
    };
    $lot = function ($c_6 = GiaTri::Thieu, $l_3 = GiaTri::Thieu, $expectedKind = GiaTri::Thieu, $allowExpired = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo, &$expectState, &$businessDate) {
        $allowExpired = (($_giaTri14 = $allowExpired) === GiaTri::Thieu ? false : $_giaTri14);
        if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($l_3, 'lotKind'), $expectedKind)))) {
            ($fail)(422, 'LOT_KIND_MISMATCH', 'Loại lô không khớp nghiệp vụ.');
        }
        $row_5 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, (TuongThich::dung((TuongThich::bang($expectedKind, 'MATERIAL'))) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
            'id' => TuongThich::lay($l_3, 'lotId'),
        ], (object) [
            'lock' => true,
        ]]));
        ($expectState)($row_5, (TuongThich::dung($allowExpired) ? TuongThich::mang(['ACTIVE', 'LOCKED']) : TuongThich::mang(['ACTIVE'])));
        if (TuongThich::dung((TuongThich::dung($_giaTri15 = (TuongThich::dung($_giaTri16 = !TuongThich::dung($allowExpired)) ? TuongThich::lay($row_5, 'expires_on') : $_giaTri16)) ? TuongThich::toan('<', TuongThich::lay($row_5, 'expires_on'), ($businessDate)()) : $_giaTri15))) {
            ($fail)(409, 'LOT_EXPIRED', 'Lô đã hết hạn theo ngày Việt Nam.');
        }
        return $row_5;
    };
    $sourceIssue = function ($c_7 = GiaTri::Thieu, $row_6 = GiaTri::Thieu) use (&$requireRow, &$repo, &$expectState) {
        $sale = (TuongThich::bang(TuongThich::lay($row_6, 'kind'), 'SALE'));
        $source = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, (TuongThich::dung($sale) ? 'DonHang' : 'PhieuXuatKhoNguyenLieu'), (object) [
            'id' => (TuongThich::dung($sale) ? TuongThich::lay($row_6, 'order_id') : TuongThich::lay($row_6, 'material_request_id')),
        ], (object) [
            'lock' => true,
        ]]));
        ($expectState)($source, (TuongThich::dung($sale) ? TuongThich::mang(['XAC_NHAN', 'DANG_GIAO']) : TuongThich::mang(['DA_GUI', 'DANG_CAP'])));
        if (TuongThich::dung(!TuongThich::dung($sale))) {
            $pl = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'ChiTietKeHoachSanXuat', (object) [
                'id' => TuongThich::lay($source, 'plan_line_id'),
            ]]));
            ($expectState)(($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($pl, 'plan_id'),
            ], (object) [
                'lock' => true,
            ]])), TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']));
        }
        return $source;
    };
    $sourceReceipt = function ($c_8 = GiaTri::Thieu, $row_7 = GiaTri::Thieu, $line = GiaTri::Thieu, $req_6 = GiaTri::Thieu, $_giaTri17 = GiaTri::Thieu) use (&$receiptConfig, &$fail, &$qc, &$requireRow, &$repo, &$expectState) {
        $_giaTri19 = (($_giaTri18 = $_giaTri17) === GiaTri::Thieu ? (object) [] : $_giaTri18);
        $allocation = (($_giaTri20 = TuongThich::lay($_giaTri19, 'allocation')) === GiaTri::Thieu ? false : $_giaTri20);
        $config = ($receiptConfig)($row_7);
        if (TuongThich::dung(!TuongThich::dung($config))) {
            ($fail)(422, 'QC_TYPE_REQUIRED', 'Hàng lỗi cần xác định loại QC nguồn.');
        }
        $t = TuongThich::lay($qc, TuongThich::lay($config, 'kind'));
        $initial = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, TuongThich::lay($t, 'line'), (object) [
            'id' => TuongThich::lay($line, TuongThich::lay($config, 'field')),
        ]]));
        $initialHeader = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, TuongThich::lay($t, 'header'), (object) [
            'id' => TuongThich::lay($initial, 'qc_id'),
        ]]));
        $origin = ($requireRow)(TuongThich::goi(CacMoDun::lay('modules/qc/repository'), 'origin', [$c_8, TuongThich::lay($config, 'kind'), $initialHeader, (object) [
            'lock' => true,
        ]]));
        $header = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, TuongThich::lay($t, 'header'), (object) [
            'id' => TuongThich::lay($initial, 'qc_id'),
        ], (object) [
            'lock' => true,
        ]]));
        ($expectState)($header, TuongThich::mang(['DA_XAC_NHAN']));
        $q = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, TuongThich::lay($t, 'line'), (object) [
            'id' => TuongThich::lay($initial, 'id'),
        ], (object) [
            'lock' => true,
        ]]));
        if (TuongThich::dung((TuongThich::dung($_giaTri21 = (TuongThich::dung($_giaTri22 = $allocation) ? $_giaTri22 : TuongThich::lay($origin, '_rework'))) ? $_giaTri21 : (TuongThich::bang(TuongThich::lay($t, 'scope'), 'warehouse'))))) {
            TuongThich::goi(CacMoDun::lay('modules/qc/source-access'), 'assertSourceScope', [TuongThich::lay($req_6, 'principal'), $t, $origin]);
        }
        // Hàng trả đạt QC (RETURN) được nhập về Kho thành phẩm (01/12/2026): kho phiếu khác kho tiếp nhận cách ly là hợp lệ.
        if ((string) TuongThich::lay($row_7, 'kind') !== 'RETURN' && TuongThich::dung((TuongThich::dung($_giaTri23 = (TuongThich::dung($_giaTri24 = (TuongThich::dung($_giaTri25 = TuongThich::lay($origin, '_rework')) ? $_giaTri25 : (TuongThich::bang(TuongThich::lay($config, 'kind'), 'returnQc')))) ? $_giaTri24 : (TuongThich::dung($_giaTri26 = (!TuongThich::bang(TuongThich::lay($row_7, 'kind'), 'REJECTED'))) ? (TuongThich::bang(TuongThich::lay($t, 'scope'), 'warehouse')) : $_giaTri26))) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($origin, 'warehouse_id')]), TuongThich::chuyen('String', [TuongThich::lay($row_7, 'warehouse_id')]))) : $_giaTri23))) {
            ($fail)(422, 'SOURCE_WAREHOUSE_MISMATCH', 'Kho phải trùng nơi tiếp nhận vật lý của nguồn.');
        }
        if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($q, TuongThich::lay($t, 'lot'))]), TuongThich::chuyen('String', [TuongThich::lay($line, TuongThich::lay($t, 'lot'))]))))) {
            ($fail)(422, 'QC_LOT_MISMATCH', 'Lô không trùng kết quả QC.');
        }
        return (object) [
            'config' => $config,
            't' => $t,
            'q' => $q,
            'origin' => $origin,
        ];
    };
    $validateQuota = function ($c_9 = GiaTri::Thieu, $family_7 = GiaTri::Thieu, $row_8 = GiaTri::Thieu, $ls = GiaTri::Thieu, $req_7 = GiaTri::Thieu, $options = GiaTri::Thieu) use (&$sourceIssue, &$sourceReceipt, &$d, &$repo, &$fail, &$requireRow) {
        $sums = new BangGiaTri();
        if (TuongThich::dung((TuongThich::bang($family_7, 'issues')))) {
            ($sourceIssue)($c_9, $row_8);
        }
        foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu($ls)]), 'sort', [function ($a = GiaTri::Thieu, $b = GiaTri::Thieu) {
            return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'id')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b, 'id')]))) ? TuongThich::am(1) : 1);
        }])) as $_giaTri27) {
            $l_4 = $_giaTri27;
            if (TuongThich::dung((TuongThich::bang($family_7, 'receipts')))) {
                $_giaTri28 = ($sourceReceipt)($c_9, $row_8, $l_4, $req_7, $options);
                $config_2 = TuongThich::lay($_giaTri28, 'config');
                $q_2 = TuongThich::lay($_giaTri28, 'q');
                $key = TuongThich::chuyen('String', [TuongThich::lay($q_2, 'id')]);
                $sum = TuongThich::toan('+', (TuongThich::dung($_giaTri29 = TuongThich::goi($sums, 'get', [$key])) ? $_giaTri29 : SoNguyenLon::tao('0')), TuongThich::goi($d, 'parse', [TuongThich::lay($l_4, 'qty_base')]));
                TuongThich::goi($sums, 'set', [$key, $sum]);
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $sum, TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'receiptUsed', [$c_9, TuongThich::lay($config_2, 'field'), TuongThich::lay($q_2, 'id'), TuongThich::lay($row_8, 'id'), (TuongThich::bang(TuongThich::lay($row_8, 'kind'), 'REJECTED'))])])), TuongThich::goi($d, 'parse', [(TuongThich::dung((TuongThich::bang(TuongThich::lay($row_8, 'kind'), 'REJECTED'))) ? TuongThich::lay($q_2, 'qty_rejected') : TuongThich::lay($q_2, 'qty_accepted'))])))) {
                    ($fail)(409, 'QC_RECEIPT_QUOTA', 'Lượng nhập/đang phân bổ vượt phần lượng QC tương ứng.');
                }
            } else {
                $sale_2 = (TuongThich::bang(TuongThich::lay($row_8, 'kind'), 'SALE'));
                $field = (TuongThich::dung($sale_2) ? 'order_line_id' : 'material_request_line_id');
                $source_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_9, (TuongThich::dung($sale_2) ? 'ChiTietDonHang' : 'ChiTietYeuCauXuatNL'), (object) [
                    'id' => TuongThich::lay($l_4, $field),
                    (TuongThich::dung($sale_2) ? 'order_id' : 'request_id') => (TuongThich::dung($sale_2) ? TuongThich::lay($row_8, 'order_id') : TuongThich::lay($row_8, 'material_request_id')),
                ], (object) [
                    'lock' => true,
                ]]));
                $key_2 = TuongThich::chuyen('String', [TuongThich::lay($source_2, 'id')]);
                $sum_2 = TuongThich::toan('+', (TuongThich::dung($_giaTri30 = TuongThich::goi($sums, 'get', [$key_2])) ? $_giaTri30 : SoNguyenLon::tao('0')), TuongThich::goi($d, 'parse', [TuongThich::lay($l_4, 'qty_base')]));
                TuongThich::goi($sums, 'set', [$key_2, $sum_2]);
                $sourceLot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_9, (TuongThich::dung($sale_2) ? 'LoThanhPham' : 'LoNguyenLieu'), (object) [
                    'id' => (TuongThich::dung($sale_2) ? TuongThich::lay($l_4, 'product_lot_id') : TuongThich::lay($l_4, 'material_lot_id')),
                ]]));
                if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($source_2, (TuongThich::dung($sale_2) ? 'product_id' : 'material_id'))]), TuongThich::chuyen('String', [TuongThich::lay($sourceLot, (TuongThich::dung($sale_2) ? 'product_id' : 'material_id'))]))))) {
                    ($fail)(422, 'SOURCE_ITEM_MISMATCH', 'SKU không trùng dòng nguồn.');
                }
                if (TuongThich::dung((TuongThich::dung($_giaTri31 = !TuongThich::dung($sale_2)) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($l_4, 'unit_id')]), TuongThich::chuyen('String', [TuongThich::lay($source_2, 'unit_id')]))) : $_giaTri31))) {
                    ($fail)(422, 'MATERIAL_BASE_UNIT_REQUIRED', 'Đơn vị xuất phải trùng đơn vị cơ sở của nguyên liệu trên yêu cầu.');
                }
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $sum_2, TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'issueUsed', [$c_9, $field, TuongThich::lay($source_2, 'id'), TuongThich::lay($row_8, 'id')])])), TuongThich::goi($d, 'parse', [TuongThich::lay($source_2, 'qty_base')])))) {
                    ($fail)(409, 'ISSUE_SOURCE_QUOTA', 'Lượng xuất/giữ vượt lượng nguồn còn lại.');
                }
            }
        }
    };
    $fefo = function ($c_10 = GiaTri::Thieu, $row_9 = GiaTri::Thieu, $ls_2 = GiaTri::Thieu) use (&$requireRow, &$repo, &$d, &$fail) {
        $groups = new BangGiaTri();
        foreach (TuongThich::lap($ls_2) as $_giaTri32) {
            $l_5 = $_giaTri32;
            $kind_2 = (TuongThich::dung(TuongThich::lay($l_5, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT');
            $lotRow = ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, (TuongThich::dung((TuongThich::bang($kind_2, 'MATERIAL'))) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
                'id' => (TuongThich::dung($_giaTri33 = TuongThich::lay($l_5, 'material_lot_id')) ? $_giaTri33 : TuongThich::lay($l_5, 'product_lot_id')),
            ]]));
            $itemId = (TuongThich::dung($_giaTri34 = TuongThich::lay($lotRow, 'material_id')) ? $_giaTri34 : TuongThich::lay($lotRow, 'product_id'));
            $key_3 = TuongThich::toan('+', TuongThich::toan('+', $kind_2, ':'), $itemId);
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($groups, 'has', [$key_3])))) {
                TuongThich::goi($groups, 'set', [$key_3, (object) [
                    'kind' => $kind_2,
                    'itemId' => $itemId,
                    'desired' => new BangGiaTri(),
                    'total' => SoNguyenLon::tao('0'),
                ]]);
            }
            $g = TuongThich::goi($groups, 'get', [$key_3]);
            $balance = ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'TonKho', (object) [
                'location_id' => TuongThich::lay($l_5, 'location_id'),
                'material_lot_id' => TuongThich::lay($l_5, 'material_lot_id'),
                'product_lot_id' => TuongThich::lay($l_5, 'product_lot_id'),
                'quality_bucket' => 'DAT',
            ], (object) [
                'lock' => true,
            ]]));
            TuongThich::goi(TuongThich::lay($g, 'desired'), 'set', [TuongThich::chuyen('String', [TuongThich::lay($balance, 'id')]), TuongThich::toan('+', (TuongThich::dung($_giaTri35 = TuongThich::goi(TuongThich::lay($g, 'desired'), 'get', [TuongThich::chuyen('String', [TuongThich::lay($balance, 'id')])])) ? $_giaTri35 : SoNguyenLon::tao('0')), TuongThich::goi($d, 'parse', [TuongThich::lay($l_5, 'qty_base')]))]);
            TuongThich::gan($g, 'total', TuongThich::toan('+', TuongThich::lay($g, 'total'), TuongThich::goi($d, 'parse', [TuongThich::lay($l_5, 'qty_base')])));
        }
        foreach (TuongThich::lap(TuongThich::goi($groups, 'values', [])) as $_giaTri36) {
            $g_2 = $_giaTri36;
            $remaining = TuongThich::lay($g_2, 'total');
            $expected = new BangGiaTri();
            foreach (TuongThich::lap(TuongThich::goi($repo, 'candidates', [$c_10, TuongThich::lay($row_9, 'warehouse_id'), TuongThich::lay($g_2, 'kind'), TuongThich::lay($g_2, 'itemId')])) as $_giaTri37) {
                $candidate = $_giaTri37;
                $available = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($candidate, 'qty_on_hand')]), TuongThich::goi($d, 'parse', [TuongThich::lay($candidate, 'qty_reserved')]));
                $take = (TuongThich::dung(TuongThich::toan('<', $remaining, $available)) ? $remaining : $available);
                if (TuongThich::dung(TuongThich::toan('>', $take, SoNguyenLon::tao('0')))) {
                    TuongThich::goi($expected, 'set', [TuongThich::chuyen('String', [TuongThich::lay($candidate, 'id')]), $take]);
                }
                ($remaining = TuongThich::toan('-', $remaining, $take));
                if (TuongThich::dung(!TuongThich::dung($remaining))) {
                    break;
                }
            }
            if (TuongThich::dung($remaining)) {
                ($fail)(409, 'STOCK_UNAVAILABLE', 'Không đủ tồn khả dụng đạt QC, còn hạn và ngoài phạm vi kiểm kê.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri38 = (!TuongThich::bang(TuongThich::lay($expected, 'size'), TuongThich::lay(TuongThich::lay($g_2, 'desired'), 'size')))) ? $_giaTri38 : TuongThich::goi(TuongThich::mang([...TuongThich::phanTu($expected)]), 'some', [function ($_giaTri39 = GiaTri::Thieu) use ($g_2) {
                $_giaTri40 = $_giaTri39;
                $id = TuongThich::lay($_giaTri40, 0);
                $qty = TuongThich::lay($_giaTri40, 1);
                return (!TuongThich::bang(TuongThich::goi(TuongThich::lay($g_2, 'desired'), 'get', [$id]), $qty));
            }])))) {
                ($fail)(409, 'FEFO_REQUIRED', 'Phân bổ phải tuân thủ FEFO/FIFO theo lô và vị trí.');
            }
        }
    };
    $previewCapacity = function ($c_11 = GiaTri::Thieu, $warehouse = GiaTri::Thieu, $row_10 = GiaTri::Thieu, $ls_3 = GiaTri::Thieu, $req_8 = GiaTri::Thieu) use (&$sourceReceipt, &$requireRow, &$repo, &$stock, &$d, &$fail, &$now) {
        $changes = new BangGiaTri();
        $add = function ($id_2 = GiaTri::Thieu, $n = GiaTri::Thieu) use (&$changes) {
            return TuongThich::goi($changes, 'set', [TuongThich::chuyen('String', [$id_2]), TuongThich::toan('+', (TuongThich::dung($_giaTri41 = TuongThich::goi($changes, 'get', [TuongThich::chuyen('String', [$id_2])])) ? $_giaTri41 : SoNguyenLon::tao('0')), $n)]);
        };
        foreach (TuongThich::lap($ls_3) as $_giaTri42) {
            $l_6 = $_giaTri42;
            $src = ($sourceReceipt)($c_11, $row_10, $l_6, $req_8);
            $kind_3 = (TuongThich::dung(TuongThich::lay($l_6, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT');
            $lotRow_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, (TuongThich::dung((TuongThich::bang($kind_3, 'MATERIAL'))) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
                'id' => (TuongThich::dung($_giaTri43 = TuongThich::lay($l_6, 'material_lot_id')) ? $_giaTri43 : TuongThich::lay($l_6, 'product_lot_id')),
            ]]));
            $physical = GiaTri::Thieu;
            if (TuongThich::dung((TuongThich::dung($_giaTri44 = TuongThich::lay(TuongThich::lay($src, 'origin'), '_rework')) ? $_giaTri44 : (TuongThich::bang(TuongThich::lay(TuongThich::lay($src, 'config'), 'kind'), 'returnQc'))))) {
                $originLine = (TuongThich::dung(TuongThich::lay(TuongThich::lay($src, 'origin'), '_rework')) ? TuongThich::lay($src, 'origin') : ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'ChiTietTiepNhanTra', (object) [
                    'id' => TuongThich::lay(TuongThich::lay($src, 'q'), 'source_line_id'),
                ]])));
                // Hàng trả đạt QC có thể nhập vào kho khác nơi cách ly (Kho thành phẩm): khi đó phần giải phóng ở kho cách ly
                // không tính vào sức chứa kho đích và hệ số lấy theo cấu hình kho đích.
                $crossWarehouse = (string) TuongThich::lay(TuongThich::lay($src, 'origin'), 'warehouse_id') !== (string) TuongThich::lay($warehouse, 'id');
                if (!$crossWarehouse) {
                    TuongThich::goi($stock, 'location', [$c_11, $warehouse, TuongThich::lay($originLine, 'location_id')]);
                }
                ($physical = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'TonKho', (object) [
                    'location_id' => TuongThich::lay($originLine, 'location_id'),
                    'material_lot_id' => TuongThich::lay($l_6, 'material_lot_id'),
                    'product_lot_id' => TuongThich::lay($l_6, 'product_lot_id'),
                    'quality_bucket' => 'QUARANTINE',
                ], (object) [
                    'lock' => true,
                ]])));
                if ($crossWarehouse) {
                    $physical = GiaTri::Thieu; // không dùng hệ số / sức chứa của kho cách ly cho kho đích
                } else {
                    ($add)(TuongThich::lay($originLine, 'location_id'), TuongThich::toan('*', TuongThich::am(TuongThich::goi($d, 'parse', [TuongThich::lay($l_6, 'qty_base')])), TuongThich::goi($d, 'parse', [TuongThich::lay($physical, 'capacity_factor_snapshot'), 9])));
                }
            }
            $existing = TuongThich::goi($repo, 'one', [$c_11, 'TonKho', (object) [
                'location_id' => TuongThich::lay($l_6, 'location_id'),
                'material_lot_id' => TuongThich::lay($l_6, 'material_lot_id'),
                'product_lot_id' => TuongThich::lay($l_6, 'product_lot_id'),
                'quality_bucket' => (TuongThich::dung((TuongThich::bang(TuongThich::lay($row_10, 'kind'), 'REJECTED'))) ? 'FAILED' : 'DAT'),
            ], (object) [
                'lock' => true,
            ]]);
            $configured = (TuongThich::dung((TuongThich::dung($_giaTri45 = $existing) ? $_giaTri45 : $physical)) ? null : TuongThich::goi($repo, 'capacityFactor', [$c_11, TuongThich::lay($warehouse, 'id'), TuongThich::lay($lotRow_2, 'material_id'), TuongThich::lay($lotRow_2, 'product_id')]));
            $factor = (TuongThich::dung($_giaTri46 = (TuongThich::dung($_giaTri47 = TuongThich::lay($existing, 'capacity_factor_snapshot')) ? $_giaTri47 : TuongThich::lay($physical, 'capacity_factor_snapshot'))) ? $_giaTri46 : TuongThich::lay($configured, 'factor_per_base'));
            if (TuongThich::dung(!TuongThich::dung($factor))) {
                ($fail)(409, 'CAPACITY_FACTOR_REQUIRED', 'Cần hệ số sức chứa hiệu lực trước xác nhận.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri48 = $physical) ? (!TuongThich::bang(TuongThich::goi($d, 'parse', [$factor, 9]), TuongThich::goi($d, 'parse', [TuongThich::lay($physical, 'capacity_factor_snapshot'), 9]))) : $_giaTri48))) {
                ($fail)(409, 'PHYSICAL_FACTOR_MISMATCH', 'Hệ số tồn đích không trùng snapshot nguồn.');
            }
            ($add)(TuongThich::lay($l_6, 'location_id'), TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($l_6, 'qty_base')]), TuongThich::goi($d, 'parse', [$factor, 9])));
        }
        $before = TuongThich::goi($repo, 'occupied', [$c_11, TuongThich::lay($warehouse, 'id')]);
        $delta = TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::goi($changes, 'values', []))]), 'reduce', [function ($a_2 = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
            return TuongThich::toan('+', $a_2, $b_2);
        }, SoNguyenLon::tao('0')]);
        $after = TuongThich::toan('+', $before, $delta);
        if (TuongThich::dung(TuongThich::toan('>', $after, TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($warehouse, 'capacity')]), TuongThich::goi($d, 'ten', [9]))))) {
            ($fail)(409, 'WAREHOUSE_CAPACITY_EXCEEDED', 'Snapshot xác nhận: sức chứa kho không đủ.');
        }
        $locations = TuongThich::mang([]);
        foreach (TuongThich::lap($changes) as $_giaTri49) {
            $_giaTri50 = $_giaTri49;
            $id_3 = TuongThich::lay($_giaTri50, 0);
            $delta_2 = TuongThich::lay($_giaTri50, 1);
            $loc = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'ViTriLuuKho', (object) [
                'id' => $id_3,
                'warehouse_id' => TuongThich::lay($warehouse, 'id'),
            ]]));
            $occupied = TuongThich::goi($repo, 'occupied', [$c_11, TuongThich::lay($warehouse, 'id'), $id_3]);
            $projected = TuongThich::toan('+', $occupied, $delta_2);
            if (TuongThich::dung((TuongThich::dung($_giaTri51 = TuongThich::toan('<', $projected, SoNguyenLon::tao('0'))) ? $_giaTri51 : TuongThich::toan('>', $projected, TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($loc, 'capacity')]), TuongThich::goi($d, 'ten', [9])))))) {
                ($fail)(409, 'LOCATION_CAPACITY_EXCEEDED', 'Snapshot xác nhận: sức chứa vị trí không đủ hoặc nguồn vật lý chưa đầy đủ.');
            }
            TuongThich::goi($locations, 'push', [(object) [
                'locationId' => $id_3,
                'occupied' => TuongThich::goi($d, 'format', [$occupied, 15]),
                'projected' => TuongThich::goi($d, 'format', [$projected, 15]),
            ]]);
        }
        return (object) [
            'at' => ($now)(),
            'capacityReservation' => false,
            'warehouseOccupied' => TuongThich::goi($d, 'format', [$before, 15]),
            'warehouseProjected' => TuongThich::goi($d, 'format', [$after, 15]),
            'locations' => $locations,
        ];
    };
    $allocate = function ($family_8 = GiaTri::Thieu, $req_9 = GiaTri::Thieu, $update = GiaTri::Thieu) use (&$context, &$docs, &$stock, &$progress, &$requireRow, &$repo, &$scope, &$expectVersion, &$expectState, &$fail, &$lot, &$receiptConfig, &$validateQuota, &$lines, &$confirmAllocationValues, &$result, &$sourceIssue) {
        $update = (($_giaTri52 = $update) === GiaTri::Thieu ? false : $_giaTri52);
        return TuongThich::goi($context, 'write', [$req_9, TuongThich::toan('+', $family_8, (TuongThich::dung($update) ? '.updateAllocation' : '.allocate')), function ($c_12 = GiaTri::Thieu) use (&$docs, &$family_8, &$req_9, &$stock, &$progress, &$update, &$requireRow, &$repo, &$scope, &$expectVersion, &$expectState, &$fail, &$context, &$lot, &$receiptConfig, &$validateQuota, &$lines, &$confirmAllocationValues, &$result, &$sourceIssue) {
            $config_3 = TuongThich::lay($docs, $family_8);
            $b_3 = TuongThich::lay($req_9, 'body');
            $warehouse_2 = TuongThich::goi($stock, 'gate', [$c_12, $req_9, TuongThich::lay($b_3, 'warehouseId')]);
            TuongThich::goi($stock, 'expire', [$c_12, $req_9, TuongThich::lay($warehouse_2, 'id')]);
            if (TuongThich::dung((TuongThich::dung($_giaTri53 = (TuongThich::bang($family_8, 'receipts'))) ? (TuongThich::dung($_giaTri54 = (TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'FINISHED'))) ? $_giaTri54 : (TuongThich::dung($_giaTri55 = (TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'REJECTED'))) ? (TuongThich::bang(TuongThich::lay($b_3, 'sourceQcType'), 'PRODUCT')) : $_giaTri55)) : $_giaTri53))) {
                TuongThich::goi($progress, 'lockReceiptPlans', [$c_12, TuongThich::goi(TuongThich::lay($b_3, 'lines'), 'map', [function ($l_7 = GiaTri::Thieu) {
                    return TuongThich::lay($l_7, 'qcLineId');
                }])]);
            }
            $before_2 = GiaTri::Thieu;
            $id_4 = TuongThich::lay(TuongThich::lay($req_9, 'params'), 'id');
            $generation = 1;
            if (TuongThich::dung($update)) {
                ($before_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_12, TuongThich::lay($config_3, 'header'), (object) [
                    'id' => $id_4,
                ], (object) [
                    'lock' => true,
                ]])));
                ($scope)(TuongThich::lay($req_9, 'principal'), TuongThich::lay($before_2, 'warehouse_id'));
                ($expectVersion)($before_2, TuongThich::lay($b_3, 'expectedVersion'));
                ($expectState)($before_2, TuongThich::mang(['NHAP', 'DA_PHAN_BO']));
                if (TuongThich::dung((TuongThich::dung($_giaTri56 = (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($before_2, 'warehouse_id')]), TuongThich::chuyen('String', [TuongThich::lay($warehouse_2, 'id')])))) ? $_giaTri56 : (!TuongThich::bang(TuongThich::lay($before_2, 'kind'), TuongThich::lay($b_3, 'kind')))))) {
                    ($fail)(422, 'ALLOCATION_IDENTITY', 'Đổi kho/loại phải hủy phiếu và tạo phiếu mới.');
                }
                ($generation = TuongThich::toan('+', TuongThich::lay($before_2, 'allocation_generation'), 1));
            }
            if (TuongThich::dung((TuongThich::bang($family_8, 'receipts')))) {
                $type = (TuongThich::dung((TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'MATERIAL'))) ? 'MATERIAL' : (in_array((string) TuongThich::lay($b_3, 'kind'), ['FINISHED', 'RETURN'], true) ? 'FINISHED' : 'CONTROLLED'));
                // Phiếu nhập nguyên liệu chỉ vào Kho nguyên liệu (MATERIAL), không cho nhập sang kho khác.
                if ($type === 'MATERIAL' && (string) TuongThich::lay($warehouse_2, 'type') !== 'MATERIAL') {
                    ($fail)(422, 'WAREHOUSE_TYPE', 'Phiếu nhập nguyên liệu chỉ được nhập vào Kho nguyên liệu.');
                }
                if (TuongThich::dung((TuongThich::dung($_giaTri57 = (!TuongThich::bang(TuongThich::lay($warehouse_2, 'type'), $type))) ? (!TuongThich::bang(TuongThich::lay($warehouse_2, 'type'), 'CONTROLLED')) : $_giaTri57))) {
                    ($fail)(422, 'WAREHOUSE_TYPE', 'Loại kho không phù hợp phiếu nhập.');
                }
            } else {
                if (TuongThich::dung(TuongThich::lay($b_3, 'fefoExceptionApprovalId'))) {
                    ($fail)(422, 'FEFO_EXCEPTION_DISABLED', 'FS06 không cho ngoại lệ FEFO.');
                }
            }
            $values = (object) [
                'kind' => TuongThich::lay($b_3, 'kind'),
                'warehouse_id' => TuongThich::lay($warehouse_2, 'id'),
                'allocation_generation' => $generation,
                'status' => 'DA_PHAN_BO',
                ...TuongThich::thuocTinh((TuongThich::dung((TuongThich::bang($family_8, 'issues'))) ? (object) [
                    'order_id' => (TuongThich::dung((TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'SALE'))) ? TuongThich::lay($b_3, 'sourceId') : null),
                    'material_request_id' => (TuongThich::dung((TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'MATERIAL'))) ? TuongThich::lay($b_3, 'sourceId') : null),
                ] : (object) [
                    'source_qc_type' => (TuongThich::dung((TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'REJECTED'))) ? TuongThich::lay($b_3, 'sourceQcType') : null),
                ])),
            ];
            if (TuongThich::dung((TuongThich::dung($_giaTri58 = (TuongThich::dung($_giaTri59 = (TuongThich::dung($_giaTri60 = (TuongThich::bang($family_8, 'issues'))) ? (TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'MATERIAL')) : $_giaTri60)) ? !TuongThich::dung($update) : $_giaTri59)) ? TuongThich::lay($b_3, 'assignment') : $_giaTri58))) {
                TuongThich::goi(TuongThich::goi(CacMoDun::lay('modules/production/assignment-service'), 'createAssignmentService', [$context]), 'assignWithin', [$c_12, (object) [
                    ...TuongThich::thuocTinh($req_9),
                    'params' => (object) [
                        'id' => TuongThich::lay($b_3, 'sourceId'),
                    ],
                    'body' => (object) [
                        'expectedVersion' => TuongThich::lay(TuongThich::lay($b_3, 'assignment'), 'expectedVersion'),
                        'warehouseId' => TuongThich::lay($b_3, 'warehouseId'),
                        'staffIds' => TuongThich::lay(TuongThich::lay($b_3, 'assignment'), 'staffIds'),
                    ],
                ]]);
            }
            if (!TuongThich::dung($update) && $family_8 === 'issues' && $values->kind === 'SALE') {
                ($sourceIssue)($c_12, $values);
                if (!DonHangSanSangXuat::sanSang((string) $values->order_id, $c_12->pdo)) {
                    ($fail)(409, 'ORDER_PRODUCTION_REQUIRED', 'Đơn hàng cần lập kế hoạch sản xuất và nhập kho thành phẩm trước khi lập phiếu xuất.');
                }
            }
            if (TuongThich::dung($update)) {
                if (TuongThich::dung((TuongThich::dung($_giaTri61 = (TuongThich::bang($family_8, 'issues'))) ? (!TuongThich::bang(TuongThich::chuyen('String', [(TuongThich::dung($_giaTri62 = TuongThich::lay($before_2, 'order_id')) ? $_giaTri62 : TuongThich::lay($before_2, 'material_request_id'))]), TuongThich::lay($b_3, 'sourceId'))) : $_giaTri61))) {
                    ($fail)(422, 'ALLOCATION_SOURCE', 'Không đổi nguồn của phiếu hiện có.');
                }
                TuongThich::goi($repo, 'update', [$c_12, TuongThich::lay($config_3, 'header'), (object) [
                    'id' => $id_4,
                ], (object) [
                    ...TuongThich::thuocTinh($values),
                    'version' => TuongThich::toan('+', TuongThich::lay($before_2, 'version'), 1),
                ]]);
            } else {
                ($id_4 = TuongThich::goi($repo, 'insert', [$c_12, TuongThich::lay($config_3, 'header'), (object) [
                    ...TuongThich::thuocTinh($values),
                    'created_by_id' => TuongThich::lay(TuongThich::lay($req_9, 'principal'), 'accountId'),
                ]]));
            }
            $row_11 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_12, TuongThich::lay($config_3, 'header'), (object) [
                'id' => $id_4,
            ]]));
            if (TuongThich::dung((TuongThich::dung($_giaTri63 = (TuongThich::bang($family_8, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_11, 'kind'), 'MATERIAL')) : $_giaTri63))) {
                TuongThich::goi(CacMoDun::lay('modules/production/assignment-repository'), 'assertAssignment', [$c_12, TuongThich::lay($row_11, 'material_request_id'), TuongThich::lay($row_11, 'warehouse_id')]);
            }
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(new TapGiaTri(TuongThich::goi(TuongThich::lay($b_3, 'lines'), 'map', [function ($l_8 = GiaTri::Thieu) {
                return TuongThich::lay($l_8, 'locationId');
            }])))]), 'sort', [function ($a_3 = GiaTri::Thieu, $b_4 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a_3]), TuongThich::chuyen('BigInt', [$b_4]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri64) {
                $locationId = $_giaTri64;
                TuongThich::goi($stock, 'location', [$c_12, $warehouse_2, $locationId]);
            }
            $saleNeed = []; // tổng lượng xuất theo lô/vị trí trong phiếu (TonKhaDungXuatBan)
            foreach (TuongThich::lap(TuongThich::lay($b_3, 'lines')) as $_giaTri65) {
                $l_9 = $_giaTri65;
                $expected_2 = (TuongThich::dung((TuongThich::dung($_giaTri66 = (TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'MATERIAL'))) ? $_giaTri66 : (TuongThich::dung($_giaTri67 = (TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'REJECTED'))) ? (TuongThich::bang(TuongThich::lay($b_3, 'sourceQcType'), 'MATERIAL')) : $_giaTri67))) ? 'MATERIAL' : 'PRODUCT');
                $lotRow_3 = ($lot)($c_12, $l_9, $expected_2, (TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'REJECTED')));
                $converted = TuongThich::goi($stock, 'unitQuantity', [$c_12, $expected_2, $lotRow_3, TuongThich::lay($l_9, 'unitId'), TuongThich::lay($l_9, 'quantity'), TuongThich::lay($l_9, 'packagingVersionId')]);
                if ($family_8 === 'issues' && (string) TuongThich::lay($b_3, 'kind') === 'SALE') {
                    TonKhaDungXuatBan::kiemTra($c_12, (string) TuongThich::lay($l_9, 'locationId'), (string) TuongThich::lay($lotRow_3, 'id'),
                        (string) TuongThich::lay($lotRow_3, 'code'), (string) TuongThich::lay($converted, 'qty'), $saleNeed);
                }
                TuongThich::goi($stock, 'storage', [$c_12, ($requireRow)(TuongThich::goi($repo, 'one', [$c_12, 'ViTriLuuKho', (object) [
                    'id' => TuongThich::lay($l_9, 'locationId'),
                    'warehouse_id' => TuongThich::lay($warehouse_2, 'id'),
                ]])), $expected_2, $lotRow_3, (object) [
                    'placement' => (TuongThich::bang($family_8, 'receipts')),
                ]]);
                $receipt = (TuongThich::dung((TuongThich::bang($family_8, 'receipts'))) ? ($receiptConfig)($row_11) : null);
                if (TuongThich::dung((TuongThich::dung($_giaTri68 = (TuongThich::bang($family_8, 'receipts'))) ? !TuongThich::dung($receipt) : $_giaTri68))) {
                    ($fail)(422, 'QC_TYPE_REQUIRED', 'Chọn loại QC nguồn của hàng lỗi.');
                }
                $sourceFields = (TuongThich::dung((TuongThich::bang($family_8, 'receipts'))) ? (object) [
                    TuongThich::lay($receipt, 'field') => TuongThich::lay($l_9, 'qcLineId'),
                ] : (object) [
                    (TuongThich::dung((TuongThich::bang(TuongThich::lay($b_3, 'kind'), 'SALE'))) ? 'order_line_id' : 'material_request_line_id') => TuongThich::lay($l_9, 'sourceLineId'),
                ]);
                TuongThich::goi($repo, 'insert', [$c_12, TuongThich::lay($config_3, 'line'), (object) [
                    TuongThich::lay($config_3, 'fk') => $id_4,
                    'generation' => $generation,
                    ...TuongThich::thuocTinh($sourceFields),
                    'material_lot_id' => (TuongThich::dung((TuongThich::bang($expected_2, 'MATERIAL'))) ? TuongThich::lay($lotRow_3, 'id') : null),
                    'product_lot_id' => (TuongThich::dung((TuongThich::bang($expected_2, 'PRODUCT'))) ? TuongThich::lay($lotRow_3, 'id') : null),
                    'location_id' => TuongThich::lay($l_9, 'locationId'),
                    'unit_id' => TuongThich::lay($l_9, 'unitId'),
                    'packaging_version_id' => TuongThich::lay($l_9, 'packagingVersionId'),
                    'qty_input' => TuongThich::lay($l_9, 'quantity'),
                    'factor_snapshot' => TuongThich::lay($converted, 'factor'),
                    'qty_base' => TuongThich::lay($converted, 'qty'),
                ]]);
            }
            ($validateQuota)($c_12, $family_8, $row_11, ($lines)($c_12, $family_8, $row_11), $req_9, (object) [
                'allocation' => true,
            ]);
            if ($family_8 === 'receipts' && (string) TuongThich::lay($b_3, 'kind') === 'REJECTED' && (string) TuongThich::lay($b_3, 'sourceQcType') === 'MATERIAL') {
                ($fail)(422, 'MATERIAL_REJECT_RETURNED_TO_SUPPLIER', 'Nguyên liệu không đạt QC được nhân viên trả trực tiếp cho nhà cung cấp khi giao, không tiếp nhận vào kho.');
            }
            // Phiếu nhập thành phẩm / nhập hàng trả đạt QC: bắt buộc phân công nhân viên (PhanCongNhapKho, PhanCongNhapHangTra); loại phiếu khác không nhận staffIds.
            $lopNhap = $family_8 === 'receipts' ? PhanCongNhapKho::lop('receipts', (string) TuongThich::lay($row_11, 'kind')) : null;
            $finishedReceipt = $lopNhap !== null;
            if ($finishedReceipt) {
                $lopNhap::gan($c_12, TuongThich::lay($req_9, 'principal'), $row_11, TuongThich::lay($b_3, 'staffIds'));
            } elseif ($family_8 === 'issues' && (string) TuongThich::lay($row_11, 'kind') === PhanCongXuatBan::LOAI && TuongThich::dung(TuongThich::lay($b_3, 'staffIds'))
                && TuongThich::lay(TuongThich::lay($b_3, 'staffIds'), 'length') > 0) {
                // Xuất bán: lưu trước nhân viên giao hàng khi lập/sửa phiếu (tùy chọn); Xác nhận vẫn bắt buộc chọn.
                PhanCongXuatBan::gan($c_12, TuongThich::lay($req_9, 'principal'), $row_11, TuongThich::lay($b_3, 'staffIds'));
            } elseif ($family_8 === 'receipts' && TuongThich::dung(TuongThich::lay($b_3, 'staffIds'))) {
                ($fail)(422, 'RECEIPT_STAFF_NOT_SUPPORTED', 'Chỉ phiếu nhập thành phẩm mới phân công nhân viên.');
            }
            TuongThich::goi($repo, 'audit', [$c_12, TuongThich::lay($req_9, 'principal'), TuongThich::toan('+', $family_8, '.allocate'), TuongThich::lay($config_3, 'header'), $id_4, $before_2, $row_11, TuongThich::lay($req_9, 'correlationId')]);
            $sendPermission = $finishedReceipt ? 'receipts.confirmAllocation' : 'issues.confirmAllocation';
            if ($finishedReceipt || TuongThich::dung((TuongThich::dung($_giaTri69 = (TuongThich::bang($family_8, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_11, 'kind'), 'MATERIAL')) : $_giaTri69))) {
                // Lập/sửa xong là gửi ngay cho nhân viên được giao: xác nhận phân bổ trong cùng transaction.
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_9, 'principal'), 'permissions'), 'includes', [$sendPermission])))) {
                    ($fail)(403, $finishedReceipt ? 'RECEIPT_SEND_FORBIDDEN' : 'MATERIAL_ISSUE_SEND_FORBIDDEN', 'Bạn cần quyền xác nhận phân bổ để lập và gửi phiếu cho nhân viên.');
                }
                $values_2 = ($confirmAllocationValues)($c_12, $family_8, $row_11, $warehouse_2, $req_9);
                TuongThich::goi($repo, 'update', [$c_12, TuongThich::lay($config_3, 'header'), (object) [
                    'id' => TuongThich::lay($row_11, 'id'),
                ], (object) [
                    ...TuongThich::thuocTinh($values_2),
                    'version' => TuongThich::toan('+', TuongThich::lay($row_11, 'version'), 1),
                ]]);
                $sent = TuongThich::goi($repo, 'one', [$c_12, TuongThich::lay($config_3, 'header'), (object) [
                    'id' => TuongThich::lay($row_11, 'id'),
                ]]);
                TuongThich::goi($repo, 'audit', [$c_12, TuongThich::lay($req_9, 'principal'), $sendPermission, TuongThich::lay($config_3, 'header'), TuongThich::lay($row_11, 'id'), $row_11, $sent, TuongThich::lay($req_9, 'correlationId')]);
                return ($result)($c_12, $family_8, $sent, $req_9);
            }
            return ($result)($c_12, $family_8, $row_11, $req_9);
        }, (TuongThich::dung($update) ? 200 : 201)]);
    };
    $confirmAllocationValues = function ($c_13 = GiaTri::Thieu, $family_9 = GiaTri::Thieu, $row_12 = GiaTri::Thieu, $warehouse_3 = GiaTri::Thieu, $req_10 = GiaTri::Thieu) use (&$lines, &$expectState, &$validateQuota, &$fail, &$stock, &$lot, &$requireRow, &$repo, &$now, &$previewCapacity, &$fefo, &$policy, &$d) {
        $ls_4 = ($lines)($c_13, $family_9, $row_12);
        $values_3 = GiaTri::Thieu;
        if (TuongThich::dung((TuongThich::dung($_giaTri70 = (TuongThich::bang($family_9, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_12, 'kind'), 'MATERIAL')) : $_giaTri70))) {
            TuongThich::goi(CacMoDun::lay('modules/production/assignment-repository'), 'assertAssignment', [$c_13, TuongThich::lay($row_12, 'material_request_id'), TuongThich::lay($row_12, 'warehouse_id')]);
        }
        ($expectState)($row_12, TuongThich::mang(['DA_PHAN_BO']));
        ($validateQuota)($c_13, $family_9, $row_12, $ls_4, $req_10, (object) [
            'allocation' => true,
        ]);
        if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($ls_4, 'length')))) {
            ($fail)(409, 'EMPTY_DOCUMENT', 'Phiếu chưa có dòng.');
        }
        foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(new TapGiaTri(TuongThich::goi($ls_4, 'map', [function ($l_10 = GiaTri::Thieu) {
            return TuongThich::chuyen('String', [TuongThich::lay($l_10, 'location_id')]);
        }])))]), 'sort', [function ($a_4 = GiaTri::Thieu, $b_5 = GiaTri::Thieu) {
            return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a_4]), TuongThich::chuyen('BigInt', [$b_5]))) ? TuongThich::am(1) : 1);
        }])) as $_giaTri71) {
            $id_5 = $_giaTri71;
            TuongThich::goi($stock, 'location', [$c_13, $warehouse_3, $id_5]);
        }
        foreach (TuongThich::lap($ls_4) as $_giaTri72) {
            $l_11 = $_giaTri72;
            $kind_4 = (TuongThich::dung(TuongThich::lay($l_11, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT');
            $current = ($lot)($c_13, (object) [
                'lotKind' => $kind_4,
                'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri73 = TuongThich::lay($l_11, 'material_lot_id')) ? $_giaTri73 : TuongThich::lay($l_11, 'product_lot_id'))]),
            ], $kind_4, (TuongThich::bang(TuongThich::lay($row_12, 'kind'), 'REJECTED')));
            TuongThich::goi($stock, 'unitQuantity', [$c_13, $kind_4, $current, TuongThich::lay($l_11, 'unit_id'), TuongThich::lay($l_11, 'qty_input'), TuongThich::lay($l_11, 'packaging_version_id')]);
            TuongThich::goi($stock, 'storage', [$c_13, ($requireRow)(TuongThich::goi($repo, 'one', [$c_13, 'ViTriLuuKho', (object) [
                'id' => TuongThich::lay($l_11, 'location_id'),
                'warehouse_id' => TuongThich::lay($warehouse_3, 'id'),
            ]])), $kind_4, $current, (object) [
                'placement' => (TuongThich::bang($family_9, 'receipts')),
            ]]);
        }
        ($values_3 = (object) [
            'status' => 'DA_XAC_NHAN',
            'confirmed_at' => ($now)(),
        ]);
        if (TuongThich::dung((TuongThich::bang($family_9, 'receipts')))) {
            TuongThich::gan($values_3, 'capacity_snapshot', TuongThich::goi(TuongThich::toanCuc('JSON'), 'stringify', [($previewCapacity)($c_13, $warehouse_3, $row_12, $ls_4, $req_10)]));
        }
        if (TuongThich::dung((TuongThich::bang($family_9, 'issues')))) {
            ($fefo)($c_13, $row_12, $ls_4);
            $start = TuongThich::goi(TuongThich::toanCuc('Date'), 'now', []);
            $expires = TuongThich::goi(TuongThich::goi(TuongThich::goi(new NgayGio(TuongThich::toan('+', $start, TuongThich::toan('*', TuongThich::lay($policy, 'reservationMinutes'), 60000))), 'toISOString', []), 'slice', [0, 23]), 'replace', ['T', ' ']);
            $hard = TuongThich::goi(TuongThich::goi(TuongThich::goi(new NgayGio(TuongThich::toan('+', $start, TuongThich::toan('*', TuongThich::lay($policy, 'reservationMaxMinutes'), 60000))), 'toISOString', []), 'slice', [0, 23]), 'replace', ['T', ' ']);
            ($values_3 = (object) [
                ...TuongThich::thuocTinh($values_3),
                'expires_at' => $expires,
                'hard_expires_at' => $hard,
                'renew_count' => 0,
            ]);
            foreach (TuongThich::lap($ls_4) as $_giaTri74) {
                $l_12 = $_giaTri74;
                $balance_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_13, 'TonKho', (object) [
                    'location_id' => TuongThich::lay($l_12, 'location_id'),
                    'material_lot_id' => TuongThich::lay($l_12, 'material_lot_id'),
                    'product_lot_id' => TuongThich::lay($l_12, 'product_lot_id'),
                    'quality_bucket' => 'DAT',
                ], (object) [
                    'lock' => true,
                ]]));
                $source_3 = (TuongThich::dung(TuongThich::lay($l_12, 'material_request_line_id')) ? ($requireRow)(TuongThich::goi($repo, 'one', [$c_13, 'ChiTietYeuCauXuatNL', (object) [
                    'id' => TuongThich::lay($l_12, 'material_request_line_id'),
                ]])) : null);
                $reserved = TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::lay($balance_2, 'qty_reserved')]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_12, 'qty_base')]));
                if (TuongThich::dung(TuongThich::toan('>', $reserved, TuongThich::goi($d, 'parse', [TuongThich::lay($balance_2, 'qty_on_hand')])))) {
                    ($fail)(409, 'STOCK_UNAVAILABLE', 'Tồn đã được phiếu khác giữ.');
                }
                TuongThich::goi($repo, 'update', [$c_13, 'TonKho', (object) [
                    'id' => TuongThich::lay($balance_2, 'id'),
                ], (object) [
                    'qty_reserved' => TuongThich::goi($d, 'format', [$reserved]),
                    'version' => TuongThich::chuyen('String', [TuongThich::toan('+', TuongThich::chuyen('BigInt', [TuongThich::lay($balance_2, 'version')]), SoNguyenLon::tao('1'))]),
                ]]);
                TuongThich::goi($repo, 'insert', [$c_13, 'DatGiuTon', (object) [
                    'issue_id' => TuongThich::lay($row_12, 'id'),
                    'issue_line_id' => TuongThich::lay($l_12, 'id'),
                    'balance_id' => TuongThich::lay($balance_2, 'id'),
                    'demand_id' => TuongThich::lay($source_3, 'demand_id'),
                    'qty_initial' => TuongThich::lay($l_12, 'qty_base'),
                    'expires_at' => $expires,
                ]]);
            }
        }
        return $values_3;
    };
    $command = function ($family_10 = GiaTri::Thieu, $action = GiaTri::Thieu, $req_11 = GiaTri::Thieu) use (&$context, &$docs, &$requireRow, &$repo, &$stock, &$progress, &$lines, &$expectVersion, &$confirmAllocationValues, &$fail, &$expectState, &$policy, &$result) {
        return TuongThich::goi($context, 'write', [$req_11, TuongThich::toan('+', TuongThich::toan('+', $family_10, '.'), $action), function ($c_14 = GiaTri::Thieu) use (&$docs, &$family_10, &$requireRow, &$repo, &$req_11, &$stock, &$progress, &$lines, &$expectVersion, &$action, &$confirmAllocationValues, &$fail, &$expectState, &$policy, &$result) {
            $config_4 = TuongThich::lay($docs, $family_10);
            $initial_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_14, TuongThich::lay($config_4, 'header'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_11, 'params'), 'id'),
            ]]));
            $warehouse_4 = TuongThich::goi($stock, 'gate', [$c_14, $req_11, TuongThich::lay($initial_2, 'warehouse_id')]);
            $expectedVersion = TuongThich::lay(TuongThich::lay($req_11, 'body'), 'expectedVersion');
            $checkBeforeExpiry = $family_10 === 'issues' && in_array($action, ['cancel', 'reopen'], true);
            if ($checkBeforeExpiry) {
                // Kiểm version đã hiển thị trước khi chính giao dịch này chuyển phiếu sang hết hạn.
                $beforeExpiry = ($requireRow)(TuongThich::goi($repo, 'one', [$c_14, 'PhieuXuatKho', (object) [
                    'id' => TuongThich::lay($initial_2, 'id'),
                ], (object) [
                    'lock' => true,
                ]]));
                $expectVersion($beforeExpiry, $expectedVersion);
            }
            TuongThich::goi($stock, 'expire', [$c_14, $req_11, TuongThich::lay($warehouse_4, 'id')]);
            if (TuongThich::dung((TuongThich::bang($family_10, 'receipts')))) {
                TuongThich::goi($progress, 'lockReceiptPlans', [$c_14, TuongThich::goi(($lines)($c_14, $family_10, $initial_2), 'map', [function ($l_13 = GiaTri::Thieu) {
                    return TuongThich::lay($l_13, 'product_qc_line_id');
                }])]);
            }
            $row_13 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_14, TuongThich::lay($config_4, 'header'), (object) [
                'id' => TuongThich::lay($initial_2, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            if (!$checkBeforeExpiry) {
                $expectVersion($row_13, $expectedVersion);
            }
            $values_4 = GiaTri::Thieu;
            if (TuongThich::dung((TuongThich::bang($action, 'confirmAllocation')))) {
                if ($family_10 === 'issues' && (string) TuongThich::lay($row_13, 'kind') === PhanCongXuatBan::LOAI) {
                    // Xuất bán: xác nhận = chọn nhân viên giao hàng + giữ tồn + gửi phiếu cho nhân viên.
                    ($expectState)($row_13, TuongThich::mang(['DA_PHAN_BO']));
                    PhanCongXuatBan::gan($c_14, TuongThich::lay($req_11, 'principal'), $row_13, TuongThich::lay(TuongThich::lay($req_11, 'body'), 'staffIds'));
                }
                ($values_4 = ($confirmAllocationValues)($c_14, $family_10, $row_13, $warehouse_4, $req_11));
            } else {
                if (TuongThich::dung((TuongThich::bang($action, 'renewReservation')))) {
                    if (TuongThich::dung((!TuongThich::bang($family_10, 'issues')))) {
                        ($fail)(422, 'INVALID_OPERATION', 'Chỉ phiếu xuất có reservation.');
                    }
                    ($expectState)($row_13, TuongThich::mang(['DA_XAC_NHAN']));
                    $requested = TuongThich::goi(new NgayGio(TuongThich::lay(TuongThich::lay($req_11, 'body'), 'requestedExpiresAt')), 'getTime', []);
                    $current_2 = TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($row_13, 'expires_at')]), 'replace', [' ', 'T']), 'Z')]);
                    $hard_2 = TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($row_13, 'hard_expires_at')]), 'replace', [' ', 'T']), 'Z')]);
                    if (TuongThich::dung((TuongThich::dung($_giaTri75 = (TuongThich::dung($_giaTri76 = (TuongThich::dung($_giaTri77 = TuongThich::toan('>=', TuongThich::lay($row_13, 'renew_count'), TuongThich::lay($policy, 'reservationMaxRenewals'))) ? $_giaTri77 : TuongThich::toan('<=', $requested, $current_2))) ? $_giaTri76 : TuongThich::toan('>', $requested, $hard_2))) ? $_giaTri75 : TuongThich::toan('>', $requested, TuongThich::toan('+', $current_2, TuongThich::toan('*', TuongThich::lay($policy, 'reservationMinutes'), 60000)))))) {
                        ($fail)(422, 'RESERVATION_RENEW_LIMIT', 'Chỉ gia hạn một lần tối đa 120 phút, không quá 240 phút từ xác nhận.');
                    }
                    $expires_2 = TuongThich::goi(TuongThich::goi(TuongThich::goi(new NgayGio($requested), 'toISOString', []), 'slice', [0, 23]), 'replace', ['T', ' ']);
                    TuongThich::goi($repo, 'update', [$c_14, 'DatGiuTon', (object) [
                        'issue_id' => TuongThich::lay($row_13, 'id'),
                        'status' => 'ACTIVE',
                    ], (object) [
                        'expires_at' => $expires_2,
                    ]]);
                    ($values_4 = (object) [
                        'expires_at' => $expires_2,
                        'renew_count' => TuongThich::toan('+', TuongThich::lay($row_13, 'renew_count'), 1),
                    ]);
                } else {
                    ($expectState)($row_13, TuongThich::mang(['NHAP', 'DA_PHAN_BO', 'DA_XAC_NHAN', 'HET_HAN']));
                    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_11, 'body'), 'reason'), 'trim', [], true)))) {
                        ($fail)(422, 'REASON_REQUIRED', 'Phải ghi lý do hủy/mở lại.');
                    }
                    if (TuongThich::dung((TuongThich::bang($family_10, 'issues')))) {
                        TuongThich::goi($stock, 'release', [$c_14, $row_13]);
                    }
                    ($values_4 = (object) [
                        'status' => (TuongThich::dung((TuongThich::bang($action, 'cancel'))) ? 'HUY' : 'NHAP'),
                        'allocation_generation' => TuongThich::toan('+', TuongThich::lay($row_13, 'allocation_generation'), 1),
                        'confirmed_at' => null,
                        'expires_at' => GiaTri::Thieu,
                    ]);
                }
            }
            TuongThich::goi($repo, 'update', [$c_14, TuongThich::lay($config_4, 'header'), (object) [
                'id' => TuongThich::lay($row_13, 'id'),
            ], (object) [
                ...TuongThich::thuocTinh($values_4),
                'version' => TuongThich::toan('+', TuongThich::lay($row_13, 'version'), 1),
            ]]);
            $after_2 = TuongThich::goi($repo, 'one', [$c_14, TuongThich::lay($config_4, 'header'), (object) [
                'id' => TuongThich::lay($row_13, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_14, TuongThich::lay($req_11, 'principal'), TuongThich::toan('+', TuongThich::toan('+', $family_10, '.'), $action), TuongThich::lay($config_4, 'header'), TuongThich::lay($row_13, 'id'), $row_13, $after_2, TuongThich::lay($req_11, 'correlationId')]);
            return ($result)($c_14, $family_10, $after_2, $req_11);
        }]);
    };
    $post = function ($family_11 = GiaTri::Thieu, $action_2 = GiaTri::Thieu, $req_12 = GiaTri::Thieu) use (&$context, &$docs, &$requireRow, &$repo, &$stock, &$progress, &$lines, &$expectVersion, &$expectState, &$fail, &$validateQuota, &$d, &$fefo, &$lot, &$sourceReceipt, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_12, TuongThich::toan('+', TuongThich::toan('+', $family_11, '.'), $action_2), function ($c_15 = GiaTri::Thieu) use (&$docs, &$family_11, &$requireRow, &$repo, &$req_12, &$stock, &$progress, &$lines, &$expectVersion, &$expectState, &$fail, &$action_2, &$validateQuota, &$d, &$fefo, &$lot, &$sourceReceipt, &$now, &$result) {
            $config_5 = TuongThich::lay($docs, $family_11);
            $initial_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_15, TuongThich::lay($config_5, 'header'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_12, 'params'), 'id'),
            ]]));
            $warehouse_5 = TuongThich::goi($stock, 'gate', [$c_15, $req_12, TuongThich::lay($initial_3, 'warehouse_id')]);
            TuongThich::goi($stock, 'expire', [$c_15, $req_12, TuongThich::lay($warehouse_5, 'id')]);
            $planIds = (TuongThich::dung((TuongThich::bang($family_11, 'receipts'))) ? TuongThich::goi($progress, 'lockReceiptPlans', [$c_15, TuongThich::goi(($lines)($c_15, $family_11, $initial_3), 'map', [function ($l_14 = GiaTri::Thieu) {
                return TuongThich::lay($l_14, 'product_qc_line_id');
            }])]) : TuongThich::mang([]));
            $row_14 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_15, TuongThich::lay($config_5, 'header'), (object) [
                'id' => TuongThich::lay($initial_3, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_14, TuongThich::lay(TuongThich::lay($req_12, 'body'), 'expectedVersion'));
            ($expectState)($row_14, TuongThich::mang(['DA_XAC_NHAN']));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($row_14, 'allocation_generation'), TuongThich::lay(TuongThich::lay($req_12, 'body'), 'expectedAllocationVersion'))))) {
                ($fail)(409, 'STALE_ALLOCATION', 'Phân bổ đã thay đổi.');
            }
            $expected_3 = (TuongThich::dung((TuongThich::bang($action_2, 'postMaterial'))) ? 'MATERIAL' : (TuongThich::dung((TuongThich::bang($action_2, 'postSale'))) ? 'SALE' : (TuongThich::dung((TuongThich::bang($action_2, 'postReturn'))) ? 'RETURN' : (TuongThich::dung((TuongThich::bang($action_2, 'postRejected'))) ? 'REJECTED' : 'FINISHED'))));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($row_14, 'kind'), $expected_3)))) {
                ($fail)(422, 'POST_KIND_MISMATCH', 'Endpoint không phù hợp loại phiếu.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri78 = (TuongThich::bang($family_11, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_14, 'kind'), 'MATERIAL')) : $_giaTri78))) {
                TuongThich::goi(CacMoDun::lay('modules/production/assignment-repository'), 'assertAssignment', [$c_15, TuongThich::lay($row_14, 'material_request_id'), TuongThich::lay($row_14, 'warehouse_id'), TuongThich::lay(TuongThich::lay($req_12, 'principal'), 'accountId')]);
            }
            // Phiếu nhập thành phẩm / xuất bán đã phân công: chỉ nhân viên được giao mới xác nhận nhập kho / giao hàng thành công.
            if ($lopPC = PhanCongNhapKho::lop((string) $family_11, (string) TuongThich::lay($row_14, 'kind'))) {
                $lopPC::kiemTraNhanVien($c_15, $row_14, TuongThich::lay($req_12, 'principal'), true);
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri79 = (TuongThich::dung($_giaTri80 = (TuongThich::bang($family_11, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_14, 'kind'), 'MATERIAL')) : $_giaTri80)) ? (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($row_14, 'created_by_id')]), TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($req_12, 'principal'), 'accountId')]))) : $_giaTri79))) {
                ($fail)(403, 'MATERIAL_ISSUE_MAKER_CHECKER', 'Nhân viên tiếp nhận phải khác người lập phiếu xuất.');
            }
            $ls_5 = ($lines)($c_15, $family_11, $row_14);
            ($validateQuota)($c_15, $family_11, $row_14, $ls_5, $req_12);
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(new TapGiaTri(TuongThich::goi($ls_5, 'map', [function ($l_15 = GiaTri::Thieu) {
                return TuongThich::chuyen('String', [TuongThich::lay($l_15, 'location_id')]);
            }])))]), 'sort', [function ($a_5 = GiaTri::Thieu, $b_6 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a_5]), TuongThich::chuyen('BigInt', [$b_6]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri81) {
                $id_6 = $_giaTri81;
                TuongThich::goi($stock, 'location', [$c_15, $warehouse_5, $id_6]);
            }
            $holds = (TuongThich::dung((TuongThich::bang($family_11, 'issues'))) ? TuongThich::goi($repo, 'find', [$c_15, 'DatGiuTon', (object) [
                'issue_id' => TuongThich::lay($row_14, 'id'),
                'status' => 'ACTIVE',
            ], (object) [
                'lock' => true,
            ]]) : TuongThich::mang([]));
            if (TuongThich::dung((TuongThich::bang($family_11, 'issues')))) {
                if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($holds, 'length'), TuongThich::lay($ls_5, 'length'))))) {
                    ($fail)(409, 'RESERVATION_REQUIRED', 'Reservation không đủ hoặc đã hết hiệu lực.');
                }
                foreach (TuongThich::lap($holds) as $_giaTri82) {
                    $h = $_giaTri82;
                    $balance_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_15, 'TonKho', (object) [
                        'id' => TuongThich::lay($h, 'balance_id'),
                    ], (object) [
                        'lock' => true,
                    ]]));
                    $reserved_2 = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($balance_3, 'qty_reserved')]), TuongThich::goi($d, 'parse', [TuongThich::lay($h, 'qty_initial')]));
                    if (TuongThich::dung(TuongThich::toan('<', $reserved_2, SoNguyenLon::tao('0')))) {
                        ($fail)(409, 'RESERVATION_INCONSISTENT', 'Reservation cần đối soát.');
                    }
                    TuongThich::goi($repo, 'update', [$c_15, 'TonKho', (object) [
                        'id' => TuongThich::lay($balance_3, 'id'),
                    ], (object) [
                        'qty_reserved' => TuongThich::goi($d, 'format', [$reserved_2]),
                        'version' => TuongThich::chuyen('String', [TuongThich::toan('+', TuongThich::chuyen('BigInt', [TuongThich::lay($balance_3, 'version')]), SoNguyenLon::tao('1'))]),
                    ]]);
                }
                ($fefo)($c_15, $row_14, $ls_5);
            }
            $postingId = TuongThich::goi($repo, 'insert', [$c_15, 'StockPosting', (object) [
                TuongThich::lay($config_5, 'fk') => TuongThich::lay($row_14, 'id'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_12, 'principal'), 'accountId'),
            ]]);
            $quarantineMoves = []; // vị trí cách ly ở kho khác cần tính lại sức chứa
            foreach (TuongThich::lap($ls_5) as $_giaTri83) {
                $l_16 = $_giaTri83;
                $kind_5 = (TuongThich::dung(TuongThich::lay($l_16, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT');
                $lotRow_4 = ($lot)($c_15, (object) [
                    'lotKind' => $kind_5,
                    'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri84 = TuongThich::lay($l_16, 'material_lot_id')) ? $_giaTri84 : TuongThich::lay($l_16, 'product_lot_id'))]),
                ], $kind_5, (TuongThich::bang(TuongThich::lay($row_14, 'kind'), 'REJECTED')));
                $loc_2 = TuongThich::goi($stock, 'location', [$c_15, $warehouse_5, TuongThich::lay($l_16, 'location_id')]);
                $conversion = TuongThich::goi($stock, 'unitQuantity', [$c_15, $kind_5, $lotRow_4, TuongThich::lay($l_16, 'unit_id'), TuongThich::lay($l_16, 'qty_input'), TuongThich::lay($l_16, 'packaging_version_id')]);
                if (TuongThich::dung((TuongThich::dung($_giaTri85 = (!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($conversion, 'qty')]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_16, 'qty_base')])))) ? $_giaTri85 : (!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($conversion, 'factor'), 9]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_16, 'factor_snapshot'), 9])))))) {
                    ($fail)(409, 'CONVERSION_CHANGED', 'Quy đổi không còn trùng snapshot phân bổ, cần điều phối lại.');
                }
                $qcSource = (TuongThich::dung((TuongThich::bang($family_11, 'receipts'))) ? ($sourceReceipt)($c_15, $row_14, $l_16, $req_12) : null);
                $quarantine = GiaTri::Thieu;
                if (TuongThich::dung((TuongThich::dung($_giaTri86 = $qcSource) ? (TuongThich::dung($_giaTri87 = TuongThich::lay(TuongThich::lay($qcSource, 'origin'), '_rework')) ? $_giaTri87 : (TuongThich::bang(TuongThich::lay(TuongThich::lay($qcSource, 'config'), 'kind'), 'returnQc'))) : $_giaTri86))) {
                    $receptionLine = (TuongThich::dung(TuongThich::lay(TuongThich::lay($qcSource, 'origin'), '_rework')) ? TuongThich::lay($qcSource, 'origin') : ($requireRow)(TuongThich::goi($repo, 'one', [$c_15, 'ChiTietTiepNhanTra', (object) [
                        'id' => TuongThich::lay(TuongThich::lay($qcSource, 'q'), 'source_line_id'),
                    ]])));
                    // Phần cách ly nằm ở kho đã tiếp nhận (kho kiểm soát); phiếu nhập hàng trả có thể ghi vào Kho thành phẩm.
                    $srcWarehouseId = (string) TuongThich::lay(TuongThich::lay($qcSource, 'origin'), 'warehouse_id');
                    $srcWarehouse = $srcWarehouseId === '' || $srcWarehouseId === (string) TuongThich::lay($warehouse_5, 'id')
                        ? $warehouse_5 : TuongThich::goi($stock, 'gate', [$c_15, $req_12, $srcWarehouseId]);
                    $sourceLoc = TuongThich::goi($stock, 'location', [$c_15, $srcWarehouse, TuongThich::lay($receptionLine, 'location_id')]);
                    ($quarantine = TuongThich::goi($stock, 'balance', [$c_15, $srcWarehouse, $sourceLoc, $kind_5, $lotRow_4, 'QUARANTINE']));
                    if ($srcWarehouse !== $warehouse_5) {
                        $quarantineMoves[] = [$srcWarehouse, (string) TuongThich::lay($sourceLoc, 'id')];
                    }
                    TuongThich::goi($stock, 'move', [$c_15, (object) [
                        'postingId' => $postingId,
                        'balance' => $quarantine,
                        'delta' => TuongThich::am(TuongThich::goi($d, 'parse', [TuongThich::lay($l_16, 'qty_base')])),
                        'receiptLineId' => TuongThich::lay($l_16, 'id'),
                        'reason' => 'Chuyển phần QC hàng trả đạt khỏi cách ly',
                    ]]);
                }
                TuongThich::goi($stock, 'storage', [$c_15, $loc_2, $kind_5, $lotRow_4, (object) [
                    'placement' => (TuongThich::bang($family_11, 'receipts')),
                ]]);
                // Khác kho (hàng trả về Kho thành phẩm): tồn đích dùng hệ số sức chứa của kho đích, không chép từ phần cách ly.
                $balance_4 = TuongThich::goi($stock, 'balance', [$c_15, $warehouse_5, $loc_2, $kind_5, $lotRow_4, (TuongThich::dung((TuongThich::bang(TuongThich::lay($row_14, 'kind'), 'REJECTED'))) ? 'FAILED' : 'DAT'),
                    (isset($srcWarehouse) && $srcWarehouse !== $warehouse_5) ? GiaTri::Thieu : $quarantine]);
                unset($srcWarehouse);
                TuongThich::goi($stock, 'move', [$c_15, (object) [
                    'postingId' => $postingId,
                    'balance' => TuongThich::goi($repo, 'one', [$c_15, 'TonKho', (object) [
                        'id' => TuongThich::lay($balance_4, 'id'),
                    ], (object) [
                        'lock' => true,
                    ]]),
                    'delta' => TuongThich::toan('*', (TuongThich::dung((TuongThich::bang($family_11, 'receipts'))) ? SoNguyenLon::tao('1') : TuongThich::am(SoNguyenLon::tao('1'))), TuongThich::goi($d, 'parse', [TuongThich::lay($l_16, 'qty_base')])),
                    (TuongThich::dung((TuongThich::bang($family_11, 'receipts'))) ? 'receiptLineId' : 'issueLineId') => TuongThich::lay($l_16, 'id'),
                    'reason' => (TuongThich::dung((TuongThich::bang($family_11, 'receipts'))) ? 'Ghi sổ nhập kho đã xác nhận' : 'Ghi sổ xuất kho, tiêu thụ reservation'),
                ]]);
                if (TuongThich::dung((TuongThich::bang($family_11, 'issues')))) {
                    $hold = ($requireRow)(TuongThich::goi($holds, 'find', [function ($h_2 = GiaTri::Thieu) use ($l_16) {
                        return (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($h_2, 'issue_line_id')]), TuongThich::chuyen('String', [TuongThich::lay($l_16, 'id')])));
                    }]));
                    TuongThich::goi($repo, 'update', [$c_15, 'DatGiuTon', (object) [
                        'id' => TuongThich::lay($hold, 'id'),
                    ], (object) [
                        'status' => 'CONSUMED',
                        'qty_consumed' => TuongThich::lay($hold, 'qty_initial'),
                    ]]);
                } else {
                    if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($lotRow_4, 'first_received_at')))) {
                        TuongThich::goi($repo, 'update', [$c_15, (TuongThich::dung((TuongThich::bang($kind_5, 'MATERIAL'))) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
                            'id' => TuongThich::lay($lotRow_4, 'id'),
                        ], (object) [
                            'first_received_at' => ($now)(),
                        ]]);
                    }
                }
            }
            foreach ($quarantineMoves as [$qWarehouse, $qLocationId]) {
                TuongThich::goi($stock, 'capacity', [$c_15, $qWarehouse, TuongThich::mang([$qLocationId])]);
            }
            if (TuongThich::dung((TuongThich::bang($family_11, 'receipts')))) {
                TuongThich::goi($stock, 'capacity', [$c_15, $warehouse_5, TuongThich::goi($ls_5, 'map', [function ($l_17 = GiaTri::Thieu) {
                    return TuongThich::chuyen('String', [TuongThich::lay($l_17, 'location_id')]);
                }])]);
            }
            TuongThich::goi($repo, 'update', [$c_15, TuongThich::lay($config_5, 'header'), (object) [
                'id' => TuongThich::lay($row_14, 'id'),
            ], (object) [
                'status' => 'HOAN_THANH',
                'posted_at' => ($now)(),
                'version' => TuongThich::toan('+', TuongThich::lay($row_14, 'version'), 1),
            ]]);
            if (TuongThich::dung((TuongThich::dung($_giaTri88 = (TuongThich::bang($family_11, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_14, 'kind'), 'MATERIAL')) : $_giaTri88))) {
                $source_4 = TuongThich::goi($repo, 'one', [$c_15, 'PhieuXuatKhoNguyenLieu', (object) [
                    'id' => TuongThich::lay($row_14, 'material_request_id'),
                ], (object) [
                    'lock' => true,
                ]]);
                $complete = true;
                foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_15, 'ChiTietYeuCauXuatNL', (object) [
                    'request_id' => TuongThich::lay($source_4, 'id'),
                ]])) as $_giaTri89) {
                    $l_18 = $_giaTri89;
                    if (TuongThich::dung(TuongThich::toan('<', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'issuePosted', [$c_15, 'material_request_line_id', TuongThich::lay($l_18, 'id')])]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_18, 'qty_base')])))) {
                        ($complete = false);
                    }
                }
                TuongThich::goi($repo, 'update', [$c_15, 'PhieuXuatKhoNguyenLieu', (object) [
                    'id' => TuongThich::lay($source_4, 'id'),
                ], (object) [
                    'status' => (TuongThich::dung($complete) ? 'HOAN_THANH' : 'DANG_CAP'),
                    'version' => TuongThich::toan('+', TuongThich::lay($source_4, 'version'), 1),
                    'updated_at' => ($now)(),
                ]]);
                $planLine = ($requireRow)(TuongThich::goi($repo, 'one', [$c_15, 'ChiTietKeHoachSanXuat', (object) [
                    'id' => TuongThich::lay($source_4, 'plan_line_id'),
                ]]));
                TuongThich::goi($progress, 'markStarted', [$c_15, TuongThich::lay($planLine, 'plan_id'), $req_12]);
            }
            if (TuongThich::dung((TuongThich::bang($family_11, 'receipts')))) {
                $origins = new BangGiaTri();
                foreach (TuongThich::lap($ls_5) as $_giaTri90) {
                    $l_19 = $_giaTri90;
                    $src_2 = ($sourceReceipt)($c_15, $row_14, $l_19, $req_12);
                    TuongThich::goi($origins, 'set', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::lay(TuongThich::lay($src_2, 'config'), 'kind'), ':'), TuongThich::lay(TuongThich::lay($src_2, 'origin'), 'id')), ':'), !TuongThich::dung(!TuongThich::dung(TuongThich::lay(TuongThich::lay($src_2, 'origin'), '_rework')))), $src_2]);
                }
                foreach (TuongThich::lap(TuongThich::goi($origins, 'values', [])) as $_giaTri91) {
                    $_giaTri92 = $_giaTri91;
                    $qconfig = TuongThich::lay($_giaTri92, 'config');
                    $t_2 = TuongThich::lay($_giaTri92, 't');
                    $origin_2 = TuongThich::lay($_giaTri92, 'origin');
                    if (TuongThich::dung(TuongThich::lay($origin_2, '_rework'))) {
                        continue;
                    }
                    $sourceLines = TuongThich::goi($repo, 'find', [$c_15, TuongThich::lay($t_2, 'sourceLine'), (object) [
                        TuongThich::lay($t_2, 'sourceKey') => TuongThich::lay($origin_2, 'id'),
                    ]]);
                    $complete_2 = TuongThich::toan('>', TuongThich::lay($sourceLines, 'length'), 0);
                    foreach (TuongThich::lap($sourceLines) as $_giaTri93) {
                        $sourceLine = $_giaTri93;
                        if (TuongThich::dung(TuongThich::toan('<', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'receivedFromSource', [$c_15, TuongThich::lay($qconfig, 'kind'), TuongThich::lay($sourceLine, 'id')])]), TuongThich::goi($d, 'parse', [TuongThich::lay($sourceLine, TuongThich::lay($t_2, 'quantity'))])))) {
                            ($complete_2 = false);
                        }
                    }
                    $next = (TuongThich::dung($complete_2) ? 'HOAN_THANH' : (TuongThich::dung((TuongThich::bang(TuongThich::lay($qconfig, 'kind'), 'productQc'))) ? 'DANG_NHAP' : (TuongThich::dung((TuongThich::bang(TuongThich::lay($qconfig, 'kind'), 'materialQc'))) ? 'NHAN_MOT_PHAN' : TuongThich::lay($origin_2, 'status'))));
                    if (TuongThich::dung((!TuongThich::bang($next, TuongThich::lay($origin_2, 'status'))))) {
                        TuongThich::goi($repo, 'update', [$c_15, TuongThich::lay($t_2, 'source'), (object) [
                            'id' => TuongThich::lay($origin_2, 'id'),
                        ], (object) [
                            'status' => $next,
                            'version' => TuongThich::toan('+', TuongThich::lay($origin_2, 'version'), 1),
                        ]]);
                        TuongThich::goi($repo, 'audit', [$c_15, TuongThich::lay($req_12, 'principal'), 'receipts.sourceProgress', TuongThich::lay($t_2, 'source'), TuongThich::lay($origin_2, 'id'), $origin_2, (object) [
                            ...TuongThich::thuocTinh($origin_2),
                            'status' => $next,
                        ], TuongThich::lay($req_12, 'correlationId')]);
                    }
                }
            }
            $markDelivered = $family_11 === 'issues' && TuongThich::lay(TuongThich::lay($req_12, 'body'), 'markDelivered') === true;
            if ($markDelivered && !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_12, 'principal'), 'permissions'), 'includes', ['deliveries.confirm']))) {
                ($fail)(403, 'FORBIDDEN', 'Bạn không có quyền xác nhận giao hàng thành công.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri94 = (TuongThich::bang($family_11, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_14, 'kind'), 'SALE')) : $_giaTri94))) {
                $dispatchId = TuongThich::goi($repo, 'insert', [$c_15, 'DotGiaoHang', (object) [
                    'issue_id' => TuongThich::lay($row_14, 'id'),
                    'order_id' => TuongThich::lay($row_14, 'order_id'),
                ]]);
                foreach (TuongThich::lap($ls_5) as $_giaTri95) {
                    $l_20 = $_giaTri95;
                    TuongThich::goi($repo, 'insert', [$c_15, 'ChiTietGiaoHang', (object) [
                        'delivery_id' => $dispatchId,
                        'issue_line_id' => TuongThich::lay($l_20, 'id'),
                        'qty_dispatched' => TuongThich::lay($l_20, 'qty_base'),
                        // Nhân viên bấm "Giao hàng thành công": giao đủ ngay lúc ghi sổ xuất.
                        ...($markDelivered ? ['qty_delivered' => TuongThich::lay($l_20, 'qty_base'), 'last_delivered_at' => ($now)()] : []),
                    ]]);
                }
                $order = TuongThich::goi($repo, 'one', [$c_15, 'DonHang', (object) [
                    'id' => TuongThich::lay($row_14, 'order_id'),
                ], (object) [
                    'lock' => true,
                ]]);
                TuongThich::goi($repo, 'update', [$c_15, 'DonHang', (object) [
                    'id' => TuongThich::lay($order, 'id'),
                ], (object) [
                    'status' => $markDelivered && GiaoHangNgay::donDaGiaoDu($c_15, TuongThich::lay($order, 'id')) ? 'DA_GIAO' : 'DANG_GIAO',
                    'version' => TuongThich::toan('+', TuongThich::lay($order, 'version'), 1),
                    'updated_at' => ($now)(),
                ]]);
                if ($markDelivered) {
                    TuongThich::goi($repo, 'audit', [$c_15, TuongThich::lay($req_12, 'principal'), 'deliveries.confirm', 'DotGiaoHang', $dispatchId, null, (object) [
                        'issueId' => TuongThich::chuyen('String', [TuongThich::lay($row_14, 'id')]),
                        'deliveredInFull' => true,
                        'source' => 'issues.postSale.markDelivered',
                    ], TuongThich::lay($req_12, 'correlationId')]);
                }
            }
            if (TuongThich::dung((TuongThich::bang($family_11, 'receipts')))) {
                TuongThich::goi($progress, 'refresh', [$c_15, $planIds, $req_12]);
            }
            $after_3 = TuongThich::goi($repo, 'one', [$c_15, TuongThich::lay($config_5, 'header'), (object) [
                'id' => TuongThich::lay($row_14, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_15, TuongThich::lay($req_12, 'principal'), TuongThich::toan('+', TuongThich::toan('+', $family_11, '.'), $action_2), TuongThich::lay($config_5, 'header'), TuongThich::lay($row_14, 'id'), $row_14, $after_3, TuongThich::lay($req_12, 'correlationId')]);
            if (TuongThich::dung((TuongThich::dung($_giaTri96 = (TuongThich::bang($family_11, 'issues'))) ? (TuongThich::bang(TuongThich::lay($row_14, 'kind'), 'MATERIAL')) : $_giaTri96))) {
                TuongThich::goi($repo, 'audit', [$c_15, TuongThich::lay($req_12, 'principal'), 'issues.material.accepted', TuongThich::lay($config_5, 'header'), TuongThich::lay($row_14, 'id'), (object) [
                    'status' => TuongThich::lay($row_14, 'status'),
                ], (object) [
                    'status' => TuongThich::lay($after_3, 'status'),
                    'acceptedBy' => TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($req_12, 'principal'), 'accountId')]),
                    'acceptedAt' => TuongThich::lay($after_3, 'posted_at'),
                    'postingId' => TuongThich::chuyen('String', [$postingId]),
                    'allocationVersion' => TuongThich::lay($row_14, 'allocation_generation'),
                ], TuongThich::lay($req_12, 'correlationId')]);
            }
            return ($result)($c_15, $family_11, $after_3, $req_12);
        }]);
    };
    $search = function ($req_13 = GiaTri::Thieu) use (&$context, &$repo, &$businessDate, &$d) {
        return TuongThich::goi($context, 'read', [function ($c_16 = GiaTri::Thieu) use (&$req_13, &$repo, &$businessDate, &$d) {
            $page_2 = (TuongThich::dung($_giaTri97 = TuongThich::lay(TuongThich::lay($req_13, 'query'), 'page')) ? $_giaTri97 : 1);
            $pageSize_2 = (TuongThich::dung($_giaTri98 = TuongThich::lay(TuongThich::lay($req_13, 'query'), 'pageSize')) ? $_giaTri98 : 20);
            $_giaTri99 = TuongThich::goi($repo, 'search', [$c_16, TuongThich::lay($req_13, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_13, 'query')),
                'page' => $page_2,
                'pageSize' => $pageSize_2,
            ]]);
            $rows_2 = TuongThich::lay($_giaTri99, 'rows');
            $total_2 = TuongThich::lay($_giaTri99, 'total');
            return (object) [
                'data' => TuongThich::goi(CacMoDun::lay('shared/reference-names'), 'describeRows', [$c_16, TuongThich::goi($rows_2, 'map', [function ($r_2 = GiaTri::Thieu) use (&$businessDate, &$d, &$c_16) {
                    $quality = TuongThich::lay($r_2, 'quality_bucket');
                    $expiry = TuongThich::lay($r_2, 'expires_on');
                    $availabilityReason = match (true) {
                        $quality === 'QUARANTINE' => 'Hàng đang cách ly',
                        $quality === 'FAILED' => 'Hàng không đạt QC',
                        $quality === 'EXPIRED', $expiry && $expiry < ($businessDate)() => 'Lô hết hạn',
                        TuongThich::dung(TuongThich::lay($r_2, 'count_locked')) => 'Vị trí đang khóa kiểm kê',
                        !TuongThich::dung(TuongThich::lay($r_2, 'eligible')) => 'Kho, vị trí hoặc lô ngừng hoạt động',
                        default => null,
                    };
                    return (object) [
                        'id' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'id')]),
                        'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'warehouse_id')]),
                        'locationId' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'location_id')]),
                        'lotKind' => (TuongThich::dung(TuongThich::lay($r_2, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT'),
                        'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri100 = TuongThich::lay($r_2, 'material_lot_id')) ? $_giaTri100 : TuongThich::lay($r_2, 'product_lot_id'))]),
                        'itemId' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'item_id')]),
                        'itemCode' => TuongThich::lay($r_2, 'item_code'),
                        'itemName' => TuongThich::lay($r_2, 'item_name'),
                        'lotCode' => TuongThich::lay($r_2, 'lot_code'),
                        'qualityBucket' => TuongThich::lay($r_2, 'quality_bucket'),
                        'unitId' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'unit_id')]),
                        'availabilityReason' => $availabilityReason,
                        'onHand' => TuongThich::lay($r_2, 'qty_on_hand'),
                        'reserved' => TuongThich::lay($r_2, 'active_reserved'),
                        'available' => (TuongThich::dung((TuongThich::dung($_giaTri101 = (TuongThich::dung($_giaTri102 = TuongThich::lay($r_2, 'eligible')) ? (TuongThich::bang(TuongThich::lay($r_2, 'quality_bucket'), 'DAT')) : $_giaTri102)) ? (TuongThich::dung($_giaTri103 = !TuongThich::dung(TuongThich::lay($r_2, 'expires_on'))) ? $_giaTri103 : TuongThich::toan('>=', TuongThich::lay($r_2, 'expires_on'), ($businessDate)())) : $_giaTri101)) ? TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($r_2, 'qty_on_hand')]), TuongThich::goi($d, 'parse', [TuongThich::lay($r_2, 'active_reserved')]))]) : '0.000000'),
                        'expiresOn' => TuongThich::lay($r_2, 'expires_on'),
                        'defectNote' => MoTaHangLoi::cho($c_16, (TuongThich::dung(TuongThich::lay($r_2, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT'), (string) (TuongThich::dung($_l = TuongThich::lay($r_2, 'material_lot_id')) ? $_l : TuongThich::lay($r_2, 'product_lot_id')), (string) TuongThich::lay($r_2, 'warehouse_id'), (string) TuongThich::lay($r_2, 'quality_bucket')),
                        'version' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'version')]),
                    ];
                }])]),
                'meta' => (object) [
                    'page' => $page_2,
                    'pageSize' => $pageSize_2,
                    'total' => $total_2,
                ],
            ];
        }]);
    };
    $reservations = function ($req_14 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$assertReadable, &$d) {
        return TuongThich::goi($context, 'read', [function ($c_17 = GiaTri::Thieu) use (&$requireRow, &$repo, &$req_14, &$assertReadable, &$d) {
            $row_15 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_17, 'PhieuXuatKho', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_14, 'params'), 'id'),
            ]]));
            ($assertReadable)($c_17, 'issues', $row_15, $req_14);
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi(TuongThich::goi($repo, 'find', [$c_17, 'DatGiuTon', (object) [
                    'issue_id' => TuongThich::lay($row_15, 'id'),
                ]]), 'map', [function ($h_3 = GiaTri::Thieu) use (&$requireRow, &$repo, &$c_17, &$d) {
                    $line_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_17, 'ChiTietPhieuXuat', (object) [
                        'id' => TuongThich::lay($h_3, 'issue_line_id'),
                    ]]));
                    $expired = (TuongThich::dung($_giaTri104 = (TuongThich::bang(TuongThich::lay($h_3, 'status'), 'ACTIVE'))) ? TuongThich::toan('<=', TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($h_3, 'expires_at')]), 'replace', [' ', 'T']), 'Z')]), TuongThich::goi(TuongThich::toanCuc('Date'), 'now', [])) : $_giaTri104);
                    return (object) [
                        'id' => TuongThich::chuyen('String', [TuongThich::lay($h_3, 'id')]),
                        'issueId' => TuongThich::chuyen('String', [TuongThich::lay($h_3, 'issue_id')]),
                        'issueLineId' => TuongThich::chuyen('String', [TuongThich::lay($h_3, 'issue_line_id')]),
                        'balanceId' => TuongThich::chuyen('String', [TuongThich::lay($h_3, 'balance_id')]),
                        'demandId' => (TuongThich::dung(TuongThich::lay($h_3, 'demand_id')) ? TuongThich::chuyen('String', [TuongThich::lay($h_3, 'demand_id')]) : null),
                        'allocationVersion' => TuongThich::lay($line_2, 'generation'),
                        'quantityInitialBase' => TuongThich::lay($h_3, 'qty_initial'),
                        'quantityConsumedBase' => TuongThich::lay($h_3, 'qty_consumed'),
                        'quantityReleasedBase' => TuongThich::lay($h_3, 'qty_released'),
                        'quantityRemainingBase' => (TuongThich::dung((TuongThich::dung($_giaTri105 = (TuongThich::bang(TuongThich::lay($h_3, 'status'), 'ACTIVE'))) ? !TuongThich::dung($expired) : $_giaTri105)) ? TuongThich::goi($d, 'format', [TuongThich::toan('-', TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($h_3, 'qty_initial')]), TuongThich::goi($d, 'parse', [TuongThich::lay($h_3, 'qty_consumed')])), TuongThich::goi($d, 'parse', [TuongThich::lay($h_3, 'qty_released')]))]) : '0.000000'),
                        'status' => (TuongThich::dung($expired) ? 'EXPIRED' : TuongThich::lay($h_3, 'status')),
                        'expiresAt' => TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($h_3, 'expires_at')]), 'replace', [' ', 'T']), 'Z'),
                    ];
                }])]),
            ];
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'allocate' => $allocate,
        'command' => $command,
        'post' => $post,
        'search' => $search,
        'reservations' => $reservations,
        // Lựa chọn nhân viên cho phiếu nhập thành phẩm (receiptAssignments.options, chỉ đọc).
        // Lựa chọn nhân viên giao hàng cho phiếu xuất bán (issueAssignments.options, chỉ đọc).
        'issueStaffOptions' => function ($req_r = GiaTri::Thieu) use (&$context) {
            return TuongThich::goi($context, 'read', [function ($c_r = GiaTri::Thieu) use (&$req_r) {
                return (object) ['data' => TuongThich::mang(PhanCongXuatBan::luaChon($c_r, TuongThich::lay($req_r, 'principal')))];
            }]);
        },
        'receiptStaffOptions' => function ($req_r = GiaTri::Thieu) use (&$context) {
            return TuongThich::goi($context, 'read', [function ($c_r = GiaTri::Thieu) use (&$req_r) {
                // Gồm nhân viên nhập thành phẩm (loai=FINISHED) và nhập hàng trả (loai=RETURN); form lọc theo loai.
                $p_r = TuongThich::lay($req_r, 'principal');
                return (object) ['data' => TuongThich::mang([...PhanCongNhapKho::luaChon($c_r, $p_r), ...PhanCongNhapHangTra::luaChon($c_r, $p_r), ...PhanCongNhapHangLoi::luaChon($c_r, $p_r), ...PhanCongNhapNguyenLieu::luaChon($c_r, $p_r)])];
            }]);
        },
        'materialSuggestions' => function ($req_15 = GiaTri::Thieu) use (&$context) {
            return TuongThich::goi($context, 'read', [function ($c_18 = GiaTri::Thieu) use (&$req_15) {
                return TuongThich::goi(CacMoDun::lay('modules/inventory/material-issue-suggestions'), 'suggestions', [$c_18, $req_15]);
            }]);
        },
        'saleSuggestions' => function ($req_16 = GiaTri::Thieu) use (&$context) {
            return TuongThich::goi($context, 'read', [function ($c_19 = GiaTri::Thieu) use (&$req_16) {
                return TuongThich::goi(CacMoDun::lay('modules/inventory/sale-issue-suggestions'), 'suggestions', [$c_19, $req_16]);
            }]);
        },
    ];
};
$repo = CacMoDun::lay('modules/inventory/repository');
$stock = CacMoDun::lay('modules/inventory/stock-service');
$d = CacMoDun::lay('shared/decimal');
$policy = CacMoDun::lay('shared/business-policy');
$qc = TuongThich::lay(CacMoDun::lay('modules/qc/repository'), 'definitions');
$progress = CacMoDun::lay('modules/production/progress');
$_giaTri107 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri107, 'fail');
$requireRow = TuongThich::lay($_giaTri107, 'requireRow');
$expectVersion = TuongThich::lay($_giaTri107, 'expectVersion');
$expectState = TuongThich::lay($_giaTri107, 'expectState');
$scope = TuongThich::lay($_giaTri107, 'scope');
$businessDate = TuongThich::lay($_giaTri107, 'businessDate');
$now = TuongThich::lay($_giaTri107, 'now');
$docs = (object) [
    'receipts' => (object) [
        'header' => 'PhieuNhapKho',
        'line' => 'ChiTietPhieuNhap',
        'fk' => 'receipt_id',
    ],
    'issues' => (object) [
        'header' => 'PhieuXuatKho',
        'line' => 'ChiTietPhieuXuat',
        'fk' => 'issue_id',
    ],
];
$receiptKinds = (object) [
    'MATERIAL' => (object) [
        'kind' => 'materialQc',
        'field' => 'material_qc_line_id',
    ],
    'FINISHED' => (object) [
        'kind' => 'productQc',
        'field' => 'product_qc_line_id',
    ],
    'RETURN' => (object) [
        'kind' => 'returnQc',
        'field' => 'return_qc_line_id',
    ],
];
return (object) [
    'createInventoryService' => $createInventoryService,
];
