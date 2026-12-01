<?php
declare(strict_types=1);

use Kho\CauHinh;
use Kho\KetNoi;
use Kho\PhienTruyVan;

require dirname(__DIR__) . '/core/bootstrap.php';

if (PHP_SAPI !== 'cli' || CauHinh::lay('APP_ENV') !== 'test' || KetNoi::loai() !== 'mysql') {
    throw new RuntimeException('Chỉ chạy trên MySQL test đã xác minh.');
}
$pdo = KetNoi::pdo();
$selected = static function (PDO $pdo, string $id): array {
    $stmt = PhienTruyVan::chuanBi($pdo, 'SELECT qty_on_hand,qty_reserved FROM TonKho WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE id=?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: throw new RuntimeException('Không tìm thấy tồn kho test.');
};

if (($argv[1] ?? '') === '--worker') {
    $id = $argv[2] ?? '';
    if (!ctype_digit($id)) {
        exit(2);
    }
    $pdo->exec('SET SESSION innodb_lock_wait_timeout=1');
    try {
        KetNoi::giaoDich(static fn (PDO $db) => $selected($db, $id), true);
        echo "UNEXPECTED\n";
        exit(3);
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1205) {
            throw $error;
        }
        echo "LOCK_TIMEOUT\n";
    }
    echo json_encode($selected($pdo, $id), JSON_THROW_ON_ERROR) . PHP_EOL;
    exit;
}

$id = (string) $pdo->query('SELECT id FROM TonKho WHERE qty_on_hand>qty_reserved ORDER BY id LIMIT 1')->fetchColumn();
if ($id === '') {
    throw new RuntimeException('Thiếu tồn kho fixture.');
}
$before = $selected($pdo, $id);
$pdo->beginTransaction();
$worker = null;
$pipes = [];
try {
    $selected($pdo, $id);
    $update = $pdo->prepare('UPDATE TonKho SET qty_on_hand=qty_on_hand+1 WHERE id=?');
    $update->execute([$id]);
    $worker = proc_open([PHP_BINARY, __FILE__, '--worker', $id], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($worker) || trim((string) fgets($pipes[1])) !== 'LOCK_TIMEOUT') {
        throw new RuntimeException('Hai kết nối không tranh chấp khóa như dự kiến.');
    }
    $pdo->rollBack();
    $after = json_decode((string) fgets($pipes[1]), true, 32, JSON_THROW_ON_ERROR);
    if ($after !== $before) {
        throw new RuntimeException('Rollback không trả lại số lượng tồn và giữ ban đầu.');
    }
    echo "PASS khóa dòng TonKho chặn kết nối thứ hai và rollback giữ nguyên tồn/giữ.\n";
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($pipes as $pipe) {
        fclose($pipe);
    }
    if (is_resource($worker)) {
        proc_close($worker);
    }
}
