<?php
declare(strict_types=1);

namespace Kho;

/**
 * Converts the fixed dialect fragments shared by the legacy repository queries.
 * SQL is composed from repository constants and allowlisted identifiers.
 */
final class CauLenhMysql
{
    public static function chuyen(string $sql): string
    {
        $sql = trim($sql);
        if (str_contains($sql, 'FROM sys.foreign_key_columns f')) {
            return 'SELECT TABLE_NAME AS table_name,COLUMN_NAME AS column_name
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_SCHEMA=DATABASE()
                    AND REFERENCED_TABLE_NAME=? AND REFERENCED_COLUMN_NAME=\'id\'';
        }
        $sql = str_replace([
            'TABLE_CATALOG=DB_NAME() AND TABLE_SCHEMA=\'dbo\'',
            'CONVERT(date,DATEADD(hour,7,SYSUTCDATETIME()))',
            'DATEADD(day,1,DATEADD(hour,-7,CONVERT(datetime2(3),?)))',
            'DATEADD(hour,-7,CONVERT(datetime2(3),?))',
            'DATEADD(second,12,SYSUTCDATETIME())',
            'DATEADD(minute,-31,created_at)',
            'DATEADD(minute,-31,last_seen_at)',
            'DATEADD(minute,-31,idle_expires_at)',
            'CONVERT(decimal(20,6),SUM(qty_received))',
            'CONVERT(decimal(20,6),0)',
            'SYSUTCDATETIME()',
            ' AS bit)',
            "ESCAPE N'~'",
            'dbo.[',
            ' OUTPUT INSERTED.id AS id',
        ], [
            'TABLE_SCHEMA=DATABASE()',
            'DATE(UTC_TIMESTAMP(3) + INTERVAL 7 HOUR)',
            'DATE_ADD(DATE_SUB(CAST(? AS DATETIME(3)), INTERVAL 7 HOUR), INTERVAL 1 DAY)',
            'DATE_SUB(CAST(? AS DATETIME(3)), INTERVAL 7 HOUR)',
            'DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 12 SECOND)',
            'DATE_SUB(created_at, INTERVAL 31 MINUTE)',
            'DATE_SUB(last_seen_at, INTERVAL 31 MINUTE)',
            'DATE_SUB(idle_expires_at, INTERVAL 31 MINUTE)',
            'CAST(SUM(qty_received) AS DECIMAL(20,6))',
            'CAST(0 AS DECIMAL(20,6))',
            'UTC_TIMESTAMP(3)',
            ' AS UNSIGNED)',
            "ESCAPE '~'",
            '[',
            '',
        ], $sql);
        $sql = preg_replace('/\[(\w+)\]/', '`$1`', $sql);
        $sql = preg_replace('/\bOFFSET (\d+) ROWS FETCH NEXT (\d+) ROWS ONLY\b/i', 'LIMIT $2 OFFSET $1', $sql);
        $sql = preg_replace('/^WITH lineage AS\s*\(/i', 'WITH RECURSIVE lineage AS (', $sql);
        if (preg_match('/^SELECT TOP\s*\(?(\d+)\)?\s+/i', $sql, $top)) {
            $sql = 'SELECT ' . substr($sql, strlen($top[0])) . ' LIMIT ' . $top[1];
        }
        if (preg_match_all('/\s+WITH\s*\((?:UPDLOCK,\s*)?HOLDLOCK(?:,\s*ROWLOCK)?\)/i', $sql, $hints)) {
            $exclusive = str_contains(implode('', $hints[0]), 'UPDLOCK');
            $sql = str_replace($hints[0], '', $sql) . ($exclusive ? ' FOR UPDATE' : ' LOCK IN SHARE MODE');
        }
        return $sql;
    }
}
