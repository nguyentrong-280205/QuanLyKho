<?php
declare(strict_types=1);

namespace Kho;

use PDO;

final class DonHangChoLapKeHoach
{
    public static function danhSach(): array
    {
        // Đơn chỉ cần lập kế hoạch sản xuất khi phần chưa có kế hoạch và chưa xuất/giữ cho khách vượt quá tồn thành phẩm
        // đang khả dụng (đạt chất lượng, còn hạn, đã trừ hàng giữ chỗ). Đơn đủ hàng trong kho đi thẳng: kho xuất -> giao hàng.
        $sql = <<<'SQL'
            SELECT d.id, d.code, d.due_date AS dueDate
            FROM DonHang d
            WHERE d.status IN ('XAC_NHAN', 'DANG_GIAO')
              AND EXISTS (
                  SELECT 1 FROM ChiTietDonHang l
                  WHERE l.order_id = d.id AND (
                      l.qty_base
                      - (SELECT COALESCE(SUM(k.qty_base), 0)
                         FROM ChiTietKeHoachSanXuat k
                         JOIN KeHoachSanXuat p ON p.id = k.plan_id
                         WHERE k.order_line_id = l.id AND p.status NOT IN ('TU_CHOI', 'HUY'))
                      - (SELECT COALESCE(SUM(x.qty_base), 0)
                         FROM ChiTietPhieuXuat x
                         JOIN PhieuXuatKho h ON h.id = x.issue_id AND h.allocation_generation = x.generation
                         WHERE x.order_line_id = l.id
                           AND (h.status IN ('DA_PHAN_BO', 'HOAN_THANH')
                                OR (h.status = 'DA_XAC_NHAN' AND h.expires_at > UTC_TIMESTAMP(3))))
                  ) > (
                      SELECT COALESCE(SUM(t.qty_on_hand - t.qty_reserved), 0)
                      FROM TonKho t
                      JOIN ViTriLuuKho v ON v.id = t.location_id
                      JOIN Kho kho ON kho.id = v.warehouse_id AND kho.type = 'FINISHED'
                      JOIN LoThanhPham lo ON lo.id = t.product_lot_id
                      WHERE lo.product_id = l.product_id AND t.quality_bucket = 'DAT' AND lo.expires_on >= CURDATE()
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
