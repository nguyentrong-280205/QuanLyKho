<?php
declare(strict_types=1);

// Run only with the CLI. Snapshot and credentials never go under public/.
if (PHP_SAPI !== 'cli') {
    exit;
}

final class LoiChuyenDuLieu extends RuntimeException {}

function yeuCau(bool $condition, string $message): void
{
    if (!$condition) {
        throw new LoiChuyenDuLieu($message);
    }
}

function cauHinh(string $name, ?string $default = null): string
{
    $value = getenv($name);
    yeuCau($value !== false || $default !== null, 'Thiếu biến môi trường ' . $name);
    return $value === false ? $default : $value;
}

function dinhDanh(string $name, bool $source = false): string
{
    yeuCau((bool) preg_match('/\A[A-Za-z_]\w{0,63}\z/D', $name), 'Tên định danh không hợp lệ.');
    return $source ? '[' . $name . ']' : '`' . $name . '`';
}

function ketNoiNguon(): PDO
{
    $server = cauHinh('SOURCE_SQLSERVER_SERVER');
    yeuCau((bool) preg_match('/\A[A-Za-z0-9_.:\\\\,-]+\z/D', $server), 'SQL Server endpoint không hợp lệ.');
    $local = str_starts_with($server, 'lpc:.\\');
    $sourceDb = cauHinh('SOURCE_SQLSERVER_DATABASE', 'warehouse_db');
    dinhDanh($sourceDb, true);
    $trusted = cauHinh('SOURCE_SQLSERVER_TRUST_CERTIFICATE', '0') === '1' ? 'yes' : 'no';
    $user = cauHinh('SOURCE_SQLSERVER_USER', '');
    $password = cauHinh('SOURCE_SQLSERVER_PASSWORD', '');
    yeuCau($local || ($user !== '' && $password !== ''), 'Cần tài khoản nguồn có quyền đọc.');
    $encrypt = $local ? 'no' : 'yes';
    $pdo = new PDO(
        "sqlsrv:Server=$server;Database=$sourceDb;Encrypt=$encrypt;TrustServerCertificate=$trusted;LoginTimeout=5",
        $user === '' ? null : $user,
        $password === '' ? null : $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8]
    );
    $identity = $pdo->query("SELECT DB_NAME() db, CONVERT(nvarchar(128),SERVERPROPERTY('ServerName')) server_name")->fetch(PDO::FETCH_ASSOC);
    yeuCau($identity['db'] === $sourceDb && strcasecmp($identity['server_name'], cauHinh('SOURCE_SQLSERVER_EXPECTED_NAME')) === 0,
        'Máy chủ hoặc database nguồn khác nguồn đã chỉ định.');
    return $pdo;
}

function ketNoiDich(): PDO
{
    $database = cauHinh('DB_DATABASE');
    dinhDanh($database);
    $host = cauHinh('DB_HOST', '127.0.0.1');
    $port = cauHinh('DB_PORT', '3306');
    $username = cauHinh('DB_USERNAME');
    $password = cauHinh('DB_PASSWORD', '');
    yeuCau((bool) preg_match('/\A[A-Za-z0-9.:-]+\z/D', $host) && (bool) preg_match('/\A[0-9]{1,5}\z/D', $port) && (int) $port > 0 && (int) $port <= 65535,
        'MySQL endpoint không hợp lệ.');
    yeuCau(!in_array(strtolower($database), ['mysql', 'sys', 'information_schema', 'performance_schema', 'warehouse_db', 'warehouse_test'], true),
        'Tên database MySQL đích không được phép dùng để chuyển dữ liệu.');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => true,
        PDO::ATTR_TIMEOUT => 5,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
    ];
    $ca = cauHinh('DB_SSL_CA', '');
    if ($ca !== '') {
        yeuCau(is_readable($ca), 'Không đọc được DB_SSL_CA.');
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $username, $password, $options);
    $identity = dong($pdo, 'SELECT DATABASE() db, VERSION() version');
    yeuCau(strcasecmp($identity['db'], $database) === 0, 'MySQL đích khác cấu hình.');
    $pdo->exec("SET SESSION time_zone = '+00:00'");
    if (!str_contains($identity['version'], 'MariaDB')) {
        $pdo->exec('SET SESSION information_schema_stats_expiry = 0');
    }
    $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_AUTO_VALUE_ON_ZERO,NO_ENGINE_SUBSTITUTION'");
    return $pdo;
}

function dong(PDO $pdo, string $query, array $params = []): array
{
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    return $row === false ? [] : $row;
}

function cungTap(array $actual, array $expected, bool $ignoreCase = false): bool
{
    if ($ignoreCase) {
        $actual = array_map('strtolower', $actual);
        $expected = array_map('strtolower', $expected);
    }
    sort($actual, SORT_STRING);
    sort($expected, SORT_STRING);
    return $actual === $expected;
}

function kiemTraNguon(PDO $pdo, array $manifest): array
{
    $schema = [];
    $query = $pdo->query("SELECT t.name table_name,c.name column_name,c.is_computed,c.is_identity
        FROM sys.tables t JOIN sys.columns c ON c.object_id=t.object_id WHERE t.schema_id=SCHEMA_ID(N'dbo')");
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $schema[$row['table_name']][$row['column_name']] = $row;
    }
    unset($schema['_sql_migrations'], $schema['_warehouse_environment']);
    yeuCau(cungTap(array_keys($schema), array_keys($manifest['tables'])), 'Danh mục bảng nguồn khác schema đã chuyển đổi.');
    foreach ($manifest['tables'] as $table => $meta) {
        yeuCau(cungTap(array_keys($schema[$table]), array_keys($meta['columns'])), 'Danh mục cột nguồn khác manifest tại ' . $table);
        foreach ($schema[$table] as $column => $row) {
            yeuCau(((bool) $row['is_computed']) === ($meta['columns'][$column] === 'computed') &&
                ((bool) $row['is_identity']) === ($meta['identity'] === $column), 'Cột computed/identity nguồn khác manifest tại ' . $table);
        }
    }
    $objects = dong($pdo, "SELECT COUNT(*) AS extra_objects FROM sys.objects WHERE type IN ('P','V','TR','FN','IF','TF') AND is_ms_shipped=0");
    yeuCau((int) $objects['extra_objects'] === 0, 'Nguồn có procedure, trigger, view hoặc function cần chuyển bổ sung.');
    $rows = $pdo->query("SELECT version,checksum,state,finished_at FROM dbo._sql_migrations")->fetchAll(PDO::FETCH_ASSOC);
    yeuCau(cungTap(array_column($rows, 'version'), array_keys($manifest['lineage'])), 'Nguồn phải có đủ 8 migration của schema đã chuyển đổi.');
    foreach ($rows as $row) {
        yeuCau($row['state'] === 'APPLIED' && $row['finished_at'] !== null &&
            in_array($row['checksum'], $manifest['lineage'][$row['version']], true), 'Migration nguồn sai trạng thái hoặc checksum.');
    }
    $query = $pdo->query("SELECT f.object_id,f.is_disabled,f.is_not_trusted,t.name child, p.name parent,c.name child_column,r.name parent_column
        FROM sys.foreign_keys f JOIN sys.foreign_key_columns k ON k.constraint_object_id=f.object_id
        JOIN sys.tables t ON t.object_id=k.parent_object_id JOIN sys.tables p ON p.object_id=k.referenced_object_id
        JOIN sys.columns c ON c.object_id=t.object_id AND c.column_id=k.parent_column_id
        JOIN sys.columns r ON r.object_id=p.object_id AND r.column_id=k.referenced_column_id
        WHERE t.schema_id=SCHEMA_ID(N'dbo') ORDER BY f.object_id,k.constraint_column_id");
    $fk = [];
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        yeuCau(!$row['is_disabled'] && !$row['is_not_trusted'], 'Nguồn có khóa ngoại bị tắt hoặc chưa kiểm tra.');
        $key = $row['object_id'];
        $fk[$key]['child'] = $row['child'];
        $fk[$key]['parent'] = $row['parent'];
        $fk[$key]['child_columns'][] = $row['child_column'];
        $fk[$key]['parent_columns'][] = $row['parent_column'];
    }
    $links = array_map(static fn ($relation) => $relation['child'] . '(' . implode(',', $relation['child_columns']) . ')->' .
        $relation['parent'] . '(' . implode(',', $relation['parent_columns']) . ')', $fk);
    yeuCau(cungTap($links, $manifest['foreignKeys']), 'Đồ thị khóa ngoại nguồn khác manifest.');
    return $rows;
}

function kiemTraDich(PDO $pdo, array $manifest): void
{
    $sequences = cauHinh('DB_ID_STRATEGY', '') === 'mariadb-sequence';
    $tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' AND ENGINE='InnoDB' AND TABLE_NAME<>'_warehouse_environment'")->fetchAll(PDO::FETCH_COLUMN);
    yeuCau(cungTap($tables, array_keys($manifest['tables']), true), 'Danh mục InnoDB khác schema đích.');
    $rows = $pdo->query("SELECT c.TABLE_NAME,c.COLUMN_NAME,c.EXTRA,c.COLUMN_DEFAULT FROM information_schema.COLUMNS c
      JOIN information_schema.TABLES t ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME
      WHERE c.TABLE_SCHEMA=DATABASE() AND t.TABLE_TYPE='BASE TABLE' AND c.TABLE_NAME<>'_warehouse_environment'")->fetchAll(PDO::FETCH_ASSOC);
    $columns = [];
    foreach ($rows as $row) {
        $columns[strtolower($row['TABLE_NAME'])][$row['COLUMN_NAME']] = $row;
    }
    yeuCau(count($columns) === count($tables), 'MySQL đích có bảng hoặc view ngoài schema đã duyệt.');
    foreach ($manifest['tables'] as $table => $meta) {
        $actual = $columns[strtolower($table)];
        yeuCau(cungTap(array_keys($actual), array_keys($meta['columns'])), 'Danh mục cột MySQL khác manifest tại ' . $table);
        foreach ($actual as $column => $details) {
            $extra = $details['EXTRA'];
            $identity = $sequences
                ? str_contains(strtolower((string) $details['COLUMN_DEFAULT']), 'wms_seq_' . strtolower($table))
                : str_contains($extra, 'auto_increment');
            yeuCau(str_contains($extra, 'STORED GENERATED') === ($meta['columns'][$column] === 'computed') &&
                $identity === ($meta['identity'] === $column), 'Cột generated/identity khác manifest tại ' . $table);
        }
    }
    $links = $pdo->query("SELECT CONCAT(TABLE_NAME,'(',GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION),')->',
        REFERENCED_TABLE_NAME,'(',GROUP_CONCAT(REFERENCED_COLUMN_NAME ORDER BY ORDINAL_POSITION),')') FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_SCHEMA=DATABASE() GROUP BY TABLE_NAME,CONSTRAINT_NAME,REFERENCED_TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
    yeuCau(cungTap($links, $manifest['foreignKeys'], true), 'Đồ thị khóa ngoại MySQL đích khác manifest.');
}

function docBang(PDO $pdo, string $table, array $meta, bool $source): Generator
{
    $select = [];
    foreach ($meta['columns'] as $column => $type) {
        $quoted = dinhDanh($column, $source);
        $select[] = match ($source ? $type : 'direct') {
            'number' => "CONVERT(varchar(64),$quoted) AS $quoted",
            'datetime' => "CONVERT(varchar(30),$quoted,121) AS $quoted",
            'date' => "CONVERT(varchar(10),$quoted,23) AS $quoted",
            default => $quoted,
        };
    }
    $from = ($source ? 'dbo.' : '') . dinhDanh($table, $source);
    $sort = implode(', ', array_map(static fn ($column) => 's.' . dinhDanh($column, $source), $meta['pk']));
    $stmt = $pdo->query('SELECT ' . implode(', ', $select) . " FROM $from AS s ORDER BY $sort");
    try {
        while ($values = $stmt->fetch(PDO::FETCH_NUM)) {
            foreach (array_values($meta['columns']) as $i => $type) {
                if ($values[$i] === null) {
                    continue;
                }
                $values[$i] = (string) $values[$i];
                if ($type === 'datetime') {
                    $values[$i] = str_pad($values[$i] . (strlen($values[$i]) === 19 ? '.' : ''), 23, '0');
                }
            }
            yield $values;
        }
    } finally {
        $stmt->closeCursor();
    }
}

function jsonDong(array $row): string
{
    return json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}

function ghiDayDu($file, string $contents): void
{
    yeuCau(fwrite($file, $contents) === strlen($contents), 'Không ghi đủ dữ liệu vào thư mục lưu trữ.');
}

function tepBangChung(array $row, string $directory): string
{
    $key = $row['storage_key'];
    yeuCau((bool) preg_match('/\A[a-f0-9-]{36}\z/D', $key), 'Khóa tệp bằng chứng trong dữ liệu không hợp lệ.');
    $file = $directory . '/' . $key;
    yeuCau(is_file($file) && !is_link($file) && (string) filesize($file) === $row['byte_size'] &&
        hash_file('sha256', $file) === $row['checksum'], 'Tệp bằng chứng thiếu hoặc không khớp checksum tại BangChung id ' . $row['id']);
    return $file;
}

function saoChepBangChung(array $row, string $from, string $to): void
{
    $source = tepBangChung($row, $from);
    if (!is_dir($to)) {
        mkdir($to, 0700, true);
    }
    $target = $to . '/' . $row['storage_key'];
    if (!file_exists($target)) {
        $file = fopen($target, 'xb');
        try {
            ghiDayDu($file, file_get_contents($source));
        } finally {
            fclose($file);
        }
    }
    tepBangChung($row, $to);
}

function tonKho(PDO $pdo, bool $source): array
{
    $prefix = $source ? 'dbo.' : '';
    $quantity = static fn ($field) => $source
        ? "CONVERT(varchar(64),SUM($field))" : "CAST(SUM($field) AS CHAR)";
    // Units and lot kinds remain separate. Summing KG and COUNT would be misleading.
    $sum = $pdo->query('SELECT v.warehouse_id,b.lot_kind,b.quality_bucket,COALESCE(m.base_unit_id,p.base_unit_id) AS unit_id,' .
        $quantity('b.qty_on_hand') . ' AS on_hand,' . $quantity('b.qty_reserved') . ' AS reserved' .
        " FROM {$prefix}TonKho b JOIN {$prefix}ViTriLuuKho v ON v.id=b.location_id LEFT JOIN {$prefix}LoNguyenLieu lm ON lm.id=b.material_lot_id
         LEFT JOIN {$prefix}LoThanhPham lp ON lp.id=b.product_lot_id LEFT JOIN {$prefix}NguyenLieu m ON m.id=lm.material_id
         LEFT JOIN {$prefix}ThanhPham p ON p.id=lp.product_id
         GROUP BY v.warehouse_id,b.lot_kind,b.quality_bucket,COALESCE(m.base_unit_id,p.base_unit_id)")->fetchAll(PDO::FETCH_NUM);
    $sum = array_map(static fn ($row) => array_map('strval', $row), $sum);
    sort($sum, SORT_REGULAR);
    return $sum;
}

function xuatDuLieu(PDO $pdo, array $manifest, string $directory): array
{
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
    $pdo->beginTransaction();
    try {
        $lineage = kiemTraNguon($pdo, $manifest);
        yeuCau(!file_exists($directory) && mkdir($directory, 0700, true), 'Tên bản sao đã tồn tại hoặc không tạo được.');
        $summary = ['schema' => hash_file('sha256', __DIR__ . '/manifest.json'), 'sourceLineage' => $lineage, 'tables' => []];
        foreach ($manifest['tables'] as $table => $meta) {
            $file = fopen($directory . '/' . $table . '.jsonl', 'xb');
            $count = 0;
            try {
                foreach (docBang($pdo, $table, $meta, true) as $row) {
                    ghiDayDu($file, jsonDong($row));
                    $count++;
                    if ($table === 'BangChung') {
                        saoChepBangChung(array_combine(array_keys($meta['columns']), $row), cauHinh('SOURCE_EVIDENCE_DIR'), $directory . '/evidence');
                    }
                }
            } finally {
                fclose($file);
            }
            $last = $meta['identity'] === null ? null : dong($pdo,
                "SELECT CONVERT(varchar(64),i.last_value) last_value FROM sys.identity_columns i JOIN sys.tables t ON i.object_id=t.object_id WHERE t.schema_id=SCHEMA_ID(N'dbo') AND t.name=?",
                [$table])['last_value'];
            $summary['tables'][$table] = ['count' => $count, 'hash' => hash_file('sha256', $directory . '/' . $table . '.jsonl'), 'lastIdentity' => $last];
        }
        $summary['stockTotals'] = tonKho($pdo, true);
        $pdo->commit();
        $file = fopen($directory . '/snapshot.json', 'xb');
        try {
            ghiDayDu($file, jsonDong($summary));
        } finally {
            fclose($file);
        }
        return $summary;
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

function docSnapshot(array $manifest, string $directory): array
{
    yeuCau(is_file($directory . '/snapshot.json'), 'Không tìm thấy snapshot đã hoàn tất.');
    $snapshot = json_decode(file_get_contents($directory . '/snapshot.json'), true, 512, JSON_THROW_ON_ERROR);
    yeuCau(($snapshot['schema'] ?? '') === hash_file('sha256', __DIR__ . '/manifest.json') &&
        cungTap(array_keys($snapshot['tables'] ?? []), array_keys($manifest['tables'])), 'Snapshot không khớp schema đích.');
    foreach ($snapshot['tables'] as $table => $stats) {
        $file = $directory . '/' . $table . '.jsonl';
        yeuCau(is_file($file) && !is_link($file) && hash_file('sha256', $file) === $stats['hash'], 'Tệp snapshot bị thiếu hoặc không khớp checksum tại ' . $table);
        $last = $stats['lastIdentity'];
        yeuCau($last === null || (is_string($last) && (bool) preg_match('/\A[0-9]{1,19}\z/D', $last) && bccomp($last, '9223372036854775807') < 0),
            'Giá trị identity không còn chỗ tăng hoặc không hợp lệ tại ' . $table);
    }
    return $snapshot;
}

function docDongSnapshot(string $file, int $length): Generator
{
    $stream = fopen($file, 'rb');
    try {
        while (($line = fgets($stream)) !== false) {
            $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            yeuCau(is_array($row) && array_is_list($row) && count($row) === $length &&
                !array_filter($row, static fn ($value) => $value !== null && !is_string($value)), 'Dòng snapshot sai kiểu hoặc số cột.');
            yield $row;
        }
        yeuCau(feof($stream), 'Không đọc hết được tệp snapshot.');
    } finally {
        fclose($stream);
    }
}

function kiemTraFK(PDO $pdo, array $links): void
{
    foreach ($links as $link) {
        yeuCau((bool) preg_match('/^(\w+)\(([^)]+)\)->(\w+)\(([^)]+)\)$/D', $link, $match), 'Manifest FK không hợp lệ.');
        [, $child, $columns, $parent, $references] = $match;
        $from = array_map('dinhDanh', explode(',', $columns));
        $to = array_map('dinhDanh', explode(',', $references));
        $null = implode(' AND ', array_map(static fn ($column) => "c.$column IS NOT NULL", $from));
        $join = implode(' AND ', array_map(static fn ($source, $target) => "p.$target=c.$source", $from, $to));
        $orphan = dong($pdo, 'SELECT 1 FROM ' . dinhDanh($child) . " c WHERE $null AND NOT EXISTS (SELECT 1 FROM " .
            dinhDanh($parent) . " p WHERE $join) LIMIT 1");
        yeuCau($orphan === [], 'Có tham chiếu mồ côi: ' . $link);
    }
}

function doiChieu(PDO $pdo, array $manifest, array $snapshot): void
{
    foreach ($manifest['tables'] as $table => $meta) {
        $hash = hash_init('sha256');
        $count = 0;
        foreach (docBang($pdo, $table, $meta, false) as $row) {
            hash_update($hash, jsonDong($row));
            $count++;
        }
        yeuCau($snapshot['tables'][$table]['count'] === $count && $snapshot['tables'][$table]['hash'] === hash_final($hash),
            'Số dòng hoặc nội dung đích khác bản sao tại ' . $table);
    }
    kiemTraFK($pdo, $manifest['foreignKeys']);
    yeuCau(tonKho($pdo, false) === $snapshot['stockTotals'], 'Tổng tồn theo kho, chất lượng và đơn vị không khớp.');
}

function danhSachBangChung(array $manifest, string $directory): Generator
{
    $columns = array_keys($manifest['tables']['BangChung']['columns']);
    foreach (docDongSnapshot($directory . '/BangChung.jsonl', count($columns)) as $row) {
        yield array_combine($columns, $row);
    }
}

function kiemTraKhoaVaDinhMuc(string $table, array $meta, array $columns, array $row): void
{
    $data = array_combine($columns, $row);
    if ($meta['identity'] !== null) {
        yeuCau(preg_match('/\A[1-9][0-9]*\z/D', (string) $data[$meta['identity']]) === 1, 'Identity không dương tại ' . $table);
    }
    if ($table === 'DinhMuc') {
        yeuCau($data['source_bom_id'] !== $data['id'], 'Định mức tham chiếu chính nó.');
    }
}

function napDong(PDO $pdo, array $manifest, string $directory): void
{
    foreach ($manifest['tables'] as $table => $meta) {
        $columns = array_keys($meta['columns']);
        $positions = array_keys(array_filter(array_values($meta['columns']), static fn ($type) => $type !== 'computed'));
        $selected = array_map(static fn ($i) => dinhDanh($columns[$i]), $positions);
        $params = array_fill(0, count($selected), '?');
        $statement = $pdo->prepare('INSERT INTO ' . dinhDanh($table) . ' (' . implode(',', $selected) . ') VALUES (' . implode(',', $params) . ')');
        foreach (docDongSnapshot($directory . '/' . $table . '.jsonl', count($columns)) as $row) {
            kiemTraKhoaVaDinhMuc($table, $meta, $columns, $row);
            $statement->execute(array_map(static fn ($i) => $row[$i], $positions));
        }
    }
}

function vietSqlNhap(array $manifest, array $snapshot, string $directory, bool $sequences): void
{
    $name = $sequences ? 'nap_hosting.sql' : 'nap_phpmyadmin.sql';
    $file = fopen($directory . '/' . $name, 'xb');
    yeuCau(is_resource($file), 'File SQL đã tồn tại hoặc không ghi được.');
    try {
        ghiDayDu($file, "-- Import into the empty WMS schema only. Keep this file private.\n"
            . "SET NAMES utf8mb4;\nSET SESSION time_zone='+00:00';\n"
            . "START TRANSACTION;\nSET @wms_old_fk=@@FOREIGN_KEY_CHECKS;\nSET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($manifest['tables'] as $table => $meta) {
            $columns = array_keys($meta['columns']);
            $positions = array_keys(array_filter(array_values($meta['columns']), static fn ($type) => $type !== 'computed'));
            $fields = implode(',', array_map(static fn ($i) => dinhDanh($columns[$i]), $positions));
            $prefix = 'INSERT INTO ' . dinhDanh($table) . " ($fields) VALUES ";
            $batch = [];
            foreach (docDongSnapshot($directory . '/' . $table . '.jsonl', count($columns)) as $row) {
                kiemTraKhoaVaDinhMuc($table, $meta, $columns, $row);
                $batch[] = '(' . implode(',', array_map(static fn ($i) => match (true) {
                    $row[$i] === null => 'NULL',
                    $row[$i] === '' => "''",
                    default => 'CONVERT(0x' . bin2hex($row[$i]) . ' USING utf8mb4)',
                }, $positions)) . ')';
                if (count($batch) >= 20) {
                    ghiDayDu($file, $prefix . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch !== []) {
                ghiDayDu($file, $prefix . implode(",\n", $batch) . ";\n");
            }
        }
        ghiDayDu($file, "SET FOREIGN_KEY_CHECKS=@wms_old_fk;\nCOMMIT;\n");
        foreach ($snapshot['tables'] as $table => $stats) {
            if ($stats['lastIdentity'] !== null) {
                $next = bcadd($stats['lastIdentity'], '1', 0);
                $sql = $sequences
                    ? 'ALTER SEQUENCE ' . dinhDanh('wms_seq_' . $table) . ' RESTART WITH ' . $next
                    : 'ALTER TABLE ' . dinhDanh($table) . ' AUTO_INCREMENT=' . $next;
                ghiDayDu($file, $sql . ";\n");
            }
        }
    } finally {
        fclose($file);
    }
}

function doiChieuIdentity(PDO $pdo, array $snapshot, bool $restore): void
{
    foreach ($snapshot['tables'] as $table => $stats) {
        if ($stats['lastIdentity'] === null) {
            continue;
        }
        $next = bcadd($stats['lastIdentity'], '1', 0);
        $sequences = cauHinh('DB_ID_STRATEGY', '') === 'mariadb-sequence';
        $sequence = dinhDanh('wms_seq_' . $table);
        $actual = $sequences
            ? (dong($pdo, 'SELECT next_not_cached_value FROM ' . $sequence)['next_not_cached_value'] ?? '0')
            : (dong($pdo, 'SELECT AUTO_INCREMENT next_id FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)=LOWER(?)', [$table])['next_id'] ?? '0');
        if (bccomp($actual, $next, 0) < 0) {
            yeuCau($restore, 'Bộ đếm identity MySQL cần khôi phục tại ' . $table);
            $pdo->exec($sequences
                ? 'ALTER SEQUENCE ' . $sequence . ' RESTART WITH ' . $next
                : 'ALTER TABLE ' . dinhDanh($table) . ' AUTO_INCREMENT = ' . $next);
        }
    }
}

function napHoacKiemTra(PDO $pdo, array $manifest, array $snapshot, string $directory, string $mode): void
{
    $import = $mode === 'import';
    $restore = $mode !== 'verify';
    $lock = 'wms.import.' . substr(hash('sha256', cauHinh('DB_DATABASE')), 0, 40);
    yeuCau((int) dong($pdo, 'SELECT GET_LOCK(?,0) AS acquired', [$lock])['acquired'] === 1, 'MySQL đích đang được kiểm tra hoặc chuyển dữ liệu.');
    $uploads = cauHinh('EVIDENCE_STORAGE', dirname(__DIR__) . '/storage/uploads/evidence');
    yeuCau($uploads !== '', 'EVIDENCE_STORAGE không hợp lệ.');
    try {
        kiemTraDich($pdo, $manifest);
        foreach (danhSachBangChung($manifest, $directory) as $row) {
            tepBangChung($row, $directory . '/evidence');
            if (!$restore || file_exists($uploads . '/' . $row['storage_key'])) {
                tepBangChung($row, $uploads);
            }
        }
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->beginTransaction();
        try {
            if ($import) {
                foreach (array_keys($manifest['tables']) as $table) {
                    yeuCau(dong($pdo, 'SELECT 1 FROM ' . dinhDanh($table) . ' LIMIT 1 FOR UPDATE') === [],
                        'MySQL đích đã có dữ liệu tại ' . $table);
                }
                // FK graph contains cycles. Explicitly recheck every reference before commit.
                $pdo->exec('SET SESSION FOREIGN_KEY_CHECKS=0');
                napDong($pdo, $manifest, $directory);
                $pdo->exec('SET SESSION FOREIGN_KEY_CHECKS=1');
            }
            doiChieu($pdo, $manifest, $snapshot);
            $pdo->commit();
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->exec('SET SESSION FOREIGN_KEY_CHECKS=1');
        }
        // AUTO_INCREMENT DDL implicitly commits. Only advance after all rows are verified and committed.
        doiChieuIdentity($pdo, $snapshot, $restore);
        if ($restore) {
            doiChieuIdentity($pdo, $snapshot, false);
            foreach (danhSachBangChung($manifest, $directory) as $row) {
                saoChepBangChung($row, $directory . '/evidence', $uploads);
            }
        }
    } finally {
        dong($pdo, 'SELECT RELEASE_LOCK(?)', [$lock]);
    }
}

if (realpath($argv[0] ?? '') !== __FILE__) {
    return;
}

$mode = $argv[1] ?? '';
$name = $argv[2] ?? '';
if (count($argv) !== 3 || !in_array($mode, ['export', 'import', 'finish', 'verify', 'sql', 'sql-hosting'], true) || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{2,64}\z/D', $name)) {
    fwrite(STDERR, "Dùng: php database/chuyen_du_lieu.php export|import|finish|verify|sql|sql-hosting <ten-ban-sao>\n");
    exit(2);
}

$directory = dirname(__DIR__) . '/.artifacts/data-migrations/' . $name;
try {
    $manifest = json_decode(file_get_contents(__DIR__ . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    if ($mode === 'export') {
        $snapshot = xuatDuLieu(ketNoiNguon(), $manifest, $directory);
    } else {
        yeuCau(extension_loaded('bcmath'), 'Thiếu extension bcmath để kiểm tra bộ đếm identity.');
        $snapshot = docSnapshot($manifest, $directory);
        if (in_array($mode, ['sql', 'sql-hosting'], true)) {
            vietSqlNhap($manifest, $snapshot, $directory, $mode === 'sql-hosting');
        } else {
            napHoacKiemTra(ketNoiDich(), $manifest, $snapshot, $directory, $mode);
        }
    }
    printf("%s PASS. %d bảng, %d khóa ngoại, %d dòng.\n", $mode, count($snapshot['tables']), count($manifest['foreignKeys']), array_sum(array_column($snapshot['tables'], 'count')));
} catch (LoiChuyenDuLieu $error) {
    fwrite(STDERR, "$mode FAIL. " . $error->getMessage() . "\n");
    exit(1);
} catch (PDOException $error) {
    // Driver error text can include actual row values. Diagnostic codes are enough for a report.
    fwrite(STDERR, "$mode FAIL. Lỗi database " . ($error->errorInfo[0] ?? $error->getCode()) . '/' . ($error->errorInfo[1] ?? '-') . ".\n");
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, "$mode FAIL. Không đọc/ghi được snapshot hoặc cấu hình CLI không tương thích.\n");
    exit(1);
}
