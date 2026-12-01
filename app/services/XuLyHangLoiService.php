<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/dispositions/service.js.
$createDispositionService = function ($context = GiaTri::Thieu) use (&$repo, &$fail, &$qc, &$requireRow, &$expectState, &$d, &$scope, &$stock, &$expectVersion, &$now) {
    $source = function ($c = GiaTri::Thieu, $type = GiaTri::Thieu, $lineId = GiaTri::Thieu, $req = GiaTri::Thieu, $lock = GiaTri::Thieu) use (&$repo, &$fail, &$qc, &$requireRow, &$expectState) {
        $lock = (($_giaTri1 = $lock) === GiaTri::Thieu ? false : $_giaTri1);
        $config = TuongThich::lay(TuongThich::lay($repo, 'types'), $type);
        if (TuongThich::dung(!TuongThich::dung($config))) {
            ($fail)(422, 'QC_TYPE_INVALID', 'Loại QC không hợp lệ.');
        }
        $t = TuongThich::lay(TuongThich::lay($qc, 'definitions'), TuongThich::lay($config, 'kind'));
        $initial = ($requireRow)(TuongThich::goi($repo, 'one', [$c, TuongThich::lay($t, 'line'), (object) [
            'id' => $lineId,
        ]]));
        $headerInitial = ($requireRow)(TuongThich::goi($repo, 'one', [$c, TuongThich::lay($t, 'header'), (object) [
            'id' => TuongThich::lay($initial, 'qc_id'),
        ]]));
        $origin = ($requireRow)(TuongThich::goi($qc, 'origin', [$c, TuongThich::lay($config, 'kind'), $headerInitial, (object) [
            'lock' => $lock,
        ]]));
        TuongThich::goi(CacMoDun::lay('modules/qc/source-access'), 'assertSourceScope', [TuongThich::lay($req, 'principal'), $t, $origin]);
        ($expectState)(($requireRow)(TuongThich::goi($repo, 'one', [$c, TuongThich::lay($t, 'header'), (object) [
            'id' => TuongThich::lay($initial, 'qc_id'),
        ], (object) [
            'lock' => $lock,
        ]])), TuongThich::mang(['DA_XAC_NHAN']));
        $line = ($requireRow)(TuongThich::goi($repo, 'one', [$c, TuongThich::lay($t, 'line'), (object) [
            'id' => $lineId,
        ], (object) [
            'lock' => $lock,
        ]]));
        return (object) [
            'config' => $config,
            't' => $t,
            'line' => $line,
            'origin' => $origin,
        ];
    };
    $result = function ($c_2 = GiaTri::Thieu, $row = GiaTri::Thieu, $req_2 = GiaTri::Thieu) use (&$source, &$repo) {
        ($source)($c_2, TuongThich::lay($row, 'source_qc_type'), TuongThich::lay($row, TuongThich::lay(TuongThich::lay(TuongThich::lay($repo, 'types'), TuongThich::lay($row, 'source_qc_type')), 'field')), $req_2);
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
            'code' => MaChungTu::theoId('XuLyHangLoiTraVe', $row->id),
            'sourceQcType' => TuongThich::lay($row, 'source_qc_type'),
            'sourceQcLineId' => TuongThich::chuyen('String', [TuongThich::lay($row, TuongThich::lay(TuongThich::lay(TuongThich::lay($repo, 'types'), TuongThich::lay($row, 'source_qc_type')), 'field'))]),
            'method' => TuongThich::lay($row, 'method'),
            'quantityBase' => TuongThich::lay($row, 'qty_base'),
            'reason' => TuongThich::lay($row, 'reason'),
            'proposerId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'proposed_by_id')]),
            'approverId' => (TuongThich::dung(TuongThich::lay($row, 'approved_by_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row, 'approved_by_id')]) : GiaTri::Thieu),
            'status' => TuongThich::lay($row, 'status'),
            'version' => TuongThich::lay($row, 'version'),
            'balanceId' => (TuongThich::dung(TuongThich::lay($row, 'balance_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row, 'balance_id')]) : GiaTri::Thieu),
            'reworkBatches' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c_2, 'DotTaiXuLy', (object) [
                'disposition_id' => TuongThich::lay($row, 'id'),
            ]]), 'map', [function ($r = GiaTri::Thieu) {
                return (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($r, 'id')]),
                    'quantityProcessedBase' => TuongThich::lay($r, 'qty_processed'),
                    'status' => TuongThich::lay($r, 'status'),
                    'lotId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri2 = TuongThich::lay($r, 'material_lot_id')) ? $_giaTri2 : TuongThich::lay($r, 'product_lot_id'))]),
                ];
            }]),
        ];
    };
    $list = function ($req_3 = GiaTri::Thieu) use (&$context, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$req_3, &$repo, &$result) {
            $page = (TuongThich::dung($_giaTri3 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'page')) ? $_giaTri3 : 1);
            $pageSize = (TuongThich::dung($_giaTri4 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'pageSize')) ? $_giaTri4 : 20);
            $_giaTri5 = TuongThich::goi($repo, 'page', [$c_3, TuongThich::lay($req_3, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_3, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri5, 'rows');
            $total = TuongThich::lay($_giaTri5, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($row_2 = GiaTri::Thieu) use (&$result, &$c_3, &$req_3) {
                    return ($result)($c_3, $row_2, $req_3);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($req_4 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$result, &$requireRow, &$repo, &$req_4) {
            return ($result)($c_4, ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'XuLyHangLoiTraVe', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_4, 'params'), 'id'),
            ]])), $req_4);
        }]);
    };
    $create = function ($req_5 = GiaTri::Thieu) use (&$context, &$source, &$d, &$fail, &$requireRow, &$repo, &$scope, &$result) {
        return TuongThich::goi($context, 'write', [$req_5, 'dispositions.create', function ($c_5 = GiaTri::Thieu) use (&$req_5, &$source, &$d, &$fail, &$requireRow, &$repo, &$scope, &$result) {
            $b = TuongThich::lay($req_5, 'body');
            if ((string) TuongThich::lay($b, 'sourceQcType') === 'MATERIAL') {
                ($fail)(422, 'MATERIAL_REJECT_RETURNED_TO_SUPPLIER', 'Nguyên liệu không đạt QC đã được trả nhà cung cấp khi giao, không lập phương án xử lý trong hệ thống.');
            }
            $_giaTri6 = ($source)($c_5, TuongThich::lay($b, 'sourceQcType'), TuongThich::lay($b, 'sourceQcLineId'), $req_5, true);
            $config_2 = TuongThich::lay($_giaTri6, 'config');
            $t_2 = TuongThich::lay($_giaTri6, 't');
            $line_2 = TuongThich::lay($_giaTri6, 'line');
            $qty = TuongThich::goi($d, 'positive', [TuongThich::lay($b, 'quantityBase')]);
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay($b, 'reason'), 'trim', [])))) {
                ($fail)(422, 'REASON_REQUIRED', 'Phải ghi lý do xử lý.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri7 = (!TuongThich::bang(TuongThich::lay($b, 'sourceQcType'), 'MATERIAL'))) ? TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])) : $_giaTri7))) {
                ($fail)(422, 'DISCRETE_QUANTITY', 'Chai/lon phải nguyên.');
            }
            if (TuongThich::dung((TuongThich::bang(TuongThich::lay($b, 'sourceQcType'), 'MATERIAL')))) {
                $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'LoNguyenLieu', (object) [
                    'id' => TuongThich::lay($line_2, 'material_lot_id'),
                ]]));
                $material = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'NguyenLieu', (object) [
                    'id' => TuongThich::lay($lot, 'material_id'),
                ]]));
                $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'DonViTinh', (object) [
                    'id' => TuongThich::lay($material, 'base_unit_id'),
                ]]));
                if (TuongThich::dung((TuongThich::dung($_giaTri8 = TuongThich::lay($unit, 'discrete')) ? TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])) : $_giaTri8))) {
                    ($fail)(422, 'DISCRETE_QUANTITY', 'Nguyên liệu theo đơn vị đếm phải nguyên.');
                }
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri9 = (TuongThich::bang(TuongThich::lay($b, 'method'), 'SUPPLIER_RETURN'))) ? (!TuongThich::bang(TuongThich::lay($b, 'sourceQcType'), 'MATERIAL')) : $_giaTri9))) {
                ($fail)(422, 'SUPPLIER_SOURCE_REQUIRED', 'Trả nhà cung cấp chỉ áp dụng nguồn mua nguyên liệu.');
            }
            if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $qty, TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'claimed', [$c_5, TuongThich::lay($config_2, 'field'), TuongThich::lay($line_2, 'id')])])), TuongThich::goi($d, 'parse', [TuongThich::lay($line_2, 'qty_rejected')])))) {
                ($fail)(409, 'REJECTED_QUOTA', 'Tổng lượng xử lý vượt phần QC không đạt.');
            }
            if (TuongThich::dung(TuongThich::lay($b, 'balanceId'))) {
                $balance = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'TonKho', (object) [
                    'id' => TuongThich::lay($b, 'balanceId'),
                    'quality_bucket' => 'FAILED',
                ]]));
                $loc = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'ViTriLuuKho', (object) [
                    'id' => TuongThich::lay($balance, 'location_id'),
                ]]));
                ($scope)(TuongThich::lay($req_5, 'principal'), TuongThich::lay($loc, 'warehouse_id'));
                if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($balance, TuongThich::lay($t_2, 'lot'))]), TuongThich::chuyen('String', [TuongThich::lay($line_2, TuongThich::lay($t_2, 'lot'))]))))) {
                    ($fail)(422, 'FAILED_LOT_MISMATCH', 'Tồn hàng lỗi không trùng lô QC.');
                }
            }
            $id = TuongThich::goi($repo, 'insert', [$c_5, 'XuLyHangLoiTraVe', (object) [
                'source_qc_type' => TuongThich::lay($b, 'sourceQcType'),
                TuongThich::lay($config_2, 'field') => TuongThich::lay($line_2, 'id'),
                'method' => TuongThich::lay($b, 'method'),
                'qty_base' => TuongThich::lay($b, 'quantityBase'),
                'reason' => TuongThich::lay($b, 'reason'),
                'balance_id' => TuongThich::lay($b, 'balanceId'),
                'proposed_by_id' => TuongThich::lay(TuongThich::lay($req_5, 'principal'), 'accountId'),
            ]]);
            $row_3 = TuongThich::goi($repo, 'one', [$c_5, 'XuLyHangLoiTraVe', (object) [
                'id' => $id,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_5, TuongThich::lay($req_5, 'principal'), 'dispositions.create', 'XuLyHangLoiTraVe', $id, null, $row_3, TuongThich::lay($req_5, 'correlationId')]);
            return ($result)($c_5, $row_3, $req_5);
        }, 201]);
    };
    $command = function ($action = GiaTri::Thieu, $req_6 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$fail, &$stock, &$source, &$expectVersion, &$d, &$expectState, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_6, TuongThich::toan('+', 'dispositions.', $action), function ($c_6 = GiaTri::Thieu) use (&$requireRow, &$repo, &$req_6, &$action, &$fail, &$stock, &$source, &$expectVersion, &$d, &$expectState, &$now, &$result) {
            $initial_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'XuLyHangLoiTraVe', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'),
            ]]));
            $warehouse = GiaTri::Thieu;
            $balance_2 = GiaTri::Thieu;
            if (TuongThich::dung((TuongThich::bang($action, 'execute')))) {
                $balanceId = (TuongThich::dung($_giaTri10 = TuongThich::lay(TuongThich::lay($req_6, 'body'), 'balanceId')) ? $_giaTri10 : TuongThich::lay($initial_2, 'balance_id'));
                if (TuongThich::dung(!TuongThich::dung($balanceId))) {
                    ($fail)(422, 'PHYSICAL_INTAKE_REQUIRED', 'Chọn tồn FAILED đã tiếp nhận bằng chứng từ trước khi xử lý.');
                }
                ($balance_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'TonKho', (object) [
                    'id' => $balanceId,
                ]])));
                $loc_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'ViTriLuuKho', (object) [
                    'id' => TuongThich::lay($balance_2, 'location_id'),
                ]]));
                ($warehouse = TuongThich::goi($stock, 'gate', [$c_6, $req_6, TuongThich::lay($loc_2, 'warehouse_id')]));
                TuongThich::goi($stock, 'location', [$c_6, $warehouse, TuongThich::lay($loc_2, 'id')]);
            }
            $src = ($source)($c_6, TuongThich::lay($initial_2, 'source_qc_type'), TuongThich::lay($initial_2, TuongThich::lay(TuongThich::lay(TuongThich::lay($repo, 'types'), TuongThich::lay($initial_2, 'source_qc_type')), 'field')), $req_6, true);
            $row_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'XuLyHangLoiTraVe', (object) [
                'id' => TuongThich::lay($initial_2, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_4, TuongThich::lay(TuongThich::lay($req_6, 'body'), 'expectedVersion'));
            if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::lay($row_4, 'qty_base')]), TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'claimed', [$c_6, TuongThich::lay(TuongThich::lay($src, 'config'), 'field'), TuongThich::lay(TuongThich::lay($src, 'line'), 'id'), TuongThich::lay($row_4, 'id')])])), TuongThich::goi($d, 'parse', [TuongThich::lay(TuongThich::lay($src, 'line'), 'qty_rejected')])))) {
                ($fail)(409, 'REJECTED_QUOTA', 'Quota hàng lỗi đã thay đổi.');
            }
            $values = GiaTri::Thieu;
            if (TuongThich::dung((TuongThich::bang($action, 'submit')))) {
                ($expectState)($row_4, TuongThich::mang(['NHAP']));
                ($values = (object) [
                    'status' => 'CHO_DUYET',
                ]);
            } else {
                if (TuongThich::dung((TuongThich::bang($action, 'decide')))) {
                    ($expectState)($row_4, TuongThich::mang(['CHO_DUYET']));
                    if (TuongThich::dung((TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($row_4, 'proposed_by_id')]), TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'))))) {
                        ($fail)(403, 'MAKER_CHECKER', 'Người đề nghị không tự duyệt.');
                    }
                    $approve = (TuongThich::bang(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'decision'), 'APPROVE'));
                    if (TuongThich::dung((TuongThich::dung($_giaTri11 = !TuongThich::dung($approve)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'), 'trim', [], true)) : $_giaTri11))) {
                        ($fail)(422, 'REASON_REQUIRED', 'Từ chối cần lý do.');
                    }
                    ($values = (object) [
                        'status' => (TuongThich::dung($approve) ? 'DA_DUYET' : 'TU_CHOI'),
                        'approved_by_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'),
                        'decided_at' => ($now)(),
                    ]);
                } else {
                    if (TuongThich::dung((TuongThich::bang($action, 'execute')))) {
                        ($expectState)($row_4, TuongThich::mang(['DA_DUYET']));
                        if (TuongThich::dung((TuongThich::dung($_giaTri12 = TuongThich::lay($row_4, 'balance_id')) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($row_4, 'balance_id')]), TuongThich::chuyen('String', [TuongThich::lay($balance_2, 'id')]))) : $_giaTri12))) {
                            ($fail)(422, 'PHYSICAL_SOURCE_IMMUTABLE', 'Không đổi nguồn vật lý đã được duyệt.');
                        }
                        ($balance_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'TonKho', (object) [
                            'id' => TuongThich::lay($balance_2, 'id'),
                        ], (object) [
                            'lock' => true,
                        ]])));
                        if (TuongThich::dung((TuongThich::dung($_giaTri13 = (!TuongThich::bang(TuongThich::lay($balance_2, 'quality_bucket'), 'FAILED'))) ? $_giaTri13 : (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($balance_2, TuongThich::lay(TuongThich::lay($src, 't'), 'lot'))]), TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($src, 'line'), TuongThich::lay(TuongThich::lay($src, 't'), 'lot'))])))))) {
                            ($fail)(422, 'FAILED_SOURCE_REQUIRED', 'Chỉ xử lý tồn FAILED đúng lô nguồn.');
                        }
                        $qty_2 = TuongThich::goi($d, 'parse', [TuongThich::lay($row_4, 'qty_base')]);
                        if (TuongThich::dung(TuongThich::toan('>', $qty_2, TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($balance_2, 'qty_on_hand')]), TuongThich::goi($d, 'parse', [TuongThich::lay($balance_2, 'qty_reserved')]))))) {
                            ($fail)(409, 'FAILED_STOCK_UNAVAILABLE', 'Không đủ hàng lỗi vật lý còn lại.');
                        }
                        $postingId = TuongThich::goi($repo, 'insert', [$c_6, 'StockPosting', (object) [
                            'disposition_id' => TuongThich::lay($row_4, 'id'),
                            'created_by_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'),
                        ]]);
                        TuongThich::goi($stock, 'move', [$c_6, (object) [
                            'postingId' => $postingId,
                            'balance' => $balance_2,
                            'delta' => TuongThich::am($qty_2),
                            'reason' => TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'Xử lý hàng lỗi ', TuongThich::lay($row_4, 'method')), ': '), TuongThich::lay($row_4, 'reason')),
                        ]]);
                        if (TuongThich::dung((TuongThich::bang(TuongThich::lay($row_4, 'method'), 'REWORK')))) {
                            $kind = (TuongThich::dung(TuongThich::lay($balance_2, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT');
                            $lot_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, (TuongThich::dung((TuongThich::bang($kind, 'MATERIAL'))) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
                                'id' => (TuongThich::dung($_giaTri14 = TuongThich::lay($balance_2, 'material_lot_id')) ? $_giaTri14 : TuongThich::lay($balance_2, 'product_lot_id')),
                            ]]));
                            $loc_3 = TuongThich::goi($stock, 'location', [$c_6, $warehouse, TuongThich::lay($balance_2, 'location_id')]);
                            $quarantine = TuongThich::goi($stock, 'balance', [$c_6, $warehouse, $loc_3, $kind, $lot_2, 'QUARANTINE', $balance_2]);
                            TuongThich::goi($stock, 'move', [$c_6, (object) [
                                'postingId' => $postingId,
                                'balance' => $quarantine,
                                'delta' => $qty_2,
                                'reason' => 'Chuyển đợt tái xử lý mới sang cách ly chờ QC',
                            ]]);
                            TuongThich::goi($repo, 'insert', [$c_6, 'DotTaiXuLy', (object) [
                                'disposition_id' => TuongThich::lay($row_4, 'id'),
                                'source_qc_type' => TuongThich::lay($row_4, 'source_qc_type'),
                                'warehouse_id' => TuongThich::lay($warehouse, 'id'),
                                'location_id' => TuongThich::lay($loc_3, 'id'),
                                'material_lot_id' => TuongThich::lay($balance_2, 'material_lot_id'),
                                'product_lot_id' => TuongThich::lay($balance_2, 'product_lot_id'),
                                'qty_processed' => TuongThich::lay($row_4, 'qty_base'),
                                'created_by_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'),
                            ]]);
                            TuongThich::goi($stock, 'capacity', [$c_6, $warehouse, TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay($loc_3, 'id')])])]);
                        }
                        ($values = (object) [
                            'status' => 'DA_THUC_HIEN',
                            'balance_id' => TuongThich::lay($balance_2, 'id'),
                            'executed_at' => ($now)(),
                        ]);
                    } else {
                        ($fail)(422, 'INVALID_OPERATION', 'Thao tác không hợp lệ.');
                    }
                }
            }
            TuongThich::goi($repo, 'update', [$c_6, 'XuLyHangLoiTraVe', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ], (object) [
                ...TuongThich::thuocTinh($values),
                'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
            ]]);
            $after = TuongThich::goi($repo, 'one', [$c_6, 'XuLyHangLoiTraVe', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_6, 'principal'), TuongThich::toan('+', 'dispositions.', $action), 'XuLyHangLoiTraVe', TuongThich::lay($row_4, 'id'), $row_4, (object) [
                ...TuongThich::thuocTinh($after),
                'decisionReason' => TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'),
            ], TuongThich::lay($req_6, 'correlationId')]);
            return ($result)($c_6, $after, $req_6);
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'create' => $create,
        'command' => $command,
    ];
};
$repo = CacMoDun::lay('modules/dispositions/repository');
$qc = CacMoDun::lay('modules/qc/repository');
$d = CacMoDun::lay('shared/decimal');
$stock = CacMoDun::lay('modules/inventory/stock-service');
$_giaTri15 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri15, 'fail');
$requireRow = TuongThich::lay($_giaTri15, 'requireRow');
$expectState = TuongThich::lay($_giaTri15, 'expectState');
$expectVersion = TuongThich::lay($_giaTri15, 'expectVersion');
$scope = TuongThich::lay($_giaTri15, 'scope');
$now = TuongThich::lay($_giaTri15, 'now');
return (object) [
    'createDispositionService' => $createDispositionService,
];
