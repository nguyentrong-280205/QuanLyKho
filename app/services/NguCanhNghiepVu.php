<?php
declare(strict_types=1);

namespace Kho;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use stdClass;

final class NguCanhNghiepVu
{
    public static function fail(int $status, string $code, string $message): never
    {
        throw new LoiHttp($status, $code, $message);
    }

    public static function requireRow(mixed $row): stdClass
    {
        if (!$row instanceof stdClass) {
            self::fail(404, 'NOT_FOUND', 'Không tìm thấy dữ liệu trong phạm vi truy cập.');
        }
        return $row;
    }

    private static function expectVersion(stdClass $row, mixed $version): void
    {
        if (!is_int($version) || (int) $row->version !== $version) {
            self::fail(409, 'STALE_VERSION', 'Dữ liệu đã thay đổi. Hãy tải lại.');
        }
    }

    private static function expectState(stdClass $row, MangGiaTri $states): void
    {
        if (!$states->includes($row->status)) {
            self::fail(409, 'INVALID_STATE', 'Trạng thái chứng từ không cho phép thao tác này.');
        }
    }

    public static function scope(stdClass $principal, string|int $warehouseId): void
    {
        if (!in_array((string) $warehouseId, TuongThich::phanTu($principal->warehouseIds), true)) {
            self::fail(403, 'SCOPE_FORBIDDEN', 'Không được cấp phạm vi kho này.');
        }
    }

    private static function canonical(mixed $value): string
    {
        if ($value instanceof MangGiaTri) {
            return '[' . implode(',', array_map(self::canonical(...), $value->phanTu())) . ']';
        }
        if ($value instanceof stdClass) {
            $parts = [];
            $fields = get_object_vars($value);
            ksort($fields, SORT_STRING);
            foreach ($fields as $key => $child) {
                $parts[] = TuongThich::json((string) $key) . ':' . self::canonical($child);
            }
            return '{' . implode(',', $parts) . '}';
        }
        return $value === GiaTri::Thieu ? 'undefined' : TuongThich::json($value);
    }

    public static function ghi(stdClass $request, string $operation, callable $callback, int $status = 200): stdClass
    {
        $key = $request->key;
        if (!is_string($key) || !BaoMatPhien::khoaIdempotencyHopLe($key)) {
            self::fail(422, 'IDEMPOTENCY_KEY_REQUIRED', 'Cần Idempotency-Key (1–128 ký tự).');
        }
        $hash = hash('sha256', self::canonical((object) ['params' => $request->params, 'body' => $request->body]));
        return KetNoi::giaoDich(static function (PDO $pdo) use ($request, $operation, $callback, $status, $key, $hash): stdClass {
            $principal = $request->principal;
            $db = new PhienTruyVan($pdo);
            $actor = self::requireRow($db->execute(
                'SELECT id,status,role_id,customer_id FROM TaiKhoan WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE id=?', [$principal->accountId]
            )->lay(0)->lay(0));
            $role = $db->execute('SELECT status FROM VaiTroQuyen WITH (HOLDLOCK,ROWLOCK) WHERE id=?', [$actor->role_id])->lay(0)->lay(0);
            if ($actor->status !== 'ACTIVE' || ($role->status ?? null) !== 'ACTIVE') {
                self::fail(401, 'ACCOUNT_LOCKED', 'Tài khoản không khả dụng.');
            }
            $permissions = NguoiDung::quyen($pdo, $actor->role_id);
            if (!array_intersect(TuongThich::phanTu($request->permissions), $permissions)) {
                self::fail(403, 'FORBIDDEN', 'Quyền hiện hành không cho phép thao tác.');
            }
            $scopes = NguoiDung::phamVi($pdo, $actor->id);
            $request->principal = (object) [
                ...get_object_vars($principal),
                'permissions' => TuongThich::mang($permissions),
                'customerId' => $actor->customer_id === null ? null : (string) $actor->customer_id,
                'warehouseIds' => TuongThich::mang($scopes['warehouseIds']),
                'workshopIds' => TuongThich::mang($scopes['workshopIds']),
            ];
            $previous = $db->execute(
                'SELECT request_hash,response,response_code FROM IdempotencyRequest WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE account_id=? AND operation=? AND [key]=?',
                [$actor->id, $operation, $key]
            )->lay(0)->lay(0);
            if ($previous instanceof stdClass) {
                if (!hash_equals($previous->request_hash, $hash)) {
                    self::fail(409, 'IDEMPOTENCY_CONFLICT', 'Mã yêu cầu đã dùng cho nội dung khác.');
                }
                return (object) ['status' => (int) $previous->response_code, 'body' => $previous->response];
            }
            $body = $callback($db);
            $db->execute(
                "INSERT INTO IdempotencyRequest(account_id,operation,[key],request_hash,response,response_code,expires_at)
                VALUES (?,?,?,?,?,?, '9999-12-31 23:59:59.999')",
                [$actor->id, $operation, $key, $hash, TuongThich::json($body), $status]
            );
            return (object) ['status' => $status, 'body' => $body];
        }, true);
    }

    public static function businessDate(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    }

    public static function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.v');
    }

    public static function ham(): stdClass
    {
        return (object) [
            'fail' => self::fail(...), 'requireRow' => self::requireRow(...), 'expectVersion' => self::expectVersion(...),
            'expectState' => self::expectState(...), 'scope' => self::scope(...), 'businessDate' => self::businessDate(...),
            'now' => self::now(...),
            'createBusinessContext' => static fn () => (object) [
                'read' => static fn (callable $callback) => $callback(new PhienTruyVan(KetNoi::pdo())),
                'write' => self::ghi(...),
            ],
        ];
    }
}
