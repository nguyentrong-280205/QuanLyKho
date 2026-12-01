<?php
declare(strict_types=1);

namespace Kho;

use PDO;
use stdClass;

final class BangChungController
{
    public static function handlers(): array
    {
        return [
            'evidence.create' => self::tao(...),
            'evidence.read' => self::taiXuong(...),
        ];
    }

    private static function tao(YeuCau $request, stdClass $principal): PhanHoi
    {
        return NghiepVu::ghi(
            $request,
            $principal,
            ['stocktakes.count', 'variances.verify', 'deliveries.confirm', 'unknownReturns.resolve'],
            'evidence.create',
            static fn(PDO $pdo, stdClass $nguoiDung): array => BangChung::taiLen($pdo, $nguoiDung, $request->body, $request->correlationId),
            201
        );
    }

    private static function taiXuong(YeuCau $request, stdClass $principal): PhanHoi
    {
        $tep = BangChung::taiXuong(KetNoi::pdo(), $principal, $request->params['id']);
        return new PhanHoi($tep['noiDung'], headers: [
            'Content-Type' => $tep['kieuTep'],
            'Content-Disposition' => "attachment; filename*=UTF-8''" . rawurlencode($tep['tenTep']),
            'Content-Length' => (string) strlen($tep['noiDung']),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ]);
    }
}
