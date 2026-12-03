<?php
declare(strict_types=1);

require dirname(__DIR__) . '/core/bootstrap.php';

use Kho\BangChung;
use Kho\BangChungController;
use Kho\LoiHttp;

$tepHopLe = [
    'image/png' => "\x89PNG\r\n\x1A\n",
    'image/jpeg' => "\xFF\xD8\xFF\xE0",
    'application/pdf' => '%PDF-1.7' . str_repeat(' ', (500 * 1024) - strlen('%PDF-1.7')),
];
foreach ($tepHopLe as $kieuTep => $noiDung) {
    if (BangChung::giaiMaNoiDung($kieuTep, base64_encode($noiDung)) !== $noiDung) {
        throw new RuntimeException('Nội dung giải mã sai.');
    }
}

$tepTuChoi = [
    ['text/html', base64_encode('<p>Ví dụ</p>'), 'EVIDENCE_FORMAT'],
    ['image/png', 'YW Jj', 'EVIDENCE_FORMAT'],
    ['image/png', 'AA=A', 'EVIDENCE_FORMAT'],
    ['image/png', '', 'EVIDENCE_FORMAT'],
    ['image/png', base64_encode('plain text'), 'EVIDENCE_SIZE_OR_SIGNATURE'],
    ['image/jpeg', base64_encode("\xFF\xD8\xFF"), 'EVIDENCE_SIZE_OR_SIGNATURE'],
    ['application/pdf', base64_encode($tepHopLe['application/pdf'] . ' '), 'EVIDENCE_SIZE_OR_SIGNATURE'],
];
foreach ($tepTuChoi as [$kieuTep, $chuoiMaHoa, $maLoi]) {
    try {
        BangChung::giaiMaNoiDung($kieuTep, $chuoiMaHoa);
    } catch (LoiHttp $loi) {
        if ($loi->status === 422 && $loi->errorCode === $maLoi) {
            continue;
        }
        throw $loi;
    }
    throw new RuntimeException('Tệp không hợp lệ vẫn được chấp nhận.');
}
if (array_keys(BangChungController::handlers()) !== ['evidence.create', 'evidence.read']) {
    throw new RuntimeException('Thiếu tuyến xử lý bằng chứng.');
}

echo "PASS: MIME, chữ ký PNG/JPEG/PDF, base64, giới hạn 500 KiB và điểm vào controller.\n";
