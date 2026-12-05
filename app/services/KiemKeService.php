<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/stocktake/service.js.
$createStocktakeService = function ($context = GiaTri::Thieu) use (&$scope, &$repo, &$rowDto, &$timestamp, &$requireRow, &$stock, &$policy, &$fail, &$sqlTime, &$expectVersion, &$expectState, &$life, &$key, &$d, &$now) {
    $result = function ($c = GiaTri::Thieu, $row = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$scope, &$repo, &$rowDto, &$timestamp) {
        ($scope)(TuongThich::lay($req, 'principal'), TuongThich::lay($row, 'warehouse_id'));
        $locations = TuongThich::goi($repo, 'find', [$c, 'PhamViKiemKe', (object) [
            'stocktake_id' => TuongThich::lay($row, 'id'),
        ]]);
        $counts = TuongThich::goi($repo, 'find', [$c, 'LanDemKiemKe', (object) [
            'stocktake_id' => TuongThich::lay($row, 'id'),
        ]]);
        $variances = TuongThich::goi($repo, 'find', [$c, 'ChiTietKiemKe', (object) [
            'stocktake_id' => TuongThich::lay($row, 'id'),
        ]]);
        $verifications = TuongThich::mang([]);
        $countDtos = TuongThich::mang([]);
        // Tên hiển thị (thay ID tài khoản / vị trí) cho trang chi tiết biên bản.
        $tenTk = static function ($id) use ($c): ?string {
            if (!TuongThich::dung($id)) return null;
            $rows = TuongThich::lay(TuongThich::goi($c, 'execute', ['SELECT display_name FROM TaiKhoan WHERE id=?', TuongThich::mang([(string) $id])]), 0);
            foreach (is_iterable($rows) ? $rows : [] as $r) return (string) TuongThich::lay($r, 'display_name');
            return null;
        };
        $tenVt = static fn ($id) => TuongThich::lay(TuongThich::goi($repo, 'one', [$c, 'ViTriLuuKho', (object) ['id' => $id]]), 'name') ?? ('#' . $id);
        // Gắn sẵn tên vị trí + mã lô vào từng dòng (vị trí, snapshot, lượt đếm, chênh lệch) để Hội đồng kiểm kê — không có quyền
        // tra danh mục kho — vẫn thấy đang đếm ở đâu, lô nào (03/12/2026).
        $boNhoTen = [];
        $themTen = static function ($r) use ($rowDto, $tenVt, $repo, $c, &$boNhoTen) {
            $o = ($rowDto)($r);
            $viTri = TuongThich::lay($r, 'location_id');
            if (TuongThich::dung($viTri)) {
                $o->locationName = $boNhoTen['vt:' . $viTri] ??= (string) $tenVt($viTri);
            }
            foreach ([['product_lot_id', 'LoThanhPham', 'lotCode'], ['material_lot_id', 'LoNguyenLieu', 'materialLotCode']] as [$cot, $bang, $truong]) {
                $lo = TuongThich::lay($r, $cot);
                if (TuongThich::dung($lo)) {
                    $o->{$truong} = $boNhoTen[$bang . ':' . $lo] ??= (string) (TuongThich::lay(TuongThich::goi($repo, 'one', [$c, $bang, (object) ['id' => $lo]]), 'code') ?? ('#' . $lo));
                }
            }
            return $o;
        };
        foreach (TuongThich::lap($counts) as $_giaTri1) {
            $count_2 = $_giaTri1;
            TuongThich::goi($countDtos, 'push', [(object) [
                ...TuongThich::thuocTinh(($rowDto)($count_2)),
                'code' => MaChungTu::theoId('LanDemKiemKe', $count_2->id),
                'counterName' => $tenTk(TuongThich::lay($count_2, 'counter_id')),
                'emptyLocationNames' => (static function ($raw) use ($tenVt): ?string {
                    $ids = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
                    if (!is_string($raw) && is_iterable($raw)) foreach ($raw as $x) $ids[] = $x;
                    return implode(', ', array_map($tenVt, array_filter($ids, static fn ($x) => (string) $x !== ''))) ?: null;
                })(TuongThich::lay($count_2, 'empty_location_ids')),
                'lines' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c, 'ChiTietLanDem', (object) [
                    'count_id' => TuongThich::lay($count_2, 'id'),
                ]]), 'map', [$themTen]),
            ]]);
        }
        foreach (TuongThich::lap($variances) as $_giaTri2) {
            $v = $_giaTri2;
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'XuLyChenhLech', (object) [
                'stocktake_line_id' => TuongThich::lay($v, 'id'),
            ]])) as $_giaTri3) {
                $verification = $_giaTri3;
                TuongThich::goi($verifications, 'push', [(object) [...TuongThich::thuocTinh(($rowDto)($verification)), 'verifierName' => $tenTk(TuongThich::lay($verification, 'verifier_id'))]]);
            }
        }
        $locks = TuongThich::goi($repo, 'find', [$c, 'KhoaViTriKiemKe', (object) [
            'stocktake_id' => TuongThich::lay($row, 'id'),
        ]]);
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
            'code' => TuongThich::lay($row, 'code'),
            'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'warehouse_id')]),
            'mode' => TuongThich::lay($row, 'mode'),
            'status' => TuongThich::lay($row, 'status'),
            'version' => TuongThich::lay($row, 'version'),
            'scopeGeneration' => TuongThich::lay($row, 'scope_generation'),
            'cutoffAt' => ($timestamp)(TuongThich::lay($row, 'cutoff_at')),
            'lockExpiresAt' => (TuongThich::dung(TuongThich::lay($locks, 'length')) ? ($timestamp)(TuongThich::lay(TuongThich::goi(TuongThich::goi($locks, 'map', [function ($l = GiaTri::Thieu) {
                return TuongThich::lay($l, 'expires_at');
            }]), 'sort', []), 0)) : GiaTri::Thieu),
            'locationIds' => TuongThich::goi($locations, 'map', [function ($l_2 = GiaTri::Thieu) {
                return TuongThich::chuyen('String', [TuongThich::lay($l_2, 'location_id')]);
            }]),
            'countRoundIds' => TuongThich::goi($counts, 'map', [function ($l_3 = GiaTri::Thieu) {
                return TuongThich::chuyen('String', [TuongThich::lay($l_3, 'id')]);
            }]),
            'locations' => TuongThich::goi($locations, 'map', [$themTen]),
            'members' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c, 'ThanhVienKiemKe', (object) [
                'stocktake_id' => TuongThich::lay($row, 'id'),
            ]]), 'map', [function ($r_2 = GiaTri::Thieu) {
                return TuongThich::chuyen('String', [TuongThich::lay($r_2, 'account_id')]);
            }]),
            // Thành viên hội đồng hiển thị bằng tên đăng nhập (ví dụ kiemke01) thay cho mã tài khoản ở trang chi tiết.
            'memberNames' => (static function () use ($c, $row): ?string {
                $rows = TuongThich::lay(TuongThich::goi($c, 'execute', ['SELECT a.login FROM ThanhVienKiemKe m JOIN TaiKhoan a ON a.id=m.account_id'
                    . ' WHERE m.stocktake_id=? ORDER BY a.login', TuongThich::mang([(string) TuongThich::lay($row, 'id')])]), 0);
                $ten = [];
                foreach (is_iterable($rows) ? $rows : [] as $r) {
                    $ten[] = (string) TuongThich::lay($r, 'login');
                }
                return $ten === [] ? null : implode(', ', $ten);
            })(),
            'snapshots' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c, 'SnapshotKiemKe', (object) [
                'stocktake_id' => TuongThich::lay($row, 'id'),
            ]]), 'map', [$themTen]),
            'counts' => $countDtos,
            'variances' => TuongThich::goi($variances, 'map', [$themTen]),
            'verifications' => $verifications,
            'adjustments' => TuongThich::goi(TuongThich::goi($repo, 'find', [$c, 'DeNghiDieuChinhTon', (object) [
                'stocktake_id' => TuongThich::lay($row, 'id'),
            ]]), 'map', [static fn ($adjustment) => (object) [
                ...TuongThich::thuocTinh($rowDto($adjustment)),
                'code' => MaChungTu::theoId('DeNghiDieuChinhTon', $adjustment->id),
                'proposerName' => $tenTk(TuongThich::lay($adjustment, 'proposer_id')),
                'approverName' => $tenTk(TuongThich::lay($adjustment, 'approver_id')),
            ]]),
        ];
    };
    $list = function ($req_2 = GiaTri::Thieu) use (&$context, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_2 = GiaTri::Thieu) use (&$req_2, &$repo, &$result) {
            $page = (TuongThich::dung($_giaTri4 = TuongThich::lay(TuongThich::lay($req_2, 'query'), 'page')) ? $_giaTri4 : 1);
            $pageSize = (TuongThich::dung($_giaTri5 = TuongThich::lay(TuongThich::lay($req_2, 'query'), 'pageSize')) ? $_giaTri5 : 20);
            $_giaTri6 = TuongThich::goi($repo, 'list', [$c_2, TuongThich::lay($req_2, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_2, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri6, 'rows');
            $total = TuongThich::lay($_giaTri6, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($r_3 = GiaTri::Thieu) use (&$result, &$c_2, &$req_2) {
                    return ($result)($c_2, $r_3, $req_2);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($req_3 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$result, &$requireRow, &$repo, &$req_3) {
            return ($result)($c_3, ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'BienBanKiemKe', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_3, 'params'), 'id'),
            ]])), $req_3);
        }]);
    };
    $create = function ($req_4 = GiaTri::Thieu) use (&$context, &$stock, &$policy, &$fail, &$repo, &$sqlTime, &$result) {
        return TuongThich::goi($context, 'write', [$req_4, 'stocktakes.create', function ($c_4 = GiaTri::Thieu) use (&$req_4, &$stock, &$policy, &$fail, &$repo, &$sqlTime, &$result) {
            $b = TuongThich::lay($req_4, 'body');
            $warehouse = TuongThich::goi($stock, 'gate', [$c_4, $req_4, TuongThich::lay($b, 'warehouseId')]);
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($b, 'mode'), TuongThich::lay($policy, 'stocktakeMode'))))) {
                ($fail)(422, 'MODE_INVALID', 'Chỉ FROZEN_SCOPE đã được duyệt.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri7 = (!TuongThich::bang(TuongThich::lay(new TapGiaTri(TuongThich::lay($b, 'locationIds')), 'size'), TuongThich::lay(TuongThich::lay($b, 'locationIds'), 'length')))) ? $_giaTri7 : (!TuongThich::bang(TuongThich::lay(new TapGiaTri(TuongThich::lay($b, 'counterAccountIds')), 'size'), TuongThich::lay(TuongThich::lay($b, 'counterAccountIds'), 'length')))))) {
                ($fail)(422, 'DUPLICATE_SCOPE', 'Vị trí hoặc thành viên bị lặp.');
            }
            // Dự kiến chốt số liệu: chỉ từ ngày hôm nay (giờ Việt Nam) trở đi (03/12/2026).
            $duKienChot = TuongThich::lay($b, 'plannedCutoff');
            if (is_string($duKienChot) && $duKienChot !== '') {
                try {
                    $ngayChot = (new \DateTimeImmutable($duKienChot))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d');
                } catch (\Exception) {
                    $ngayChot = '';
                }
                if ($ngayChot !== '' && $ngayChot < NguCanhNghiepVu::businessDate()) {
                    ($fail)(422, 'PLANNED_CUTOFF_IN_PAST', 'Dự kiến chốt số liệu phải từ ngày hôm nay trở đi.');
                }
            }
            $id = TuongThich::goi($repo, 'insert', [$c_4, 'BienBanKiemKe', (object) [
                'warehouse_id' => TuongThich::lay($warehouse, 'id'),
                'mode' => TuongThich::lay($b, 'mode'),
                'planned_cutoff' => (TuongThich::dung(TuongThich::lay($b, 'plannedCutoff')) ? ($sqlTime)(TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::lay($b, 'plannedCutoff')])) : GiaTri::Thieu),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_4, 'principal'), 'accountId'),
            ]]);
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($b, 'locationIds'))]), 'sort', [function ($a = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a]), TuongThich::chuyen('BigInt', [$b_2]))) ? TuongThich::am(1) : 1);
            }])) as $_giaTri8) {
                $locationId = $_giaTri8;
                TuongThich::goi($stock, 'location', [$c_4, $warehouse, $locationId]);
                TuongThich::goi($repo, 'insert', [$c_4, 'PhamViKiemKe', (object) [
                    'stocktake_id' => $id,
                    'location_id' => $locationId,
                ]]);
            }
            foreach (TuongThich::lap(TuongThich::lay($b, 'counterAccountIds')) as $_giaTri9) {
                $accountId = $_giaTri9;
                TuongThich::goi($repo, 'insert', [$c_4, 'ThanhVienKiemKe', (object) [
                    'stocktake_id' => $id,
                    'account_id' => $accountId,
                ]]);
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($repo, 'countScope', [$c_4, $id, $accountId])))) {
                    ($fail)(422, 'COUNTER_NOT_ELIGIBLE', 'Thành viên phải đang hoạt động, có quyền đếm và phạm vi kho.');
                }
            }
            $row_2 = TuongThich::goi($repo, 'one', [$c_4, 'BienBanKiemKe', (object) [
                'id' => $id,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_4, TuongThich::lay($req_4, 'principal'), 'stocktakes.create', 'BienBanKiemKe', $id, null, $row_2, TuongThich::lay($req_4, 'correlationId')]);
            return ($result)($c_4, $row_2, $req_4);
        }, 201]);
    };
    $locked = function ($c_5 = GiaTri::Thieu, $req_5 = GiaTri::Thieu, $id_2 = GiaTri::Thieu) use (&$requireRow, &$repo, &$stock) {
        $initial = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'BienBanKiemKe', (object) [
            'id' => $id_2,
        ]]));
        $warehouse_2 = TuongThich::goi($stock, 'gate', [$c_5, $req_5, TuongThich::lay($initial, 'warehouse_id')]);
        $row_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'BienBanKiemKe', (object) [
            'id' => $id_2,
        ], (object) [
            'lock' => true,
        ]]));
        return (object) [
            'row' => $row_3,
            'warehouse' => $warehouse_2,
        ];
    };
    $command = function ($action = GiaTri::Thieu, $req_6 = GiaTri::Thieu) use (&$context, &$locked, &$expectVersion, &$expectState, &$fail, &$life, &$result, &$repo, &$stock, &$sqlTime, &$policy, &$requireRow, &$key, &$d) {
        return TuongThich::goi($context, 'write', [$req_6, TuongThich::toan('+', 'stocktakes.', $action), function ($c_6 = GiaTri::Thieu) use (&$locked, &$req_6, &$expectVersion, &$action, &$expectState, &$fail, &$life, &$result, &$repo, &$stock, &$sqlTime, &$policy, &$requireRow, &$key, &$d) {
            $_giaTri10 = ($locked)($c_6, $req_6, TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'));
            $row_4 = TuongThich::lay($_giaTri10, 'row');
            $warehouse_3 = TuongThich::lay($_giaTri10, 'warehouse');
            ($expectVersion)($row_4, TuongThich::lay(TuongThich::lay($req_6, 'body'), 'expectedVersion'));
            if (TuongThich::dung((TuongThich::bang($action, 'cancel')))) {
                ($expectState)($row_4, TuongThich::mang(['NHAP', 'DANG_DEM', 'CHO_XAC_NHAN', 'DA_XAC_NHAN']));
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'), 'trim', [], true)))) {
                    ($fail)(422, 'REASON_REQUIRED', 'Hủy cần lý do.');
                }
                TuongThich::goi($life, 'terminate', [$c_6, $req_6, $row_4, 'HUY']);
                return ($result)($c_6, TuongThich::goi($repo, 'one', [$c_6, 'BienBanKiemKe', (object) [
                    'id' => TuongThich::lay($row_4, 'id'),
                ]]), $req_6);
            }
            if (TuongThich::dung((TuongThich::bang($action, 'cutoff')))) {
                ($expectState)($row_4, TuongThich::mang(['NHAP']));
                if (TuongThich::dung((TuongThich::dung($_giaTri11 = TuongThich::lay($row_4, 'planned_cutoff')) ? TuongThich::toan('>', TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($row_4, 'planned_cutoff')]), 'replace', [' ', 'T']), 'Z')]), TuongThich::goi(TuongThich::toanCuc('Date'), 'now', [])) : $_giaTri11))) {
                    $gioChot = (new \DateTimeImmutable(str_replace(' ', 'T', (string) TuongThich::lay($row_4, 'planned_cutoff')) . 'Z'))
                        ->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i');
                    ($fail)(409, 'CUTOFF_NOT_DUE', 'Chưa đến thời điểm dự kiến chốt số liệu (' . $gioChot . '). Biên bản chỉ được chốt từ thời điểm này trở đi.');
                }
                $members = TuongThich::goi($repo, 'find', [$c_6, 'ThanhVienKiemKe', (object) [
                    'stocktake_id' => TuongThich::lay($row_4, 'id'),
                ]]);
                foreach (TuongThich::lap($members) as $_giaTri12) {
                    $member = $_giaTri12;
                    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($repo, 'countScope', [$c_6, TuongThich::lay($row_4, 'id'), TuongThich::lay($member, 'account_id')])))) {
                        ($fail)(409, 'COUNTER_NOT_ELIGIBLE', 'Cần rà soát lại thành viên trước chốt.');
                    }
                }
                TuongThich::goi($stock, 'expire', [$c_6, $req_6, TuongThich::lay($warehouse_3, 'id')]);
                $locations_2 = TuongThich::goi($repo, 'find', [$c_6, 'PhamViKiemKe', (object) [
                    'stocktake_id' => TuongThich::lay($row_4, 'id'),
                ]]);
                $generation = TuongThich::toan('+', TuongThich::lay($row_4, 'scope_generation'), 1);
                $start = TuongThich::goi(TuongThich::toanCuc('Date'), 'now', []);
                $expires = ($sqlTime)(TuongThich::toan('+', $start, TuongThich::toan('*', TuongThich::lay($policy, 'stocktakeLeaseMinutes'), 60000)));
                $hard = ($sqlTime)(TuongThich::toan('+', $start, TuongThich::toan('*', TuongThich::lay($policy, 'stocktakeMaxMinutes'), 60000)));
                foreach (TuongThich::lap(TuongThich::goi($locations_2, 'sort', [function ($a_2 = GiaTri::Thieu, $b_3 = GiaTri::Thieu) {
                    return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a_2, 'location_id')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_3, 'location_id')]))) ? TuongThich::am(1) : 1);
                }])) as $_giaTri13) {
                    $s = $_giaTri13;
                    TuongThich::goi($stock, 'location', [$c_6, $warehouse_3, TuongThich::lay($s, 'location_id')]);
                    TuongThich::goi($repo, 'insert', [$c_6, 'KhoaViTriKiemKe', (object) [
                        'stocktake_id' => TuongThich::lay($row_4, 'id'),
                        'location_id' => TuongThich::lay($s, 'location_id'),
                        'scope_generation' => $generation,
                        'expires_at' => $expires,
                        'hard_expires_at' => $hard,
                    ]]);
                }
                foreach (TuongThich::lap(TuongThich::goi($repo, 'balances', [$c_6, TuongThich::lay($warehouse_3, 'id'), TuongThich::goi($locations_2, 'map', [function ($l_4 = GiaTri::Thieu) {
                    return TuongThich::lay($l_4, 'location_id');
                }])])) as $_giaTri14) {
                    $balance = $_giaTri14;
                    TuongThich::goi($repo, 'insert', [$c_6, 'SnapshotKiemKe', (object) [
                        'stocktake_id' => TuongThich::lay($row_4, 'id'),
                        'scope_generation' => $generation,
                        'balance_id' => TuongThich::lay($balance, 'id'),
                        'location_id' => TuongThich::lay($balance, 'location_id'),
                        'material_lot_id' => TuongThich::lay($balance, 'material_lot_id'),
                        'product_lot_id' => TuongThich::lay($balance, 'product_lot_id'),
                        'quality_bucket' => TuongThich::lay($balance, 'quality_bucket'),
                        'qty_system' => TuongThich::lay($balance, 'qty_on_hand'),
                        'qty_reserved' => TuongThich::lay($balance, 'qty_reserved'),
                    ]]);
                }
                TuongThich::goi($repo, 'update', [$c_6, 'BienBanKiemKe', (object) [
                    'id' => TuongThich::lay($row_4, 'id'),
                ], (object) [
                    'status' => 'DANG_DEM',
                    'scope_generation' => $generation,
                    'cutoff_at' => ($sqlTime)($start),
                    'hard_expires_at' => $hard,
                    'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
                ]]);
            } else {
                if (TuongThich::dung((TuongThich::bang($action, 'renewLocks')))) {
                    ($expectState)($row_4, TuongThich::mang(['DANG_DEM', 'CHO_XAC_NHAN', 'DA_XAC_NHAN']));
                    $locks_2 = TuongThich::goi($life, 'active', [$c_6, $row_4]);
                    $requested = TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::lay(TuongThich::lay($req_6, 'body'), 'requestedExpiresAt')]);
                    if (TuongThich::dung((TuongThich::dung($_giaTri15 = (TuongThich::dung($_giaTri16 = !TuongThich::dung(TuongThich::goi(TuongThich::toanCuc('Number'), 'isFinite', [$requested]))) ? $_giaTri16 : !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'), 'trim', [], true)))) ? $_giaTri15 : TuongThich::goi($locks_2, 'some', [function ($l_5 = GiaTri::Thieu) use (&$requested, &$policy) {
                        return (TuongThich::dung($_giaTri17 = (TuongThich::dung($_giaTri18 = TuongThich::toan('<=', $requested, TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($l_5, 'expires_at')]), 'replace', [' ', 'T']), 'Z')]))) ? $_giaTri18 : TuongThich::toan('>', $requested, TuongThich::toan('+', TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($l_5, 'expires_at')]), 'replace', [' ', 'T']), 'Z')]), TuongThich::toan('*', TuongThich::lay($policy, 'stocktakeRenewMinutes'), 60000))))) ? $_giaTri17 : TuongThich::toan('>', $requested, TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($l_5, 'hard_expires_at')]), 'replace', [' ', 'T']), 'Z')])));
                    }])))) {
                        ($fail)(422, 'LEASE_RENEW_LIMIT', 'Gia hạn tối đa 60 phút mỗi lần và không quá 240 phút từ cutoff.');
                    }
                    TuongThich::goi($repo, 'update', [$c_6, 'KhoaViTriKiemKe', (object) [
                        'stocktake_id' => TuongThich::lay($row_4, 'id'),
                    ], (object) [
                        'expires_at' => ($sqlTime)($requested),
                    ]]);
                    TuongThich::goi($repo, 'update', [$c_6, 'BienBanKiemKe', (object) [
                        'id' => TuongThich::lay($row_4, 'id'),
                    ], (object) [
                        'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
                    ]]);
                } else {
                    if (TuongThich::dung((TuongThich::bang($action, 'confirm')))) {
                        ($expectState)($row_4, TuongThich::mang(['CHO_XAC_NHAN']));
                        TuongThich::goi($life, 'active', [$c_6, $row_4]);
                        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($repo, 'countScope', [$c_6, TuongThich::lay($row_4, 'id'), TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId')])))) {
                            ($fail)(403, 'COUNTER_ASSIGNMENT', 'Phải là thành viên được phân công.');
                        }
                        $rounds = TuongThich::goi($repo, 'find', [$c_6, 'LanDemKiemKe', (object) [
                            'stocktake_id' => TuongThich::lay($row_4, 'id'),
                            'scope_generation' => TuongThich::lay($row_4, 'scope_generation'),
                            'status' => 'DA_NOP',
                        ]]);
                        $first = ($requireRow)(TuongThich::goi($rounds, 'find', [function ($r_4 = GiaTri::Thieu) {
                            return (TuongThich::bang(TuongThich::lay($r_4, 'sequence'), 1));
                        }]));
                        $latest = TuongThich::lay(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu($rounds)]), 'sort', [function ($a_3 = GiaTri::Thieu, $b_4 = GiaTri::Thieu) {
                            return TuongThich::toan('-', TuongThich::lay($b_4, 'sequence'), TuongThich::lay($a_3, 'sequence'));
                        }]), 0);
                        $snapshots = TuongThich::goi($repo, 'find', [$c_6, 'SnapshotKiemKe', (object) [
                            'stocktake_id' => TuongThich::lay($row_4, 'id'),
                            'scope_generation' => TuongThich::lay($row_4, 'scope_generation'),
                        ]]);
                        $firstLines = TuongThich::goi($repo, 'find', [$c_6, 'ChiTietLanDem', (object) [
                            'count_id' => TuongThich::lay($first, 'id'),
                        ]]);
                        $latestLines = TuongThich::goi($repo, 'find', [$c_6, 'ChiTietLanDem', (object) [
                            'count_id' => TuongThich::lay($latest, 'id'),
                        ]]);
                        $sums = function ($rows_2 = GiaTri::Thieu) use (&$key, &$d) {
                            $m = new BangGiaTri();
                            foreach (TuongThich::lap($rows_2) as $_giaTri19) {
                                $r_5 = $_giaTri19;
                                $k = ($key)($r_5);
                                TuongThich::goi($m, 'set', [$k, TuongThich::toan('+', (TuongThich::dung($_giaTri20 = TuongThich::goi($m, 'get', [$k])) ? $_giaTri20 : SoNguyenLon::tao('0')), TuongThich::goi($d, 'parse', [TuongThich::lay($r_5, 'qty_counted')]))]);
                            }
                            return $m;
                        };
                        $initialSums = ($sums)($firstLines);
                        $acceptedSums = ($sums)($latestLines);
                        $snapshotMap = new BangGiaTri(TuongThich::goi($snapshots, 'map', [function ($s_2 = GiaTri::Thieu) use (&$key) {
                            return TuongThich::mang([($key)($s_2), $s_2]);
                        }]));
                        $differs = false;
                        foreach (TuongThich::lap(new TapGiaTri(TuongThich::mang([...TuongThich::phanTu(TuongThich::goi($initialSums, 'keys', [])), ...TuongThich::phanTu(TuongThich::goi($snapshotMap, 'keys', []))]))) as $_giaTri21) {
                            $k_2 = $_giaTri21;
                            if (TuongThich::dung((!TuongThich::bang((TuongThich::dung($_giaTri22 = TuongThich::goi($initialSums, 'get', [$k_2])) ? $_giaTri22 : SoNguyenLon::tao('0')), TuongThich::goi($d, 'parse', [(TuongThich::dung($_giaTri23 = TuongThich::lay(TuongThich::goi($snapshotMap, 'get', [$k_2]), 'qty_system')) ? $_giaTri23 : '0')]))))) {
                                ($differs = true);
                            }
                        }
                        if (TuongThich::dung((TuongThich::dung($_giaTri24 = $differs) ? (TuongThich::dung($_giaTri25 = TuongThich::toan('<', TuongThich::lay($latest, 'sequence'), 2)) ? $_giaTri25 : (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($latest, 'counter_id')]), TuongThich::chuyen('String', [TuongThich::lay($first, 'counter_id')])))) : $_giaTri24))) {
                            ($fail)(409, 'INDEPENDENT_RECOUNT_REQUIRED', 'Chênh lệch cần ít nhất một lần đếm lại bởi người khác.');
                        }
                        foreach (TuongThich::lap(new TapGiaTri(TuongThich::mang([...TuongThich::phanTu(TuongThich::goi($acceptedSums, 'keys', [])), ...TuongThich::phanTu(TuongThich::goi($snapshotMap, 'keys', []))]))) as $_giaTri26) {
                            $k_3 = $_giaTri26;
                            $snapshot = TuongThich::goi($snapshotMap, 'get', [$k_3]);
                            $counted = (TuongThich::dung($_giaTri27 = TuongThich::goi($acceptedSums, 'get', [$k_3])) ? $_giaTri27 : SoNguyenLon::tao('0'));
                            $system = TuongThich::goi($d, 'parse', [(TuongThich::dung($_giaTri28 = TuongThich::lay($snapshot, 'qty_system')) ? $_giaTri28 : '0')]);
                            $sample = (TuongThich::dung($_giaTri29 = $snapshot) ? $_giaTri29 : TuongThich::goi($latestLines, 'find', [function ($l_6 = GiaTri::Thieu) use (&$key, $k_3) {
                                return (TuongThich::bang(($key)($l_6), $k_3));
                            }]));
                            $delta = TuongThich::toan('-', $counted, $system);
                            TuongThich::goi($repo, 'insert', [$c_6, 'ChiTietKiemKe', (object) [
                                'stocktake_id' => TuongThich::lay($row_4, 'id'),
                                'scope_generation' => TuongThich::lay($row_4, 'scope_generation'),
                                'snapshot_id' => TuongThich::lay($snapshot, 'id'),
                                'balance_id' => TuongThich::lay($snapshot, 'balance_id'),
                                'accepted_count_id' => TuongThich::lay($latest, 'id'),
                                'location_id' => TuongThich::lay($sample, 'location_id'),
                                'material_lot_id' => TuongThich::lay($sample, 'material_lot_id'),
                                'product_lot_id' => TuongThich::lay($sample, 'product_lot_id'),
                                'quality_bucket' => TuongThich::lay($sample, 'quality_bucket'),
                                'qty_system' => TuongThich::goi($d, 'format', [$system]),
                                'qty_counted' => TuongThich::goi($d, 'format', [$counted]),
                                'delta' => TuongThich::goi($d, 'format', [$delta]),
                                'status' => (TuongThich::dung($delta) ? 'CHO_XAC_MINH' : 'KHONG_DIEU_CHINH'),
                            ]]);
                        }
                        $variances_2 = TuongThich::goi($repo, 'find', [$c_6, 'ChiTietKiemKe', (object) [
                            'stocktake_id' => TuongThich::lay($row_4, 'id'),
                            'scope_generation' => TuongThich::lay($row_4, 'scope_generation'),
                        ]]);
                        $hasVariance = TuongThich::goi($variances_2, 'some', [function ($v_2 = GiaTri::Thieu) use (&$d) {
                            return (!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($v_2, 'delta'), 6, 20, true]), SoNguyenLon::tao('0')));
                        }]);
                        TuongThich::goi($repo, 'update', [$c_6, 'BienBanKiemKe', (object) [
                            'id' => TuongThich::lay($row_4, 'id'),
                        ], (object) [
                            'status' => (TuongThich::dung($hasVariance) ? 'DA_XAC_NHAN' : 'HOAN_THANH'),
                            'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
                        ]]);
                        if (TuongThich::dung(!TuongThich::dung($hasVariance))) {
                            TuongThich::goi($repo, 'unlock', [$c_6, TuongThich::lay($row_4, 'id')]);
                        }
                    } else {
                        ($fail)(422, 'INVALID_OPERATION', 'Thao tác không hợp lệ.');
                    }
                }
            }
            $after = TuongThich::goi($repo, 'one', [$c_6, 'BienBanKiemKe', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_6, 'principal'), TuongThich::toan('+', 'stocktakes.', $action), 'BienBanKiemKe', TuongThich::lay($row_4, 'id'), $row_4, $after, TuongThich::lay($req_6, 'correlationId')]);
            return ($result)($c_6, $after, $req_6);
        }]);
    };
    $count = function ($req_7 = GiaTri::Thieu) use (&$context, &$locked, &$expectVersion, &$expectState, &$life, &$repo, &$fail, &$requireRow, &$d) {
        return TuongThich::goi($context, 'write', [$req_7, 'stocktakes.count', function ($c_7 = GiaTri::Thieu) use (&$locked, &$req_7, &$expectVersion, &$expectState, &$life, &$repo, &$fail, &$requireRow, &$d) {
            $_giaTri30 = ($locked)($c_7, $req_7, TuongThich::lay(TuongThich::lay($req_7, 'params'), 'id'));
            $row_5 = TuongThich::lay($_giaTri30, 'row');
            $b_5 = TuongThich::lay($req_7, 'body');
            ($expectVersion)($row_5, TuongThich::lay($b_5, 'expectedVersion'));
            ($expectState)($row_5, TuongThich::mang(['DANG_DEM', 'CHO_XAC_NHAN']));
            TuongThich::goi($life, 'generation', [$c_7, $row_5, TuongThich::lay($b_5, 'scopeGeneration')]);
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($repo, 'countScope', [$c_7, TuongThich::lay($row_5, 'id'), TuongThich::lay(TuongThich::lay($req_7, 'principal'), 'accountId')])))) {
                ($fail)(403, 'COUNTER_ASSIGNMENT', 'Không được phân công đếm phiên này.');
            }
            $existing = TuongThich::goi($repo, 'find', [$c_7, 'LanDemKiemKe', (object) [
                'stocktake_id' => TuongThich::lay($row_5, 'id'),
                'scope_generation' => TuongThich::lay($row_5, 'scope_generation'),
            ]]);
            if (TuongThich::dung((TuongThich::dung($_giaTri31 = TuongThich::goi($existing, 'some', [function ($r_6 = GiaTri::Thieu) {
                return (TuongThich::bang(TuongThich::lay($r_6, 'status'), 'NHAP'));
            }])) ? $_giaTri31 : (!TuongThich::bang(TuongThich::lay($b_5, 'round'), TuongThich::toan('+', TuongThich::lay($existing, 'length'), 1)))))) {
                ($fail)(409, 'COUNT_SEQUENCE', 'Phải nộp phiên đếm trước và dùng vòng liên tiếp.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri32 = TuongThich::toan('>', TuongThich::lay($b_5, 'round'), 1)) ? (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($existing, 0), 'counter_id')]), TuongThich::lay(TuongThich::lay($req_7, 'principal'), 'accountId'))) : $_giaTri32))) {
                ($fail)(403, 'INDEPENDENT_RECOUNT_REQUIRED', 'Người đếm lại phải khác người đếm đầu tiên.');
            }
            $locations_3 = TuongThich::goi($repo, 'find', [$c_7, 'PhamViKiemKe', (object) [
                'stocktake_id' => TuongThich::lay($row_5, 'id'),
            ]]);
            $allowed = new TapGiaTri(TuongThich::goi($locations_3, 'map', [function ($r_7 = GiaTri::Thieu) {
                return TuongThich::chuyen('String', [TuongThich::lay($r_7, 'location_id')]);
            }]));
            $covered = new TapGiaTri((TuongThich::dung($_giaTri33 = TuongThich::lay($b_5, 'emptyLocationIds')) ? $_giaTri33 : TuongThich::mang([])));
            $occupied = new TapGiaTri(TuongThich::goi(TuongThich::lay($b_5, 'lines'), 'map', [function ($l_7 = GiaTri::Thieu) {
                return TuongThich::lay($l_7, 'locationId');
            }]));
            if (TuongThich::dung((TuongThich::dung($_giaTri34 = TuongThich::goi(TuongThich::mang([...TuongThich::phanTu($covered)]), 'some', [function ($id_4 = GiaTri::Thieu) use (&$occupied) {
                return TuongThich::goi($occupied, 'has', [$id_4]);
            }])) ? $_giaTri34 : TuongThich::goi(TuongThich::mang([...TuongThich::phanTu($covered), ...TuongThich::phanTu($occupied)]), 'some', [function ($id_5 = GiaTri::Thieu) use (&$allowed) {
                return !TuongThich::dung(TuongThich::goi($allowed, 'has', [$id_5]));
            }])))) {
                ($fail)(422, 'COUNT_SCOPE_INVALID', 'Vị trí trống và vị trí có dòng phải tách biệt, thuộc phạm vi.');
            }
            foreach (TuongThich::lap($occupied) as $_giaTri35) {
                $id_6 = $_giaTri35;
                TuongThich::goi($covered, 'add', [$id_6]);
            }
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($covered, 'size'), TuongThich::lay($allowed, 'size'))))) {
                ($fail)(422, 'COUNT_INCOMPLETE', 'Phải đếm hoặc xác nhận trống mọi vị trí.');
            }
            $id_3 = TuongThich::goi($repo, 'insert', [$c_7, 'LanDemKiemKe', (object) [
                'stocktake_id' => TuongThich::lay($row_5, 'id'),
                'scope_generation' => TuongThich::lay($row_5, 'scope_generation'),
                'sequence' => TuongThich::lay($b_5, 'round'),
                'counter_id' => TuongThich::lay(TuongThich::lay($req_7, 'principal'), 'accountId'),
                'empty_location_ids' => TuongThich::goi(TuongThich::toanCuc('JSON'), 'stringify', [(TuongThich::dung($_giaTri36 = TuongThich::lay($b_5, 'emptyLocationIds')) ? $_giaTri36 : TuongThich::mang([]))]),
            ]]);
            foreach (TuongThich::lap(TuongThich::lay($b_5, 'lines')) as $_giaTri37) {
                $l_8 = $_giaTri37;
                $materialLot = null;
                $productLot = null;
                $qty = SoNguyenLon::tao('0');
                $factors = (object) [];
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['DAT', 'QUARANTINE', 'FAILED', 'EXPIRED', 'UNKNOWN']), 'includes', [TuongThich::lay($l_8, 'qualityBucket')])))) {
                    ($fail)(422, 'QUALITY_BUCKET_INVALID', 'Trạng thái chất lượng không hợp lệ.');
                }
                if (TuongThich::dung((TuongThich::dung($_giaTri38 = (!TuongThich::bang(TuongThich::lay($l_8, 'lotKind'), 'UNKNOWN'))) ? (TuongThich::bang(TuongThich::lay($l_8, 'qualityBucket'), 'UNKNOWN')) : $_giaTri38))) {
                    ($fail)(422, 'KNOWN_LOT_BUCKET', 'Lô có định danh không dùng bucket UNKNOWN.');
                }
                if (TuongThich::dung((TuongThich::dung($_giaTri39 = (!TuongThich::bang(TuongThich::lay($l_8, 'lotKind'), 'PRODUCT'))) ? TuongThich::goi(TuongThich::mang(['pallets', 'cartons', 'packs', 'looseUnits', 'packagingVersionId']), 'some', [function ($k_4 = GiaTri::Thieu) use ($l_8) {
                    return (!TuongThich::bang(TuongThich::lay($l_8, $k_4), GiaTri::Thieu));
                }]) : $_giaTri39))) {
                    ($fail)(422, 'COUNT_INPUT_KIND', 'Nguyên liệu/hàng chưa định danh không nhận các trường đếm bao gói thành phẩm.');
                }
                if (TuongThich::dung((TuongThich::dung($_giaTri40 = (TuongThich::bang(TuongThich::lay($l_8, 'lotKind'), 'PRODUCT'))) ? (!TuongThich::bang(TuongThich::lay($l_8, 'materialQuantityBase'), GiaTri::Thieu)) : $_giaTri40))) {
                    ($fail)(422, 'COUNT_INPUT_KIND', 'Thành phẩm không nhận lượng nguyên liệu.');
                }
                if (TuongThich::dung((TuongThich::bang(TuongThich::lay($l_8, 'lotKind'), 'MATERIAL')))) {
                    ($materialLot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'LoNguyenLieu', (object) [
                        'id' => TuongThich::lay($l_8, 'lotId'),
                    ]])));
                    $item = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'NguyenLieu', (object) [
                        'id' => TuongThich::lay($materialLot, 'material_id'),
                    ]]));
                    $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DonViTinh', (object) [
                        'id' => TuongThich::lay($item, 'base_unit_id'),
                    ]]));
                    ($qty = TuongThich::goi($d, 'parse', [TuongThich::lay($l_8, 'materialQuantityBase')]));
                    if (TuongThich::dung((TuongThich::dung($_giaTri41 = TuongThich::lay($unit, 'discrete')) ? TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])) : $_giaTri41))) {
                        ($fail)(422, 'DISCRETE_QUANTITY', 'Đơn vị đếm phải nguyên.');
                    }
                } else {
                    if (TuongThich::dung((TuongThich::bang(TuongThich::lay($l_8, 'lotKind'), 'PRODUCT')))) {
                        ($productLot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'LoThanhPham', (object) [
                            'id' => TuongThich::lay($l_8, 'lotId'),
                        ]])));
                        // Dùng quy cách đã gắn với lô khi biểu mẫu chỉ gửi số bao gói thực đếm.
                        $coDongGoi = false;
                        foreach (['pallets', 'cartons', 'packs'] as $truongDg) {
                            $giaTriDg = TuongThich::lay($l_8, $truongDg); // vắng trường → GiaTri::Thieu, không ép kiểu chuỗi
                            if (is_string($giaTriDg) && is_numeric($giaTriDg) && bccomp($giaTriDg, '0', 6) > 0) $coDongGoi = true;
                        }
                        $packagingVersionId = TuongThich::lay($l_8, 'packagingVersionId');
                        if ($coDongGoi && !TuongThich::dung($packagingVersionId)) {
                            $packagingVersionId = TuongThich::lay($productLot, 'packaging_version_id');
                            if (!TuongThich::dung($packagingVersionId)) {
                                ($fail)(422, 'PACKAGING_REQUIRED', 'Lô thành phẩm chưa có quy cách đóng gói. Hãy bổ sung quy cách cho lô trước khi đếm pallet, thùng hoặc lốc.');
                            }
                            TuongThich::gan($l_8, 'packagingVersionId', (string) $packagingVersionId);
                        }
                        $anchor = !TuongThich::dung($packagingVersionId) ? null : ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'QuyCachDongGoi', (object) [
                            'id' => $packagingVersionId,
                            'product_id' => TuongThich::lay($productLot, 'product_id'),
                        ]]));
                        foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang(['pallets', 'PALLET']), TuongThich::mang(['cartons', 'CARTON']), TuongThich::mang(['packs', 'PACK'])])) as $_giaTri42) {
                            $_giaTri43 = $_giaTri42;
                            $field = TuongThich::lay($_giaTri43, 0);
                            $code = TuongThich::lay($_giaTri43, 1);
                            $n = TuongThich::goi($d, 'parse', [(TuongThich::dung($_giaTri44 = TuongThich::lay($l_8, $field)) ? $_giaTri44 : '0')]);
                            if (TuongThich::dung(TuongThich::toan('%', $n, TuongThich::goi($d, 'ten', [6])))) {
                                ($fail)(422, 'DISCRETE_QUANTITY', 'Đơn vị đóng gói phải nguyên.');
                            }
                            if (TuongThich::dung(!TuongThich::dung($n))) {
                                continue;
                            }
                            $unit_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DonViTinh', (object) [
                                'code' => $code,
                            ]]));
                            $pack = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'QuyCachDongGoi', (object) [
                                'product_id' => TuongThich::lay($productLot, 'product_id'),
                                'unit_id' => TuongThich::lay($unit_2, 'id'),
                                'revision' => TuongThich::lay($anchor, 'revision'),
                            ]]));
                            TuongThich::gan($factors, $field, (object) [
                                'id' => TuongThich::chuyen('String', [TuongThich::lay($pack, 'id')]),
                                'factor' => TuongThich::lay($pack, 'units_per_pack'),
                            ]);
                            ($qty = TuongThich::toan('+', $qty, TuongThich::goi($d, 'parse', [TuongThich::goi($d, 'convert', [TuongThich::goi($d, 'format', [$n]), TuongThich::lay($pack, 'units_per_pack'), true])])));
                        }
                        $loose = TuongThich::goi($d, 'parse', [(TuongThich::dung($_giaTri45 = TuongThich::lay($l_8, 'looseUnits')) ? $_giaTri45 : '0')]);
                        if (TuongThich::dung(TuongThich::toan('%', $loose, TuongThich::goi($d, 'ten', [6])))) {
                            ($fail)(422, 'DISCRETE_QUANTITY', 'Chai/lon lẻ phải nguyên.');
                        }
                        ($qty = TuongThich::toan('+', $qty, $loose));
                    } else {
                        if (TuongThich::dung((TuongThich::bang(TuongThich::lay($l_8, 'lotKind'), 'UNKNOWN')))) {
                            if (TuongThich::dung((TuongThich::dung($_giaTri46 = (TuongThich::dung($_giaTri47 = TuongThich::lay($l_8, 'lotId')) ? $_giaTri47 : !TuongThich::dung(TuongThich::goi(TuongThich::lay($l_8, 'reportedLotCode'), 'trim', [], true)))) ? $_giaTri46 : (!TuongThich::bang(TuongThich::lay($l_8, 'qualityBucket'), 'UNKNOWN'))))) {
                                ($fail)(422, 'UNKNOWN_LOT_INVALID', 'Hàng chưa định danh chỉ ghi mã báo cáo và bucket UNKNOWN.');
                            }
                            ($qty = TuongThich::goi($d, 'parse', [TuongThich::lay($l_8, 'materialQuantityBase')]));
                        } else {
                            ($fail)(422, 'LOT_KIND_INVALID', 'Loại lô không hợp lệ.');
                        }
                    }
                }
                TuongThich::goi($d, 'parse', [TuongThich::goi($d, 'format', [$qty])]);
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay($l_8, 'condition'), 'trim', [])))) {
                    ($fail)(422, 'CONDITION_REQUIRED', 'Phải ghi nhận tình trạng.');
                }
                foreach (TuongThich::lap((TuongThich::dung($_giaTri49 = TuongThich::lay($l_8, 'evidenceIds')) ? $_giaTri49 : TuongThich::mang([]))) as $_giaTri48) {
                    $evidenceId = $_giaTri48;
                    ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'BangChung', (object) [
                        'id' => $evidenceId,
                        'stocktake_id' => TuongThich::lay($row_5, 'id'),
                        'warehouse_id' => TuongThich::lay($row_5, 'warehouse_id'),
                    ]]));
                }
                TuongThich::goi($repo, 'insert', [$c_7, 'ChiTietLanDem', (object) [
                    'count_id' => $id_3,
                    'location_id' => TuongThich::lay($l_8, 'locationId'),
                    'material_lot_id' => TuongThich::lay($materialLot, 'id'),
                    'product_lot_id' => TuongThich::lay($productLot, 'id'),
                    'reported_lot_code' => TuongThich::lay($l_8, 'reportedLotCode'),
                    'quality_bucket' => TuongThich::lay($l_8, 'qualityBucket'),
                    'qty_counted' => TuongThich::goi($d, 'format', [$qty]),
                    'condition_note' => TuongThich::lay($l_8, 'condition'),
                    'breakdown' => TuongThich::goi(TuongThich::toanCuc('JSON'), 'stringify', [$l_8]),
                    'factors_snapshot' => TuongThich::goi(TuongThich::toanCuc('JSON'), 'stringify', [$factors]),
                    'evidence_ids' => TuongThich::goi(TuongThich::toanCuc('JSON'), 'stringify', [(TuongThich::dung($_giaTri50 = TuongThich::lay($l_8, 'evidenceIds')) ? $_giaTri50 : TuongThich::mang([]))]),
                ]]);
            }
            TuongThich::goi($repo, 'update', [$c_7, 'BienBanKiemKe', (object) [
                'id' => TuongThich::lay($row_5, 'id'),
            ], (object) [
                'status' => 'DANG_DEM',
                'version' => TuongThich::toan('+', TuongThich::lay($row_5, 'version'), 1),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_7, 'principal'), 'stocktakes.count', 'LanDemKiemKe', $id_3, null, (object) [
                'round' => TuongThich::lay($b_5, 'round'),
                'scopeGeneration' => TuongThich::lay($row_5, 'scope_generation'),
            ], TuongThich::lay($req_7, 'correlationId')]);
            return (object) [
                'id' => $id_3,
                'version' => 0,
                'status' => 'NHAP',
                'round' => TuongThich::lay($b_5, 'round'),
                'stocktakeVersion' => TuongThich::toan('+', TuongThich::lay($row_5, 'version'), 1),
            ];
        }, 201]);
    };
    $submitCount = function ($req_8 = GiaTri::Thieu) use (&$context, &$locked, &$expectState, &$life, &$requireRow, &$repo, &$expectVersion, &$fail, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_8, 'stocktakes.submitCount', function ($c_8 = GiaTri::Thieu) use (&$locked, &$req_8, &$expectState, &$life, &$requireRow, &$repo, &$expectVersion, &$fail, &$now, &$result) {
            $_giaTri51 = ($locked)($c_8, $req_8, TuongThich::lay(TuongThich::lay($req_8, 'params'), 'id'));
            $row_6 = TuongThich::lay($_giaTri51, 'row');
            ($expectState)($row_6, TuongThich::mang(['DANG_DEM']));
            TuongThich::goi($life, 'active', [$c_8, $row_6]);
            $count_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, 'LanDemKiemKe', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_8, 'params'), 'countId'),
                'stocktake_id' => TuongThich::lay($row_6, 'id'),
                'scope_generation' => TuongThich::lay($row_6, 'scope_generation'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($count_3, TuongThich::lay(TuongThich::lay($req_8, 'body'), 'expectedVersion'));
            ($expectState)($count_3, TuongThich::mang(['NHAP']));
            if (TuongThich::dung((TuongThich::dung($_giaTri52 = (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($count_3, 'counter_id')]), TuongThich::lay(TuongThich::lay($req_8, 'principal'), 'accountId')))) ? $_giaTri52 : !TuongThich::dung(TuongThich::goi($repo, 'countScope', [$c_8, TuongThich::lay($row_6, 'id'), TuongThich::lay(TuongThich::lay($req_8, 'principal'), 'accountId')]))))) {
                ($fail)(403, 'COUNT_OWNER', 'Chỉ người đếm được phân công nộp phiên của mình.');
            }
            TuongThich::goi($repo, 'update', [$c_8, 'LanDemKiemKe', (object) [
                'id' => TuongThich::lay($count_3, 'id'),
            ], (object) [
                'status' => 'DA_NOP',
                'version' => TuongThich::toan('+', TuongThich::lay($count_3, 'version'), 1),
                'submitted_at' => ($now)(),
            ]]);
            TuongThich::goi($repo, 'update', [$c_8, 'BienBanKiemKe', (object) [
                'id' => TuongThich::lay($row_6, 'id'),
            ], (object) [
                'status' => 'CHO_XAC_NHAN',
                'version' => TuongThich::toan('+', TuongThich::lay($row_6, 'version'), 1),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_8, TuongThich::lay($req_8, 'principal'), 'stocktakes.submitCount', 'LanDemKiemKe', TuongThich::lay($count_3, 'id'), $count_3, (object) [
                'status' => 'DA_NOP',
            ], TuongThich::lay($req_8, 'correlationId')]);
            return ($result)($c_8, TuongThich::goi($repo, 'one', [$c_8, 'BienBanKiemKe', (object) [
                'id' => TuongThich::lay($row_6, 'id'),
            ]]), $req_8);
        }]);
    };
    $finish = function ($c_9 = GiaTri::Thieu, $row_7 = GiaTri::Thieu) use (&$repo) {
        $lines = TuongThich::goi($repo, 'find', [$c_9, 'ChiTietKiemKe', (object) [
            'stocktake_id' => TuongThich::lay($row_7, 'id'),
            'scope_generation' => TuongThich::lay($row_7, 'scope_generation'),
        ]]);
        if (TuongThich::dung(TuongThich::goi($lines, 'every', [function ($l_9 = GiaTri::Thieu) {
            return TuongThich::goi(TuongThich::mang(['DA_DIEU_CHINH', 'KHONG_DIEU_CHINH']), 'includes', [TuongThich::lay($l_9, 'status')]);
        }]))) {
            TuongThich::goi($repo, 'update', [$c_9, 'BienBanKiemKe', (object) [
                'id' => TuongThich::lay($row_7, 'id'),
            ], (object) [
                'status' => 'HOAN_THANH',
                'version' => TuongThich::toan('+', TuongThich::lay($row_7, 'version'), 1),
            ]]);
            TuongThich::goi($repo, 'unlock', [$c_9, TuongThich::lay($row_7, 'id')]);
        }
    };
    $verify = function ($req_9 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$locked, &$expectState, &$life, &$expectVersion, &$fail, &$finish) {
        return TuongThich::goi($context, 'write', [$req_9, 'variances.verify', function ($c_10 = GiaTri::Thieu) use (&$requireRow, &$repo, &$req_9, &$locked, &$expectState, &$life, &$expectVersion, &$fail, &$finish) {
            $initial_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'ChiTietKiemKe', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_9, 'params'), 'id'),
            ]]));
            $_giaTri53 = ($locked)($c_10, $req_9, TuongThich::lay($initial_2, 'stocktake_id'));
            $row_8 = TuongThich::lay($_giaTri53, 'row');
            $line = ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'ChiTietKiemKe', (object) [
                'id' => TuongThich::lay($initial_2, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            $b_6 = TuongThich::lay($req_9, 'body');
            ($expectState)($row_8, TuongThich::mang(['DA_XAC_NHAN']));
            TuongThich::goi($life, 'generation', [$c_10, $row_8, TuongThich::lay($line, 'scope_generation')]);
            ($expectVersion)($line, TuongThich::lay($b_6, 'expectedVersion'));
            ($expectState)($line, TuongThich::mang(['CHO_XAC_MINH']));
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay($b_6, 'reason'), 'trim', [])))) {
                ($fail)(422, 'REASON_REQUIRED', 'Cần lý do xác minh.');
            }
            $count_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'LanDemKiemKe', (object) [
                'id' => TuongThich::lay($line, 'accepted_count_id'),
            ]]));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($count_4, 'sequence'), TuongThich::lay($b_6, 'acceptedCountRound'))))) {
                ($fail)(409, 'ACCEPTED_ROUND_MISMATCH', 'Chỉ dùng vòng đếm đã được hội đồng xác nhận.');
            }
            foreach (TuongThich::lap(TuongThich::lay($b_6, 'evidenceIds')) as $_giaTri54) {
                $id_7 = $_giaTri54;
                ($requireRow)(TuongThich::goi($repo, 'one', [$c_10, 'BangChung', (object) [
                    'id' => $id_7,
                    'stocktake_id' => TuongThich::lay($row_8, 'id'),
                    'warehouse_id' => TuongThich::lay($row_8, 'warehouse_id'),
                ]]));
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri55 = TuongThich::lay($b_6, 'proposeAdjustment')) ? (TuongThich::bang(TuongThich::lay($line, 'quality_bucket'), 'UNKNOWN')) : $_giaTri55))) {
                ($fail)(422, 'UNKNOWN_NOT_ADJUSTABLE', 'Không tạo tồn đã định danh từ hàng chưa xác minh.');
            }
            $verificationId = TuongThich::goi($repo, 'insert', [$c_10, 'XuLyChenhLech', (object) [
                'stocktake_line_id' => TuongThich::lay($line, 'id'),
                'verifier_id' => TuongThich::lay(TuongThich::lay($req_9, 'principal'), 'accountId'),
                'reason' => TuongThich::lay($b_6, 'reason'),
                'accepted_count_round' => TuongThich::lay($b_6, 'acceptedCountRound'),
                'evidence_ids' => TuongThich::goi(TuongThich::toanCuc('JSON'), 'stringify', [TuongThich::lay($b_6, 'evidenceIds')]),
            ]]);
            $proposalId = GiaTri::Thieu;
            if (TuongThich::dung(TuongThich::lay($b_6, 'proposeAdjustment'))) {
                ($proposalId = TuongThich::goi($repo, 'insert', [$c_10, 'DeNghiDieuChinhTon', (object) [
                    'stocktake_line_id' => TuongThich::lay($line, 'id'),
                    'verification_id' => $verificationId,
                    'stocktake_id' => TuongThich::lay($row_8, 'id'),
                    'scope_generation' => TuongThich::lay($row_8, 'scope_generation'),
                    'qty_signed' => TuongThich::lay($line, 'delta'),
                    'proposer_id' => TuongThich::lay(TuongThich::lay($req_9, 'principal'), 'accountId'),
                ]]));
            }
            TuongThich::goi($repo, 'update', [$c_10, 'ChiTietKiemKe', (object) [
                'id' => TuongThich::lay($line, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($proposalId) ? 'CHO_DUYET' : 'KHONG_DIEU_CHINH'),
                'version' => TuongThich::toan('+', TuongThich::lay($line, 'version'), 1),
            ]]);
            ($finish)($c_10, $row_8);
            TuongThich::goi($repo, 'audit', [$c_10, TuongThich::lay($req_9, 'principal'), 'variances.verify', 'ChiTietKiemKe', TuongThich::lay($line, 'id'), $line, (object) [
                'verificationId' => $verificationId,
                'proposalId' => $proposalId,
                'reason' => TuongThich::lay($b_6, 'reason'),
            ], TuongThich::lay($req_9, 'correlationId')]);
            return (object) [
                'id' => TuongThich::chuyen('String', [TuongThich::lay($line, 'id')]),
                'verificationId' => $verificationId,
                'proposalId' => $proposalId,
                'status' => (TuongThich::dung($proposalId) ? 'CHO_DUYET' : 'KHONG_DIEU_CHINH'),
                'version' => TuongThich::toan('+', TuongThich::lay($line, 'version'), 1),
            ];
        }]);
    };
    $decide = function ($req_10 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$locked, &$expectState, &$life, &$fail, &$expectVersion, &$stock, &$d, &$now, &$finish) {
        return TuongThich::goi($context, 'write', [$req_10, 'adjustments.decide', function ($c_11 = GiaTri::Thieu) use (&$requireRow, &$repo, &$req_10, &$locked, &$expectState, &$life, &$fail, &$expectVersion, &$stock, &$d, &$now, &$finish) {
            $initial_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'DeNghiDieuChinhTon', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_10, 'params'), 'id'),
            ]]));
            $_giaTri56 = ($locked)($c_11, $req_10, TuongThich::lay($initial_3, 'stocktake_id'));
            $row_9 = TuongThich::lay($_giaTri56, 'row');
            $warehouse_4 = TuongThich::lay($_giaTri56, 'warehouse');
            $proposal = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'DeNghiDieuChinhTon', (object) [
                'id' => TuongThich::lay($initial_3, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            $b_7 = TuongThich::lay($req_10, 'body');
            ($expectState)($row_9, TuongThich::mang(['DA_XAC_NHAN']));
            TuongThich::goi($life, 'generation', [$c_11, $row_9, TuongThich::lay($b_7, 'scopeGeneration')]);
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($proposal, 'scope_generation'), TuongThich::lay($row_9, 'scope_generation'))))) {
                ($fail)(409, 'STALE_SCOPE', 'Đề nghị thuộc phạm vi cũ.');
            }
            ($expectVersion)($proposal, TuongThich::lay($b_7, 'expectedVersion'));
            ($expectState)($proposal, TuongThich::mang(['CHO_DUYET']));
            if (TuongThich::dung((TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($proposal, 'proposer_id')]), TuongThich::lay(TuongThich::lay($req_10, 'principal'), 'accountId'))))) {
                ($fail)(403, 'MAKER_CHECKER', 'Người đề nghị không được tự phê duyệt.');
            }
            $line_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'ChiTietKiemKe', (object) [
                'id' => TuongThich::lay($proposal, 'stocktake_line_id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($line_2, TuongThich::mang(['CHO_DUYET']));
            $approve = (TuongThich::bang(TuongThich::lay($b_7, 'decision'), 'APPROVE'));
            if (TuongThich::dung((TuongThich::dung($_giaTri57 = !TuongThich::dung($approve)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($b_7, 'reason'), 'trim', [], true)) : $_giaTri57))) {
                ($fail)(422, 'REASON_REQUIRED', 'Từ chối cần lý do.');
            }
            if (TuongThich::dung($approve)) {
                $loc = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'ViTriLuuKho', (object) [
                    'id' => TuongThich::lay($line_2, 'location_id'),
                    'warehouse_id' => TuongThich::lay($warehouse_4, 'id'),
                ], (object) [
                    'lock' => true,
                ]]));
                $kind = (TuongThich::dung(TuongThich::lay($line_2, 'material_lot_id')) ? 'MATERIAL' : 'PRODUCT');
                $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, (TuongThich::dung((TuongThich::bang($kind, 'MATERIAL'))) ? 'LoNguyenLieu' : 'LoThanhPham'), (object) [
                    'id' => (TuongThich::dung($_giaTri58 = TuongThich::lay($line_2, 'material_lot_id')) ? $_giaTri58 : TuongThich::lay($line_2, 'product_lot_id')),
                ]]));
                // Hàng lỗi phát hiện khi kiểm kê ở kho không phải kho hàng lỗi: ghi nhận vào kho hàng lỗi (CONTROLLED).
                $khoLoi = null;
                $viTriLoi = null;
                if ((string) TuongThich::lay($line_2, 'quality_bucket') === 'FAILED'
                    && (string) TuongThich::lay($warehouse_4, 'type') !== 'CONTROLLED'
                    && TuongThich::dung(TuongThich::toan('>', TuongThich::goi($d, 'parse', [TuongThich::lay($proposal, 'qty_signed'), 6, 20, true]), SoNguyenLon::tao('0')))) {
                    $khoLoi = TuongThich::goi($repo, 'one', [$c_11, 'Kho', (object) ['type' => 'CONTROLLED', 'status' => 'ACTIVE']]);
                    $viTriLoi = $khoLoi instanceof \stdClass
                        ? TuongThich::goi($repo, 'one', [$c_11, 'ViTriLuuKho', (object) ['warehouse_id' => TuongThich::lay($khoLoi, 'id'), 'status' => 'ACTIVE'], (object) ['lock' => true]])
                        : null;
                }
                $sangKhoLoi = $khoLoi instanceof \stdClass && $viTriLoi instanceof \stdClass;
                if ($sangKhoLoi) {
                    $balance_2 = TuongThich::goi($stock, 'balance', [$c_11, $khoLoi, $viTriLoi, $kind, $lot, 'FAILED']);
                } else {
                    $balance_2 = (TuongThich::dung(TuongThich::lay($line_2, 'balance_id')) ? ($requireRow)(TuongThich::goi($repo, 'one', [$c_11, 'TonKho', (object) [
                        'id' => TuongThich::lay($line_2, 'balance_id'),
                    ], (object) [
                        'lock' => true,
                    ]])) : TuongThich::goi($stock, 'balance', [$c_11, $warehouse_4, $loc, $kind, $lot, TuongThich::lay($line_2, 'quality_bucket')]));
                    if (TuongThich::dung((!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($balance_2, 'qty_on_hand')]), TuongThich::goi($d, 'parse', [TuongThich::lay($line_2, 'qty_system')]))))) {
                        ($fail)(409, 'SNAPSHOT_STALE', 'Tồn đã thay đổi so với snapshot.');
                    }
                    if (TuongThich::dung(TuongThich::toan('<', TuongThich::goi($d, 'parse', [TuongThich::lay($line_2, 'qty_counted')]), TuongThich::goi($d, 'parse', [TuongThich::lay($balance_2, 'qty_reserved')])))) {
                        ($fail)(409, 'RESERVED_EXCEEDS_COUNT', 'Quản lý kho cần giải phóng reservation chưa xuất trước khi phê duyệt lại.');
                    }
                }
                $postingId = TuongThich::goi($repo, 'insert', [$c_11, 'StockPosting', (object) [
                    'adjustment_id' => TuongThich::lay($proposal, 'id'),
                    'created_by_id' => TuongThich::lay(TuongThich::lay($req_10, 'principal'), 'accountId'),
                ]]);
                TuongThich::goi($stock, 'move', [$c_11, (object) [
                    'postingId' => $postingId,
                    'balance' => $balance_2,
                    'delta' => TuongThich::goi($d, 'parse', [TuongThich::lay($proposal, 'qty_signed'), 6, 20, true]),
                    'reason' => TuongThich::toan('+', ($sangKhoLoi ? 'Hàng lỗi phát hiện khi kiểm kê, chuyển về kho hàng lỗi: ' : 'Điều chỉnh kiểm kê đã được phê duyệt: '), (TuongThich::dung($_giaTri59 = TuongThich::lay($b_7, 'reason')) ? $_giaTri59 : 'Theo hồ sơ xác minh')),
                ]]);
                TuongThich::goi($stock, 'capacity', [$c_11, ($sangKhoLoi ? $khoLoi : $warehouse_4), TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay(($sangKhoLoi ? $viTriLoi : $loc), 'id')])])]);
            }
            TuongThich::goi($repo, 'update', [$c_11, 'DeNghiDieuChinhTon', (object) [
                'id' => TuongThich::lay($proposal, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($approve) ? 'DA_DUYET' : 'TU_CHOI'),
                'approver_id' => TuongThich::lay(TuongThich::lay($req_10, 'principal'), 'accountId'),
                'decided_at' => ($now)(),
                'reason' => TuongThich::lay($b_7, 'reason'),
                'version' => TuongThich::toan('+', TuongThich::lay($proposal, 'version'), 1),
            ]]);
            TuongThich::goi($repo, 'update', [$c_11, 'ChiTietKiemKe', (object) [
                'id' => TuongThich::lay($line_2, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($approve) ? 'DA_DIEU_CHINH' : 'CHO_XAC_MINH'),
                'version' => TuongThich::toan('+', TuongThich::lay($line_2, 'version'), 1),
            ]]);
            ($finish)($c_11, $row_9);
            TuongThich::goi($repo, 'audit', [$c_11, TuongThich::lay($req_10, 'principal'), 'adjustments.decide', 'DeNghiDieuChinhTon', TuongThich::lay($proposal, 'id'), $proposal, (object) [
                'decision' => TuongThich::lay($b_7, 'decision'),
                'reason' => TuongThich::lay($b_7, 'reason'),
            ], TuongThich::lay($req_10, 'correlationId')]);
            return (object) [
                'id' => TuongThich::chuyen('String', [TuongThich::lay($proposal, 'id')]),
                'version' => TuongThich::toan('+', TuongThich::lay($proposal, 'version'), 1),
                'status' => (TuongThich::dung($approve) ? 'DA_DUYET' : 'TU_CHOI'),
            ];
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'create' => $create,
        'command' => $command,
        'count' => $count,
        'submitCount' => $submitCount,
        'verify' => $verify,
        'decide' => $decide,
    ];
};
$repo = CacMoDun::lay('modules/stocktake/repository');
$life = CacMoDun::lay('modules/stocktake/lifecycle');
$stock = CacMoDun::lay('modules/inventory/stock-service');
$d = CacMoDun::lay('shared/decimal');
$policy = CacMoDun::lay('shared/business-policy');
$_giaTri61 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri61, 'fail');
$requireRow = TuongThich::lay($_giaTri61, 'requireRow');
$expectState = TuongThich::lay($_giaTri61, 'expectState');
$expectVersion = TuongThich::lay($_giaTri61, 'expectVersion');
$scope = TuongThich::lay($_giaTri61, 'scope');
$now = TuongThich::lay($_giaTri61, 'now');
$key = function ($r = GiaTri::Thieu) {
    return TuongThich::goi(TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay($r, 'location_id')]), (TuongThich::dung(TuongThich::lay($r, 'material_lot_id')) ? 'M' : (TuongThich::dung(TuongThich::lay($r, 'product_lot_id')) ? 'P' : 'U')), TuongThich::chuyen('String', [(TuongThich::dung($_giaTri62 = (TuongThich::dung($_giaTri63 = TuongThich::lay($r, 'material_lot_id')) ? $_giaTri63 : TuongThich::lay($r, 'product_lot_id'))) ? $_giaTri62 : TuongThich::lay($r, 'reported_lot_code'))]), TuongThich::lay($r, 'quality_bucket')]), 'join', [':']);
};
$sqlTime = function ($ms = GiaTri::Thieu) {
    return TuongThich::goi(TuongThich::goi(TuongThich::goi(new NgayGio($ms), 'toISOString', []), 'slice', [0, 23]), 'replace', ['T', ' ']);
};
$_giaTri64 = CacMoDun::lay('shared/dto');
$rowDto = TuongThich::lay($_giaTri64, 'rowDto');
$timestamp = TuongThich::lay($_giaTri64, 'timestamp');
return (object) [
    'createStocktakeService' => $createStocktakeService,
];
