<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/returns/service.js.
$createReturnService = function ($context = GiaTri::Thieu) use (&$scope, &$requireRow, &$repo, &$expectState, &$kinds, &$expectVersion, &$fail, &$d, &$now, &$stock) {
    $visible = function ($c = GiaTri::Thieu, $kind = GiaTri::Thieu, $row = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$scope, &$requireRow, &$repo, &$expectState) {
        if (TuongThich::dung((TuongThich::bang($kind, 'returnReceptions')))) {
            ($scope)(TuongThich::lay($req, 'principal'), TuongThich::lay($row, 'warehouse_id'));
            return GiaTri::Thieu;
        }
        if (TuongThich::dung(TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'))) {
            $order = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonHang', (object) [
                'id' => TuongThich::lay($row, 'order_id'),
                'customer_id' => TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'),
            ]]));
            ($expectState)(($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KhachHang', (object) [
                'id' => TuongThich::lay($order, 'customer_id'),
            ]])), TuongThich::mang(['ACTIVE']));
            return GiaTri::Thieu;
        }
        $issues = (TuongThich::dung((TuongThich::bang($kind, 'deliveries'))) ? TuongThich::mang([(object) [
            'issue_id' => TuongThich::lay($row, 'issue_id'),
        ]]) : TuongThich::goi($repo, 'find', [$c, 'ChiTietTraHang', (object) [
            'request_id' => TuongThich::lay($row, 'id'),
        ]]));
        foreach (TuongThich::lap($issues) as $_giaTri1) {
            $i = $_giaTri1;
            $line = (TuongThich::dung((TuongThich::bang($kind, 'deliveries'))) ? $i : ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ChiTietPhieuXuat', (object) [
                'id' => TuongThich::lay($i, 'issue_line_id'),
            ]])));
            $issue = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'PhieuXuatKho', (object) [
                'id' => TuongThich::lay($line, 'issue_id'),
            ]]));
            ($scope)(TuongThich::lay($req, 'principal'), TuongThich::lay($issue, 'warehouse_id'));
        }
    };
    $result = function ($c_2 = GiaTri::Thieu, $kind_2 = GiaTri::Thieu, $row_2 = GiaTri::Thieu, $req_2 = GiaTri::Thieu) use (&$visible, &$kinds, &$repo) {
        ($visible)($c_2, $kind_2, $row_2, $req_2);
        $t = TuongThich::lay($kinds, $kind_2);
        $ls = TuongThich::goi($repo, 'find', [$c_2, TuongThich::lay($t, 'line'), (object) [
            TuongThich::lay($t, 'fk') => TuongThich::lay($row_2, 'id'),
        ]]);
        if (TuongThich::dung((!TuongThich::bang($kind_2, 'returnReceptions')))) {
            foreach (TuongThich::lap($ls) as $_giaTri2) {
                $l = $_giaTri2;
                $line_2 = TuongThich::goi($repo, 'one', [$c_2, 'ChiTietPhieuXuat', (object) [
                    'id' => TuongThich::lay($l, 'issue_line_id'),
                ]]);
                $issue_2 = TuongThich::goi($repo, 'one', [$c_2, 'PhieuXuatKho', (object) [
                    'id' => TuongThich::lay($line_2, 'issue_id'),
                ]]);
                TuongThich::gan($l, 'original_issue_id', TuongThich::lay($issue_2, 'id'));
                TuongThich::gan($l, 'original_warehouse_id', TuongThich::lay($issue_2, 'warehouse_id'));
                TuongThich::gan($l, 'actual_product_lot_id', TuongThich::lay($line_2, 'product_lot_id'));
                // Tên hiển thị cho chi tiết giao hàng: mã lô + thành phẩm (người xem có thể không có quyền đọc danh mục lô).
                $lotRow = TuongThich::dung(TuongThich::lay($line_2, 'product_lot_id')) ? TuongThich::goi($repo, 'one', [$c_2, 'LoThanhPham', (object) ['id' => TuongThich::lay($line_2, 'product_lot_id')]]) : null;
                $productRow = $lotRow ? TuongThich::goi($repo, 'one', [$c_2, 'ThanhPham', (object) ['id' => TuongThich::lay($lotRow, 'product_id')]]) : null;
                TuongThich::gan($l, 'lot_code', $lotRow ? TuongThich::lay($lotRow, 'code') : null);
                $unitRow = $productRow ? TuongThich::goi($repo, 'one', [$c_2, 'DonViTinh', (object) ['id' => TuongThich::lay($productRow, 'base_unit_id')]]) : null;
                TuongThich::gan($l, 'base_unit_id', $unitRow ? (string) TuongThich::lay($unitRow, 'id') : null);
                TuongThich::gan($l, 'base_unit_name', $unitRow ? TuongThich::lay($unitRow, 'name') : null);
                TuongThich::gan($l, 'product_label', $productRow ? trim(TuongThich::lay($productRow, 'code') . ' — ' . TuongThich::lay($productRow, 'name')) : null);
                TuongThich::gan($l, 'issue_code', $issue_2 ? ($issue_2->code ?? MaChungTu::theoId('PhieuXuatKho', $issue_2->id)) : null);
                $khoRow = $issue_2 ? TuongThich::goi($repo, 'one', [$c_2, 'Kho', (object) ['id' => TuongThich::lay($issue_2, 'warehouse_id')]]) : null;
                TuongThich::gan($l, 'warehouse_name', $khoRow ? TuongThich::lay($khoRow, 'name') : null);
                if (TuongThich::dung(TuongThich::lay($l, 'delivery_line_id'))) {
                    $giaoLine = TuongThich::goi($repo, 'one', [$c_2, 'ChiTietGiaoHang', (object) ['id' => TuongThich::lay($l, 'delivery_line_id')]]);
                    TuongThich::gan($l, 'delivery_code', $giaoLine ? MaChungTu::theoId('DotGiaoHang', TuongThich::lay($giaoLine, 'delivery_id')) : null);
                }
            }
        }
        $warehouseId = TuongThich::lay($row_2, 'warehouse_id');
        if (TuongThich::dung((TuongThich::bang($kind_2, 'deliveries')))) {
            ($warehouseId = TuongThich::lay(TuongThich::goi($repo, 'one', [$c_2, 'PhieuXuatKho', (object) [
                'id' => TuongThich::lay($row_2, 'issue_id'),
            ]]), 'warehouse_id'));
        }
        $orderCode = (TuongThich::dung(TuongThich::lay($row_2, 'order_id')) ? TuongThich::lay(TuongThich::goi($repo, 'one', [$c_2, 'DonHang', (object) [
            'id' => TuongThich::lay($row_2, 'order_id'),
        ]]), 'code') : GiaTri::Thieu);
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row_2, 'id')]),
            'version' => TuongThich::lay($row_2, 'version'),
            'status' => TuongThich::lay($row_2, 'status'),
            'code' => $row_2->code ?? MaChungTu::theoId($t->table, $row_2->id),
            'orderId' => (TuongThich::dung(TuongThich::lay($row_2, 'order_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row_2, 'order_id')]) : GiaTri::Thieu),
            'orderCode' => $orderCode,
            'issueId' => (TuongThich::dung(TuongThich::lay($row_2, 'issue_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row_2, 'issue_id')]) : GiaTri::Thieu),
            'issueCode' => TuongThich::dung(TuongThich::lay($row_2, 'issue_id'))
                ? ((function () use ($repo, $c_2, $row_2) { $i = TuongThich::goi($repo, 'one', [$c_2, 'PhieuXuatKho', (object) ['id' => TuongThich::lay($row_2, 'issue_id')]]); return $i->code ?? MaChungTu::theoId('PhieuXuatKho', $i->id); })()) : GiaTri::Thieu,
            'warehouseName' => TuongThich::dung($warehouseId) ? TuongThich::lay(TuongThich::goi($repo, 'one', [$c_2, 'Kho', (object) ['id' => $warehouseId]]), 'name') : GiaTri::Thieu,
            'warehouseId' => (TuongThich::dung($warehouseId) ? TuongThich::chuyen('String', [$warehouseId]) : GiaTri::Thieu),
            'returnRequestId' => isset($row_2->request_id) ? (string) $row_2->request_id : GiaTri::Thieu,
            'returnRequestCode' => isset($row_2->request_id)
                ? TuongThich::lay(($repo->one)($c_2, 'YeuCauTraHang', (object) ['id' => $row_2->request_id]), 'code') : GiaTri::Thieu,
            'reason' => TuongThich::lay($row_2, 'reason'),
            'lines' => TuongThich::goi($ls, 'map', [function ($l_2 = GiaTri::Thieu) use (&$kind_2, $repo, $c_2) {
                return (TuongThich::dung((TuongThich::bang($kind_2, 'deliveries'))) ? (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'id')]),
                    'issueLineId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'issue_line_id')]),
                    'productLotId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'actual_product_lot_id')]),
                    'quantityDispatchedBase' => TuongThich::lay($l_2, 'qty_dispatched'),
                    'quantityDeliveredBase' => TuongThich::lay($l_2, 'qty_delivered'),
                    // Tổng đã lập yêu cầu trả cho dòng giao này (trừ yêu cầu đã hủy), cùng cách tính với giới hạn khi lập yêu cầu trả.
                    'quantityReturnRequestedBase' => (string) TuongThich::goi($repo, 'requested', [$c_2, TuongThich::lay($l_2, 'id')]),
                    'issueLineName' => TuongThich::lay($l_2, 'product_label'),
                    'lotCode' => TuongThich::lay($l_2, 'lot_code'),
                    // Giờ UTC dạng ISO (Z) để giao diện đổi sang giờ Việt Nam.
                    'lastDeliveredAt' => TuongThich::dung(TuongThich::lay($l_2, 'last_delivered_at')) ? str_replace(' ', 'T', (string) TuongThich::lay($l_2, 'last_delivered_at')) . 'Z' : null,
                ] : (TuongThich::dung((TuongThich::bang($kind_2, 'returnRequests'))) ? (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'id')]),
                    'originalDeliveryLineId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'delivery_line_id')]),
                    'originalIssueLineId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'issue_line_id')]),
                    'originalIssueId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'original_issue_id')]),
                    'originalWarehouseId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'original_warehouse_id')]),
                    'productLotId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'product_lot_id')]),
                    'quantityBase' => TuongThich::lay($l_2, 'qty_base'),
                    // Tên hiển thị cho chi tiết yêu cầu trả hàng (thay ID nội bộ).
                    'originalDeliveryLineName' => TuongThich::lay($l_2, 'delivery_code'),
                    'originalIssueLineName' => TuongThich::lay($l_2, 'product_label'),
                    'originalIssueCode' => TuongThich::lay($l_2, 'issue_code'),
                    'originalWarehouseName' => TuongThich::lay($l_2, 'warehouse_name'),
                    'lotCode' => TuongThich::lay($l_2, 'lot_code'),
                    // Đơn vị cơ sở của thành phẩm: form tiếp nhận hàng trả tự điền.
                    'unitId' => TuongThich::lay($l_2, 'base_unit_id'),
                    'unitName' => TuongThich::lay($l_2, 'base_unit_name'),
                ] : (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'id')]),
                    'returnLineId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'return_line_id')]),
                    'locationId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'location_id')]),
                    'productLotId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'product_lot_id')]),
                    'quantityBase' => TuongThich::lay($l_2, 'qty_base'),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l_2, 'unit_id')]),
                ]));
            }]),
        ];
    };
    $list = function ($kind_3 = GiaTri::Thieu, $req_3 = GiaTri::Thieu) use (&$context, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$req_3, &$repo, &$kind_3, &$result) {
            $page = (TuongThich::dung($_giaTri3 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'page')) ? $_giaTri3 : 1);
            $pageSize = (TuongThich::dung($_giaTri4 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'pageSize')) ? $_giaTri4 : 20);
            $_giaTri5 = TuongThich::goi($repo, 'list', [$c_3, $kind_3, TuongThich::lay($req_3, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_3, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri5, 'rows');
            $total = TuongThich::lay($_giaTri5, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($row_3 = GiaTri::Thieu) use (&$result, &$c_3, &$kind_3, &$req_3) {
                    return ($result)($c_3, $kind_3, $row_3, $req_3);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($kind_4 = GiaTri::Thieu, $req_4 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo, &$kinds) {
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$result, &$kind_4, &$requireRow, &$repo, &$kinds, &$req_4) {
            return ($result)($c_4, $kind_4, ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, TuongThich::lay(TuongThich::lay($kinds, $kind_4), 'table'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_4, 'params'), 'id'),
            ]])), $req_4);
        }]);
    };
    $confirmDelivery = function ($req_5 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$visible, &$expectVersion, &$fail, &$expectState, &$scope, &$d, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_5, 'deliveries.confirm', function ($c_5 = GiaTri::Thieu) use (&$requireRow, &$repo, &$req_5, &$visible, &$expectVersion, &$fail, &$expectState, &$scope, &$d, &$now, &$result) {
            $row_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'DotGiaoHang', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($visible)($c_5, 'deliveries', $row_4, $req_5);
            ($expectVersion)($row_4, TuongThich::lay(TuongThich::lay($req_5, 'body'), 'expectedVersion'));
            $delivered = new NgayGio(TuongThich::lay(TuongThich::lay($req_5, 'body'), 'deliveredAt'));
            if (TuongThich::dung(TuongThich::toan('>', TuongThich::goi($delivered, 'getTime', []), TuongThich::goi(TuongThich::toanCuc('Date'), 'now', [])))) {
                ($fail)(422, 'DELIVERY_DATE_INVALID', 'Thời điểm giao không được ở tương lai.');
            }
            $issue_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'PhieuXuatKho', (object) [
                'id' => TuongThich::lay($row_4, 'issue_id'),
            ]]));
            ($expectState)($issue_3, TuongThich::mang(['HOAN_THANH']));
            if (TuongThich::dung(TuongThich::toan('<', TuongThich::goi($delivered, 'getTime', []), TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($issue_3, 'posted_at')]), 'replace', [' ', 'T']), 'Z')])))) {
                ($fail)(422, 'DELIVERY_DATE_INVALID', 'Thời điểm giao phải sau khi xuất kho.');
            }
            foreach (TuongThich::lap((TuongThich::dung($_giaTri7 = TuongThich::lay(TuongThich::lay($req_5, 'body'), 'evidenceIds')) ? $_giaTri7 : TuongThich::mang([]))) as $_giaTri6) {
                $evidenceId = $_giaTri6;
                $evidence = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'BangChung', (object) [
                    'id' => $evidenceId,
                ]]));
                ($scope)(TuongThich::lay($req_5, 'principal'), TuongThich::lay($evidence, 'warehouse_id'));
            }
            foreach (TuongThich::lap(TuongThich::lay(TuongThich::lay($req_5, 'body'), 'lines')) as $_giaTri8) {
                $l_3 = $_giaTri8;
                $line_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'ChiTietGiaoHang', (object) [
                    'delivery_id' => TuongThich::lay($row_4, 'id'),
                    'issue_line_id' => TuongThich::lay($l_3, 'issueLineId'),
                ], (object) [
                    'lock' => true,
                ]]));
                $qty = TuongThich::goi($d, 'positive', [TuongThich::lay($l_3, 'quantityDeliveredBase')]);
                if (TuongThich::dung(TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])))) {
                    ($fail)(422, 'DISCRETE_QUANTITY', 'Chai/lon phải nguyên.');
                }
                $total_2 = TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::lay($line_3, 'qty_delivered')]), $qty);
                if (TuongThich::dung(TuongThich::toan('>', $total_2, TuongThich::goi($d, 'parse', [TuongThich::lay($line_3, 'qty_dispatched')])))) {
                    ($fail)(409, 'DELIVERY_QUOTA', 'Lượng giao thành công vượt lượng đã xuất.');
                }
                TuongThich::goi($repo, 'update', [$c_5, 'ChiTietGiaoHang', (object) [
                    'id' => TuongThich::lay($line_3, 'id'),
                ], (object) [
                    'qty_delivered' => TuongThich::goi($d, 'format', [$total_2]),
                    'last_delivered_at' => TuongThich::goi(TuongThich::goi(TuongThich::goi($delivered, 'toISOString', []), 'slice', [0, 23]), 'replace', ['T', ' ']),
                ]]);
            }
            TuongThich::goi($repo, 'update', [$c_5, 'DotGiaoHang', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ], (object) [
                'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
            ]]);
            $order_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'DonHang', (object) [
                'id' => TuongThich::lay($row_4, 'order_id'),
            ], (object) [
                'lock' => true,
            ]]));
            $orderLines = TuongThich::goi($repo, 'find', [$c_5, 'ChiTietDonHang', (object) [
                'order_id' => TuongThich::lay($order_2, 'id'),
            ]]);
            $complete = true;
            foreach (TuongThich::lap($orderLines) as $_giaTri9) {
                $l_4 = $_giaTri9;
                if (TuongThich::dung(TuongThich::toan('<', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'orderDelivered', [$c_5, TuongThich::lay($l_4, 'id')])]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_4, 'qty_base')])))) {
                    ($complete = false);
                }
            }
            if (TuongThich::dung($complete)) {
                TuongThich::goi($repo, 'update', [$c_5, 'DonHang', (object) [
                    'id' => TuongThich::lay($order_2, 'id'),
                ], (object) [
                    'status' => 'DA_GIAO',
                    'version' => TuongThich::toan('+', TuongThich::lay($order_2, 'version'), 1),
                    'updated_at' => ($now)(),
                ]]);
            }
            $after = TuongThich::goi($repo, 'one', [$c_5, 'DotGiaoHang', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_5, TuongThich::lay($req_5, 'principal'), 'deliveries.confirm', 'DotGiaoHang', TuongThich::lay($row_4, 'id'), $row_4, (object) [
                ...TuongThich::thuocTinh($after),
                'confirmation' => TuongThich::lay($req_5, 'body'),
            ], TuongThich::lay($req_5, 'correlationId')]);
            return ($result)($c_5, 'deliveries', $after, $req_5);
        }]);
    };
    $createRequest = function ($req_6 = GiaTri::Thieu) use (&$context, &$fail, &$expectState, &$requireRow, &$repo, &$d, &$result) {
        return TuongThich::goi($context, 'write', [$req_6, 'returnRequests.create', function ($c_6 = GiaTri::Thieu) use (&$req_6, &$fail, &$expectState, &$requireRow, &$repo, &$d, &$result) {
            if (TuongThich::dung(!TuongThich::dung(TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'customerId')))) {
                ($fail)(403, 'CUSTOMER_REQUIRED', 'Chỉ khách hàng tạo yêu cầu trả hàng.');
            }
            ($expectState)(($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'KhachHang', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'customerId'),
            ]])), TuongThich::mang(['ACTIVE']));
            $b = TuongThich::lay($req_6, 'body');
            $order_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'DonHang', (object) [
                'id' => TuongThich::lay($b, 'orderId'),
                'customer_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'customerId'),
            ], (object) [
                'lock' => true,
            ]]));
            // Chỉ đơn đã giao thành công toàn bộ (DA_GIAO) mới được lập yêu cầu trả hàng.
            if (TuongThich::lay($order_3, 'status') !== 'DA_GIAO') {
                ($fail)(409, 'ORDER_NOT_DELIVERED', 'Chỉ lập yêu cầu trả hàng cho đơn hàng đã giao thành công.');
            }
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay($b, 'reason'), 'trim', [])))) {
                ($fail)(422, 'REASON_REQUIRED', 'Phải ghi lý do trả hàng.');
            }
            $id = TuongThich::goi($repo, 'insert', [$c_6, 'YeuCauTraHang', (object) [
                'order_id' => TuongThich::lay($order_3, 'id'),
                'customer_id' => TuongThich::lay($order_3, 'customer_id'),
                'reason' => TuongThich::lay($b, 'reason'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'),
            ]]);
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($b, 'lines'))]), 'sort', [function ($a = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'originalDeliveryLineId')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_2, 'originalDeliveryLineId')]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri10) {
                $l_5 = $_giaTri10;
                $delivered_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'ChiTietGiaoHang', (object) [
                    'id' => TuongThich::lay($l_5, 'originalDeliveryLineId'),
                    'issue_line_id' => TuongThich::lay($l_5, 'originalIssueLineId'),
                ], (object) [
                    'lock' => true,
                ]]));
                $dispatch = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'DotGiaoHang', (object) [
                    'id' => TuongThich::lay($delivered_2, 'delivery_id'),
                    'order_id' => TuongThich::lay($order_3, 'id'),
                ]]));
                $issueLine = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'ChiTietPhieuXuat', (object) [
                    'id' => TuongThich::lay($l_5, 'originalIssueLineId'),
                    'issue_id' => TuongThich::lay($dispatch, 'issue_id'),
                    'product_lot_id' => TuongThich::lay($l_5, 'productLotId'),
                ]]));
                $qty_2 = TuongThich::goi($d, 'positive', [TuongThich::lay($l_5, 'quantityBase')]);
                if (TuongThich::dung(TuongThich::toan('%', $qty_2, TuongThich::goi($d, 'ten', [6])))) {
                    ($fail)(422, 'DISCRETE_QUANTITY', 'Chai/lon phải nguyên.');
                }
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $qty_2, TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'requested', [$c_6, TuongThich::lay($delivered_2, 'id')])])), TuongThich::goi($d, 'parse', [TuongThich::lay($delivered_2, 'qty_delivered')])))) {
                    ($fail)(409, 'RETURN_DELIVERY_QUOTA', 'Chỉ được trả lượng đã giao thành công chưa có yêu cầu trả hiệu lực.');
                }
                TuongThich::goi($repo, 'insert', [$c_6, 'ChiTietTraHang', (object) [
                    'request_id' => $id,
                    'delivery_line_id' => TuongThich::lay($delivered_2, 'id'),
                    'issue_line_id' => TuongThich::lay($issueLine, 'id'),
                    'product_lot_id' => TuongThich::lay($l_5, 'productLotId'),
                    'qty_base' => TuongThich::lay($l_5, 'quantityBase'),
                ]]);
            }
            $row_5 = TuongThich::goi($repo, 'one', [$c_6, 'YeuCauTraHang', (object) [
                'id' => $id,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_6, 'principal'), 'returnRequests.create', 'YeuCauTraHang', $id, null, $row_5, TuongThich::lay($req_6, 'correlationId')]);
            return ($result)($c_6, 'returnRequests', $row_5, $req_6);
        }, 201]);
    };
    $receive = function ($req_7 = GiaTri::Thieu) use (&$context, &$stock, &$fail, &$requireRow, &$repo, &$visible, &$expectVersion, &$expectState, &$d, &$result) {
        return TuongThich::goi($context, 'write', [$req_7, 'returnReceptions.post', function ($c_7 = GiaTri::Thieu) use (&$req_7, &$stock, &$fail, &$requireRow, &$repo, &$visible, &$expectVersion, &$expectState, &$d, &$result) {
            $b_3 = TuongThich::lay($req_7, 'body');
            $warehouse = TuongThich::goi($stock, 'gate', [$c_7, $req_7, TuongThich::lay($b_3, 'warehouseId')]);
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($warehouse, 'type'), 'CONTROLLED')))) {
                ($fail)(422, 'CONTROLLED_WAREHOUSE_REQUIRED', 'Hàng trả phải vào kho kiểm soát/cách ly.');
            }
            $request = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'YeuCauTraHang', (object) [
                'id' => TuongThich::lay($b_3, 'returnRequestId'),
            ], (object) [
                'lock' => true,
            ]]));
            ($visible)($c_7, 'returnRequests', $request, $req_7);
            ($expectVersion)($request, TuongThich::lay($b_3, 'expectedVersion'));
            ($expectState)($request, TuongThich::mang(['DA_GUI', 'TIEP_NHAN_MOT_PHAN']));
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(new TapGiaTri(TuongThich::goi(TuongThich::lay($b_3, 'lines'), 'map', [function ($l_6 = GiaTri::Thieu) {
                return TuongThich::lay($l_6, 'locationId');
            }])))]), 'sort', [function ($a_2 = GiaTri::Thieu, $b_4 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a_2]), TuongThich::chuyen('BigInt', [$b_4]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri11) {
                $id_3 = $_giaTri11;
                TuongThich::goi($stock, 'location', [$c_7, $warehouse, $id_3]);
            }
            $id_2 = TuongThich::goi($repo, 'insert', [$c_7, 'TiepNhanTra', (object) [
                'request_id' => TuongThich::lay($request, 'id'),
                'warehouse_id' => TuongThich::lay($warehouse, 'id'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_7, 'principal'), 'accountId'),
            ]]);
            $postingId = TuongThich::goi($repo, 'insert', [$c_7, 'StockPosting', (object) [
                'return_reception_id' => $id_2,
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_7, 'principal'), 'accountId'),
            ]]);
            foreach (TuongThich::lap(TuongThich::lay($b_3, 'lines')) as $_giaTri12) {
                $l_7 = $_giaTri12;
                $origin = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'ChiTietTraHang', (object) [
                    'id' => TuongThich::lay($l_7, 'returnLineId'),
                    'request_id' => TuongThich::lay($request, 'id'),
                    'product_lot_id' => TuongThich::lay($l_7, 'productLotId'),
                ], (object) [
                    'lock' => true,
                ]]));
                $qty_3 = TuongThich::goi($d, 'positive', [TuongThich::lay($l_7, 'quantityBase')]);
                if (TuongThich::dung(TuongThich::toan('%', $qty_3, TuongThich::goi($d, 'ten', [6])))) {
                    ($fail)(422, 'DISCRETE_QUANTITY', 'Chai/lon phải nguyên.');
                }
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $qty_3, TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'received', [$c_7, TuongThich::lay($origin, 'id')])])), TuongThich::goi($d, 'parse', [TuongThich::lay($origin, 'qty_base')])))) {
                    ($fail)(409, 'RETURN_RECEIPT_QUOTA', 'Lượng tiếp nhận vượt lượng yêu cầu còn lại.');
                }
                $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'LoThanhPham', (object) [
                    'id' => TuongThich::lay($l_7, 'productLotId'),
                ]]));
                $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'ThanhPham', (object) [
                    'id' => TuongThich::lay($lot, 'product_id'),
                ]]));
                if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($product, 'base_unit_id')]), TuongThich::lay($l_7, 'unitId'))))) {
                    ($fail)(422, 'UNIT_MISMATCH', 'Lượng tiếp nhận dùng đơn vị cơ sở.');
                }
                $lineId = TuongThich::goi($repo, 'insert', [$c_7, 'ChiTietTiepNhanTra', (object) [
                    'reception_id' => $id_2,
                    'return_line_id' => TuongThich::lay($origin, 'id'),
                    'product_lot_id' => TuongThich::lay($lot, 'id'),
                    'location_id' => TuongThich::lay($l_7, 'locationId'),
                    'unit_id' => TuongThich::lay($l_7, 'unitId'),
                    'qty_base' => TuongThich::lay($l_7, 'quantityBase'),
                ]]);
                $loc = TuongThich::goi($stock, 'location', [$c_7, $warehouse, TuongThich::lay($l_7, 'locationId')]);
                $balance = TuongThich::goi($stock, 'balance', [$c_7, $warehouse, $loc, 'PRODUCT', $lot, 'QUARANTINE']);
                TuongThich::goi($stock, 'move', [$c_7, (object) [
                    'postingId' => $postingId,
                    'balance' => $balance,
                    'delta' => $qty_3,
                    'returnReceptionLineId' => $lineId,
                    'reason' => 'Tiếp nhận hàng trả vào cách ly, chưa phải hàng đạt QC',
                ]]);
            }
            TuongThich::goi($stock, 'capacity', [$c_7, $warehouse, TuongThich::goi(TuongThich::lay($b_3, 'lines'), 'map', [function ($l_8 = GiaTri::Thieu) {
                return TuongThich::lay($l_8, 'locationId');
            }])]);
            $complete_2 = true;
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_7, 'ChiTietTraHang', (object) [
                'request_id' => TuongThich::lay($request, 'id'),
            ]])) as $_giaTri13) {
                $l_9 = $_giaTri13;
                if (TuongThich::dung((!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'received', [$c_7, TuongThich::lay($l_9, 'id')])]), TuongThich::goi($d, 'parse', [TuongThich::lay($l_9, 'qty_base')]))))) {
                    ($complete_2 = false);
                }
            }
            TuongThich::goi($repo, 'update', [$c_7, 'YeuCauTraHang', (object) [
                'id' => TuongThich::lay($request, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($complete_2) ? 'DA_TIEP_NHAN' : 'TIEP_NHAN_MOT_PHAN'),
                'version' => TuongThich::toan('+', TuongThich::lay($request, 'version'), 1),
            ]]);
            $row_6 = TuongThich::goi($repo, 'one', [$c_7, 'TiepNhanTra', (object) [
                'id' => $id_2,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_7, 'principal'), 'returnReceptions.post', 'TiepNhanTra', $id_2, null, $row_6, TuongThich::lay($req_7, 'correlationId')]);
            return ($result)($c_7, 'returnReceptions', $row_6, $req_7);
        }, 201]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'confirmDelivery' => $confirmDelivery,
        'createRequest' => $createRequest,
        'receive' => $receive,
    ];
};
$repo = CacMoDun::lay('modules/returns/repository');
$d = CacMoDun::lay('shared/decimal');
$stock = CacMoDun::lay('modules/inventory/stock-service');
$_giaTri15 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri15, 'fail');
$requireRow = TuongThich::lay($_giaTri15, 'requireRow');
$expectVersion = TuongThich::lay($_giaTri15, 'expectVersion');
$expectState = TuongThich::lay($_giaTri15, 'expectState');
$scope = TuongThich::lay($_giaTri15, 'scope');
$now = TuongThich::lay($_giaTri15, 'now');
$kinds = (object) [
    'deliveries' => (object) [
        'table' => 'DotGiaoHang',
        'line' => 'ChiTietGiaoHang',
        'fk' => 'delivery_id',
    ],
    'returnRequests' => (object) [
        'table' => 'YeuCauTraHang',
        'line' => 'ChiTietTraHang',
        'fk' => 'request_id',
    ],
    'returnReceptions' => (object) [
        'table' => 'TiepNhanTra',
        'line' => 'ChiTietTiepNhanTra',
        'fk' => 'reception_id',
    ],
];
return (object) [
    'createReturnService' => $createReturnService,
];
