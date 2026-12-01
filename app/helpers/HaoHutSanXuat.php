<?php
declare(strict_types=1);

namespace Kho;

/*
 * Tỷ lệ hao hụt cho phép khi lập kế hoạch sản xuất (sản xuất dư để bù hàng QC không đạt).
 * Tổng KHSX của một dòng đơn được phép tới lượng đặt + phần hao hụt, làm tròn xuống số nguyên chai/lon.
 * Ví dụ 5%: đơn 50 lon → lập tối đa 52 lon; đơn 10 lon → 10 lon (0,5 lon làm tròn xuống 0).
 * Cấu hình bằng KHSX_TY_LE_HAO_HUT (phần trăm, 0–50; mặc định 5). Đặt 0 để tắt.
 */
final class HaoHutSanXuat
{
    public const MAC_DINH = '5';
    public const TOI_DA = '50';

    /** Phần trăm hao hụt đang áp dụng, dạng chuỗi thập phân. */
    public static function tyLe(): string
    {
        $giaTri = trim((string) CauHinh::lay('KHSX_TY_LE_HAO_HUT', self::MAC_DINH));
        if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $giaTri) || bccomp($giaTri, self::TOI_DA, 2) > 0) {
            return self::MAC_DINH;
        }
        return $giaTri;
    }

    /** Lượng hao hụt được lập thêm cho lượng đặt (số nguyên, làm tròn xuống). */
    public static function phanDu(string $luongDat): string
    {
        $du = bcdiv(bcmul($luongDat, self::tyLe(), 8), '100', 8);
        return bcadd(bcadd($du, '0', 0), '0', 6);
    }

    /** Tổng sản lượng KHSX tối đa cho một dòng đơn: lượng đặt + phần hao hụt. */
    public static function toiDa(string $luongDat): string
    {
        return bcadd($luongDat, self::phanDu($luongDat), 6);
    }
}
