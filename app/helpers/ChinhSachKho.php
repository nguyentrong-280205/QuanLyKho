<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/shared/business-policy.js.
return TuongThich::goi(TuongThich::toanCuc('Object'), 'freeze', [(object) [
    'revision' => 'FS-20261015',
    'currency' => 'VND',
    'moneyRounding' => 'HALF_UP_LINE',
    'wastagePercent' => '0',
    'reservationMinutes' => 120,
    'reservationMaxMinutes' => 240,
    'reservationMaxRenewals' => 1,
    'stocktakeMode' => 'FROZEN_SCOPE',
    'stocktakeLeaseMinutes' => 60,
    'stocktakeMaxMinutes' => 240,
    'stocktakeRenewMinutes' => 60,
    'capacityReservations' => false,
    'capacityDimensions' => TuongThich::mang(['MASS', 'CAPACITY_VOLUME']),
    'expiryBoundary' => 'END_OF_BUSINESS_DATE',
    'businessTimeZone' => 'Asia/Ho_Chi_Minh',
]]);
