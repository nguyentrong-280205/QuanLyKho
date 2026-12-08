<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/business.js.
$createBusiness = function ($pool = GiaTri::Thieu, $config = GiaTri::Thieu, $contract = GiaTri::Thieu) use (&$createBusinessContext) {
    $context = ($createBusinessContext)($pool, $config);
    $handlers = (object) [
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/production/assignment-controller'), 'createAssignmentController', [TuongThich::goi(CacMoDun::lay('modules/production/assignment-service'), 'createAssignmentService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/orders/draft-deletion'), 'createDraftDeletionHandlers', [$context])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/warehouse/controller'), 'createWarehouseController', [TuongThich::goi(CacMoDun::lay('modules/warehouse/service'), 'createWarehouseService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/orders/controller'), 'createOrderController', [TuongThich::goi(CacMoDun::lay('modules/orders/service'), 'createOrderService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/customers/controller'), 'createLookupController', [TuongThich::goi(CacMoDun::lay('modules/customers/service'), 'createLookupService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/production/controller'), 'createProductionController', [TuongThich::goi(CacMoDun::lay('modules/production/service'), 'createProductionService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/production/request-controller'), 'createRequestController', [TuongThich::goi(CacMoDun::lay('modules/production/request-service'), 'createRequestService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/purchasing/controller'), 'createPurchasingController', [TuongThich::goi(CacMoDun::lay('modules/purchasing/service'), 'createPurchasingService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/qc/controller'), 'createQcController', [TuongThich::goi(CacMoDun::lay('modules/qc/service'), 'createQcService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/inventory/controller'), 'createInventoryController', [TuongThich::goi(CacMoDun::lay('modules/inventory/service'), 'createInventoryService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/returns/controller'), 'createReturnController', [TuongThich::goi(CacMoDun::lay('modules/returns/service'), 'createReturnService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/stocktake/controller'), 'createStocktakeController', [TuongThich::goi(CacMoDun::lay('modules/stocktake/service'), 'createStocktakeService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/reports/controller'), 'createReportController', [TuongThich::goi(CacMoDun::lay('modules/reports/service'), 'createReportService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/dispositions/controller'), 'createDispositionController', [TuongThich::goi(CacMoDun::lay('modules/dispositions/service'), 'createDispositionService', [$context])])),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/returns/unknown-controller'), 'createUnknownReturnController', [TuongThich::goi(CacMoDun::lay('modules/returns/unknown-service'), 'createUnknownReturnService', [$context])])),
        ...TuongThich::thuocTinh(HoSoKhachHangController::handlers()),
        ...TuongThich::thuocTinh(TuongThich::goi(CacMoDun::lay('modules/customers/source-controller'), 'createSourceLookupController', [TuongThich::goi(CacMoDun::lay('modules/customers/source-service'), 'createSourceLookupService', [$context])])),
    ];
    return (object) [
        'context' => $context,
        'handlers' => $handlers,
    ];
};
$_giaTri1 = CacMoDun::lay('shared/business-context');
$createBusinessContext = TuongThich::lay($_giaTri1, 'createBusinessContext');
return (object) [
    'createBusiness' => $createBusiness,
];
