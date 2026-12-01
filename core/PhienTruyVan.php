<?php
declare(strict_types=1);

namespace Kho;

use LogicException;
use PDO;
use PDOStatement;
use stdClass;

final class PhienTruyVan
{
    private const JSON_COLUMNS = [
        'before', 'after', 'response', 'capacity_snapshot', 'empty_location_ids',
        'breakdown', 'factors_snapshot', 'evidence_ids',
    ];

    public function __construct(public readonly PDO $pdo) {}

    public static function chuanBi(PDO $pdo, string $sql): PDOStatement
    {
        return $pdo->prepare($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlsrv'
            ? $sql : CauLenhMysql::chuyen($sql));
    }

    public static function them(PDO $pdo, string $sql, array $params): string
    {
        $statement = self::chuanBi($pdo, $sql);
        self::chay($statement, $params);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlsrv') {
            $id = $statement->fetchColumn();
            $statement->closeCursor();
        } else {
            $statement->closeCursor();
            if (CauHinh::lay('DB_ID_STRATEGY') === 'mariadb-sequence') {
                if (!preg_match('/^\s*INSERT INTO (?:dbo\.)?[\x60\[]?([a-zA-Z][a-zA-Z0-9_]{0,55})[\x60\]]?\s*\(/i', $sql, $target)) {
                    throw new LogicException('Không xác định được sequence của bảng.');
                }
                $id = $pdo->query('SELECT PREVIOUS VALUE FOR ' . 'wms_seq_' . $target[1])->fetchColumn();
            } else {
                $id = $pdo->lastInsertId();
            }
        }
        if ($id === false || !preg_match('/^[1-9][0-9]*$/D', (string) $id)) {
            throw new LogicException('Không nhận được ID do cơ sở dữ liệu cấp.');
        }
        return (string) $id;
    }

    public function execute(string $sql, mixed $params = null): MangGiaTri
    {
        $stmt = self::chuanBi($this->pdo, $sql);
        self::chay($stmt, TuongThich::phanTu($params ?? []));
        if ($stmt->columnCount() > 0) {
            $types = [];
            if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlsrv') {
                for ($i = 0; $i < $stmt->columnCount(); ++$i) {
                    $meta = $stmt->getColumnMeta($i);
                    if (isset($meta['name'], $meta['sqlsrv:decl_type'])) {
                        $types[$meta['name']] = $meta['sqlsrv:decl_type'];
                    }
                }
            }
            $result = new MangGiaTri(array_map(static fn ($row) => self::hang($row, $types), $stmt->fetchAll(PDO::FETCH_ASSOC)));
        } else {
            $result = (object) ['affectedRows' => $stmt->rowCount()];
        }
        $stmt->closeCursor();
        return new MangGiaTri([$result, new MangGiaTri()]);
    }

    private static function chay(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $i => $value) {
            if ($value instanceof SoNguyenLon) {
                $value = $value->giaTri;
            }
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_bool($value) => PDO::PARAM_BOOL,
                is_int($value) => PDO::PARAM_INT,
                is_float($value) && is_finite($value) && floor($value) === $value => PDO::PARAM_INT,
                is_string($value) => PDO::PARAM_STR,
                default => throw new LogicException('Kiểu tham số SQL không hợp lệ.'),
            };
            $stmt->bindValue($i + 1, $value, $type);
        }
        $stmt->execute();
    }

    public static function hang(array $row, array $types = []): stdClass
    {
        foreach ($row as $key => &$value) {
            if ($value === null) {
                continue;
            }
            if ($key === 'id' || str_ends_with($key, '_id')
                || (is_int($value) && preg_match('/(^|_)(amount|price|qty|quantity|capacity|factor)(_|$)/', $key))) {
                $value = (string) $value;
            } elseif (($types[$key] ?? null) === 'bigint' && is_string($value)) {
                $digits = ltrim($value, '-');
                if (strlen($digits) < 16 || (strlen($digits) === 16 && strcmp($digits, '9007199254740991') <= 0)) {
                    $value = (int) $value;
                }
            } elseif (($types[$key] ?? null) === 'bit') {
                $value = (bool) $value;
            } elseif (in_array($key, self::JSON_COLUMNS, true) && is_string($value)) {
                $value = TuongThich::nhap(json_decode($value, false, 128, JSON_THROW_ON_ERROR));
            } elseif (is_string($value) && preg_match('/^(\d{4}-\d\d-\d\d)[ T](\d\d:\d\d:\d\d)(?:\.(\d{1,7}))?$/D', $value, $date)
                && preg_match('/(?:_at|_until|_cutoff)$/D', $key)) {
                $value = $date[1] . ' ' . $date[2] . '.' . substr(str_pad($date[3] ?? '', 3, '0'), 0, 3);
            }
        }
        unset($value);
        return (object) $row;
    }
}
