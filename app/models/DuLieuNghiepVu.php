<?php
declare(strict_types=1);

namespace Kho;

use LogicException;
use stdClass;

final class DuLieuNghiepVu
{
    private const TABLES = [
        'BaoGiaNguyenLieu', 'KhachHang', 'DonViTinh', 'NguyenLieu', 'ThanhPham', 'QuyCachDongGoi',
        'GiaBanThanhPham', 'Kho', 'ViTriLuuKho', 'TaiKhoan_Kho', 'TaiKhoan_Xuong', 'XuongSanXuat',
        'NhaCungCap', 'LoNguyenLieu', 'LoThanhPham', 'HeSoChiemCho', 'PhieuChuyenViTri', 'ChiTietChuyenViTri',
        'DonHang', 'ChiTietDonHang', 'DinhMuc', 'ChiTietDinhMuc', 'LichNangLucXuong', 'KeHoachSanXuat',
        'ChiTietKeHoachSanXuat', 'PhanBoLichSanXuat', 'NhuCauNguyenLieuKHSX', 'DonMuaNguyenLieu',
        'ChiTietDonMuaNguyenLieu', 'PhanBoMuaChoNhuCau', 'PhieuXuatKhoNguyenLieu', 'ChiTietYeuCauXuatNL',
        'PhieuNhapKhoThanhPham', 'ChiTietYeuCauNhapTP', 'TonKho', 'StockPosting', 'LichSuBienDongTon',
        'DatGiuTon', 'PhieuNhapKho', 'ChiTietPhieuNhap', 'PhieuXuatKho', 'ChiTietPhieuXuat', 'DotGiaoNguyenLieu',
        'ChiTietGiaoNL', 'BienBanQCNguyenLieu', 'ChiTietQCNguyenLieu', 'BienBanQCThanhPham', 'ChiTietQCThanhPham',
        'DotGiaoHang', 'ChiTietGiaoHang', 'YeuCauTraHang', 'ChiTietTraHang', 'TiepNhanTra', 'ChiTietTiepNhanTra',
        'TiepNhanChuaDinhDanh', 'KetQuaKiemTraHangTra', 'ChiTietQCHangTra', 'XuLyHangLoiTraVe', 'BienBanKiemKe',
        'PhamViKiemKe', 'SnapshotKiemKe', 'KhoaViTriKiemKe', 'LanDemKiemKe', 'ChiTietLanDem', 'ChiTietKiemKe',
        'XuLyChenhLech', 'DeNghiDieuChinhTon', 'BangChung', 'CauHinhNghiepVu', 'CanhBaoKho', 'ThanhVienKiemKe',
        'DotTaiXuLy', 'PhanBoTonDuKien',
    ];

    private static function table(string $name): string
    {
        if (!in_array($name, self::TABLES, true)) {
            throw new LogicException('Bảng nghiệp vụ chưa đăng ký.');
        }
        return 'dbo.[' . $name . ']';
    }

    private static function field(string $name): string
    {
        if (!preg_match('/^[a-z_]+$/D', $name)) {
            throw new LogicException('Tên trường nghiệp vụ không hợp lệ.');
        }
        return '[' . $name . ']';
    }

    private static function where(mixed $criteria): array
    {
        $clauses = [];
        $params = [];
        if ($criteria !== null && $criteria !== GiaTri::Thieu && !$criteria instanceof stdClass) {
            throw new LogicException('Điều kiện truy vấn không hợp lệ.');
        }
        foreach ($criteria instanceof stdClass ? get_object_vars($criteria) : [] as $key => $value) {
            $field = self::field($key);
            if ($value === GiaTri::Thieu) {
                throw new LogicException('Điều kiện truy vấn thiếu giá trị.');
            }
            if ($value === null) {
                $clauses[] = $field . ' IS NULL';
            } else {
                $clauses[] = $field . '=?';
                $params[] = $value;
            }
        }
        return [$clauses ? implode(' AND ', $clauses) : '1=1', $params];
    }

    public static function find(PhienTruyVan $db, string $table, mixed $criteria = null, mixed $options = null): MangGiaTri
    {
        [$where, $params] = self::where($criteria);
        $options = TuongThich::thuocTinh($options);
        $order = self::field($options['order'] ?? 'id');
        $limit = $options['limit'] ?? null;
        if ($limit !== null && (!is_int($limit) || $limit < 1)) {
            throw new LogicException('Giới hạn kết quả không hợp lệ.');
        }
        $lock = ($options['lock'] ?? false) ? ' WITH (UPDLOCK,HOLDLOCK,ROWLOCK)' : '';
        $sql = 'SELECT * FROM ' . self::table($table) . $lock . ' WHERE ' . $where . ' ORDER BY ' . $order;
        $sql .= $limit === null ? '' : " OFFSET 0 ROWS FETCH NEXT $limit ROWS ONLY";
        return $db->execute($sql, $params)->lay(0);
    }

    public static function one(PhienTruyVan $db, string $table, mixed $criteria, mixed $options = null): mixed
    {
        $options = (object) [...TuongThich::thuocTinh($options), 'limit' => 1];
        return self::find($db, $table, $criteria, $options)->lay(0);
    }

    public static function insert(PhienTruyVan $db, string $table, stdClass $data): string
    {
        $values = TuongThich::thuocTinh($data);
        if (array_key_exists('id', $values)) {
            throw new LogicException('ID chứng từ phải do cơ sở dữ liệu cấp.');
        }
        if (isset(MaChungTu::BANG_LUU_MA[$table])) {
            $values['code'] = MaChungTu::cap($db, $table);
        }
        $fields = implode(',', array_map(self::field(...), array_keys($values)));
        $markers = implode(',', array_fill(0, count($values), '?'));
        $sql = 'INSERT INTO ' . self::table($table) . " ($fields) OUTPUT INSERTED.id AS id VALUES ($markers)";
        if ($table === 'DinhMuc' && isset($values['source_bom_id']) && !$db->pdo->inTransaction()) {
            throw new LogicException('Tạo bản sao định mức cần một giao dịch.');
        }
        $id = PhienTruyVan::them($db->pdo, $sql, array_values($values));
        if ($table === 'DinhMuc' && isset($values['source_bom_id']) && $id === (string) $values['source_bom_id']) {
            throw new LoiHttp(422, 'CONSTRAINT_INVALID', 'Định mức không được tham chiếu chính nó.');
        }
        return $id;
    }

    public static function update(PhienTruyVan $db, string $table, stdClass $criteria, stdClass $data): int
    {
        $values = TuongThich::thuocTinh($data);
        [$where, $params] = self::where($criteria);
        if ($where === '1=1' || !$values) {
            throw new LogicException('Cập nhật thiếu điều kiện hoặc dữ liệu.');
        }
        if (array_key_exists('id', $values)) {
            throw new LogicException('Không thay đổi khóa chính đã cấp.');
        }
        if ($table === 'DinhMuc' && isset($values['source_bom_id'])) {
            if (!isset($criteria->id) || (string) $criteria->id === (string) $values['source_bom_id']) {
                throw new LoiHttp(422, 'CONSTRAINT_INVALID', 'Định mức phải tham chiếu một bản gốc khác.');
            }
        }
        $assignments = array_map(static fn ($key) => self::field($key) . '=?', array_keys($values));
        $sql = 'UPDATE ' . self::table($table) . ' SET ' . implode(',', $assignments) . ' WHERE ' . $where;
        return $db->execute($sql, [...array_values($values), ...$params])->lay(0)->affectedRows;
    }

    public static function page(PhienTruyVan $db, string $table, mixed $filters = null, mixed $options = null): stdClass
    {
        $filters = TuongThich::thuocTinh($filters);
        $options = TuongThich::thuocTinh($options);
        $clauses = [];
        $params = [];
        if (isset($options['scopeIds'])) {
            $scope = TuongThich::phanTu($options['scopeIds']);
            if (!$scope) {
                return (object) ['rows' => new MangGiaTri(), 'total' => 0];
            }
            $clauses[] = 'id IN (' . implode(',', array_fill(0, count($scope), '?')) . ')';
            $params = $scope;
        }
        if (TuongThich::dung($filters['q'] ?? '')) {
            $search = isset($options['search']) ? TuongThich::phanTu($options['search']) : ['code', 'name'];
            $likes = array_map(static fn ($key) => 'UPPER(' . self::field($key) . ") LIKE UPPER(?) ESCAPE '~'", $search);
            $clauses[] = '(' . implode(' OR ', $likes) . ')';
            $pattern = '%' . strtr($filters['q'], ['~' => '~~', '%' => '~%', '_' => '~_', '[' => '~[']) . '%';
            array_push($params, ...array_fill(0, count($search), $pattern));
        }
        if (TuongThich::dung($filters['status'] ?? null)) {
            $clauses[] = 'status=?';
            $params[] = $filters['status'];
        }
        if (isset($filters['itemId'], $options['itemColumn'])) {
            $clauses[] = self::field($options['itemColumn']) . '=?';
            $params[] = $filters['itemId'];
        }
        $from = ' FROM ' . self::table($table) . ' WHERE ' . ($clauses ? implode(' AND ', $clauses) : '1=1');
        $page = (int) ($filters['page'] ?? 1);
        $size = (int) ($filters['pageSize'] ?? 20);
        if ($page < 1 || $size < 1) {
            throw new LogicException('Phân trang không hợp lệ.');
        }
        $offset = ($page - 1) * $size;
        $count = $db->execute('SELECT COUNT(*) AS n' . $from, $params)->lay(0)->lay(0)->n;
        $rows = $db->execute('SELECT *' . $from . " ORDER BY id DESC OFFSET $offset ROWS FETCH NEXT $size ROWS ONLY", $params)->lay(0);
        return (object) ['rows' => $rows, 'total' => (int) $count];
    }

    public static function audit(PhienTruyVan $db, stdClass $principal, string $action, string $target, string|int $targetId, mixed $before, mixed $after, string $correlationId): void
    {
        $db->execute(
            'INSERT INTO AuditLog(actor_id,actor_kind,action,target_type,target_id,[before],[after],correlation_id) VALUES (?,?,?,?,?,?,?,?)',
            [$principal->accountId, ($principal->system ?? false) ? 'SYSTEM' : 'ACCOUNT', $action, $target, $targetId,
                TuongThich::dung($before) ? TuongThich::json($before) : null,
                TuongThich::dung($after) ? TuongThich::json($after) : null, $correlationId],
        );
    }

    public static function bangThamChieu(PhienTruyVan $db, string $table): MangGiaTri
    {
        self::table($table);
        return $db->execute(
            "SELECT OBJECT_NAME(f.parent_object_id) AS table_name,
                COL_NAME(f.parent_object_id,f.parent_column_id) AS column_name
            FROM sys.foreign_key_columns f
            WHERE OBJECT_SCHEMA_NAME(f.parent_object_id)=N'dbo' AND OBJECT_SCHEMA_NAME(f.referenced_object_id)=N'dbo'
                AND OBJECT_NAME(f.referenced_object_id)=? AND COL_NAME(f.referenced_object_id,f.referenced_column_id)=N'id'",
            [$table],
        )->lay(0);
    }

    public static function coThamChieu(PhienTruyVan $db, stdClass $reference, string $id, bool $lock = false): bool
    {
        $table = $reference->table_name;
        if (!preg_match('/^[A-Za-z_]+$/D', $table)) {
            throw new LogicException('Bảng tham chiếu trong metadata không hợp lệ.');
        }
        $column = self::field($reference->column_name);
        $hint = $lock ? ' WITH (HOLDLOCK,ROWLOCK)' : '';
        $query = "SELECT TOP (1) 1 AS present FROM dbo.[$table]$hint WHERE $column=?";
        return $db->execute($query, [$id])->lay(0)->lay(0) instanceof stdClass;
    }

    public static function ham(): stdClass
    {
        return (object) ['find' => self::find(...), 'one' => self::one(...), 'insert' => self::insert(...),
            'update' => self::update(...), 'page' => self::page(...), 'audit' => self::audit(...)];
    }
}
