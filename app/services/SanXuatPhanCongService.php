<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/assignment-service.js.
$createAssignmentService = function ($context = GiaTri::Thieu) use (&$requireRow, &$repo, &$fail, &$scope, &$expectState, &$expectVersion, &$now) {
    $requestRepo = CacMoDun::lay('modules/production/request-repository');
    $dto = function ($c = GiaTri::Thieu, $row = GiaTri::Thieu) use (&$requireRow, &$repo, $requestRepo) {
        $line = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ChiTietKeHoachSanXuat', (object) [
            'id' => TuongThich::lay($row, 'plan_line_id'),
        ]]));
        $plan = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KeHoachSanXuat', (object) [
            'id' => TuongThich::lay($line, 'plan_id'),
        ]]));
        $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ThanhPham', (object) [
            'id' => TuongThich::lay($line, 'product_id'),
        ]]));
        $workshop = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'XuongSanXuat', (object) [
            'id' => TuongThich::lay($row, 'workshop_id'),
        ]]));
        $staff = TuongThich::goi($repo, 'assignments', [$c, TuongThich::lay($row, 'id')]);
        $materials = TuongThich::mang([]);
        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietYeuCauXuatNL', (object) [
            'request_id' => TuongThich::lay($row, 'id'),
        ]])) as $_giaTri1) {
            $l = $_giaTri1;
            $m = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
                'id' => TuongThich::lay($l, 'material_id'),
            ]]));
            $u = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                'id' => TuongThich::lay($l, 'unit_id'),
            ]]));
            TuongThich::goi($materials, 'push', [(object) [
                'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                'materialId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'material_id')]),
                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'unit_id')]),
                'name' => TuongThich::lay($m, 'name'),
                'code' => TuongThich::lay($m, 'code'),
                'quantityBase' => TuongThich::lay($l, 'qty_base'),
                'unitName' => TuongThich::lay($u, 'name'),
            ]]);
        }
        $_giaTri2 = TuongThich::goi($c, 'execute', ['SELECT COUNT(*) AS n FROM PhieuXuatKho WHERE material_request_id=? AND status<>\'HUY\'', TuongThich::mang([TuongThich::lay($row, 'id')])]);
        $_giaTri3 = TuongThich::lay($_giaTri2, 0);
        $used = TuongThich::lay($_giaTri3, 0);
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
            'code' => TuongThich::lay($row, 'code'),
            'version' => TuongThich::chuyen('Number', [TuongThich::lay($row, 'version')]),
            'status' => TuongThich::lay($row, 'status'),
            'receiptStatus' => ($requestRepo->receiptStatus)($c, (string) $row->id),
            'notes' => (TuongThich::dung($_giaTri4 = TuongThich::lay($row, 'notes')) ? $_giaTri4 : null),
            'planCode' => TuongThich::lay($plan, 'code'),
            'productName' => TuongThich::lay($product, 'name'),
            'workshopName' => TuongThich::lay($workshop, 'name'),
            'warehouseId' => (TuongThich::dung(TuongThich::lay($staff, 'length')) ? TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($staff, 0), 'warehouse_id')]) : null),
            'staff' => TuongThich::goi($staff, 'map', [function ($a = GiaTri::Thieu) {
                return (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($a, 'staff_id')]),
                    'name' => TuongThich::lay($a, 'staff_name'),
                ];
            }]),
            'materials' => $materials,
            'canAssign' => (TuongThich::dung($_giaTri5 = (TuongThich::bang(TuongThich::lay($row, 'status'), 'DA_GUI'))) ? !TuongThich::dung(TuongThich::chuyen('Number', [TuongThich::lay($used, 'n')])) : $_giaTri5),
        ];
    };
    $service = (object) [
        'list' => function ($req = GiaTri::Thieu) use (&$context, &$repo, &$dto) {
            return TuongThich::goi($context, 'read', [function ($c_2 = GiaTri::Thieu) use (&$req, &$repo, &$dto) {
                $page = (TuongThich::dung($_giaTri6 = TuongThich::lay(TuongThich::lay($req, 'query'), 'page')) ? $_giaTri6 : 1);
                $pageSize = (TuongThich::dung($_giaTri7 = TuongThich::lay(TuongThich::lay($req, 'query'), 'pageSize')) ? $_giaTri7 : 20);
                $found = TuongThich::goi($repo, 'requests', [$c_2, TuongThich::lay($req, 'principal'), (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'pending' => TuongThich::lay(TuongThich::lay($req, 'query'), 'pending'),
                ]]);
                $data = TuongThich::mang([]);
                foreach (TuongThich::lap(TuongThich::lay($found, 'rows')) as $_giaTri8) {
                    $row_2 = $_giaTri8;
                    TuongThich::goi($data, 'push', [($dto)($c_2, $row_2)]);
                }
                return (object) [
                    'data' => $data,
                    'meta' => (object) [
                        'page' => $page,
                        'pageSize' => $pageSize,
                        'total' => TuongThich::lay($found, 'total'),
                    ],
                ];
            }]);
        },
        'options' => function ($req_2 = GiaTri::Thieu) use (&$context, &$repo, &$fail) {
            return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$repo, &$req_2, &$fail) {
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($repo, 'manager', [TuongThich::lay($req_2, 'principal')])))) {
                    ($fail)(403, 'FORBIDDEN', 'Chỉ quản lý kho được phân công.');
                }
                $data_2 = TuongThich::mang([]);
                foreach (TuongThich::lap(TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'warehouseIds')) as $_giaTri9) {
                    $id = $_giaTri9;
                    $w = TuongThich::goi($repo, 'one', [$c_3, 'Kho', (object) [
                        'id' => $id,
                        'status' => 'ACTIVE',
                    ]]);
                    if (TuongThich::dung((TuongThich::dung($_giaTri10 = $w) ? TuongThich::goi(TuongThich::mang(['MATERIAL', 'CONTROLLED']), 'includes', [TuongThich::lay($w, 'type')]) : $_giaTri10))) {
                        TuongThich::goi($data_2, 'push', [(object) [
                            'id' => TuongThich::chuyen('String', [TuongThich::lay($w, 'id')]),
                            'name' => TuongThich::lay($w, 'name'),
                            'code' => TuongThich::lay($w, 'code'),
                        ]]);
                    }
                }
                $rows = TuongThich::goi($repo, 'employees', [$c_3, TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'accountId')]);
                return (object) [
                    'data' => (object) [
                        'warehouses' => $data_2,
                        'staff' => TuongThich::goi($rows, 'map', [function ($a_2 = GiaTri::Thieu) {
                            return (object) [
                                'id' => TuongThich::chuyen('String', [TuongThich::lay($a_2, 'id')]),
                                'name' => TuongThich::lay($a_2, 'display_name'),
                                'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($a_2, 'warehouse_id')]),
                            ];
                        }]),
                    ],
                ];
            }]);
        },
        'assignWithin' => function ($c_4 = GiaTri::Thieu, $req_3 = GiaTri::Thieu) use (&$scope, &$requireRow, &$repo, &$expectState, &$fail, &$expectVersion, &$now, &$dto) {
            $b = TuongThich::lay($req_3, 'body');
            ($scope)(TuongThich::lay($req_3, 'principal'), TuongThich::lay($b, 'warehouseId'));
            $warehouse = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'Kho', (object) [
                'id' => TuongThich::lay($b, 'warehouseId'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($warehouse, TuongThich::mang(['ACTIVE']));
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['MATERIAL', 'CONTROLLED']), 'includes', [TuongThich::lay($warehouse, 'type')])))) {
                ($fail)(422, 'WAREHOUSE_TYPE', 'Chọn kho nguyên liệu.');
            }
            $row_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'PhieuXuatKhoNguyenLieu', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_3, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_3, TuongThich::lay($b, 'expectedVersion'));
            ($expectState)($row_3, TuongThich::mang(['DA_GUI']));
            $previous = TuongThich::goi($repo, 'assignments', [$c_4, TuongThich::lay($row_3, 'id')]);
            foreach (TuongThich::lap($previous) as $_giaTri11) {
                $a_3 = $_giaTri11;
                ($scope)(TuongThich::lay($req_3, 'principal'), TuongThich::chuyen('String', [TuongThich::lay($a_3, 'warehouse_id')]));
            }
            $line_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ChiTietKeHoachSanXuat', (object) [
                'id' => TuongThich::lay($row_3, 'plan_line_id'),
            ]]));
            $plan_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($line_2, 'plan_id'),
            ], (object) [
                'lock' => true,
            ]]));
            TuongThich::goi(CacMoDun::lay('modules/production/material-release-gate'), 'assertCanRequestMaterials', [$c_4, $plan_2, TuongThich::lay($req_3, 'principal')]);
            $_giaTri12 = TuongThich::goi($c_4, 'execute', ['SELECT COUNT(*) AS n FROM PhieuXuatKho WITH(UPDLOCK,HOLDLOCK) WHERE material_request_id=? AND status<>\'HUY\'', TuongThich::mang([TuongThich::lay($row_3, 'id')])]);
            $_giaTri13 = TuongThich::lay($_giaTri12, 0);
            $used_2 = TuongThich::lay($_giaTri13, 0);
            if (TuongThich::dung(TuongThich::chuyen('Number', [TuongThich::lay($used_2, 'n')]))) {
                ($fail)(409, 'ASSIGNMENT_ALREADY_STARTED', 'Đã điều phối xuất; không được đổi người hoặc kho.');
            }
            $selected = TuongThich::mang([...TuongThich::phanTu(new TapGiaTri(TuongThich::lay($b, 'staffIds')))]);
            if (TuongThich::dung((TuongThich::dung($_giaTri14 = !TuongThich::dung(TuongThich::lay($selected, 'length'))) ? $_giaTri14 : (!TuongThich::bang(TuongThich::lay($selected, 'length'), TuongThich::lay(TuongThich::lay($b, 'staffIds'), 'length')))))) {
                ($fail)(422, 'STAFF_REQUIRED', 'Chọn nhân viên không trùng nhau.');
            }
            foreach (TuongThich::lap(TuongThich::goi($selected, 'sort', [function ($a_4 = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a_4]), TuongThich::chuyen('BigInt', [$b_2]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri15) {
                $id_2 = $_giaTri15;
                $_giaTri16 = TuongThich::goi($c_4, 'execute', ['SELECT a.id FROM TaiKhoan a WITH(UPDLOCK,HOLDLOCK) JOIN VaiTroQuyen r ON r.id=a.role_id JOIN TaiKhoan_Kho s ON s.account_id=a.id WHERE a.id=? AND s.warehouse_id=? AND a.status=\'ACTIVE\' AND r.status=\'ACTIVE\' AND a.customer_id IS NULL AND EXISTS(SELECT 1 FROM VaiTro_Quyen v JOIN Quyen q ON q.id=v.permission_id WHERE v.role_id=a.role_id AND q.code=\'issues.postMaterial\')', TuongThich::mang([$id_2, TuongThich::lay($b, 'warehouseId')])]);
                $_giaTri17 = TuongThich::lay($_giaTri16, 0);
                $a_5 = TuongThich::lay($_giaTri17, 0);
                if (TuongThich::dung(!TuongThich::dung($a_5))) {
                    ($fail)(422, 'STAFF_SCOPE', 'Nhân viên không còn quyền cấp nguyên liệu tại kho đã chọn.');
                }
            }
            $before = TuongThich::goi($repo, 'assignments', [$c_4, TuongThich::lay($row_3, 'id')]);
            TuongThich::goi($c_4, 'execute', ['DELETE FROM PhanCongCapNguyenLieu WHERE request_id=?', TuongThich::mang([TuongThich::lay($row_3, 'id')])]);
            foreach (TuongThich::lap($selected) as $_giaTri18) {
                $id_3 = $_giaTri18;
                TuongThich::goi($c_4, 'execute', ['INSERT INTO PhanCongCapNguyenLieu(request_id,staff_id,warehouse_id,assigned_by_id) VALUES(?,?,?,?)', TuongThich::mang([TuongThich::lay($row_3, 'id'), $id_3, TuongThich::lay($b, 'warehouseId'), TuongThich::lay(TuongThich::lay($req_3, 'principal'), 'accountId')])]);
            }
            TuongThich::goi($repo, 'update', [$c_4, 'PhieuXuatKhoNguyenLieu', (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ], (object) [
                'version' => TuongThich::toan('+', TuongThich::chuyen('Number', [TuongThich::lay($row_3, 'version')]), 1),
                'updated_at' => ($now)(),
            ]]);
            $after = ($dto)($c_4, (object) [
                ...TuongThich::thuocTinh($row_3),
                'version' => TuongThich::toan('+', TuongThich::chuyen('Number', [TuongThich::lay($row_3, 'version')]), 1),
            ]);
            TuongThich::goi($repo, 'audit', [$c_4, TuongThich::lay($req_3, 'principal'), 'materialAssignments.assign', 'PhieuXuatKhoNguyenLieu', TuongThich::lay($row_3, 'id'), $before, $after, TuongThich::lay($req_3, 'correlationId')]);
            return (object) [
                'data' => $after,
            ];
        },
    ];
    $assignWithin = $service->assignWithin;
    $service->assign = static fn ($request) => ($context->write)(
        $request, 'materialAssignments.assign', static fn ($db) => $assignWithin($db, $request),
    );
    return $service;
};
$repo = CacMoDun::lay('modules/production/assignment-repository');
$_giaTri19 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri19, 'fail');
$requireRow = TuongThich::lay($_giaTri19, 'requireRow');
$expectState = TuongThich::lay($_giaTri19, 'expectState');
$expectVersion = TuongThich::lay($_giaTri19, 'expectVersion');
$scope = TuongThich::lay($_giaTri19, 'scope');
$now = TuongThich::lay($_giaTri19, 'now');
return (object) [
    'createAssignmentService' => $createAssignmentService,
];
