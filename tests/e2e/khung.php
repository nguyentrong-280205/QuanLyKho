<?php
declare(strict_types=1);

/*
 * Khung kiểm thử WMS qua giao diện PHP trên quan_ly_kho_test.
 * - Chỉ chạy khi APP_ENV=test, DB_DATABASE=quan_ly_kho_test và bộ chặn KetNoi::kiemTraTest() qua.
 * - Không in giá trị bí mật. Kết quả ghi ngay sau mỗi ca vào docs/kiem_thu/ket_qua_lan_chay.json.
 */
require dirname(__DIR__, 2) . '/core/bootstrap.php';

use Kho\BaoMatPhien;
use Kho\CauHinh;
use Kho\KetNoi;
use Kho\YeuCau;

if (PHP_SAPI !== 'cli' || CauHinh::lay('APP_ENV') !== 'test' || CauHinh::lay('DB_DATABASE') !== 'quan_ly_kho_test') {
    throw new RuntimeException('Cần môi trường test đã xác minh.');
}
$db = KetNoi::pdo(); // Bộ chặn: đúng DB, đúng login warehouse_test_app, đúng marker, đúng endpoint.
$base = (string) getenv('WMS_TEST_HTTP');
$password = (string) getenv('WMS_TEST_PASSWORD');
if (!preg_match('~^http://localhost:[1-9][0-9]{3,4}/kho$~D', $base) || $base !== CauHinh::lay('APP_URL') || strlen($password) < 16) {
    throw new RuntimeException('Thiếu URL loopback hoặc mật khẩu fixture.');
}

final class ThieuDieuKien extends RuntimeException {}   // BLOCKED
final class CanXacNhan extends RuntimeException {}      // CẦN XÁC NHẬN
final class KhongDat extends RuntimeException {}        // FAIL

const VAI_TRO = [
    'board' => 'giamdoc01', 'customer' => 'khach01', 'manager' => 'quanlykho01', 'staff' => 'nguyentrong',
    'planner' => 'kehoach01', 'buyer' => 'muahang01', 'qc' => 'qc01', 'workshop' => 'xuong01', 'counter' => 'kiemke01',
    'council' => 'uc01.council', 'board2' => 'uc01.board', 'customer2' => 'uc01.customer', 'staff2' => 'uc01.staff',
    'planner2' => 'uc01.planner', 'qc2' => 'uc01.qc', 'manager2' => 'uc01.warehouse', 'buyer2' => 'uc01.purchasing',
];

/** Đặt lại mật khẩu/bộ đếm khóa của tài khoản fixture (quyết định 1.2). Không đổi status/role/scope. */
function datLaiMatKhau(PDO $db, string $password, array $logins): void
{
    static $hash = null;
    $hash ??= password_hash($password, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1]);
    $update = $db->prepare('UPDATE TaiKhoan SET password_hash=?, failed_attempt_count=0, failed_window_started_at=NULL, locked_until=NULL WHERE login=?');
    foreach ($logins as $login) {
        $update->execute([$hash, $login]);
    }
}
datLaiMatKhau($db, $password, [...array_values(VAI_TRO), 'uc01.workshop', 'uc01.customer2']);

final class Trang
{
    public function __construct(public int $status, public string $html, public array $headers) {}

    public function viTri(): ?string
    {
        foreach ($this->headers as $h) {
            if (preg_match('/^Location:\s*(.+)$/i', $h, $m)) return trim($m[1]);
        }
        return null;
    }

    public function canhBao(): string
    {
        return preg_match('~role="alert"[^>]*>(.*?)</(?:div|p)>~su', $this->html, $m) ? trim(strip_tags($m[1])) : '';
    }

    public function co(string $text): bool
    {
        return str_contains($this->html, $text);
    }

    /** Trả về [csrf, key] của biểu mẫu POST đầu tiên (hoặc biểu mẫu có action chứa $action). */
    public function bieuMau(?string $action = null): array
    {
        preg_match_all('~<form[^>]*method="post"[^>]*>(.*?)</form>~si', $this->html, $forms, PREG_SET_ORDER);
        foreach ($forms as $form) {
            if ($action !== null && !str_contains($form[0], $action)) continue;
            if (preg_match('/name="_csrf" value="([^"]+)"/', $form[1], $c) && preg_match('/name="_key" value="([^"]+)"/', $form[1], $k)) {
                return [$c[1], $k[1]];
            }
        }
        throw new KhongDat('Trang không có biểu mẫu POST có _csrf/_key' . ($action ? " ($action)" : '') . '. HTTP ' . $this->status);
    }

    /** Giá trị option của select theo tên. */
    public function luaChon(string $name): array
    {
        $pattern = '~<select[^>]*name="' . preg_quote(htmlspecialchars($name, ENT_QUOTES), '~') . '"[^>]*>(.*?)</select>~si';
        if (!preg_match($pattern, $this->html, $m)) return [];
        preg_match_all('~<option[^>]*value="([^"]*)"[^>]*>(.*?)</option>~si', $m[1], $o, PREG_SET_ORDER);
        $out = [];
        foreach ($o as $opt) {
            if ($opt[1] !== '') $out[html_entity_decode($opt[1])] = trim(html_entity_decode(strip_tags($opt[2])));
        }
        return $out;
    }
}

final class NguoiDungThu
{
    public array $cookies = [];
    public ?string $csrf = null;
    public ?stdClass $me = null;

    public function __construct(private readonly string $url, public readonly string $login = '') {}

    public function http(string $method, string $path, ?array $body = null, bool $json = false, array $more = []): array
    {
        $port = parse_url($this->url, PHP_URL_PORT);
        $headers = ['Accept: ' . ($json ? 'application/json' : 'text/html'), 'Host: localhost:' . $port];
        if ($this->cookies !== []) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(static fn ($n, $v) => "$n=$v", array_keys($this->cookies), $this->cookies));
        }
        if ($method !== 'GET') {
            $headers[] = 'Origin: http://localhost:' . $port;
            $headers[] = 'Content-Type: ' . ($json ? 'application/json' : 'application/x-www-form-urlencoded');
            if ($json && $this->csrf !== null) $headers[] = 'X-CSRF-Token: ' . $this->csrf;
            if ($json && !isset($more['Idempotency-Key'])) $more['Idempotency-Key'] = YeuCau::maNgauNhien();
        }
        foreach ($more as $n => $v) $headers[] = "$n: $v";
        $content = $body === null ? '' : ($json ? json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : http_build_query($body));
        $result = @file_get_contents(str_replace('localhost:', '127.0.0.1:', $this->url) . $path, false, stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $content, 'timeout' => 60,
            'ignore_errors' => true, 'follow_location' => 0,
        ]]));
        if ($result === false || !preg_match('/ (\d{3}) /', $http_response_header[0] ?? '', $status)) {
            throw new RuntimeException('Không đọc được HTTP response ' . $method . ' ' . $path);
        }
        foreach ($http_response_header as $h) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $h, $c)) {
                if ($c[2] === '' || stripos($h, 'Max-Age=0') !== false) unset($this->cookies[$c[1]]); else $this->cookies[$c[1]] = $c[2];
            }
        }
        $payload = $json && $result !== '' ? json_decode($result, false, 256) : null;
        return [(int) $status[1], $payload ?? $result, $http_response_header];
    }

    public function mo(string $path): Trang
    {
        [$s, $html, $h] = $this->http('GET', $path);
        return new Trang($s, (string) $html, $h);
    }

    /** Gửi HTML Form (application/x-www-form-urlencoded) như trình duyệt. */
    public function gui(string $path, array $fields): Trang
    {
        [$s, $html, $h] = $this->http('POST', $path, $fields);
        return new Trang($s, (string) $html, $h);
    }

    /** Mở trang biểu mẫu rồi gửi với _csrf/_key lấy từ chính form. */
    public function guiForm(string $path, array $fields, ?string $action = null): Trang
    {
        $page = $this->mo($path);
        if ($page->status !== 200) throw new KhongDat("Mở biểu mẫu $path trả HTTP {$page->status}.");
        [$csrf, $key] = $page->bieuMau($action);
        return $this->gui($path, ['_csrf' => $csrf, '_key' => $key] + $fields);
    }

    public function api(string $method, string $path, ?array $body = null, array $headers = []): array
    {
        return $this->http($method, '/api/v1' . $path, $body, true, $headers);
    }

    public function dangNhap(string $login, string $password): Trang
    {
        $form = $this->mo('/login');
        preg_match('/name="_csrf" value="([^"]+)"/', $form->html, $csrf) || throw new KhongDat('Thiếu CSRF ở trang đăng nhập.');
        $r = $this->gui('/login', ['_csrf' => $csrf[1], 'username' => $login, 'password' => $password]);
        if ($r->status === 303) {
            [$s, $me] = $this->api('GET', '/auth/me');
            if ($s === 200) {
                $this->csrf = $me->csrfToken;
                $this->me = $me;
            }
        }
        return $r;
    }

    public function co(string $permission): bool
    {
        return in_array($permission, $this->me->permissions ?? [], true);
    }
}

/* ---------------- Ghi kết quả ---------------- */
$reportName = getenv('WMS_TEST_REPORT') ?: '';
if ($reportName !== '' && !preg_match('/^[a-zA-Z0-9_-]+$/D', $reportName)) {
    throw new RuntimeException('Tên báo cáo kiểm thử không hợp lệ.');
}
$ketQuaFile = $reportName === ''
    ? KHO_ROOT . '/docs/kiem_thu/ket_qua_lan_chay.json'
    : KHO_ROOT . '/.artifacts/' . $reportName . '.json';
@mkdir(dirname($ketQuaFile), 0777, true);
$ketQua = is_file($ketQuaFile) ? json_decode((string) file_get_contents($ketQuaFile), true) : null;
$lanMoi = in_array('--lan-moi', $argv, true);
if (!is_array($ketQua) || $lanMoi) {
    $ketQua = ['lanChay' => 'T' . (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('md-His'),
        'batDau' => gmdate('c'), 'moiTruong' => 'PHP ' . PHP_VERSION . ' php -S loopback, ' . KetNoi::loai() . ' quan_ly_kho_test', 'ca' => []];
}
$luuKetQua = static function () use (&$ketQua, $ketQuaFile): void {
    $ketQua['capNhat'] = gmdate('c');
    file_put_contents($ketQuaFile . '.tmp', json_encode($ketQua, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    rename($ketQuaFile . '.tmp', $ketQuaFile);
};
$luuKetQua();
$chayLaiFail = in_array('--chay-lai-fail', $argv, true);
$chayLai = [];
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--chay-lai=')) $chayLai = explode(',', substr($arg, 11));
}
$tag = $ketQua['lanChay'] . '-';
$tagMa = strtoupper(str_replace('-', '', $ketQua['lanChay']));   // dùng cho mã không cho phép dấu '-'

/**
 * $case('UC01-T01', 'Form', fn () => 'kết quả thực tế', 'ghi chú')
 * - Trả chuỗi kết quả thực tế khi đạt; ném KhongDat (FAIL), ThieuDieuKien (BLOCKED), CanXacNhan (CẦN XÁC NHẬN).
 */
$case = static function (string $id, string $cach, callable $test, string $ghiChu = '') use (&$ketQua, $luuKetQua, $chayLaiFail, $chayLai): void {
    $cu = $ketQua['ca'][$id] ?? null;
    if ($cu !== null && !($chayLaiFail && $cu['trangThai'] === 'FAIL') && !in_array($id, $chayLai, true)) {
        echo $id, ' (đã có) ', $cu['trangThai'], PHP_EOL;
        return;
    }
    $batDau = microtime(true);
    $extra = [];
    try {
        $thucTe = (string) $test();
        $trangThai = 'PASS';
    } catch (ThieuDieuKien $e) {
        [$trangThai, $thucTe] = ['BLOCKED', $e->getMessage()];
    } catch (CanXacNhan $e) {
        [$trangThai, $thucTe] = ['CẦN XÁC NHẬN', $e->getMessage()];
    } catch (KhongDat $e) {
        [$trangThai, $thucTe] = ['FAIL', $e->getMessage()];
    } catch (Throwable $e) {
        [$trangThai, $thucTe] = ['FAIL', 'Lỗi khi chạy ca: ' . get_class($e) . ': ' . $e->getMessage()];
    }
    $ban = [
        'trangThai' => $trangThai, 'thucTe' => mb_substr($thucTe, 0, 2000), 'cach' => $cach, 'ghiChu' => $ghiChu,
        'thoiDiem' => gmdate('c'), 'giay' => round(microtime(true) - $batDau, 2),
    ];
    if ($cu !== null) {
        $ban['lanTruoc'] = ['trangThai' => $cu['trangThai'], 'thucTe' => $cu['thucTe'], 'thoiDiem' => $cu['thoiDiem']];
    }
    $ketQua['ca'][$id] = $ban;
    $luuKetQua();
    echo $id, ' ', $trangThai, ' ', mb_substr(preg_replace('/\s+/', ' ', $thucTe), 0, 220), PHP_EOL;
};

$dat = static function (bool $ok, string $message): void {
    if (!$ok) throw new KhongDat($message);
};
$http = static function (array|Trang $r, int ...$allowed): mixed {
    $s = $r instanceof Trang ? $r->status : $r[0];
    if (!in_array($s, $allowed, true)) {
        $detail = $r instanceof Trang ? $r->canhBao() : (is_object($r[1]) ? ($r[1]->error->code ?? '') . ' ' . ($r[1]->error->message ?? '') : '');
        throw new KhongDat('HTTP ' . $s . ' thay vì ' . implode('/', $allowed) . ($detail !== '' ? ' — ' . $detail : ''));
    }
    return $r instanceof Trang ? $r : $r[1];
};
$client = static fn (string $login = '') => new NguoiDungThu($base, $login);
$people = [];
$nguoi = static function (string $role) use (&$people, $client, $password): NguoiDungThu {
    if (!isset($people[$role])) {
        $u = $client(VAI_TRO[$role]);
        $r = $u->dangNhap(VAI_TRO[$role], $password);
        if ($r->status !== 303) throw new ThieuDieuKien('Không đăng nhập được fixture ' . VAI_TRO[$role] . ' (HTTP ' . $r->status . ').');
        $people[$role] = $u;
    }
    return $people[$role];
};
$day = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
$with = static fn (string $path, array $query): string => $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
$mot = static function (string $sql, array $args = []) use ($db): mixed {
    $q = Kho\PhienTruyVan::chuanBi($db, $sql);
    $q->execute($args);
    $v = $q->fetch();
    $q->closeCursor();
    return $v;
};
$nhieu = static function (string $sql, array $args = []) use ($db): array {
    $q = Kho\PhienTruyVan::chuanBi($db, $sql);
    $q->execute($args);
    return $q->fetchAll();
};
$rows = static fn (array $r): array => is_object($r[1]) && isset($r[1]->data) && is_array($r[1]->data) ? $r[1]->data : (array) $r[1];
$ghiDuLieuThu = static function (string $mo) use (&$ketQua, $luuKetQua): void {
    $ketQua['duLieuThu'][] = $mo;
    $ketQua['duLieuThu'] = array_values(array_unique($ketQua['duLieuThu']));
    $luuKetQua();
};
/**
 * Tạo (hoặc dùng lại trong lượt) một tài khoản fixture trong quan_ly_kho_test.
 * $quyen: mã vai trò có sẵn (string) hoặc danh sách mã quyền (array) để tạo vai trò riêng của lượt chạy.
 */
$fixture = static function (string $hauTo, string|array $quyen, array $kho = [], array $xuong = [], ?string $khach = null, string $trangThai = 'ACTIVE')
    use ($db, &$ketQua, $luuKetQua, $tagMa, $password, $ghiDuLieuThu): string {
    $tag = $tagMa;
    $login = strtolower($tagMa . '.' . $hauTo);
    if (isset($ketQua['fixture'][$login])) {
        return $login;
    }
    $hash = password_hash($password, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1]);
    KetNoi::giaoDich(static function (PDO $pdo) use ($quyen, $kho, $xuong, $khach, $trangThai, $login, $hash, $tag, $hauTo): void {
        if (is_string($quyen)) {
            $q = $pdo->prepare('SELECT id FROM VaiTroQuyen WHERE code=?');
            $q->execute([$quyen]);
            $role = $q->fetchColumn();
            $q->closeCursor();
            if ($role === false) throw new RuntimeException('Không có vai trò ' . $quyen);
        } else {
            $role = Kho\PhienTruyVan::them($pdo, 'INSERT INTO VaiTroQuyen(code,name) OUTPUT INSERTED.id AS id VALUES (?,?)',
                [strtoupper($tag . $hauTo), 'Vai trò kiểm thử ' . $hauTo]);
            $link = $pdo->prepare('INSERT INTO VaiTro_Quyen(role_id,permission_id) SELECT ?, id FROM Quyen WHERE code=?');
            foreach ($quyen as $code) $link->execute([$role, $code]);
        }
        $customer = null;
        if ($khach === 'moi') {
            $customer = Kho\PhienTruyVan::them($pdo, 'INSERT INTO KhachHang(code,name,address,phone,updated_at) OUTPUT INSERTED.id AS id VALUES (?,?,?,?,SYSUTCDATETIME())',
                [strtoupper($tag . $hauTo), 'Khách kiểm thử ' . $hauTo, 'Địa chỉ kiểm thử ' . $hauTo, '0900000099']);
        } elseif ($khach !== null) {
            $customer = $khach;
        }
        $account = Kho\PhienTruyVan::them($pdo,
            'INSERT INTO TaiKhoan(code,login,password_hash,display_name,role_id,customer_id,status,updated_at) OUTPUT INSERTED.id AS id VALUES (?,?,?,?,?,?,?,SYSUTCDATETIME())',
            [strtoupper($tag . $hauTo), $login, $hash, 'Kiểm thử ' . $hauTo, $role, $customer, $trangThai]);
        $k = $pdo->prepare('INSERT INTO TaiKhoan_Kho(account_id,warehouse_id) VALUES (?,?)');
        foreach ($kho as $w) $k->execute([$account, $w]);
        $x = $pdo->prepare('INSERT INTO TaiKhoan_Xuong(account_id,workshop_id) VALUES (?,?)');
        foreach ($xuong as $w) $x->execute([$account, $w]);
    });
    $ketQua['fixture'][$login] = ['quyen' => $quyen, 'kho' => $kho, 'xuong' => $xuong, 'khach' => $khach, 'trangThai' => $trangThai];
    $luuKetQua();
    $ghiDuLieuThu('Tài khoản ' . $login . ' (' . (is_string($quyen) ? 'vai trò ' . $quyen : 'vai trò riêng: ' . implode(', ', $quyen))
        . ($kho ? '; kho ' . implode(',', $kho) : '') . ($xuong ? '; xưởng ' . implode(',', $xuong) : '')
        . ($khach ? '; khách ' . $khach : '') . ($trangThai !== 'ACTIVE' ? '; ' . $trangThai : '') . ')');
    return $login;
};
$dangNhapFixture = static function (string $login) use ($client, $password): NguoiDungThu {
    $u = $client($login);
    $r = $u->dangNhap($login, $password);
    if ($r->status !== 303) throw new ThieuDieuKien('Không đăng nhập được fixture ' . $login . ' (HTTP ' . $r->status . ').');
    return $u;
};

/** Nhớ ID dữ liệu dựng của lượt chạy để ca phụ thuộc chạy tiếp được sau khi bị ngắt. */
$nho = static function (string $key, ?string $id) use (&$ketQua, $luuKetQua): void {
    if ($id !== null) {
        $ketQua['bien'][$key] = $id;
        $luuKetQua();
    }
};
$nhoLai = static function (string $key) use (&$ketQua): ?string {
    return $ketQua['bien'][$key] ?? null;
};

$nhom = 0;
foreach ($argv as $arg) {
    if (preg_match('/^--nhom=(\d)$/', $arg, $m)) $nhom = (int) $m[1];
}
