<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/workshop-access.js.
$workshopReader = function ($principal = GiaTri::Thieu) {
    return (TuongThich::dung($_giaTri1 = (TuongThich::dung($_giaTri2 = TuongThich::goi(TuongThich::lay($principal, 'permissions'), 'includes', ['materialRequests.create'], true)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'permissions'), 'includes', ['plans.create'])) : $_giaTri2)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'permissions'), 'includes', ['plans.decide'])) : $_giaTri1);
};
return (object) [
    'workshopReader' => $workshopReader,
];
