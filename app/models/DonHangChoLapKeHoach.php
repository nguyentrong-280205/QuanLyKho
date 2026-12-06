<?php
declare(strict_types=1);

namespace Kho;

use PDO;

final class DonHangChoLapKeHoach
{
    public static function danhSach(): array
    {
        // Mọi đơn đã xác nhận đều cần lập kế hoạch cho sản lượng còn thiếu, bất kể tồn kho.
        $sql = <<<'SQL'
            SELECT d.id, d.code, d.due_date AS dueDate
            FROM DonHang d
            WHERE d.status IN ('XAC_NHAN', 'DANG_GIAO')
              AND EXISTS (
                  SELECT 1 FROM ChiTietDonHang l
                  WHERE l.order_id = d.id
                    AND l.qty_base > (
                        SELECT COALESCE(SUM(k.qty_base), 0)
                        FROM ChiTietKeHoachSanXuat k
                        JOIN KeHoachSanXuat p ON p.id = k.plan_id
                        WHERE k.order_line_id = l.id AND p.status NOT IN ('TU_CHOI', 'HUY')
                    )
              )
            ORDER BY d.id DESC
            SQL;
        $rows = KetNoi::pdo()->query($sql)->fetchAll(PDO::FETCH_OBJ);
        foreach ($rows as $row) {
            $row->id = (string) $row->id;
        }
        return $rows;
    }
}
