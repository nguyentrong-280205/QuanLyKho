<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/orders/draft-deletion.js.
$referenced = function (PhienTruyVan $c, string $table, string $id, mixed $ownedChild = null) use (&$fail) {
    foreach (DuLieuNghiepVu::bangThamChieu($c, $table) as $ref) {
        if ($ownedChild instanceof \stdClass && strcasecmp($ref->table_name, $ownedChild->line) === 0
            && $ref->column_name === $ownedChild->fk) {
            continue;
        }
        if (DuLieuNghiepVu::coThamChieu($c, $ref, $id, true)) {
            ($fail)(409, 'DOCUMENT_HAS_HISTORY', 'Chứng từ đã có dữ liệu phụ thuộc; không được xóa. Hãy dùng quy trình hủy phù hợp.');
        }
    }
};
$remove = function ($c_2 = GiaTri::Thieu, $config = GiaTri::Thieu, $row = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo, &$expectVersion, &$expectState, &$referenced, &$repoTable) {
    if (TuongThich::dung((TuongThich::dung($_giaTri7 = (TuongThich::bang(TuongThich::lay($config, 'scope'), 'customer'))) ? (TuongThich::dung($_giaTri8 = !TuongThich::dung(TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'))) ? $_giaTri8 : (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($row, 'customer_id')]), TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId')))) : $_giaTri7))) {
        ($fail)(404, 'NOT_FOUND', 'Không tìm thấy đơn hàng.');
    }
    if (TuongThich::dung((TuongThich::dung($_giaTri9 = (TuongThich::bang(TuongThich::lay($config, 'scope'), 'workshop'))) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req, 'principal'), 'workshopIds'), 'includes', [TuongThich::chuyen('String', [TuongThich::lay($row, 'workshop_id')])])) : $_giaTri9))) {
        ($fail)(404, 'NOT_FOUND', 'Không tìm thấy yêu cầu trong phạm vi xưởng.');
    }
    if (TuongThich::dung((TuongThich::bang(TuongThich::lay($config, 'scope'), 'plan')))) {
        if (TuongThich::dung(TuongThich::lay(TuongThich::lay($req, 'principal'), 'customerId'))) {
            ($fail)(403, 'FORBIDDEN', 'Chỉ tài khoản nội bộ có quyền mua hàng được xử lý đơn mua.');
        }
        ($requireRow)(TuongThich::goi($repo, 'one', [$c_2, 'KeHoachSanXuat', (object) [
            'id' => TuongThich::lay($row, 'plan_id'),
        ]]));
    }
    ($expectVersion)($row, TuongThich::lay(TuongThich::lay($req, 'body'), 'expectedVersion'));
    ($expectState)($row, TuongThich::mang(['NHAP']));
    $lines = TuongThich::goi($repo, 'find', [$c_2, TuongThich::lay($config, 'line'), (object) [
        TuongThich::lay($config, 'fk') => TuongThich::lay($row, 'id'),
    ], (object) [
        'lock' => true,
    ]]);
    $allocations = TuongThich::mang([]);
    ($referenced)($c_2, TuongThich::lay($config, 'table'), TuongThich::lay($row, 'id'), $config);
    foreach (TuongThich::lap($lines) as $_giaTri10) {
        $line = $_giaTri10;
        ($referenced)($c_2, TuongThich::lay($config, 'line'), TuongThich::lay($line, 'id'), TuongThich::lay($config, 'allocation'));
        if (TuongThich::dung(TuongThich::lay($config, 'allocation'))) {
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_2, TuongThich::lay(TuongThich::lay($config, 'allocation'), 'line'), (object) [
                TuongThich::lay(TuongThich::lay($config, 'allocation'), 'fk') => TuongThich::lay($line, 'id'),
            ], (object) [
                'lock' => true,
            ]])) as $_giaTri11) {
                $allocation = $_giaTri11;
                ($referenced)($c_2, TuongThich::lay(TuongThich::lay($config, 'allocation'), 'line'), TuongThich::lay($allocation, 'id'));
                TuongThich::goi($allocations, 'push', [$allocation]);
            }
        }
    }
    TuongThich::goi($repo, 'audit', [$c_2, TuongThich::lay($req, 'principal'), 'documents.deleteDraft', TuongThich::lay($config, 'table'), TuongThich::lay($row, 'id'), (object) [
        ...TuongThich::thuocTinh($row),
        'lines' => $lines,
        'allocations' => $allocations,
    ], (object) [
        'deleted' => true,
    ], TuongThich::lay($req, 'correlationId')]);
    if (TuongThich::dung(TuongThich::lay($config, 'allocation'))) {
        foreach (TuongThich::lap($lines) as $_giaTri12) {
            $line_2 = $_giaTri12;
            TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'DELETE FROM ', ($repoTable)(TuongThich::lay(TuongThich::lay($config, 'allocation'), 'line'))), ' WHERE ['), TuongThich::lay(TuongThich::lay($config, 'allocation'), 'fk')), ']=?'), TuongThich::mang([TuongThich::lay($line_2, 'id')])]);
        }
    }
    TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'DELETE FROM ', ($repoTable)(TuongThich::lay($config, 'line'))), ' WHERE ['), TuongThich::lay($config, 'fk')), ']=?'), TuongThich::mang([TuongThich::lay($row, 'id')])]);
    TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'DELETE FROM ', ($repoTable)(TuongThich::lay($config, 'table'))), ' WHERE id=?'), TuongThich::mang([TuongThich::lay($row, 'id')])]);
    return (object) [
        'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
        'deleted' => true,
    ];
};
$repoTable = function ($name = GiaTri::Thieu) use (&$definitions) {
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'values', [$definitions]), 'some', [function ($d = GiaTri::Thieu) use (&$name) {
        return (TuongThich::dung($_giaTri13 = (TuongThich::dung($_giaTri14 = (TuongThich::bang(TuongThich::lay($d, 'table'), $name))) ? $_giaTri14 : (TuongThich::bang(TuongThich::lay($d, 'line'), $name)))) ? $_giaTri13 : (TuongThich::bang(TuongThich::lay(TuongThich::lay($d, 'allocation'), 'line'), $name)));
    }])))) {
        throw new \RuntimeException('INVALID_DELETE_TABLE');
    }
    return TuongThich::toan('+', TuongThich::toan('+', 'dbo.[', $name), ']');
};
$createDraftDeletionHandlers = function ($context = GiaTri::Thieu) use (&$definitions, &$fail, &$requireRow, &$repo, &$remove) {
    $handlers = (object) [];
    foreach (TuongThich::lap(TuongThich::goi(TuongThich::toanCuc('Object'), 'entries', [$definitions])) as $_giaTri15) {
        $_giaTri16 = $_giaTri15;
        $kind = TuongThich::lay($_giaTri16, 0);
        $config_2 = TuongThich::lay($_giaTri16, 1);
        TuongThich::gan($handlers, TuongThich::toan('+', $kind, '.deleteDraft'), function ($req_2 = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$context, $kind, $config_2, &$fail, &$requireRow, &$repo, &$remove) {
            $input = TuongThich::goi(CacMoDun::lay('modules/warehouse/controller'), 'requestContext', [$req_2, $res]);
            $result = TuongThich::goi($context, 'write', [$input, TuongThich::toan('+', $kind, '.deleteDraft'), function ($c_3 = GiaTri::Thieu) use (&$input, $config_2, &$fail, &$requireRow, &$repo, &$remove) {
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($input, 'principal'), 'permissions'), 'includes', [TuongThich::lay($config_2, 'permission')])))) {
                    ($fail)(403, 'FORBIDDEN', 'Không có quyền xóa bản nháp.');
                }
                $row_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, TuongThich::lay($config_2, 'table'), (object) [
                    'id' => TuongThich::lay(TuongThich::lay($input, 'params'), 'id'),
                ], (object) [
                    'lock' => true,
                ]]));
                try {
                    return ($remove)($c_3, $config_2, $row_2, $input);
                } catch (\Throwable $error) {
                    if ($error instanceof \PDOException && in_array((int) ($error->errorInfo[1] ?? 0), [547, 1451, 1452], true)) {
                        ($fail)(409, 'DOCUMENT_HAS_HISTORY', 'Chứng từ đã có dữ liệu phụ thuộc; không được xóa.');
                    }
                    throw $error;
                }
            }]);
            TuongThich::goi(TuongThich::goi($res, 'status', [TuongThich::lay($result, 'status')]), 'json', [TuongThich::lay($result, 'body')]);
        });
    }
    return $handlers;
};
$repo = CacMoDun::lay('shared/business-repository');
$_giaTri17 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri17, 'fail');
$requireRow = TuongThich::lay($_giaTri17, 'requireRow');
$expectVersion = TuongThich::lay($_giaTri17, 'expectVersion');
$expectState = TuongThich::lay($_giaTri17, 'expectState');
$definitions = (object) [
    'orders' => (object) [
        'path' => '/orders',
        'table' => 'DonHang',
        'line' => 'ChiTietDonHang',
        'fk' => 'order_id',
        'permission' => 'orders.create',
        'scope' => 'customer',
    ],
    'purchases' => (object) [
        'path' => '/purchases',
        'table' => 'DonMuaNguyenLieu',
        'line' => 'ChiTietDonMuaNguyenLieu',
        'fk' => 'purchase_id',
        'permission' => 'purchases.create',
        'scope' => 'plan',
        'allocation' => (object) [
            'line' => 'PhanBoMuaChoNhuCau',
            'fk' => 'purchase_line_id',
        ],
    ],
    'materialRequests' => (object) [
        'path' => '/material-requests',
        'table' => 'PhieuXuatKhoNguyenLieu',
        'line' => 'ChiTietYeuCauXuatNL',
        'fk' => 'request_id',
        'permission' => 'materialRequests.create',
        'scope' => 'workshop',
    ],
    'productRequests' => (object) [
        'path' => '/product-requests',
        'table' => 'PhieuNhapKhoThanhPham',
        'line' => 'ChiTietYeuCauNhapTP',
        'fk' => 'request_id',
        'permission' => 'productRequests.create',
        'scope' => 'workshop',
    ],
];
return (object) [
    'definitions' => $definitions,
    'createDraftDeletionHandlers' => $createDraftDeletionHandlers,
];
