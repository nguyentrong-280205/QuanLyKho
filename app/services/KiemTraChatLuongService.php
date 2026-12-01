<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/qc/service.js.
$createQcService = function ($context = GiaTri::Thieu) use (&$repo, &$requireRow, &$fail, &$d, &$expectState, &$expectVersion, &$now, &$scope) {
    $sourceScope = function ($req = GiaTri::Thieu, $t = GiaTri::Thieu, $row = GiaTri::Thieu) {
        TuongThich::goi(CacMoDun::lay('modules/qc/source-access'), 'assertSourceScope', [TuongThich::lay($req, 'principal'), $t, $row]);
    };
    $source = function ($c = GiaTri::Thieu, $kind = GiaTri::Thieu, $header = GiaTri::Thieu, $req_2 = GiaTri::Thieu, $lock = GiaTri::Thieu) use (&$repo, &$requireRow, &$sourceScope, &$fail) {
        $lock = (($_giaTri1 = $lock) === GiaTri::Thieu ? false : $_giaTri1);
        $t_2 = TuongThich::lay(TuongThich::lay($repo, 'definitions'), $kind);
        $row_2 = ($requireRow)(TuongThich::goi($repo, 'origin', [$c, $kind, $header, (object) [
            'lock' => $lock,
        ]]));
        ($sourceScope)($req_2, $t_2, $row_2);
        if (TuongThich::dung((TuongThich::dung($_giaTri2 = TuongThich::lay($row_2, '_rework')) ? (!TuongThich::bang(TuongThich::lay($row_2, 'source_qc_type'), TuongThich::lay((object) [
            'materialQc' => 'MATERIAL',
            'productQc' => 'PRODUCT',
            'returnQc' => 'RETURN',
        ], $kind))) : $_giaTri2))) {
            ($fail)(422, 'REWORK_QC_TYPE', 'Loại QC không trùng đợt tái xử lý.');
        }
        return $row_2;
    };
    $result = function ($c_2 = GiaTri::Thieu, $kind_2 = GiaTri::Thieu, $row_3 = GiaTri::Thieu, $req_3 = GiaTri::Thieu) use (&$repo, &$source, &$requireRow, &$d, &$fail) {
        $t_3 = TuongThich::lay(TuongThich::lay($repo, 'definitions'), $kind_2);
        $origin = ($source)($c_2, $kind_2, $row_3, $req_3);
        $output = TuongThich::mang([]);
        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_2, TuongThich::lay($t_3, 'line'), (object) [
            'qc_id' => TuongThich::lay($row_3, 'id'),
        ]])) as $_giaTri3) {
            $l = $_giaTri3;
            $material = (TuongThich::bang($kind_2, 'materialQc'));
            $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_2, (TuongThich::dung($material) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
                'id' => TuongThich::lay($l, TuongThich::lay($t_3, 'lot')),
            ]]));
            $item = ($requireRow)(TuongThich::goi($repo, 'one', [$c_2, (TuongThich::dung($material) ? 'NguyenLieu' : 'ThanhPham'), (object) [
                'id' => (TuongThich::dung($_giaTri4 = TuongThich::lay($lot, 'material_id')) ? $_giaTri4 : TuongThich::lay($lot, 'product_id')),
            ]]));
            $field = TuongThich::lay((object) [
                'materialQc' => 'material_qc_line_id',
                'productQc' => 'product_qc_line_id',
                'returnQc' => 'return_qc_line_id',
            ], $kind_2);
            $received = TuongThich::goi($repo, 'receivedGood', [$c_2, $kind_2, TuongThich::lay($l, 'id')]);
            $used = TuongThich::goi(CacMoDun::lay('modules/inventory/repository'), 'receiptUsed', [$c_2, $field, TuongThich::lay($l, 'id'), '0']);
            $remaining = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($l, 'qty_accepted')]), TuongThich::goi($d, 'parse', [$used]));
            if (TuongThich::dung(TuongThich::toan('<', $remaining, SoNguyenLon::tao('0')))) {
                ($fail)(409, 'QC_QUOTA_INCONSISTENT', 'Quota QC cần đối soát.');
            }
            TuongThich::goi($output, 'push', [(object) [
                'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                'sourceLineId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri5 = TuongThich::lay($l, 'source_line_id')) ? $_giaTri5 : TuongThich::lay($l, 'rework_batch_id'))]),
                'lotId' => TuongThich::chuyen('String', [TuongThich::lay($l, TuongThich::lay($t_3, 'lot'))]),
                // Tên hiển thị (người xem QC có thể không có quyền đọc danh mục lô): mã lô và mặt hàng của dòng nguồn.
                'lotCode' => TuongThich::lay($lot, 'code'),
                'sourceLineName' => trim(TuongThich::lay($item, 'code') . ' — ' . TuongThich::lay($item, 'name'))
                    . (TuongThich::dung(TuongThich::lay($l, 'rework_batch_id')) ? ' (đợt tái xử lý)' : ''),
                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($item, 'base_unit_id')]),
                'inspectedBase' => TuongThich::lay($l, 'qty_inspected'),
                'quantityInspectedBase' => TuongThich::lay($l, 'qty_inspected'),
                'acceptedBase' => TuongThich::lay($l, 'qty_accepted'),
                'rejectedBase' => TuongThich::lay($l, 'qty_rejected'),
                'receivedGoodBase' => $received,
                'remainingAcceptedBase' => TuongThich::goi($d, 'format', [$remaining]),
                'batchSequence' => TuongThich::lay($l, 'batch_sequence'),
                ...TuongThich::thuocTinh((TuongThich::dung(TuongThich::lay($l, 'rejection_reason')) ? (object) [
                    'rejectionReason' => TuongThich::lay($l, 'rejection_reason'),
                ] : (object) [])),
                ...TuongThich::thuocTinh((TuongThich::dung(TuongThich::lay($l, 'condition_note')) ? (object) [
                    'condition' => TuongThich::lay($l, 'condition_note'),
                ] : (object) [])),
            ]]);
        }
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row_3, 'id')]),
            'code' => MaChungTu::theoId($t_3->header, $row_3->id),
            'sourceCode' => isset($row_3->source_id) ? ($origin->code ?? MaChungTu::theoId('TiepNhanTra', $origin->id)) : GiaTri::Thieu,
            'reworkBatchCode' => isset($row_3->rework_batch_id) ? MaChungTu::theoId('DotTaiXuLy', $row_3->rework_batch_id) : GiaTri::Thieu,
            'sourceId' => (TuongThich::dung(TuongThich::lay($row_3, 'source_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row_3, 'source_id')]) : GiaTri::Thieu),
            'reworkBatchId' => (TuongThich::dung(TuongThich::lay($row_3, 'rework_batch_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row_3, 'rework_batch_id')]) : GiaTri::Thieu),
            'status' => TuongThich::lay($row_3, 'status'),
            'version' => TuongThich::lay($row_3, 'version'),
            'lines' => $output,
        ];
    };
    $list = function ($kind_3 = GiaTri::Thieu, $req_4 = GiaTri::Thieu) use (&$context, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$req_4, &$repo, &$kind_3, &$result) {
            $page = (TuongThich::dung($_giaTri6 = TuongThich::lay(TuongThich::lay($req_4, 'query'), 'page')) ? $_giaTri6 : 1);
            $pageSize = (TuongThich::dung($_giaTri7 = TuongThich::lay(TuongThich::lay($req_4, 'query'), 'pageSize')) ? $_giaTri7 : 20);
            $_giaTri8 = TuongThich::goi($repo, 'list', [$c_3, $kind_3, TuongThich::lay($req_4, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_4, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri8, 'rows');
            $total = TuongThich::lay($_giaTri8, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($r = GiaTri::Thieu) use (&$result, &$c_3, &$kind_3, &$req_4) {
                    return ($result)($c_3, $kind_3, $r, $req_4);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($kind_4 = GiaTri::Thieu, $req_5 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$result, &$kind_4, &$requireRow, &$repo, &$req_5) {
            return ($result)($c_4, $kind_4, ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, TuongThich::lay(TuongThich::lay(TuongThich::lay($repo, 'definitions'), $kind_4), 'header'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
            ]])), $req_5);
        }]);
    };
    $create = function ($kind_5 = GiaTri::Thieu, $req_6 = GiaTri::Thieu) use (&$context, &$repo, &$fail, &$source, &$expectState, &$requireRow, &$d, &$result) {
        return TuongThich::goi($context, 'write', [$req_6, TuongThich::toan('+', $kind_5, '.create'), function ($c_5 = GiaTri::Thieu) use (&$repo, &$kind_5, &$req_6, &$fail, &$source, &$expectState, &$requireRow, &$d, &$result) {
            $t_4 = TuongThich::lay(TuongThich::lay($repo, 'definitions'), $kind_5);
            $b = TuongThich::lay($req_6, 'body');
            if (TuongThich::dung((TuongThich::bang(!TuongThich::dung(!TuongThich::dung(TuongThich::lay($b, 'sourceId'))), !TuongThich::dung(!TuongThich::dung(TuongThich::lay($b, 'reworkBatchId'))))))) {
                ($fail)(422, 'QC_SOURCE_REQUIRED', 'Chọn đúng một nguồn gốc hoặc đợt tái xử lý.');
            }
            $origin = ($source)($c_5, $kind_5, (object) [
                'source_id' => TuongThich::lay($b, 'sourceId'),
                'rework_batch_id' => TuongThich::lay($b, 'reworkBatchId'),
            ], $req_6, true);
            ($expectState)($origin, (TuongThich::dung((TuongThich::bang($kind_5, 'productQc'))) ? TuongThich::mang(['CHO_QC', 'QC_HOAN_TAT', 'DANG_NHAP']) : TuongThich::mang(['CHO_QC', 'QC_HOAN_TAT', 'NHAN_MOT_PHAN'])));
            $id = TuongThich::goi($repo, 'insert', [$c_5, TuongThich::lay($t_4, 'header'), (object) [
                'source_id' => (TuongThich::dung(TuongThich::lay($origin, '_rework')) ? GiaTri::Thieu : TuongThich::lay($origin, 'id')),
                'rework_batch_id' => (TuongThich::dung(TuongThich::lay($origin, '_rework')) ? TuongThich::lay($origin, 'id') : GiaTri::Thieu),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'),
            ]]);
            $claimed = new BangGiaTri();
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($b, 'lines'))]), 'sort', [function ($a = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'sourceLineId')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_2, 'sourceLineId')]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri9) {
                $l_2 = $_giaTri9;
                $original = ($requireRow)(TuongThich::goi($repo, 'originalLine', [$c_5, $t_4, $origin, TuongThich::lay($l_2, 'sourceLineId'), (object) [
                    'lock' => true,
                ]]));
                if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($original, TuongThich::lay($t_4, 'lot'))]), TuongThich::lay($l_2, 'lotId'))))) {
                    ($fail)(422, 'LOT_MISMATCH', 'Lô phải trùng dòng nguồn thực tế.');
                }
                $inspected = TuongThich::goi($d, 'positive', [TuongThich::lay($l_2, 'quantityInspectedBase')]);
                $accepted = TuongThich::goi($d, 'parse', [TuongThich::lay($l_2, 'acceptedBase')]);
                $rejected = TuongThich::goi($d, 'parse', [TuongThich::lay($l_2, 'rejectedBase')]);
                if (TuongThich::dung((!TuongThich::bang(TuongThich::toan('+', $accepted, $rejected), $inspected)))) {
                    ($fail)(422, 'QC_SUM_INVALID', 'Đạt cộng không đạt phải bằng lượng kiểm.');
                }
                if (TuongThich::dung((TuongThich::dung($_giaTri10 = $rejected) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($l_2, 'rejectionReason'), 'trim', [], true)) : $_giaTri10))) {
                    ($fail)(422, 'QC_REASON_REQUIRED', 'Hàng không đạt phải có lý do.');
                }
                if (TuongThich::dung((TuongThich::dung($_giaTri11 = (!TuongThich::bang($kind_5, 'materialQc'))) ? (TuongThich::dung($_giaTri12 = (TuongThich::dung($_giaTri13 = TuongThich::toan('%', $inspected, TuongThich::goi($d, 'ten', [6]))) ? $_giaTri13 : TuongThich::toan('%', $accepted, TuongThich::goi($d, 'ten', [6])))) ? $_giaTri12 : TuongThich::toan('%', $rejected, TuongThich::goi($d, 'ten', [6]))) : $_giaTri11))) {
                    ($fail)(422, 'DISCRETE_QUANTITY', 'Chai/lon phải nguyên.');
                }
                if (TuongThich::dung((TuongThich::bang($kind_5, 'materialQc')))) {
                    $materialLot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'LoNguyenLieu', (object) [
                        'id' => TuongThich::lay($original, 'material_lot_id'),
                    ]]));
                    $material_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'NguyenLieu', (object) [
                        'id' => TuongThich::lay($materialLot, 'material_id'),
                    ]]));
                    $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'DonViTinh', (object) [
                        'id' => TuongThich::lay($material_2, 'base_unit_id'),
                    ]]));
                    if (TuongThich::dung((TuongThich::dung($_giaTri14 = TuongThich::lay($unit, 'discrete')) ? (TuongThich::dung($_giaTri15 = (TuongThich::dung($_giaTri16 = TuongThich::toan('%', $inspected, TuongThich::goi($d, 'ten', [6]))) ? $_giaTri16 : TuongThich::toan('%', $accepted, TuongThich::goi($d, 'ten', [6])))) ? $_giaTri15 : TuongThich::toan('%', $rejected, TuongThich::goi($d, 'ten', [6]))) : $_giaTri14))) {
                        ($fail)(422, 'DISCRETE_QUANTITY', 'Đơn vị đếm phải nguyên.');
                    }
                }
                $sum = TuongThich::toan('+', (TuongThich::dung($_giaTri17 = TuongThich::goi($claimed, 'get', [TuongThich::lay($l_2, 'sourceLineId')])) ? $_giaTri17 : SoNguyenLon::tao('0')), $inspected);
                TuongThich::goi($claimed, 'set', [TuongThich::lay($l_2, 'sourceLineId'), $sum]);
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $sum, TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'inspected', [$c_5, $kind_5, TuongThich::lay($original, 'id'), !TuongThich::dung(!TuongThich::dung(TuongThich::lay($origin, '_rework')))])])), TuongThich::goi($d, 'parse', [TuongThich::lay($original, TuongThich::lay($t_4, 'quantity'))])))) {
                    ($fail)(409, 'QC_SOURCE_QUOTA', 'Tổng lượng kiểm vượt lượng nguồn chưa kiểm.');
                }
                TuongThich::goi($repo, 'insert', [$c_5, TuongThich::lay($t_4, 'line'), (object) [
                    'qc_id' => $id,
                    'source_line_id' => (TuongThich::dung(TuongThich::lay($origin, '_rework')) ? GiaTri::Thieu : TuongThich::lay($original, 'id')),
                    'rework_batch_id' => (TuongThich::dung(TuongThich::lay($origin, '_rework')) ? TuongThich::lay($origin, 'id') : GiaTri::Thieu),
                    TuongThich::lay($t_4, 'lot') => TuongThich::lay($original, TuongThich::lay($t_4, 'lot')),
                    'batch_sequence' => TuongThich::lay($l_2, 'batchSequence'),
                    'qty_inspected' => TuongThich::lay($l_2, 'quantityInspectedBase'),
                    'qty_accepted' => TuongThich::lay($l_2, 'acceptedBase'),
                    'qty_rejected' => TuongThich::lay($l_2, 'rejectedBase'),
                    'rejection_reason' => TuongThich::lay($l_2, 'rejectionReason'),
                    'condition_note' => TuongThich::lay($l_2, 'condition'),
                ]]);
            }
            $row_4 = TuongThich::goi($repo, 'one', [$c_5, TuongThich::lay($t_4, 'header'), (object) [
                'id' => $id,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_5, TuongThich::lay($req_6, 'principal'), TuongThich::toan('+', $kind_5, '.create'), TuongThich::lay($t_4, 'header'), $id, null, $row_4, TuongThich::lay($req_6, 'correlationId')]);
            return ($result)($c_5, $kind_5, $row_4, $req_6);
        }, 201]);
    };
    $confirm = function ($kind_6 = GiaTri::Thieu, $req_7 = GiaTri::Thieu) use (&$context, &$repo, &$requireRow, &$source, &$expectVersion, &$expectState, &$fail, &$d, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_7, TuongThich::toan('+', $kind_6, '.confirm'), function ($c_6 = GiaTri::Thieu) use (&$repo, &$kind_6, &$requireRow, &$req_7, &$source, &$expectVersion, &$expectState, &$fail, &$d, &$now, &$result) {
            $t_5 = TuongThich::lay(TuongThich::lay($repo, 'definitions'), $kind_6);
            $initial = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, TuongThich::lay($t_5, 'header'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_7, 'params'), 'id'),
            ]]));
            $origin_2 = ($source)($c_6, $kind_6, $initial, $req_7, true);
            $row_5 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, TuongThich::lay($t_5, 'header'), (object) [
                'id' => TuongThich::lay($initial, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_5, TuongThich::lay(TuongThich::lay($req_7, 'body'), 'expectedVersion'));
            ($expectState)($row_5, TuongThich::mang(['NHAP']));
            $lines = TuongThich::goi($repo, 'find', [$c_6, TuongThich::lay($t_5, 'line'), (object) [
                'qc_id' => TuongThich::lay($row_5, 'id'),
            ], (object) [
                'lock' => true,
            ]]);
            $claimed_2 = new BangGiaTri();
            if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($lines, 'length')))) {
                ($fail)(409, 'EMPTY_DOCUMENT', 'QC chưa có dòng.');
            }
            foreach (TuongThich::lap($lines) as $_giaTri18) {
                $l_3 = $_giaTri18;
                $key = TuongThich::chuyen('String', [(TuongThich::dung($_giaTri19 = TuongThich::lay($l_3, 'source_line_id')) ? $_giaTri19 : TuongThich::lay($l_3, 'rework_batch_id'))]);
                TuongThich::goi($claimed_2, 'set', [$key, TuongThich::toan('+', (TuongThich::dung($_giaTri20 = TuongThich::goi($claimed_2, 'get', [$key])) ? $_giaTri20 : SoNguyenLon::tao('0')), TuongThich::goi($d, 'parse', [TuongThich::lay($l_3, 'qty_inspected')]))]);
            }
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu($claimed_2)]), 'sort', [function ($a_2 = GiaTri::Thieu, $b_3 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a_2, 0)]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_3, 0)]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri21) {
                $_giaTri22 = $_giaTri21;
                $key_2 = TuongThich::lay($_giaTri22, 0);
                $qty = TuongThich::lay($_giaTri22, 1);
                $original_2 = ($requireRow)(TuongThich::goi($repo, 'originalLine', [$c_6, $t_5, $origin_2, $key_2, (object) [
                    'lock' => true,
                ]]));
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $qty, TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'inspected', [$c_6, $kind_6, $key_2, !TuongThich::dung(!TuongThich::dung(TuongThich::lay($origin_2, '_rework')))])])), TuongThich::goi($d, 'parse', [TuongThich::lay($original_2, TuongThich::lay($t_5, 'quantity'))])))) {
                    ($fail)(409, 'QC_SOURCE_QUOTA', 'Một đợt QC khác đã sử dụng phần lượng nguồn này.');
                }
            }
            TuongThich::goi($repo, 'update', [$c_6, TuongThich::lay($t_5, 'header'), (object) [
                'id' => TuongThich::lay($row_5, 'id'),
            ], (object) [
                'status' => 'DA_XAC_NHAN',
                'version' => TuongThich::toan('+', TuongThich::lay($row_5, 'version'), 1),
                'confirmed_at' => ($now)(),
            ]]);
            if ($kind_6 === 'materialQc' && !TuongThich::dung(TuongThich::lay($origin_2, '_rework')) && TuongThich::dung(TuongThich::lay($origin_2, 'purchase_id'))) {
                // Phần không đạt đã trả NCC khi giao: tính lại trạng thái đơn mua theo lượng nhận thực tế (NCC giao bù nếu thiếu).
                $donMua = TuongThich::goi($repo, 'one', [$c_6, 'DonMuaNguyenLieu', (object) ['id' => TuongThich::lay($origin_2, 'purchase_id')], (object) ['lock' => true]]);
                if ($donMua && in_array((string) TuongThich::lay($donMua, 'status'), ['NHAN_MOT_PHAN', 'HOAN_THANH'], true)) {
                    $du = true;
                    foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_6, 'ChiTietDonMuaNguyenLieu', (object) ['purchase_id' => TuongThich::lay($donMua, 'id')]])) as $dongMua) {
                        if (bccomp((string) TuongThich::goi($repo, 'delivered', [$c_6, TuongThich::lay($dongMua, 'id')]), (string) TuongThich::lay($dongMua, 'qty_base'), 6) < 0) $du = false;
                    }
                    $moi = $du ? 'HOAN_THANH' : 'NHAN_MOT_PHAN';
                    if ($moi !== (string) TuongThich::lay($donMua, 'status')) {
                        TuongThich::goi($repo, 'update', [$c_6, 'DonMuaNguyenLieu', (object) ['id' => TuongThich::lay($donMua, 'id')], (object) [
                            'status' => $moi, 'version' => TuongThich::toan('+', TuongThich::lay($donMua, 'version'), 1)]]);
                        TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_7, 'principal'), 'purchases.reopenForReplacement', 'DonMuaNguyenLieu', TuongThich::lay($donMua, 'id'),
                            $donMua, (object) ['status' => $moi, 'reason' => 'Nguyên liệu QC không đạt đã trả NCC khi giao'], TuongThich::lay($req_7, 'correlationId')]);
                    }
                }
            }
            $originals = (TuongThich::dung(TuongThich::lay($origin_2, '_rework')) ? TuongThich::mang([(object) [
                ...TuongThich::thuocTinh($origin_2),
                TuongThich::lay($t_5, 'quantity') => TuongThich::lay($origin_2, 'qty_processed'),
            ]]) : TuongThich::goi($repo, 'find', [$c_6, TuongThich::lay($t_5, 'sourceLine'), (object) [
                TuongThich::lay($t_5, 'sourceKey') => TuongThich::lay($origin_2, 'id'),
            ]]));
            $complete = TuongThich::toan('>', TuongThich::lay($originals, 'length'), 0);
            foreach (TuongThich::lap($originals) as $_giaTri23) {
                $l_4 = $_giaTri23;
                if (TuongThich::dung((!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'inspected', [$c_6, $kind_6, TuongThich::lay($l_4, 'id'), !TuongThich::dung(!TuongThich::dung(TuongThich::lay($origin_2, '_rework')))])]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_4, TuongThich::lay($t_5, 'quantity'))]))))) {
                    ($complete = false);
                }
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri24 = $complete) ? TuongThich::goi(TuongThich::mang(['CHO_QC', 'QC_HOAN_TAT']), 'includes', [TuongThich::lay($origin_2, 'status')]) : $_giaTri24))) {
                TuongThich::goi($repo, 'update', [$c_6, (TuongThich::dung(TuongThich::lay($origin_2, '_rework')) ? 'DotTaiXuLy' : TuongThich::lay($t_5, 'source')), (object) [
                    'id' => TuongThich::lay($origin_2, 'id'),
                ], (object) [
                    'status' => 'QC_HOAN_TAT',
                    'version' => TuongThich::toan('+', TuongThich::lay($origin_2, 'version'), 1),
                ]]);
            }
            $after = TuongThich::goi($repo, 'one', [$c_6, TuongThich::lay($t_5, 'header'), (object) [
                'id' => TuongThich::lay($row_5, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_7, 'principal'), TuongThich::toan('+', $kind_6, '.confirm'), TuongThich::lay($t_5, 'header'), TuongThich::lay($row_5, 'id'), $row_5, $after, TuongThich::lay($req_7, 'correlationId')]);
            return ($result)($c_6, $kind_6, $after, $req_7);
        }]);
    };
    $createDelivery = function ($req_8 = GiaTri::Thieu) use (&$context, &$scope, &$requireRow, &$repo, &$expectState, &$fail, &$now, &$d) {
        return TuongThich::goi($context, 'write', [$req_8, 'materialDeliveries.create', function ($c_7 = GiaTri::Thieu) use (&$req_8, &$scope, &$requireRow, &$repo, &$expectState, &$fail, &$now, &$d) {
            $b_4 = TuongThich::lay($req_8, 'body');
            ($scope)(TuongThich::lay($req_8, 'principal'), TuongThich::lay($b_4, 'warehouseId'));
            $warehouse = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'Kho', (object) [
                'id' => TuongThich::lay($b_4, 'warehouseId'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($warehouse, TuongThich::mang(['ACTIVE']));
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['MATERIAL', 'CONTROLLED']), 'includes', [TuongThich::lay($warehouse, 'type')])))) {
                ($fail)(422, 'WAREHOUSE_TYPE', 'Nguồn nguyên liệu phải thuộc kho phù hợp.');
            }
            $purchase = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_8, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($purchase, TuongThich::mang(['DA_DUYET', 'NHAN_MOT_PHAN']));
            $id_2 = TuongThich::goi($repo, 'insert', [$c_7, 'DotGiaoNguyenLieu', (object) [
                'purchase_id' => TuongThich::lay($purchase, 'id'),
                'warehouse_id' => TuongThich::lay($warehouse, 'id'),
                'received_at' => ($now)(),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_8, 'principal'), 'accountId'),
            ]]);
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($b_4, 'lines'))]), 'sort', [function ($a_3 = GiaTri::Thieu, $b_5 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a_3, 'purchaseLineId')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_5, 'purchaseLineId')]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri25) {
                $l_5 = $_giaTri25;
                $line = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'ChiTietDonMuaNguyenLieu', (object) [
                    'id' => TuongThich::lay($l_5, 'purchaseLineId'),
                    'purchase_id' => TuongThich::lay($purchase, 'id'),
                ], (object) [
                    'lock' => true,
                ]]));
                $lot_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'LoNguyenLieu', (object) [
                    'id' => TuongThich::lay($l_5, 'lotId'),
                ], (object) [
                    'lock' => true,
                ]]));
                ($expectState)($lot_2, TuongThich::mang(['ACTIVE']));
                if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($lot_2, 'material_id')]), TuongThich::chuyen('String', [TuongThich::lay($line, 'material_id')]))))) {
                    ($fail)(422, 'MATERIAL_MISMATCH', 'Lô không thuộc nguyên liệu trong đơn mua.');
                }
                $qty_2 = TuongThich::goi($d, 'positive', [TuongThich::lay($l_5, 'quantityReceivedBase')]);
                $unit_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DonViTinh', (object) [
                    'id' => TuongThich::lay($line, 'unit_id'),
                ]]));
                if (TuongThich::dung((TuongThich::dung($_giaTri26 = TuongThich::lay($unit_2, 'discrete')) ? TuongThich::toan('%', $qty_2, TuongThich::goi($d, 'ten', [6])) : $_giaTri26))) {
                    ($fail)(422, 'DISCRETE_QUANTITY', 'Đơn vị đếm phải nguyên.');
                }
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'delivered', [$c_7, TuongThich::lay($line, 'id')])]), $qty_2), TuongThich::goi($d, 'parse', [TuongThich::lay($line, 'qty_base')])))) {
                    ($fail)(409, 'PURCHASE_QUOTA', 'Lượng giao vượt lượng đơn mua còn lại.');
                }
                TuongThich::goi($repo, 'insert', [$c_7, 'ChiTietGiaoNL', (object) [
                    'delivery_id' => $id_2,
                    'purchase_line_id' => TuongThich::lay($line, 'id'),
                    'material_lot_id' => TuongThich::lay($lot_2, 'id'),
                    'unit_id' => TuongThich::lay($line, 'unit_id'),
                    'qty_received' => TuongThich::lay($l_5, 'quantityReceivedBase'),
                ]]);
            }
            $fullyDelivered = true;
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_7, 'ChiTietDonMuaNguyenLieu', (object) [
                'purchase_id' => TuongThich::lay($purchase, 'id'),
            ]])) as $_giaTri27) {
                $l_6 = $_giaTri27;
                if (TuongThich::dung(TuongThich::toan('<', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'delivered', [$c_7, TuongThich::lay($l_6, 'id')])]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_6, 'qty_base')])))) {
                    ($fullyDelivered = false);
                }
            }
            TuongThich::goi($repo, 'update', [$c_7, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay($purchase, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($fullyDelivered) ? 'HOAN_THANH' : 'NHAN_MOT_PHAN'),
                'version' => TuongThich::toan('+', TuongThich::lay($purchase, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $row_6 = TuongThich::goi($repo, 'one', [$c_7, 'DotGiaoNguyenLieu', (object) [
                'id' => $id_2,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_8, 'principal'), 'materialDeliveries.create', 'DotGiaoNguyenLieu', $id_2, null, $row_6, TuongThich::lay($req_8, 'correlationId')]);
            return (object) [
                'id' => $id_2,
                'code' => TuongThich::lay($row_6, 'code'),
                'status' => TuongThich::lay($row_6, 'status'),
                'version' => TuongThich::lay($row_6, 'version'),
                'purchaseId' => TuongThich::chuyen('String', [TuongThich::lay($purchase, 'id')]),
                'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($warehouse, 'id')]),
                'lines' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c_7, 'ChiTietGiaoNL', (object) [
                    'delivery_id' => $id_2,
                ]]), 'map', [function ($l_7 = GiaTri::Thieu) {
                    return (object) [
                        'id' => TuongThich::chuyen('String', [TuongThich::lay($l_7, 'id')]),
                        'purchaseLineId' => TuongThich::chuyen('String', [TuongThich::lay($l_7, 'purchase_line_id')]),
                        'lotId' => TuongThich::chuyen('String', [TuongThich::lay($l_7, 'material_lot_id')]),
                        'quantityReceivedBase' => TuongThich::lay($l_7, 'qty_received'),
                    ];
                }]),
            ];
        }, 201]);
    };
    $deliveryResult = function ($c_8 = GiaTri::Thieu, $row_7 = GiaTri::Thieu, $req_9 = GiaTri::Thieu) use (&$scope, &$repo) {
        ($scope)(TuongThich::lay($req_9, 'principal'), TuongThich::lay($row_7, 'warehouse_id'));
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row_7, 'id')]),
            'code' => TuongThich::lay($row_7, 'code'),
            'purchaseId' => TuongThich::chuyen('String', [TuongThich::lay($row_7, 'purchase_id')]),
            'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($row_7, 'warehouse_id')]),
            'status' => TuongThich::lay($row_7, 'status'),
            'version' => TuongThich::lay($row_7, 'version'),
            'lines' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c_8, 'ChiTietGiaoNL', (object) [
                'delivery_id' => TuongThich::lay($row_7, 'id'),
            ]]), 'map', [function ($l_8 = GiaTri::Thieu) {
                return (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l_8, 'id')]),
                    'purchaseLineId' => TuongThich::chuyen('String', [TuongThich::lay($l_8, 'purchase_line_id')]),
                    'lotId' => TuongThich::chuyen('String', [TuongThich::lay($l_8, 'material_lot_id')]),
                    'quantityReceivedBase' => TuongThich::lay($l_8, 'qty_received'),
                ];
            }]),
        ];
    };
    $deliveries = function ($req_10 = GiaTri::Thieu) use (&$context, &$repo, &$deliveryResult) {
        return TuongThich::goi($context, 'read', [function ($c_9 = GiaTri::Thieu) use (&$req_10, &$repo, &$deliveryResult) {
            $page_2 = (TuongThich::dung($_giaTri28 = TuongThich::lay(TuongThich::lay($req_10, 'query'), 'page')) ? $_giaTri28 : 1);
            $pageSize_2 = (TuongThich::dung($_giaTri29 = TuongThich::lay(TuongThich::lay($req_10, 'query'), 'pageSize')) ? $_giaTri29 : 20);
            $_giaTri30 = TuongThich::goi($repo, 'deliveryPage', [$c_9, TuongThich::lay($req_10, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_10, 'query')),
                'page' => $page_2,
                'pageSize' => $pageSize_2,
            ]]);
            $rows_2 = TuongThich::lay($_giaTri30, 'rows');
            $total_2 = TuongThich::lay($_giaTri30, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows_2, 'map', [function ($r_2 = GiaTri::Thieu) use (&$deliveryResult, &$c_9, &$req_10) {
                    return ($deliveryResult)($c_9, $r_2, $req_10);
                }])]),
                'meta' => (object) [
                    'page' => $page_2,
                    'pageSize' => $pageSize_2,
                    'total' => $total_2,
                ],
            ];
        }]);
    };
    $delivery = function ($req_11 = GiaTri::Thieu) use (&$context, &$deliveryResult, &$requireRow, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_10 = GiaTri::Thieu) use (&$deliveryResult, &$requireRow, &$repo, &$req_11) {
            return ($deliveryResult)($c_10, ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'DotGiaoNguyenLieu', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_11, 'params'), 'id'),
            ]])), $req_11);
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'create' => $create,
        'confirm' => $confirm,
        'createDelivery' => $createDelivery,
        'deliveries' => $deliveries,
        'delivery' => $delivery,
    ];
};
$repo = CacMoDun::lay('modules/qc/repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri32 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri32, 'fail');
$requireRow = TuongThich::lay($_giaTri32, 'requireRow');
$expectState = TuongThich::lay($_giaTri32, 'expectState');
$expectVersion = TuongThich::lay($_giaTri32, 'expectVersion');
$scope = TuongThich::lay($_giaTri32, 'scope');
$now = TuongThich::lay($_giaTri32, 'now');
return (object) [
    'createQcService' => $createQcService,
];
