<?php
declare(strict_types=1);

namespace Kho;

use Closure;
use PDO;
use stdClass;

final class NguoiDung
{
    private Closure $dongHo;

    public function __construct(?Closure $dongHo = null)
    {
        $this->dongHo = $dongHo ?? static fn(): int => (int) floor(microtime(true) * 1000);
    }

    /** @return array{token: string, session: stdClass} */
    public function login(string $taiKhoan, string $matKhau, ?string $phienCu, string $maTruyVet): array
    {
        $ketQua = KetNoi::giaoDich(function (PDO $db) use ($taiKhoan, $matKhau, $phienCu, $maTruyVet): array {
            $goiY = self::motDong($db, 'SELECT id FROM TaiKhoan WHERE login=?', [$taiKhoan]);
            $phien = BaoMatPhien::maHopLe($phienCu) ? $this->phien($db, $phienCu) : null;
            $ids = array_values(array_unique(array_filter([$goiY['id'] ?? null, $phien['account_id'] ?? null])));
            usort($ids, static fn(string $a, string $b): int => strlen($a) <=> strlen($b) ?: strcmp($a, $b));
            $cacTaiKhoan = [];
            // Login, renew and logout acquire account, role then session locks.
            foreach ($ids as $id) {
                $cacTaiKhoan[$id] = $this->taiKhoan($db, (string) $id);
            }
            $a = $cacTaiKhoan[$goiY['id'] ?? ''] ?? null;
            $hienTai = ($this->dongHo)();
            if ($a === null || $a['login'] !== $taiKhoan) {
                MatKhau::khop(null, $matKhau);
                return ['loi' => $this->dangNhapThatBai()];
            }

            $r = $this->vaiTro($db, (string) $a['role_id']);
            if (
                $a['status'] !== 'ACTIVE'
                || ($r['status'] ?? null) !== 'ACTIVE'
                || (
                    BaoMatPhien::doDai($matKhau) < 12
                    && $a['code'] !== BaoMatPhien::maTaiKhoanMau($taiKhoan)
                )
            ) {
                return ['loi' => $this->dangNhapThatBai()];
            }

            if ($a['locked_until'] !== null && BaoMatPhien::msTuDb($a['locked_until']) > $hienTai) {
                return ['loi' => $this->khoaTam(BaoMatPhien::msTuDb($a['locked_until']), $hienTai)];
            }
            if (!MatKhau::khop($a['password_hash'], $matKhau)) {
                return ['loi' => $this->luuThatBai($db, $a, $hienTai)];
            }

            $ngayGio = BaoMatPhien::thoiGianDb($hienTai);
            if ($phien !== null) {
                $phienDangKhoa = $this->phien($db, $phienCu, true);
                if ($phienDangKhoa !== null && $phienDangKhoa['revoked_at'] === null) {
                    $this->thuHoi($db, (string) $phienDangKhoa['id'], $ngayGio);
                }
            }

            $this->capNhatSoLanThatBai($db, (string) $a['id'], 0, null, null, $ngayGio);
            $maPhien = BaoMatPhien::taoMa();
            $csrf = BaoMatPhien::csrf($maPhien);
            $hanTuyetDoi = $hienTai + BaoMatPhien::HET_HAN_TUYET_DOI;
            $hanRanh = $hienTai + BaoMatPhien::HET_HAN_RANH;
            $idPhien = PhienTruyVan::them(
                $db,
                'INSERT INTO PhienDangNhap(account_id,token_hash,csrf_hash,created_at,last_seen_at,idle_expires_at,absolute_expires_at)
                 OUTPUT INSERTED.id AS id VALUES (?,?,?,?,?,?,?)',
                [
                    $a['id'],
                    BaoMatPhien::bam($maPhien),
                    BaoMatPhien::bam($csrf),
                    $ngayGio,
                    $ngayGio,
                    BaoMatPhien::thoiGianDb($hanRanh),
                    BaoMatPhien::thoiGianDb($hanTuyetDoi),
                ],
            );
            $this->ghiNhatKy($db, (string) $a['id'], 'auth.login', $idPhien, $maTruyVet);

            return [
                'token' => $maPhien,
                'session' => $this->chuThe($db, $a, $r, $csrf, $hanRanh, $hanTuyetDoi),
            ];
        });

        // A rejected password commits only the failure counter before returning its HTTP error.
        if (isset($ketQua['loi'])) {
            throw $ketQua['loi'];
        }
        return $ketQua;
    }

    public function me(?string $maPhien, bool $ghiHoatDong = true): stdClass
    {
        if (!BaoMatPhien::maHopLe($maPhien)) {
            throw $this->phienHetHan();
        }
        return KetNoi::giaoDich(function (PDO $db) use ($maPhien, $ghiHoatDong): stdClass {
            [$a, $r, $s, $hienTai, $csrf] = $this->xetPhien($db, $maPhien);
            $hanTuyetDoi = BaoMatPhien::msTuDb($s['absolute_expires_at']);
            if (!$ghiHoatDong) {
                return $this->chuThe($db, $a, $r, $csrf, BaoMatPhien::msTuDb($s['idle_expires_at']), $hanTuyetDoi);
            }
            $hanRanh = min($hienTai + BaoMatPhien::HET_HAN_RANH, $hanTuyetDoi);
            self::chay(
                $db,
                'UPDATE PhienDangNhap SET last_seen_at=?,idle_expires_at=? WHERE id=?',
                [BaoMatPhien::thoiGianDb($hienTai), BaoMatPhien::thoiGianDb($hanRanh), $s['id']],
            );
            return $this->chuThe($db, $a, $r, $csrf, $hanRanh, $hanTuyetDoi);
        });
    }

    public function logout(?string $maPhien, ?string $csrf, ?string $khoa, string $maTruyVet): void
    {
        if (!BaoMatPhien::maHopLe($maPhien)) {
            throw $this->phienHetHan();
        }
        KetNoi::giaoDich(function (PDO $db) use ($maPhien, $csrf, $khoa, $maTruyVet): void {
            [$a, , $s, $hienTai] = $this->xetPhien($db, $maPhien);
            if (!BaoMatPhien::csrfHopLe($csrf) || !hash_equals($s['csrf_hash'], BaoMatPhien::bam($csrf))) {
                throw new LoiHttp(403, 'CSRF_INVALID', 'Invalid CSRF token');
            }
            if (!BaoMatPhien::khoaIdempotencyHopLe($khoa)) {
                throw new LoiHttp(422, 'IDEMPOTENCY_KEY_REQUIRED', 'Idempotency-Key required (1–128 characters)');
            }

            $accountId = (string) $a['id'];
            $sessionId = (string) $s['id'];
            $hash = BaoMatPhien::bam("auth.logout\0" . $accountId . "\0" . $sessionId);
            $daLuu = self::motDong(
                $db,
                'SELECT request_hash FROM IdempotencyRequest WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE account_id=? AND operation=? AND [key]=?',
                [$accountId, 'auth.logout', $khoa],
            );
            if ($daLuu !== null && !hash_equals($daLuu['request_hash'], $hash)) {
                throw new LoiHttp(409, 'IDEMPOTENCY_CONFLICT', 'Idempotency key already used for another session');
            }
            $ngayGio = BaoMatPhien::thoiGianDb($hienTai);
            if ($daLuu === null) {
                self::chay(
                    $db,
                    'INSERT INTO IdempotencyRequest(account_id,operation,[key],request_hash,response_code,created_at,expires_at) VALUES (?,?,?,?,?,?,?)',
                    [$accountId, 'auth.logout', $khoa, $hash, 204, $ngayGio, $s['absolute_expires_at']],
                );
            }
            $this->thuHoi($db, $sessionId, $ngayGio);
            $this->ghiNhatKy($db, $accountId, 'auth.logout', $sessionId, $maTruyVet);
        });
    }

    private function xetPhien(PDO $db, string $maPhien): array
    {
        $goiY = $this->phien($db, $maPhien);
        if ($goiY === null) {
            throw $this->phienHetHan();
        }

        $a = $this->taiKhoan($db, (string) $goiY['account_id']);
        $r = $a !== null ? $this->vaiTro($db, (string) $a['role_id']) : null;
        $s = $this->phien($db, $maPhien, true);
        $hienTai = ($this->dongHo)();
        if (
            ($a['status'] ?? null) !== 'ACTIVE'
            || ($r['status'] ?? null) !== 'ACTIVE'
            || $s === null
            || (string) $s['account_id'] !== (string) $a['id']
            || $s['revoked_at'] !== null
            || $hienTai >= BaoMatPhien::msTuDb($s['idle_expires_at'])
            || $hienTai >= BaoMatPhien::msTuDb($s['absolute_expires_at'])
        ) {
            throw $this->phienHetHan();
        }

        $csrf = BaoMatPhien::csrf($maPhien);
        if (!hash_equals($s['csrf_hash'], BaoMatPhien::bam($csrf))) {
            throw $this->phienHetHan();
        }
        return [$a, $r, $s, $hienTai, $csrf];
    }

    private function chuThe(PDO $db, array $a, array $r, string $csrf, int $hanRanh, int $hanTuyetDoi): stdClass
    {
        return (object) [
            'accountId' => (string) $a['id'],
            'displayName' => $a['display_name'],
            'role' => $r['name'],
            'permissions' => self::quyen($db, (string) $a['role_id']),
            'customerId' => $a['customer_id'] === null ? null : (string) $a['customer_id'],
            ...self::phamVi($db, (string) $a['id']),
            'csrfToken' => $csrf,
            'idleExpiresAt' => BaoMatPhien::thoiGianJson($hanRanh),
            'absoluteExpiresAt' => BaoMatPhien::thoiGianJson($hanTuyetDoi),
        ];
    }

    public static function quyen(PDO $db, string $roleId): array
    {
        $query = PhienTruyVan::chuanBi(
            $db,
            'SELECT q.code FROM Quyen q WITH (HOLDLOCK,ROWLOCK)
             JOIN VaiTro_Quyen v WITH (HOLDLOCK,ROWLOCK) ON v.permission_id=q.id WHERE v.role_id=? ORDER BY q.code',
        );
        $query->execute([$roleId]);
        return $query->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function phamVi(PDO $db, string $accountId): array
    {
        $kho = PhienTruyVan::chuanBi($db, 'SELECT warehouse_id FROM TaiKhoan_Kho WITH (HOLDLOCK,ROWLOCK) WHERE account_id=? ORDER BY warehouse_id');
        $kho->execute([$accountId]);
        $warehouseIds = $kho->fetchAll(PDO::FETCH_COLUMN);
        $xuong = PhienTruyVan::chuanBi($db, 'SELECT workshop_id FROM TaiKhoan_Xuong WITH (HOLDLOCK,ROWLOCK) WHERE account_id=? ORDER BY workshop_id');
        $xuong->execute([$accountId]);
        return [
            'warehouseIds' => array_map('strval', $warehouseIds),
            'workshopIds' => array_map('strval', $xuong->fetchAll(PDO::FETCH_COLUMN)),
        ];
    }

    private function taiKhoan(PDO $db, string $id): ?array
    {
        return self::motDong($db, 'SELECT * FROM TaiKhoan WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE id=?', [$id]);
    }

    private function vaiTro(PDO $db, string $id): ?array
    {
        return self::motDong($db, 'SELECT name,status FROM VaiTroQuyen WITH (HOLDLOCK,ROWLOCK) WHERE id=?', [$id]);
    }

    private function phien(PDO $db, string $maPhien, bool $khoa = false): ?array
    {
        return self::motDong(
            $db,
            'SELECT * FROM PhienDangNhap' . ($khoa ? ' WITH (UPDLOCK,HOLDLOCK,ROWLOCK)' : '') . ' WHERE token_hash=?',
            [BaoMatPhien::bam($maPhien)],
        );
    }

    private function luuThatBai(PDO $db, array $a, int $hienTai): LoiHttp
    {
        $tuLuc = $a['failed_window_started_at'];
        $cungCuaSo = $tuLuc !== null && $hienTai - BaoMatPhien::msTuDb($tuLuc) < BaoMatPhien::CUA_SO_THAT_BAI;
        $soLan = $cungCuaSo ? (int) $a['failed_attempt_count'] + 1 : 1;
        $khoaDen = $soLan >= BaoMatPhien::SO_LAN_THAT_BAI ? $hienTai + BaoMatPhien::THOI_GIAN_KHOA : null;
        $ngayGio = BaoMatPhien::thoiGianDb($hienTai);
        $this->capNhatSoLanThatBai(
            $db,
            (string) $a['id'],
            $soLan,
            $cungCuaSo ? $tuLuc : $ngayGio,
            $khoaDen === null ? null : BaoMatPhien::thoiGianDb($khoaDen),
            $ngayGio,
        );
        return $khoaDen === null ? $this->dangNhapThatBai() : $this->khoaTam($khoaDen, $hienTai);
    }

    private function capNhatSoLanThatBai(
        PDO $db,
        string $id,
        int $soLan,
        ?string $tuLuc,
        ?string $khoaDen,
        string $ngayGio,
    ): void {
        self::chay(
            $db,
            'UPDATE TaiKhoan SET failed_attempt_count=?,failed_window_started_at=?,locked_until=?,updated_at=?,version=version+1 WHERE id=?',
            [$soLan, $tuLuc, $khoaDen, $ngayGio, $id],
        );
    }

    private function thuHoi(PDO $db, string $id, string $ngayGio): void
    {
        self::chay($db, 'UPDATE PhienDangNhap SET revoked_at=? WHERE id=? AND revoked_at IS NULL', [$ngayGio, $id]);
    }

    private function ghiNhatKy(PDO $db, string $actorId, string $hanhDong, string $id, string $maTruyVet): void
    {
        self::chay(
            $db,
            'INSERT INTO AuditLog(actor_id,action,target_type,target_id,correlation_id) VALUES (?,?,?,?,?)',
            [$actorId, $hanhDong, 'PhienDangNhap', $id, $maTruyVet],
        );
    }

    private static function motDong(PDO $db, string $sql, array $thamSo): ?array
    {
        $query = PhienTruyVan::chuanBi($db, $sql);
        $query->execute($thamSo);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        $query->closeCursor();
        return $row === false ? null : $row;
    }

    private static function chay(PDO $db, string $sql, array $thamSo): void
    {
        PhienTruyVan::chuanBi($db, $sql)->execute($thamSo);
    }

    private function dangNhapThatBai(): LoiHttp
    {
        return new LoiHttp(
            401,
            'AUTHENTICATION_FAILED',
            'Tên đăng nhập hoặc mật khẩu không hợp lệ, hoặc tài khoản không khả dụng.',
        );
    }

    private function phienHetHan(): LoiHttp
    {
        return new LoiHttp(401, 'SESSION_INVALID', 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn.');
    }

    private function khoaTam(int $khoaDen, int $hienTai): LoiHttp
    {
        return new LoiHttp(
            429,
            'LOGIN_TEMPORARILY_LOCKED',
            'Đăng nhập tạm khóa. Vui lòng thử lại sau.',
            ['retryAfter' => max(1, (int) ceil(($khoaDen - $hienTai) / 1000))],
        );
    }
}
