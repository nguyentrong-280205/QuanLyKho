<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/shared/sql-pattern.js.
$contains = function ($value = GiaTri::Thieu) {
    return TuongThich::toan('+', TuongThich::toan('+', '%', TuongThich::goi($value, 'replace', [TuongThich::mau('[~%_\\[]', 'g'), '~$&'])), '%');
};
return (object) [
    'contains' => $contains,
];
