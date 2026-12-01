<?php
declare(strict_types=1);

// Offline conversion of the repository's reviewed SQL Server lineage.
$source = __DIR__ . '/sqlserver';
$manifest = json_decode(file_get_contents($source . '/schema-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$tables = [];
$indexes = [];
$foreignKeys = [];

function tach(string $text, string $separator): array
{
    $items = [];
    $start = 0;
    $depth = 0;
    $literal = false;
    for ($i = 0; $i < strlen($text); $i++) {
        $char = $text[$i];
        if ($char === "'") {
            if ($literal && ($text[$i + 1] ?? '') === "'") {
                $i++;
            } else {
                $literal = !$literal;
            }
        } elseif (!$literal) {
            $depth += ($char === '(' ? 1 : 0) - ($char === ')' ? 1 : 0);
            if ($char === $separator && $depth === 0) {
                $items[] = trim(substr($text, $start, $i - $start));
                $start = $i + 1;
            }
        }
    }
    $items[] = trim(substr($text, $start));
    return array_values(array_filter($items, static fn ($item) => $item !== ''));
}

function dinhDanh(string $name): string
{
    if (!preg_match('/\A[A-Za-z_]\w{0,63}\z/D', $name)) {
        throw new RuntimeException('Tên định danh không hợp lệ: ' . $name);
    }
    return '`' . $name . '`';
}

function cot(string $source): array
{
    return array_map(static fn ($column) => trim($column, " \n\r\t[]"), explode(',', $source));
}

function danhSachCot(array $columns): string
{
    return '(' . implode(', ', array_map('dinhDanh', $columns)) . ')';
}

function bieuThuc(string $text): string
{
    $text = preg_replace('/\[([A-Za-z_]\w*)\]/', '`$1`', $text);
    return preg_replace_callback('/\bISJSON\((`\w+`)\)=1/i', static function (array $match): string {
        $column = $match[1];
        return "(JSON_VALID($column) = 1 AND JSON_TYPE(IF(JSON_VALID($column), $column, 'null')) IN ('OBJECT', 'ARRAY'))";
    }, $text);
}

function themRangBuoc(string $table, string $text): bool
{
    global $tables, $foreignKeys, $indexes;
    $name = null;
    if (preg_match('/^CONSTRAINT\s+(\w+)\s+(.+)$/is', $text, $matched)) {
        [, $name, $text] = $matched;
    }
    if (preg_match('/^FOREIGN KEY\s*\(([^)]+)\)\s*REFERENCES\s+(?:dbo\.)?\[?(\w+)\]?\s*\(([^)]+)\)(?:\s+ON DELETE NO ACTION)?(?:\s+ON UPDATE NO ACTION)?$/i', $text, $match)) {
        $foreignKeys[] = [$table, cot($match[1]), $match[2], cot($match[3]), $name];
    } elseif (preg_match('/^UNIQUE\s*\(([^)]+)\)$/i', $text, $match)) {
        $indexes[] = [$table, $name ?? $table . '_unique', cot($match[1]), true];
    } elseif (preg_match('/^PRIMARY KEY\s*\(([^)]+)\)$/i', $text, $match)) {
        $tables[$table]['pk'] = cot($match[1]);
    } elseif (preg_match('/^CHECK\s*\((.*)\)$/is', $text, $match)) {
        $expression = $name === 'TaiKhoan_login_normalized'
            ? "`login` COLLATE utf8mb4_bin REGEXP '^[a-z0-9][a-z0-9_.-]{0,99}$' AND `login` COLLATE utf8mb4_bin NOT REGEXP '[^a-z0-9_.-]'"
            : bieuThuc($match[1]);
        $tables[$table]['checks'][] = [$name, $expression];
    } else {
        return false;
    }
    return true;
}

function themCot(string $table, string $definition): void
{
    global $tables, $indexes;
    if (!preg_match('/^\[?(\w+)\]?\s+(.*)$/s', $definition, $match)) {
        throw new RuntimeException('Không đọc được định nghĩa cột: ' . $definition);
    }
    [, $column, $text] = $match;
    if (preg_match('/^AS \((.*)\) PERSISTED$/s', $text, $generated)) {
        $type = match ($column) {
            'item_kind' => 'VARCHAR(8)',
            'lot_kind' => 'CHAR(1)',
            'item_key', 'lot_key' => 'BIGINT',
            default => throw new RuntimeException('Kiểu computed column chưa được xác định: ' . $column),
        };
        $tables[$table]['columns'][$column] = $type . ' GENERATED ALWAYS AS (' . bieuThuc($generated[1]) . ') STORED';
        return;
    }
    if (!preg_match('/^(?:BIGINT|INT|TINYINT|BIT|DECIMAL\(\d+,\d+\)|DATETIME2\(3\)|DATE|NVARCHAR\((?:\d+|MAX)\)|CHAR\(\d+\))\s/i', $text)) {
        throw new RuntimeException('Kiểu cột chưa hỗ trợ: ' . $definition);
    }
    if (preg_match('/\s+((?:CONSTRAINT\s+\w+\s+)?CHECK\s*\(.*\))$/is', $text, $check, PREG_OFFSET_CAPTURE)) {
        themRangBuoc($table, $check[1][0]);
        $text = substr($text, 0, $check[0][1]);
    }
    if (preg_match('/\s+((?:CONSTRAINT\s+\w+\s+)?REFERENCES\s+.*)$/is', $text, $reference, PREG_OFFSET_CAPTURE)) {
        $clause = preg_replace('/\bREFERENCES\b/i', 'FOREIGN KEY(' . $column . ') REFERENCES', $reference[1][0], 1);
        if (!themRangBuoc($table, $clause)) {
            throw new RuntimeException('FK cột không được hỗ trợ: ' . $definition);
        }
        $text = substr($text, 0, $reference[0][1]);
    }
    if (preg_match('/\s+(?:CONSTRAINT\s+\w+\s+)?PRIMARY KEY$/i', $text, $pk, PREG_OFFSET_CAPTURE)) {
        $tables[$table]['pk'] = [$column];
        $text = substr($text, 0, $pk[0][1]);
    }
    if (preg_match('/\s+UNIQUE$/i', $text, $unique, PREG_OFFSET_CAPTURE)) {
        $indexes[] = [$table, $table . '_' . $column . '_unique', [$column], true];
        $text = substr($text, 0, $unique[0][1]);
    }
    if (preg_match('/\bIDENTITY\(1,1\)/i', $text)) {
        $tables[$table]['identity'] = $column;
        $text = str_ireplace('IDENTITY(1,1) NOT NULL', 'NOT NULL AUTO_INCREMENT', $text);
    }
    if (preg_match('/^BIT\b/i', $text)) {
        $tables[$table]['checks'][] = [null, dinhDanh($column) . ' IN (0, 1)'];
    }
    $text = str_ireplace(
        ['NVARCHAR(MAX)', 'NVARCHAR(', 'DATETIME2(3)', 'SYSUTCDATETIME()', 'Latin1_General_100_BIN2'],
        ['LONGTEXT', 'VARCHAR(', 'DATETIME(3)', 'CURRENT_TIMESTAMP(3)', 'utf8mb4_bin'],
        $text
    );
    $text = preg_replace(['/^BIT\b/i', '/^TINYINT\b/i', '/\s+CONSTRAINT\s+\w+(?=\s+DEFAULT)/i'], ['TINYINT', 'TINYINT UNSIGNED', ''], $text, 1);
    $tables[$table]['columns'][$column] = $text;
}

function phanTich(string $text): void
{
    global $tables, $indexes;
    if (preg_match('/^SET\s+(?:ANSI_|QUOTED_IDENTIFIER|CONCAT_NULL_YIELDS_NULL|ARITHABORT|NUMERIC_ROUNDABORT)/i', $text)) {
        return;
    }
    if (preg_match("/^EXEC\(N'((?:''|[^'])*)'\)$/is", $text, $exec)) {
        phanTich(rtrim(str_replace("''", "'", $exec[1]), ";\n\r "));
        return;
    }
    if (preg_match('/^CREATE TABLE dbo\.\[?(\w+)\]?\s*\((.*)\)$/is', $text, $create)) {
        $table = $create[1];
        $tables[$table] = ['columns' => [], 'checks' => [], 'pk' => [], 'identity' => null];
        foreach (tach($create[2], ',') as $definition) {
            if (!themRangBuoc($table, $definition)) {
                themCot($table, $definition);
            }
        }
        return;
    }
    if (preg_match('/^ALTER TABLE dbo\.\[?(\w+)\]?\s+(?:WITH CHECK\s+)?ADD\s+(.*)$/is', $text, $add)) {
        $table = $add[1];
        if (!isset($tables[$table])) {
            throw new RuntimeException('ALTER bảng không tồn tại: ' . $table);
        }
        foreach (tach($add[2], ',') as $definition) {
            if (!themRangBuoc($table, $definition)) {
                themCot($table, $definition);
            }
        }
        return;
    }
    if (preg_match('/^CREATE (UNIQUE )?INDEX \[?(\w+)\]? ON dbo\.\[?(\w+)\]?\s*\(([^)]+)\)(?: WHERE \[?(\w+)\]? IS NOT NULL)?$/i', $text, $index)) {
        $columns = cot($index[4]);
        if (isset($index[5]) && ($index[1] === '' || !in_array($index[5], $columns, true))) {
            throw new RuntimeException('Điều kiện index chưa hỗ trợ: ' . $text);
        }
        $indexes[] = [$index[3], $index[2], $columns, $index[1] !== ''];
        return;
    }
    throw new RuntimeException('Câu lệnh SQL Server chưa hỗ trợ: ' . $text);
}

$files = array_map(static fn ($file) => basename($file, '.sql'), glob($source . '/migrations/*.sql'));
sort($files, SORT_STRING);
if ($files !== $manifest['migrationVersions']) {
    throw new RuntimeException('Danh sách migration khác manifest nguồn.');
}
foreach ($files as $version) {
    $text = file_get_contents($source . '/migrations/' . $version . '.sql');
    if ($version === '202610280004_location_transfer') {
        // The migration identifies and replaces one unnamed legacy CHECK on StockPosting.
        $pattern = '/DECLARE @old_check.*?EXEC sp_executesql @drop_check;/s';
        $text = preg_replace($pattern, '', $text, 1, $removed);
        if ($removed !== 1) {
            throw new RuntimeException('Không tìm thấy thao tác thay CHECK StockPosting');
        }
        $legacy = ['receipt_id', 'issue_id', 'return_reception_id', 'stocktake_id', 'adjustment_id', 'disposition_id'];
        $checks = array_filter(
            $tables['StockPosting']['checks'],
            static fn ($check) => array_filter($legacy, static fn ($column) => !str_contains($check[1], '`' . $column . '`')) !== []
        );
        if (count($tables['StockPosting']['checks']) - count($checks) !== 1) {
            throw new RuntimeException('Phải có đúng một CHECK StockPosting cần thay.');
        }
        $tables['StockPosting']['checks'] = $checks;
    }
    foreach (tach(preg_replace('/^\s*--[^\r\n]*/m', '', $text), ';') as $statement) {
        phanTich($statement);
    }
}

$names = array_keys($tables);
sort($names, SORT_STRING);
$links = array_map(
    static fn ($fk) => $fk[0] . '(' . implode(',', $fk[1]) . ')->' . $fk[2] . '(' . implode(',', $fk[3]) . ')',
    $foreignKeys
);
sort($links, SORT_STRING);
if ($names !== $manifest['tables'] || $links !== $manifest['foreignKeys']) {
    throw new RuntimeException('Bảng hoặc khóa ngoại chuyển đổi khác manifest nguồn.');
}

$uniqueKeys = array_map(static fn ($table) => [$table['pk']], $tables);
foreach ($indexes as [$table, $name, $columns, $unique]) {
    if (array_diff($columns, array_keys($tables[$table]['columns']))) {
        throw new RuntimeException('Index tham chiếu cột không tồn tại: ' . $name);
    }
    if ($unique) {
        $uniqueKeys[$table][] = $columns;
    }
}
foreach ($foreignKeys as [$table, $columns, $parent, $keys]) {
    if (array_diff($columns, array_keys($tables[$table]['columns'])) || !in_array($keys, $uniqueKeys[$parent], true)) {
        throw new RuntimeException('FK thiếu cột nguồn hoặc khóa duy nhất đích: ' . $table . ' → ' . $parent);
    }
}

if (($argv[1] ?? '') === '--manifest') {
    $transfer = ['tables' => [], 'foreignKeys' => $links, 'lineage' => []];
    foreach ($manifest['migrationVersions'] as $version) {
        $contents = str_replace("\r\n", "\n", file_get_contents($source . '/migrations/' . $version . '.sql'));
        $transfer['lineage'][$version] = [hash('sha256', $contents), hash('sha256', str_replace("\n", "\r\n", $contents))];
    }
    foreach ($names as $table) {
        $info = $tables[$table];
        $columns = [];
        foreach ($info['columns'] as $column => $definition) {
            $columns[$column] = str_contains($definition, ' GENERATED ALWAYS AS ') ? 'computed' :
                (preg_match('/^(?:BIGINT|INT|TINYINT|DECIMAL)\b/i', $definition) ? 'number' :
                (preg_match('/^DATETIME\(3\)/i', $definition) ? 'datetime' :
                (preg_match('/^DATE\b/i', $definition) ? 'date' : 'text')));
        }
        $transfer['tables'][$table] = ['columns' => $columns, 'pk' => $info['pk'], 'identity' => $info['identity']];
    }
    echo json_encode($transfer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
    exit;
}

$useSequences = in_array('--mariadb-sequences', $argv, true);
$output = [
    '-- PHP MVC warehouse schema for MySQL 8.4 / MariaDB 10.4. Generated by tao_cau_truc.php.',
    '-- Use the mysql CLI with a new empty database selected. DDL commits per statement.',
    'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;',
    "SET SESSION time_zone = '+00:00';",
    'SET SESSION foreign_key_checks = 1;',
];
$triggers = [];
foreach ($tables as $table => $info) {
    $lines = [];
    $triggerChecks = [];
    if (!$info['pk']) {
        throw new RuntimeException('Thiếu khóa chính: ' . $table);
    }
    if ($useSequences && $info['identity'] !== null) {
        $sequence = dinhDanh('wms_seq_' . $table);
        $output[] = "CREATE SEQUENCE $sequence START WITH 1 MINVALUE 1 MAXVALUE 9223372036854775806 NOCYCLE NOCACHE ENGINE=InnoDB;";
    }
    foreach ($info['columns'] as $column => $definition) {
        if ($useSequences && $column === $info['identity']) {
            $definition = str_replace('AUTO_INCREMENT', "DEFAULT (NEXT VALUE FOR $sequence)", $definition);
        }
        $lines[] = dinhDanh($column) . ' ' . $definition;
    }
    $lines[] = 'PRIMARY KEY ' . danhSachCot($info['pk']);
    foreach ($indexes as [$owner, $name, $columns, $unique]) {
        if ($owner === $table) {
            $lines[] = ($unique ? 'UNIQUE ' : '') . 'KEY ' . dinhDanh($name) . ' ' . danhSachCot($columns);
        }
    }
    foreach ($info['checks'] as [$name, $expression]) {
        $identity = $info['identity'];
        if (!$useSequences && $identity !== null && (str_contains($expression, dinhDanh($identity)) || $name === 'DinhMuc_override_source_check')) {
            $triggerChecks[] = preg_replace_callback('/\b(?:source_bom_id|is_plan_override|id)\b|`(\w+)`/',
                static fn ($column) => 'NEW.' . dinhDanh($column[1] ?? $column[0]), $expression);
            continue;
        }
        $lines[] = ($name === null ? '' : 'CONSTRAINT ' . dinhDanh($name) . ' ') . 'CHECK (' . $expression . ')';
    }
    $output[] = 'CREATE TABLE ' . dinhDanh($table) . " (\n  " . implode(",\n  ", $lines) .
        "\n) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;";
    foreach (['INSERT', 'UPDATE'] as $event) {
        if ($triggerChecks) {
            $name = dinhDanh($table . '_check_' . strtolower($event));
            $condition = implode(' AND ', array_map(static fn ($check) => "($check)", $triggerChecks));
            $triggers[] = "CREATE TRIGGER $name AFTER $event ON " . dinhDanh($table) . " FOR EACH ROW\nBEGIN\n" .
                "  IF NOT ($condition) THEN\n    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '$table constraint violation';\n" .
                "  END IF;\nEND//";
        }
    }
}
foreach ($foreignKeys as $index => [$table, $columns, $referenced, $keys, $name]) {
    $output[] = 'ALTER TABLE ' . dinhDanh($table) . ' ADD CONSTRAINT ' . dinhDanh($name ?? $table . '_fk_' . ($index + 1)) .
        ' FOREIGN KEY ' . danhSachCot($columns) . ' REFERENCES ' . dinhDanh($referenced) . ' ' . danhSachCot($keys) . ';';
}
if ($triggers !== []) {
    $output[] = "DELIMITER //\n" . implode("\n\n", $triggers) . "\nDELIMITER ;";
}
$output[] = trim(file_get_contents(__DIR__ . '/ma_chung_tu.sql'));
echo implode("\n\n", $output) . "\n";
