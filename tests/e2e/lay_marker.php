<?php
declare(strict_types=1);

/*
 * Lấy TEST_INSTANCE_ID bằng một câu SELECT chỉ đọc trên quan_ly_kho_test và ghi vào .env.test.
 * Chỉ dùng biến trong môi trường tiến trình (do chay_kiem_thu.ps1 nạp từ .env.test). Không in giá trị.
 * Không dùng KetNoi::pdo() vì bộ chặn test cần chính TEST_INSTANCE_ID này; thay vào đó tự xác minh
 * đúng database quan_ly_kho_test và đúng login warehouse_test_app trước khi đọc.
 */
$envFile = $argv[1] ?? '';
$instance = (string) getenv('DB_SQLSERVER_INSTANCE');
$mysql = getenv('DB_DRIVER') === 'mysql';
$host = (string) getenv('DB_HOST');
$port = (string) getenv('DB_PORT');
$validEndpoint = $mysql
    ? preg_match('/^[A-Za-z0-9_.:-]+$/D', $host) && ctype_digit($port) && (int) $port >= 1 && (int) $port <= 65535
    : preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $instance);
$database = (string) getenv('DB_DATABASE');
$user = (string) getenv('DB_USERNAME');
$password = (string) getenv('DB_PASSWORD');
if ($database !== 'quan_ly_kho_test' || $user !== 'warehouse_test_app' || !$validEndpoint || !is_file($envFile)) {
    fwrite(STDERR, "Cấu hình không phải quan_ly_kho_test / warehouse_test_app.\n");
    exit(2);
}
try {
    $dsn = $mysql
        ? "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4"
        : "sqlsrv:Server=lpc:.\\$instance;Database=$database;Encrypt=no;LoginTimeout=5";
    $pdo = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $identity = $pdo->query($mysql
        ? 'SELECT DATABASE() AS db, CURRENT_USER() AS principal'
        : 'SELECT DB_NAME() AS db, ORIGINAL_LOGIN() AS principal')->fetch(PDO::FETCH_ASSOC);
    if ($identity['db'] !== 'quan_ly_kho_test' || explode('@', (string) $identity['principal'], 2)[0] !== 'warehouse_test_app') {
        fwrite(STDERR, "Danh tính kết nối không đúng.\n");
        exit(2);
    }
    $marker = (string) $pdo->query("SELECT instance_id FROM _warehouse_environment WHERE id=1 AND environment='test'")->fetchColumn();
} catch (Throwable $error) {
    fwrite(STDERR, 'Không đọc được marker: ' . get_class($error) . "\n");
    exit(3);
}
if ($marker === '') {
    fwrite(STDERR, "Không có marker _warehouse_environment.\n");
    exit(3);
}
$content = (string) file_get_contents($envFile);
$content = preg_match('/^TEST_INSTANCE_ID=.*$/m', $content)
    ? preg_replace('/^TEST_INSTANCE_ID=.*$/m', 'TEST_INSTANCE_ID="' . addcslashes($marker, '"$\\') . '"', $content)
    : $content . 'TEST_INSTANCE_ID="' . $marker . "\"\n";
file_put_contents($envFile, $content);
echo "Đã ghi TEST_INSTANCE_ID vào cấu hình kiểm thử.\n";
