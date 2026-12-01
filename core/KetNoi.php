<?php
declare(strict_types=1);

namespace Kho;

use PDO;
use RuntimeException;
use Throwable;

final class KetNoi
{
    private static ?PDO $pdo = null;

    public static function loai(): string
    {
        $driver = CauHinh::lay('DB_DRIVER', 'mysql');
        if (!in_array($driver, ['mysql', 'sqlsrv'], true)) {
            throw new RuntimeException('DB_DRIVER không hợp lệ.');
        }
        return $driver;
    }

    public static function extension(): string
    {
        return 'pdo_' . self::loai();
    }

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        if (self::loai() === 'mysql') {
            return self::$pdo = KetNoiMysql::mo();
        }
        $host = CauHinh::lay('DB_HOST', '127.0.0.1');
        $port = CauHinh::lay('DB_PORT', '');
        $instance = CauHinh::lay('DB_SQLSERVER_INSTANCE', '');
        $database = CauHinh::lay('DB_DATABASE', 'kho');
        $user = CauHinh::lay('DB_USERNAME', 'kho_php_app');
        if (!preg_match('/^[a-zA-Z0-9_.:-]+$/D', $host)
            || ($instance === '' && (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535))
            || !preg_match('/^[a-zA-Z0-9_]+$/D', $database) || !$user || in_array(strtolower($user), ['sa', 'root'], true)) {
            throw new RuntimeException('Cấu hình kết nối PDO không hợp lệ.');
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        $password = CauHinh::lay('DB_PASSWORD', '');
        $pdo = self::sqlServer($host, $port, $instance, $database, $user, $password, $options);
        self::kiemTraTest($pdo);
        return self::$pdo = $pdo;
    }

    private static function sqlServer(string $host, string $port, string $instance, string $database, string $user, string $password, array $options): PDO
    {
        $server = "tcp:$host,$port";
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if ($instance !== '') {
            if (!$local || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $instance)) {
                throw new RuntimeException('Instance cục bộ SQL Server không hợp lệ.');
            }
            $server = 'lpc:.\\' . $instance;
        }
        $encrypt = $instance === '' ? 'yes' : 'no';
        $trust = $local && CauHinh::lay('DB_SQLSERVER_TRUST_CERTIFICATE') === 'true' ? 'true' : 'false';
        $pdo = new PDO("sqlsrv:Server=$server;Database=$database;Encrypt=$encrypt;TrustServerCertificate=$trust;LoginTimeout=5",
            $user, $password, $options + [
                PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8,
                PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true,
                PDO::SQLSRV_ATTR_FORMAT_DECIMALS => true,
                PDO::SQLSRV_ATTR_QUERY_TIMEOUT => 30,
            ]);
        $identity = $pdo->query("SELECT DB_NAME() AS db, CONVERT(nvarchar(128),SERVERPROPERTY('InstanceName')) AS instance,
            IS_SRVROLEMEMBER('sysadmin') AS sysadmin")->fetch();
        if (!is_array($identity) || $identity['db'] !== $database
            || !in_array($identity['sysadmin'], [0, '0'], true)
            || ($instance !== '' && strcasecmp((string) $identity['instance'], $instance) !== 0)) {
            throw new RuntimeException('Sai danh tính cơ sở dữ liệu hoặc tài khoản có quyền quản trị.');
        }
        $pdo->exec('SET LOCK_TIMEOUT 10000; SET XACT_ABORT ON; SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
            SET ANSI_NULLS ON; SET ANSI_PADDING ON; SET ANSI_WARNINGS ON; SET QUOTED_IDENTIFIER ON;
            SET CONCAT_NULL_YIELDS_NULL ON; SET ARITHABORT ON; SET NUMERIC_ROUNDABORT OFF;');
        return $pdo;
    }

    public static function giaoDich(callable $thucHien, bool $tuanTu = false): mixed
    {
        $pdo = self::pdo();
        $restoreIsolation = $tuanTu && self::loai() === 'sqlsrv';
        if ($tuanTu) {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
        }
        try {
            $pdo->beginTransaction();
            $result = $thucHien($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                try {
                    $pdo->rollBack();
                } catch (Throwable) {
                    self::$pdo = null;
                }
            }
            throw $error;
        } finally {
            if ($restoreIsolation && self::$pdo !== null) {
                try {
                    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                } catch (Throwable) {
                    self::$pdo = null;
                }
            }
        }
    }

    private static function kiemTraTest(PDO $pdo): void
    {
        if (CauHinh::lay('APP_ENV') !== 'test') {
            return;
        }
        $expected = CauHinh::lay('TEST_INSTANCE_ID');
        $instance = CauHinh::lay('DB_SQLSERVER_INSTANCE', '');
        $endpoint = $instance !== ''
            ? 'lpc:.\\' . $instance
            : CauHinh::lay('DB_HOST', '127.0.0.1') . ':' . CauHinh::lay('DB_PORT', '');
        $allowed = array_map('trim', explode(',', CauHinh::lay('TEST_ALLOWED_ENDPOINTS', '')));
        $identity = $pdo->query('SELECT DB_NAME() AS db, ORIGINAL_LOGIN() AS principal')->fetch();
        if ($identity['db'] !== 'quan_ly_kho_test'
            || explode('@', $identity['principal'], 2)[0] !== 'warehouse_test_app'
            || !$expected || !in_array($endpoint, $allowed, true)
            || !hash_equals($expected, (string) $pdo->query("SELECT instance_id FROM _warehouse_environment WHERE id=1 AND environment='test'")->fetchColumn())) {
            throw new RuntimeException('Cơ sở dữ liệu kiểm thử chưa được xác minh.');
        }
    }
}
