<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/orders/service.js.
$earliestDueDate = function () use (&$businessDate, &$minimumDeliveryDays) {
    $date = new NgayGio(TuongThich::toan('+', ($businessDate)(), 'T00:00:00Z'));
    TuongThich::goi($date, 'setUTCDate', [TuongThich::toan('+', TuongThich::goi($date, 'getUTCDate', []), $minimumDeliveryDays)]);
    return TuongThich::goi(TuongThich::goi($date, 'toISOString', []), 'slice', [0, 10]);
};
$validateDueDate = function ($dueDate = GiaTri::Thieu, $guidance = GiaTri::Thieu) use (&$earliestDueDate, &$fail, &$minimumDeliveryDays) {
    $guidance = (($_giaTri1 = $guidance) === GiaTri::Thieu ? '' : $_giaTri1);
    $earliest = ($earliestDueDate)();
    if (TuongThich::dung(TuongThich::toan('<', $dueDate, $earliest))) {
        ($fail)(422, 'DUE_DATE_INVALID', ('Ngày giao phải cách ngày đặt hàng ít nhất ' . TuongThich::chuoi($minimumDeliveryDays) . ' ngày. Ngày giao sớm nhất là ' . TuongThich::chuoi(TuongThich::goi(TuongThich::goi(TuongThich::goi($earliest, 'split', ['-']), 'reverse', []), 'join', ['/'])) . '.' . TuongThich::chuoi($guidance)));
    }
};
$savedDeliveryValue = function ($value = GiaTri::Thieu, $maxLength = GiaTri::Thieu) {
    $trimmed = TuongThich::goi($value, 'trim', [], true);
    return (TuongThich::dung((TuongThich::dung($_giaTri2 = $trimmed) ? TuongThich::toan('<=', TuongThich::lay($trimmed, 'length'), $maxLength) : $_giaTri2)) ? $trimmed : null);
};
$profileDeliveryDetails = function ($row = GiaTri::Thieu) use (&$savedDeliveryValue) {
    return (object) [
        'deliveryAddress' => ($savedDeliveryValue)(TuongThich::lay($row, 'address'), 1000),
        'recipient' => ($savedDeliveryValue)(TuongThich::lay($row, 'name'), 255),
        'recipientPhone' => ($savedDeliveryValue)(TuongThich::lay($row, 'phone'), 32),
    ];
};
$laNguoiXacNhan = static function ($principal): bool {
    $quyen = TuongThich::lay($principal, 'permissions');
    return is_iterable($quyen) && in_array('orders.confirm', is_array($quyen) ? $quyen : iterator_to_array($quyen, false), true);
};
$createOrderService = function ($context = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo, &$d, &$profileDeliveryDetails, &$earliestDueDate, &$validateDueDate, &$expectState, &$businessDate, &$expectVersion, &$policy, &$now, &$laNguoiXacNhan) {
    $customer = function ($c = GiaTri::Thieu, $principal = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo) {
        if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($principal, 'customerId')))) {
            ($fail)(403, 'CUSTOMER_REQUIRED', 'Chức năng này yêu cầu tài khoản khách hàng.');
        }
        $row_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KhachHang', (object) [
            'id' => TuongThich::lay($principal, 'customerId'),
        ]]));
        if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($row_2, 'status'), 'ACTIVE')))) {
            ($fail)(403, 'CUSTOMER_LOCKED', 'Hồ sơ khách hàng đã khóa.');
        }
        return $row_2;
    };
    $result = function ($c_2 = GiaTri::Thieu, $row_3 = GiaTri::Thieu) use (&$repo, &$d) {
        $draft = (TuongThich::bang(TuongThich::lay($row_3, 'status'), 'NHAP'));
        $lines = TuongThich::goi($repo, 'displayLines', [$c_2, TuongThich::lay($row_3, 'id'), $draft]);
        $estimatedTotal = SoNguyenLon::tao('0');
        $complete = true;
        $display = TuongThich::goi($lines, 'map', [function ($l = GiaTri::Thieu) use (&$draft, &$complete, &$d, &$estimatedTotal) {
            $line = (object) [
                'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                'productId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'product_id')]),
                'productCode' => TuongThich::lay($l, 'product_code'),
                'productName' => TuongThich::lay($l, 'product_name'),
                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'unit_id')]),
                'unitName' => TuongThich::lay($l, 'unit_name'),
                'packagingVersionId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'packaging_id')]),
                'quantity' => TuongThich::lay($l, 'qty_input'),
                'quantityBase' => TuongThich::lay($l, 'qty_base'),
                'baseUnitName' => TuongThich::lay($l, 'base_unit_name'),
                ...TuongThich::thuocTinh((TuongThich::dung((!TuongThich::bang(TuongThich::lay($l, 'unit_price'), null))) ? (object) [
                    'unitPrice' => TuongThich::lay($l, 'unit_price'),
                    'amount' => TuongThich::lay($l, 'amount'),
                ] : (object) [])),
            ];
            if (TuongThich::dung($draft)) {
                if (TuongThich::dung((TuongThich::dung($_giaTri3 = (TuongThich::bang(TuongThich::lay($l, 'estimated_unit_price'), null))) ? $_giaTri3 : (TuongThich::bang(TuongThich::lay($l, 'estimated_unit_price'), GiaTri::Thieu))))) {
                    ($complete = false);
                    TuongThich::gan($line, 'estimateUnavailableReason', 'PRICE_NOT_CONFIGURED');
                } else {
                    try {
                        TuongThich::gan($line, 'estimatedUnitPrice', TuongThich::lay($l, 'estimated_unit_price'));
                        TuongThich::gan($line, 'estimatedAmount', TuongThich::goi($d, 'money', [TuongThich::lay($l, 'qty_input'), TuongThich::lay($l, 'estimated_unit_price')]));
                        ($estimatedTotal = TuongThich::toan('+', $estimatedTotal, TuongThich::chuyen('BigInt', [TuongThich::lay($line, 'estimatedAmount')])));
                    } catch (\Throwable $error) {
                        if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($error, 'code'), 'DECIMAL_INVALID')))) {
                            throw $error;
                        }
                        ($complete = false);
                        TuongThich::gan($line, 'estimateUnavailableReason', 'AMOUNT_OUT_OF_RANGE');
                    }
                }
            }
            return $line;
        }]);
        if (TuongThich::dung((TuongThich::dung($_giaTri4 = $draft) ? $complete : $_giaTri4))) {
            try {
                TuongThich::goi($d, 'parse', [TuongThich::goi($estimatedTotal, 'toString', []), 0]);
            } catch (\Throwable $error_2) {
                if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($error_2, 'code'), 'DECIMAL_INVALID')))) {
                    throw $error_2;
                }
                ($complete = false);
            }
        }
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row_3, 'id')]),
            'code' => TuongThich::lay($row_3, 'code'),
            'version' => TuongThich::lay($row_3, 'version'),
            'status' => TuongThich::lay($row_3, 'status'),
            'customerId' => TuongThich::chuyen('String', [TuongThich::lay($row_3, 'customer_id')]),
            'currency' => 'VND',
            'dueDate' => TuongThich::lay($row_3, 'due_date'),
            'deliveryAddress' => TuongThich::lay($row_3, 'delivery_address'),
            'recipient' => TuongThich::lay($row_3, 'recipient'),
            'recipientPhone' => TuongThich::lay($row_3, 'recipient_phone'),
            ...TuongThich::thuocTinh((TuongThich::dung((!TuongThich::bang(TuongThich::lay($row_3, 'total_amount'), null))) ? (object) [
                'totalAmount' => TuongThich::lay($row_3, 'total_amount'),
            ] : (object) [])),
            ...TuongThich::thuocTinh((TuongThich::dung($draft) ? (object) [
                'pricingStatus' => (TuongThich::dung($complete) ? 'ESTIMATED' : 'UNAVAILABLE'),
                ...TuongThich::thuocTinh((TuongThich::dung($complete) ? (object) [
                    'estimatedTotalAmount' => TuongThich::goi($estimatedTotal, 'toString', []),
                ] : (object) [])),
            ] : (object) [
                'pricingStatus' => (TuongThich::dung((!TuongThich::bang(TuongThich::lay($row_3, 'total_amount'), null))) ? 'CONFIRMED' : 'UNAVAILABLE'),
            ])),
            ...TuongThich::thuocTinh((TuongThich::dung(TuongThich::lay($row_3, 'rejection_reason')) ? (object) [
                'rejectionReason' => TuongThich::lay($row_3, 'rejection_reason'),
            ] : (object) [])),
            'progress' => TienDoDonHang::cho($c_2, (string) TuongThich::lay($row_3, 'id'), (string) TuongThich::lay($row_3, 'status')),
            'lines' => $display,
        ];
    };
    $list = function ($req = GiaTri::Thieu) use (&$context, &$customer, &$repo, &$result, &$laNguoiXacNhan) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$customer, &$req, &$repo, &$result, &$laNguoiXacNhan) {
            $xemTatCa = $laNguoiXacNhan(TuongThich::lay($req, 'principal'));
            if (!$xemTatCa) {
                ($customer)($c_3, TuongThich::lay($req, 'principal'));
            }
            $page = (TuongThich::dung($_giaTri5 = TuongThich::lay(TuongThich::lay($req, 'query'), 'page')) ? $_giaTri5 : 1);
            $pageSize = (TuongThich::dung($_giaTri6 = TuongThich::lay(TuongThich::lay($req, 'query'), 'pageSize')) ? $_giaTri6 : 20);
            $_giaTri7 = TuongThich::goi($repo, 'customerOrders', [$c_3, $xemTatCa ? null : TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri7, 'rows');
            $total = TuongThich::lay($_giaTri7, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($r = GiaTri::Thieu) use (&$result, &$c_3) {
                    return ($result)($c_3, $r);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($req_2 = GiaTri::Thieu) use (&$context, &$customer, &$result, &$requireRow, &$repo, &$laNguoiXacNhan) {
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$customer, &$req_2, &$result, &$requireRow, &$repo, &$laNguoiXacNhan) {
            if ($laNguoiXacNhan(TuongThich::lay($req_2, 'principal'))) {
                return ($result)($c_4, ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'DonHang', (object) [
                    'id' => TuongThich::lay(TuongThich::lay($req_2, 'params'), 'id'),
                ]])));
            }
            ($customer)($c_4, TuongThich::lay($req_2, 'principal'));
            return ($result)($c_4, ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'DonHang', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_2, 'params'), 'id'),
                'customer_id' => TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'customerId'),
            ]])));
        }]);
    };
    $deliveryDefaults = function ($req_3 = GiaTri::Thieu) use (&$context, &$profileDeliveryDetails, &$customer, &$earliestDueDate) {
        return TuongThich::goi($context, 'read', [function ($c_5 = GiaTri::Thieu) use (&$profileDeliveryDetails, &$customer, &$req_3, &$earliestDueDate) {
            return (object) [
                ...TuongThich::thuocTinh(($profileDeliveryDetails)(($customer)($c_5, TuongThich::lay($req_3, 'principal')))),
                'earliestDueDate' => ($earliestDueDate)(),
            ];
        }]);
    };
    $create = function ($req_4 = GiaTri::Thieu) use (&$context, &$profileDeliveryDetails, &$customer, &$validateDueDate, &$fail, &$repo, &$requireRow, &$expectState, &$d, &$businessDate, &$result) {
        return TuongThich::goi($context, 'write', [$req_4, 'orders.create', function ($c_6 = GiaTri::Thieu) use (&$profileDeliveryDetails, &$customer, &$req_4, &$validateDueDate, &$fail, &$repo, &$requireRow, &$expectState, &$d, &$businessDate, &$result) {
            $defaults = ($profileDeliveryDetails)(($customer)($c_6, TuongThich::lay($req_4, 'principal')));
            $b = TuongThich::lay($req_4, 'body');
            $deliveryAddress = (TuongThich::dung($_giaTri8 = TuongThich::goi(TuongThich::lay($b, 'deliveryAddress'), 'trim', [], true)) ? $_giaTri8 : TuongThich::lay($defaults, 'deliveryAddress'));
            $recipient = (TuongThich::dung($_giaTri9 = TuongThich::goi(TuongThich::lay($b, 'recipient'), 'trim', [], true)) ? $_giaTri9 : TuongThich::lay($defaults, 'recipient'));
            $recipientPhone = (TuongThich::dung($_giaTri10 = TuongThich::goi(TuongThich::lay($b, 'recipientPhone'), 'trim', [], true)) ? $_giaTri10 : TuongThich::lay($defaults, 'recipientPhone'));
            ($validateDueDate)(TuongThich::lay($b, 'dueDate'));
            if (TuongThich::dung((TuongThich::dung($_giaTri11 = (TuongThich::dung($_giaTri12 = !TuongThich::dung($deliveryAddress)) ? $_giaTri12 : !TuongThich::dung($recipient))) ? $_giaTri11 : !TuongThich::dung($recipientPhone)))) {
                ($fail)(422, 'ORDER_DELIVERY_DETAILS_REQUIRED', 'Hãy bổ sung tên người nhận, địa chỉ hoặc số điện thoại giao hàng còn thiếu.');
            }
            $id = TuongThich::goi($repo, 'insert', [$c_6, 'DonHang', (object) [
                'customer_id' => TuongThich::lay(TuongThich::lay($req_4, 'principal'), 'customerId'),
                'due_date' => TuongThich::lay($b, 'dueDate'),
                'delivery_address' => $deliveryAddress,
                'recipient' => $recipient,
                'recipient_phone' => $recipientPhone,
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_4, 'principal'), 'accountId'),
            ]]);
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::lay($b, 'lines'), 'entries', [])) as $_giaTri13) {
                $_giaTri14 = $_giaTri13;
                $index = TuongThich::lay($_giaTri14, 0);
                $line_2 = TuongThich::lay($_giaTri14, 1);
                $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'ThanhPham', (object) [
                    'id' => TuongThich::lay($line_2, 'productId'),
                ], (object) [
                    'lock' => true,
                ]]));
                ($expectState)($product, TuongThich::mang(['ACTIVE']));
                $pack = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'QuyCachDongGoi', (object) [
                    'id' => TuongThich::lay($line_2, 'packagingVersionId'),
                    'product_id' => TuongThich::lay($line_2, 'productId'),
                    'unit_id' => TuongThich::lay($line_2, 'unitId'),
                ]]));
                $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'DonViTinh', (object) [
                    'id' => TuongThich::lay($line_2, 'unitId'),
                ]]));
                TuongThich::goi(CacMoDun::lay('shared/product-packaging'), 'validatePackaging', [$product, TuongThich::lay($unit, 'code'), TuongThich::goi($d, 'positive', [TuongThich::lay($pack, 'units_per_pack'), 9])]);
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($pack, 'effective_from'), ($businessDate)()))) {
                    ($fail)(422, 'PACKAGING_NOT_EFFECTIVE', 'Quy cách chưa hiệu lực.');
                }
                $qty = TuongThich::goi($d, 'convert', [TuongThich::lay($line_2, 'quantity'), TuongThich::lay($pack, 'units_per_pack'), true]);
                TuongThich::goi($repo, 'insert', [$c_6, 'ChiTietDonHang', (object) [
                    'order_id' => $id,
                    'line_no' => TuongThich::toan('+', $index, 1),
                    'product_id' => TuongThich::lay($product, 'id'),
                    'unit_id' => TuongThich::lay($line_2, 'unitId'),
                    'packaging_id' => TuongThich::lay($pack, 'id'),
                    'qty_input' => TuongThich::lay($line_2, 'quantity'),
                    'factor_snapshot' => TuongThich::lay($pack, 'units_per_pack'),
                    'qty_base' => $qty,
                ]]);
            }
            $after = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'DonHang', (object) [
                'id' => $id,
            ]]));
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_4, 'principal'), 'orders.create', 'DonHang', $id, null, $after, TuongThich::lay($req_4, 'correlationId')]);
            return ($result)($c_6, $after);
        }, 201]);
    };
    // Sửa đơn Nháp: thay ngày giao, thông tin giao hàng và toàn bộ dòng hàng (cùng quy tắc kiểm tra như create).
    $update = function ($req_u = GiaTri::Thieu) use (&$context, &$profileDeliveryDetails, &$customer, &$validateDueDate, &$fail, &$repo, &$requireRow, &$expectState, &$expectVersion, &$d, &$businessDate, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_u, 'orders.update', function ($c_u = GiaTri::Thieu) use (&$profileDeliveryDetails, &$customer, &$req_u, &$validateDueDate, &$fail, &$repo, &$requireRow, &$expectState, &$expectVersion, &$d, &$businessDate, &$now, &$result) {
            $principal = TuongThich::lay($req_u, 'principal');
            $defaults = ($profileDeliveryDetails)(($customer)($c_u, $principal));
            $before = ($requireRow)(TuongThich::goi($repo, 'one', [$c_u, 'DonHang', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_u, 'params'), 'id'),
                'customer_id' => TuongThich::lay($principal, 'customerId'),
            ], (object) ['lock' => true]]));
            $b = TuongThich::lay($req_u, 'body');
            ($expectVersion)($before, TuongThich::lay($b, 'expectedVersion'));
            ($expectState)($before, TuongThich::mang(['NHAP']));
            $deliveryAddress = (TuongThich::dung($v = TuongThich::goi(TuongThich::lay($b, 'deliveryAddress'), 'trim', [], true)) ? $v : TuongThich::lay($defaults, 'deliveryAddress'));
            $recipient = (TuongThich::dung($v = TuongThich::goi(TuongThich::lay($b, 'recipient'), 'trim', [], true)) ? $v : TuongThich::lay($defaults, 'recipient'));
            $recipientPhone = (TuongThich::dung($v = TuongThich::goi(TuongThich::lay($b, 'recipientPhone'), 'trim', [], true)) ? $v : TuongThich::lay($defaults, 'recipientPhone'));
            ($validateDueDate)(TuongThich::lay($b, 'dueDate'));
            if (!TuongThich::dung($deliveryAddress) || !TuongThich::dung($recipient) || !TuongThich::dung($recipientPhone)) {
                ($fail)(422, 'ORDER_DELIVERY_DETAILS_REQUIRED', 'Hãy bổ sung tên người nhận, địa chỉ hoặc số điện thoại giao hàng còn thiếu.');
            }
            // Kiểm tra mọi dòng mới trước khi xóa dòng cũ.
            $newLines = [];
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::lay($b, 'lines'), 'entries', [])) as $entry) {
                $index = TuongThich::lay($entry, 0);
                $line = TuongThich::lay($entry, 1);
                $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c_u, 'ThanhPham', (object) ['id' => TuongThich::lay($line, 'productId')], (object) ['lock' => true]]));
                ($expectState)($product, TuongThich::mang(['ACTIVE']));
                $pack = ($requireRow)(TuongThich::goi($repo, 'one', [$c_u, 'QuyCachDongGoi', (object) [
                    'id' => TuongThich::lay($line, 'packagingVersionId'),
                    'product_id' => TuongThich::lay($line, 'productId'),
                    'unit_id' => TuongThich::lay($line, 'unitId'),
                ]]));
                $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_u, 'DonViTinh', (object) ['id' => TuongThich::lay($line, 'unitId')]]));
                TuongThich::goi(CacMoDun::lay('shared/product-packaging'), 'validatePackaging', [$product, TuongThich::lay($unit, 'code'), TuongThich::goi($d, 'positive', [TuongThich::lay($pack, 'units_per_pack'), 9])]);
                if (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($pack, 'effective_from'), ($businessDate)()))) {
                    ($fail)(422, 'PACKAGING_NOT_EFFECTIVE', 'Quy cách chưa hiệu lực.');
                }
                $newLines[] = (object) [
                    'order_id' => TuongThich::lay($before, 'id'),
                    'line_no' => TuongThich::toan('+', $index, 1),
                    'product_id' => TuongThich::lay($product, 'id'),
                    'unit_id' => TuongThich::lay($line, 'unitId'),
                    'packaging_id' => TuongThich::lay($pack, 'id'),
                    'qty_input' => TuongThich::lay($line, 'quantity'),
                    'factor_snapshot' => TuongThich::lay($pack, 'units_per_pack'),
                    'qty_base' => TuongThich::goi($d, 'convert', [TuongThich::lay($line, 'quantity'), TuongThich::lay($pack, 'units_per_pack'), true]),
                ];
            }
            TuongThich::goi($c_u, 'execute', ['DELETE FROM ChiTietDonHang WHERE order_id=?', TuongThich::mang([TuongThich::lay($before, 'id')])]);
            foreach ($newLines as $row) {
                TuongThich::goi($repo, 'insert', [$c_u, 'ChiTietDonHang', $row]);
            }
            TuongThich::goi($repo, 'update', [$c_u, 'DonHang', (object) ['id' => TuongThich::lay($before, 'id')], (object) [
                'due_date' => TuongThich::lay($b, 'dueDate'),
                'delivery_address' => $deliveryAddress,
                'recipient' => $recipient,
                'recipient_phone' => $recipientPhone,
                'version' => TuongThich::toan('+', TuongThich::lay($before, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after = ($requireRow)(TuongThich::goi($repo, 'one', [$c_u, 'DonHang', (object) ['id' => TuongThich::lay($before, 'id')]]));
            TuongThich::goi($repo, 'audit', [$c_u, $principal, 'orders.update', 'DonHang', TuongThich::lay($before, 'id'), $before, $after, TuongThich::lay($req_u, 'correlationId')]);
            return ($result)($c_u, $after);
        }]);
    };
    $submit = function ($req_5 = GiaTri::Thieu) use (&$context, &$customer, &$requireRow, &$repo, &$expectVersion, &$expectState, &$validateDueDate, &$fail, &$d, &$policy, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_5, 'orders.submit', function ($c_7 = GiaTri::Thieu) use (&$customer, &$req_5, &$requireRow, &$repo, &$expectVersion, &$expectState, &$validateDueDate, &$fail, &$d, &$policy, &$now, &$result) {
            ($customer)($c_7, TuongThich::lay($req_5, 'principal'));
            $row_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DonHang', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
                'customer_id' => TuongThich::lay(TuongThich::lay($req_5, 'principal'), 'customerId'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_4, TuongThich::lay(TuongThich::lay($req_5, 'body'), 'expectedVersion'));
            ($expectState)($row_4, TuongThich::mang(['NHAP']));
            ($validateDueDate)(TuongThich::lay($row_4, 'due_date'), ' Hãy lập đơn mới với ngày giao phù hợp.');
            $lines_2 = TuongThich::goi($repo, 'find', [$c_7, 'ChiTietDonHang', (object) [
                'order_id' => TuongThich::lay($row_4, 'id'),
            ], (object) [
                'lock' => true,
            ]]);
            $total_2 = SoNguyenLon::tao('0');
            foreach (TuongThich::lap($lines_2) as $_giaTri15) {
                $line_3 = $_giaTri15;
                $p = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'ThanhPham', (object) [
                    'id' => TuongThich::lay($line_3, 'product_id'),
                ], (object) [
                    'lock' => true,
                ]]));
                ($expectState)($p, TuongThich::mang(['ACTIVE']));
                $price = TuongThich::goi($repo, 'currentPrice', [$c_7, TuongThich::lay($p, 'id'), TuongThich::lay($line_3, 'unit_id')]);
                if (TuongThich::dung(!TuongThich::dung($price))) {
                    ($fail)(409, 'PRICE_NOT_CONFIGURED', 'SKU/đơn vị chưa có giá bán hiệu lực.');
                }
                $amount = TuongThich::goi($d, 'money', [TuongThich::lay($line_3, 'qty_input'), TuongThich::lay($price, 'unit_price')]);
                ($total_2 = TuongThich::toan('+', $total_2, TuongThich::chuyen('BigInt', [$amount])));
                TuongThich::goi($repo, 'update', [$c_7, 'ChiTietDonHang', (object) [
                    'id' => TuongThich::lay($line_3, 'id'),
                ], (object) [
                    'price_id' => TuongThich::lay($price, 'id'),
                    'unit_price' => TuongThich::lay($price, 'unit_price'),
                    'amount' => $amount,
                ]]);
            }
            TuongThich::goi($d, 'parse', [TuongThich::goi($total_2, 'toString', []), 0]);
            TuongThich::goi($repo, 'update', [$c_7, 'DonHang', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ], (object) [
                'status' => 'CHO_XAC_NHAN',
                'total_amount' => TuongThich::goi($total_2, 'toString', []),
                'rounding_revision' => TuongThich::lay($policy, 'revision'),
                'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_2 = TuongThich::goi($repo, 'one', [$c_7, 'DonHang', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_5, 'principal'), 'orders.submit', 'DonHang', TuongThich::lay($row_4, 'id'), $row_4, $after_2, TuongThich::lay($req_5, 'correlationId')]);
            return ($result)($c_7, $after_2);
        }]);
    };
    // Giám đốc xác nhận đơn khách đã đặt: CHO_XAC_NHAN -> XAC_NHAN. Khách không có quyền này.
    $confirm = function ($req_6 = GiaTri::Thieu) use (&$context, &$repo, &$requireRow, &$expectVersion, &$expectState, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_6, 'orders.confirm', function ($c_8 = GiaTri::Thieu) use (&$req_6, &$repo, &$requireRow, &$expectVersion, &$expectState, &$now, &$result) {
            $row_5 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, 'DonHang', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_5, TuongThich::lay(TuongThich::lay($req_6, 'body'), 'expectedVersion'));
            ($expectState)($row_5, TuongThich::mang(['CHO_XAC_NHAN']));
            TuongThich::goi($repo, 'update', [$c_8, 'DonHang', (object) [
                'id' => TuongThich::lay($row_5, 'id'),
            ], (object) [
                'status' => 'XAC_NHAN',
                'version' => TuongThich::toan('+', TuongThich::lay($row_5, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_3 = TuongThich::goi($repo, 'one', [$c_8, 'DonHang', (object) [
                'id' => TuongThich::lay($row_5, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_8, TuongThich::lay($req_6, 'principal'), 'orders.confirm', 'DonHang', TuongThich::lay($row_5, 'id'), $row_5, $after_3, TuongThich::lay($req_6, 'correlationId')]);
            return ($result)($c_8, $after_3);
        }]);
    };
    // Giám đốc từ chối đơn đang chờ xác nhận: CHO_XAC_NHAN -> HUY, lý do tùy chọn.
    $reject = function ($req_7 = GiaTri::Thieu) use (&$context, &$repo, &$requireRow, &$expectVersion, &$expectState, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_7, 'orders.reject', function ($c_9 = GiaTri::Thieu) use (&$req_7, &$repo, &$requireRow, &$expectVersion, &$expectState, &$now, &$result) {
            $lyDo = TuongThich::lay(TuongThich::lay($req_7, 'body'), 'reason');
            $reason = is_string($lyDo) ? trim($lyDo) : '';
            $row_6 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_9, 'DonHang', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_7, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_6, TuongThich::lay(TuongThich::lay($req_7, 'body'), 'expectedVersion'));
            ($expectState)($row_6, TuongThich::mang(['CHO_XAC_NHAN']));
            TuongThich::goi($repo, 'update', [$c_9, 'DonHang', (object) [
                'id' => TuongThich::lay($row_6, 'id'),
            ], (object) [
                'status' => 'HUY',
                'rejection_reason' => ($reason === '' ? null : $reason),
                'version' => TuongThich::toan('+', TuongThich::lay($row_6, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_4 = TuongThich::goi($repo, 'one', [$c_9, 'DonHang', (object) [
                'id' => TuongThich::lay($row_6, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_9, TuongThich::lay($req_7, 'principal'), 'orders.reject', 'DonHang', TuongThich::lay($row_6, 'id'), $row_6, $after_4, TuongThich::lay($req_7, 'correlationId')]);
            return ($result)($c_9, $after_4);
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'deliveryDefaults' => $deliveryDefaults,
        'create' => $create,
        'update' => $update,
        'submit' => $submit,
        'confirm' => $confirm,
        'reject' => $reject,
    ];
};
$repo = CacMoDun::lay('modules/orders/repository');
$d = CacMoDun::lay('shared/decimal');
$policy = CacMoDun::lay('shared/business-policy');
$_giaTri17 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri17, 'fail');
$requireRow = TuongThich::lay($_giaTri17, 'requireRow');
$expectVersion = TuongThich::lay($_giaTri17, 'expectVersion');
$expectState = TuongThich::lay($_giaTri17, 'expectState');
$businessDate = TuongThich::lay($_giaTri17, 'businessDate');
$now = TuongThich::lay($_giaTri17, 'now');
$minimumDeliveryDays = 7;
return (object) [
    'createOrderService' => $createOrderService,
];
