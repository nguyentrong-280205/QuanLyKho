<?php
declare(strict_types=1);

namespace Kho;

use PDO;
use RuntimeException;

final class KetNoiMysql
{
    public static function mo(): PDO
    {
        $host = CauHinh::lay('DB_HOST', '127.0.0.1');
        $port = CauHinh::lay('DB_PORT', '3306');
        $database = CauHinh::lay('DB_DATABASE', '');
        $user = CauHinh::lay('DB_USERNAME', '');
        $password = CauHinh::lay('DB_PASSWORD', '');
        if (!preg_match('/^[A-Za-z0-9_.:-]+$/D', $host) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535
            || !preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database) || $user === '' || $password === ''
            || in_array(strtolower($user), ['sa', 'root'], true)) {
            throw new RuntimeException('Cấu hình kết nối MySQL không hợp lệ.');
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ];
        $ca = CauHinh::lay('DB_SSL_CA', '');
        if ($ca !== '') {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $user, $password, $options);
        $pdo->exec("SET SESSION time_zone='+00:00', sql_mode='STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION'");
        if (CauHinh::lay('DB_ID_STRATEGY') === 'mariadb-sequence'
            && stripos((string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION), 'MariaDB') === false) {
            throw new RuntimeException('Schema sequence yêu cầu MariaDB.');
        }
        $identity = $pdo->query('SELECT DATABASE() AS db, CURRENT_USER() AS principal')->fetch();
        if ($identity['db'] !== $database) {
            throw new RuntimeException('Sai database MySQL.');
        }
        if (CauHinh::lay('APP_ENV') === 'test') {
            self::kiemTraTest($pdo, $identity, $host . ':' . $port);
        }
        return $pdo;
    }

    private static function kiemTraTest(PDO $pdo, array $identity, string $endpoint): void
    {
        $expected = CauHinh::lay('TEST_INSTANCE_ID');
        $allowed = array_map('trim', explode(',', CauHinh::lay('TEST_ALLOWED_ENDPOINTS', '')));
        if ($identity['db'] !== 'quan_ly_kho_test' || explode('@', $identity['principal'], 2)[0] !== 'warehouse_test_app'
            || !$expected || !in_array($endpoint, $allowed, true)
            || !hash_equals($expected, (string) $pdo->query("SELECT instance_id FROM _warehouse_environment
                WHERE id=1 AND environment='test'")->fetchColumn())) {
            throw new RuntimeException('Cơ sở dữ liệu kiểm thử MySQL chưa được xác minh.');
        }
    }
}
