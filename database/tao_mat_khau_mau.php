<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
if (!defined('PASSWORD_ARGON2ID')) {
    fwrite(STDERR, "Cần chạy PHP CLI có hỗ trợ Argon2id.\n");
    exit(1);
}

$test = ($argv[1] ?? null) === '--test';
if ($argc > 2 || ($argc === 2 && !$test)) {
    fwrite(STDERR, "Dùng: php database/tao_mat_khau_mau.php [--test]\n");
    exit(2);
}
$relative = $test ? '.artifacts/test-php' : '.artifacts/demo-php';
$directory = dirname(__DIR__) . '/' . $relative;
if (file_exists($directory)) {
    fwrite(STDERR, "Bộ tệp đã có trong $relative.\n");
    exit(1);
}

try {
    $password = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    $hash = password_hash($password, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1]);
    $fixture = file_get_contents(__DIR__ . '/du_lieu_mau.sql');
    if ($fixture === false || !mkdir($directory, 0700, true)) {
        throw new RuntimeException();
    }
    if ($test) {
        $fixture = str_replace('quan_ly_kho_demo', 'quan_ly_kho_test', $fixture);
        $fixture = str_replace(
            "    SET `da_khoa` =",
            "    IF NOT EXISTS (SELECT 1 FROM `_warehouse_environment` WHERE id=1 AND environment='test') THEN\n"
                . "        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Missing isolated test marker';\n"
                . "    END IF;\n\n    SET `da_khoa` =",
            $fixture,
            $matches,
        );
        if ($matches !== 1) {
            throw new RuntimeException();
        }
    }
    $sql = "SET @demo_hash = '$hash';\n" . $fixture;
    $guide = "# Tài khoản demo PHP cục bộ\n\n"
        . "Dùng một trong các tên đăng nhập `demo.customer`, `demo.planner`, `demo.purchasing`, `demo.board`, `demo.warehouse`, "
        . "`demo.staff`, `demo.qc`, `demo.workshop`, `demo.council` hoặc `demo.council2`.\n\n"
        . "Dùng mật khẩu `$password` cho bộ dữ liệu mẫu.\n";
    foreach (['nap_mau.sql' => $sql, 'dang_nhap.local.md' => $guide] as $name => $text) {
        $file = fopen($directory . '/' . $name, 'xb');
        try {
            if (fwrite($file, $text) !== strlen($text)) {
                throw new RuntimeException();
            }
        } finally {
            fclose($file);
        }
    }
    echo "Tệp SQL và hướng dẫn đăng nhập riêng đã tạo tại $relative.\n";
} catch (Throwable) {
    fwrite(STDERR, "Không tạo đủ bộ tệp mẫu. Kiểm tra quyền ghi $relative.\n");
    exit(1);
}
