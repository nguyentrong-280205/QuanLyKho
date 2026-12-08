<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class QuyTrinhController
{
    public function __construct(private readonly XacThuc $auth, private readonly HopDongBieuMau $contract)
    {
    }

    public function trangChu(YeuCau $request): PhanHoi
    {
        $principal = $this->principal($request);
        if ($principal === null) {
            return $this->login();
        }
        $request->docDuLieu();
        $scope = self::text($request->query['timPhamVi'] ?? null);
        if ($scope !== '') {
            // Ô tìm kiếm chung trên header (HeaderSearch.jsx): chuyển tới trang của phạm vi với ?q=.
            $q = trim(self::text($request->query['q'] ?? null));
            if (!isset(TimKiemChung::phamVi($principal)[$scope]) || $q === '') {
                return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/');
            }
            return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . $scope . '?' . http_build_query(['q' => mb_substr($q, 0, 100)]));
        }
        $title = 'Trang chủ';
        $pagePath = '';
        $logoutKey = YeuCau::maNgauNhien();
        $reports = in_array('reports.read', $principal->permissions, true);
        $inventory = in_array('inventory.search', $principal->permissions, true);
        $activities = $notices = $assignments = $plans = [];
        $ops = new TruyVanGiaoDien();
        $paging = ['page' => '1', 'pageSize' => '8'];
        $activityPath = $reports ? 'reports?view=movements' : 'inventory?view=ledger';
        if ($reports || $inventory) {
            $activities = $ops->doc($reports ? '/reports/movements' : '/inventory/ledger', $paging, $request, $principal)->data;
        }
        if ($reports) {
            $notices = $ops->doc('/reports/alerts', $paging, $request, $principal)->data;
        }
        if (in_array('materialRequests.create', $principal->permissions, true)) {
            $plans = $ops->doc('/production-plans/receiving-queue', $paging + ['audience' => 'WORKSHOP'], $request, $principal)->data;
        }
        if (array_intersect(['issues.allocate', 'issues.postMaterial'], $principal->permissions)) {
            $assignments = $ops->doc('/material-assignments', $paging, $request, $principal)->data;
        }
        $productRequestReminders = ViecChoXuLy::nhacNhapThanhPham($principal);
        return GiaoDienController::hienThi('workflows/trang_chu', compact(
            'principal', 'title', 'pagePath', 'logoutKey', 'reports', 'inventory', 'activities',
            'activityPath', 'notices', 'assignments', 'plans', 'productRequestReminders',
        ));
    }

    public function chucNang(YeuCau $request, string $pagePath, string $key): PhanHoi
    {
        $principal = $this->principal($request);
        if ($principal === null) {
            return $this->login();
        }
        $request->docDuLieu();
        if (isset($request->query['q'])) {
            $request->query['q'] = trim($request->query['q']);
        }
        if ($pagePath === 'orders' && $principal->customerId !== null) {
            return (new DonHangWebController($this->auth, $this->contract))->hienThi($request, $principal);
        }
        return $this->hienThiChucNang($request, $pagePath, $key, $principal);
    }

    public function demViecChoXuLy(YeuCau $request): PhanHoi
    {
        $principal = $this->auth->kiemTra($request, ghiHoatDong: false);
        return PhanHoi::json(['counts' => (object) ViecChoXuLy::dem($request, $principal)], 200, ['Cache-Control' => 'no-store']);
    }

    public function demDonChoLapKeHoach(YeuCau $request): PhanHoi
    {
        $principal = $this->auth->kiemTra($request);
        if ($principal->customerId !== null || !in_array('plans.create', $principal->permissions, true)) {
            throw new LoiHttp(403, 'FORBIDDEN', 'Không có quyền lập kế hoạch sản xuất.');
        }
        return PhanHoi::json(['total' => count(DonHangChoLapKeHoach::danhSach())], 200, ['Cache-Control' => 'no-store']);
    }

    public function demPhanCongChoCapNguyenLieu(YeuCau $request): PhanHoi
    {
        $principal = $this->auth->kiemTra($request);
        if ($principal->customerId !== null || !in_array('materialRequests.create', $principal->permissions, true)) {
            throw new LoiHttp(403, 'FORBIDDEN', 'Không có quyền lập yêu cầu cấp nguyên liệu.');
        }
        $sources = ViecChoXuLy::phanCongCapNguyenLieu(new TruyVanGiaoDien(), $request, $principal);
        $total = count(array_filter($sources, static fn (stdClass $source): bool => $source->canCreateRequest));
        return PhanHoi::json(['total' => $total], 200, ['Cache-Control' => 'no-store']);
    }

    private function hienThiChucNang(YeuCau $request, string $pagePath, string $key, stdClass $principal): PhanHoi
    {
        if ($pagePath === 'lots') {
            if (($request->query['type'] ?? '') === 'material' && in_array('materialLots.read', $principal->permissions, true)
                || !in_array('productLots.read', $principal->permissions, true)) {
                $key = 'materialLots';
            }
        }
        $resource = $this->contract->resource($key);
        $allowed = $this->contract->allowed($resource, $key, $principal);
        $workshop = in_array('materialRequests.create', $principal->permissions, true);
        if ($pagePath === 'workshop-assignments' && !$workshop) {
            unset($allowed['plans.queue']);
        }
        if ($allowed === []) {
            throw new LoiHttp(403, 'FORBIDDEN', 'Không có quyền thực hiện chức năng.');
        }
        $endpoint = $resource['endpoint'];
        $selection = $request->query['op'] ?? (isset($request->query['create'], $allowed[$key . '.create']) ? $key . '.create' : null);
        $choices = ['type' => $key === 'materialLots' ? 'material' : 'product'];
        if ($pagePath !== 'lots') {
            $choices = [];
        }
        $baseUrl = CauHinh::duongDanGoc() . '/' . $pagePath;
        $title = $pagePath === 'storage-locations' ? 'Vị trí lưu kho' : $resource['title'];
        $logoutKey = YeuCau::maNgauNhien();
        $ops = new TruyVanGiaoDien();
        $listKeys = $pagePath === 'materials/issues' ? ['q', 'status', 'page', 'queuePage'] : ['q', 'status', 'page'];
        $listQuery = array_filter(array_intersect_key($request->query, array_flip($listKeys)), static fn ($value) => $value !== '');
        $context = compact('principal', 'pagePath', 'title', 'logoutKey', 'resource', 'allowed', 'choices', 'listQuery');
        $context['presentation'] = $this->contract;
        $noticeOperation = self::text($request->query['notice'] ?? null);
        $context['successNotice'] = isset($allowed[$noticeOperation])
            ? self::successNotice($noticeOperation, $allowed[$noticeOperation], $resource) : null;
        if ($key === 'stocktakes' && isset($allowed['adjustments.decide'])) {
            $context['successNotice'] = match ($noticeOperation) {
                'adjustment.approved' => 'Đã duyệt và ghi sổ điều chỉnh tồn kho.',
                'adjustment.rejected' => 'Đã từ chối và chuyển lại cho quản lý kho xác minh.',
                default => $context['successNotice'],
            };
        }

        if ($selection === null) {
            if ($request->method === 'POST') {
                throw new LoiHttp(405, 'METHOD_NOT_ALLOWED', 'Phải chọn thao tác từ màn hình nghiệp vụ.');
            }
            $selection = $this->operationId($allowed, $endpoint, 'GET');
            if ($pagePath === 'workshop-assignments') {
                $selection = $workshop && isset($allowed['plans.queue']) ? 'plans.queue' : $selection;
                $request->query['audience'] ??= 'WORKSHOP';
            }
            if ($selection === null) {
                // Không có quyền xem danh sách chính của trang: từ chối thay vì dựng trang trống.
                throw new LoiHttp(403, 'FORBIDDEN', 'Bạn không có quyền truy cập trang này.');
            }
        }
        if (!isset($allowed[$selection])) {
            throw new LoiHttp(403, 'FORBIDDEN', 'Không có quyền thực hiện thao tác.');
        }
        $materialIssuePage = $pagePath === 'materials/issues';
        if ($materialIssuePage && $selection === 'materialAssignments.list' && $request->method === 'GET') {
            $requestId = self::text($request->query['requestId'] ?? null);
            if ($requestId !== '') {
                $entry = $this->phieuXuongXuat($ops, $request, $principal, $requestId);
                if ($entry === null) {
                    throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy phiếu xưởng trong phạm vi của bạn.');
                }
                return GiaoDienController::hienThi('workflows/chi_tiet_phieu_xuong_xuat', $context + ['entry' => $entry]);
            }
        }
        [$path, $method, $definition, $label] = $allowed[$selection];
        $params = [];
        $query = [];
        $paramFields = [];
        $filterFields = [];
        foreach ($definition->parameters ?? [] as $param) {
            $schema = $this->contract->schema($param->schema);
            $name = $param->name;
            if ($param->in === 'path') {
                $paramFields[$name] = $schema;
                $supplied = $request->method === 'POST' ? self::text($_POST['params'][$name] ?? null) : ($request->query[$name] ?? '');
                if ($supplied !== '') {
                    $params[$name] = $supplied;
                }
            } elseif ($param->in === 'query') {
                $filterFields[$name] = $schema + ['requiredField' => $param->required ?? false];
                if (($request->query[$name] ?? '') !== '') {
                    $query[$name] = $request->query[$name];
                }
            }
        }
        $defaults = $resource['listParams'] ?? [];
        $isPrimary = $path === $endpoint;
        if ($isPrimary && isset($filterFields['kind'], $defaults['kind'])) {
            $query['kind'] = $defaults['kind'];
            unset($filterFields['kind']);
        }
        if ($path === '/production-plans/receiving-queue') {
            $query['audience'] ??= match ($pagePath) {
                'workshop-assignments' => 'WORKSHOP', 'purchases' => 'PURCHASING', default => 'PLANNING',
            };
        }
        if ($method === 'GET') {
            if ($request->method === 'POST') {
                throw new LoiHttp(405, 'METHOD_NOT_ALLOWED', 'Thao tác tra cứu sử dụng GET.');
            }
            $rows = $meta = $detail = $message = null;
            $inbox = [];
            $issueQueue = null;
            $assignOptions = null;
            $status = 200;
            if (count($params) === count($paramFields)) {
                try {
                    $result = $ops->doc($path, $query, $request, $principal, $params);
                    if (is_array($result->data ?? null) || is_array($result)) {
                        $rows = $result->data ?? $result;
                        $meta = $result->meta ?? null;
                    } else {
                        $detail = $result->data ?? $result;
                        $this->kiemTraLoai($detail, $defaults);
                    }
                } catch (LoiHttp $error) {
                    if ($error->status !== 422) {
                        throw $error;
                    }
                    $message = $error->getMessage();
                    $status = 422;
                }
            }
            if ($isPrimary && $status === 200) {
                if (isset($allowed['plans.queue']) && ($pagePath === 'production-plans' || $pagePath === 'purchases')) {
                    $audience = $pagePath === 'purchases' ? 'PURCHASING' : 'PLANNING';
                    $permission = $audience === 'PURCHASING' ? 'purchases.create' : 'plans.create';
                    if (in_array($permission, $principal->permissions, true)) {
                        $inbox = $ops->doc('/production-plans/receiving-queue', ['audience' => $audience, 'page' => '1', 'pageSize' => '20'], $request, $principal)->data;
                    }
                } elseif ($pagePath === 'materials/issues' && isset($allowed['materialAssignments.list'])) {
                    $queuePage = max(1, (int) ($request->query['queuePage'] ?? 1));
                    $issueQueue = $ops->doc('/material-assignments', ['page' => (string) $queuePage, 'pageSize' => '20'], $request, $principal);
                    if (isset($allowed['materialAssignments.assign'])) {
                        $assignOptions = $ops->doc('/material-assignment-options', [], $request, $principal)->data;
                    }
                }
            }
            if ($materialIssuePage && $selection === 'materialAssignments.list' && $meta !== null) {
                $issueQueue = (object) ['data' => $rows, 'meta' => $meta];
                if (isset($allowed['materialAssignments.assign'])) {
                    $assignOptions = $ops->doc('/material-assignment-options', [], $request, $principal)->data;
                }
                $rows = null;
            }
            $productRequestReminders = $isPrimary && $selection === 'productRequests.list' && $status === 200
                ? ViecChoXuLy::nhacNhapThanhPham($principal) : [];
            $contextId = $params['id'] ?? null;
            $pendingOrders = $isPrimary && $pagePath === 'production-plans' && isset($allowed['plans.create'])
                ? DonHangChoLapKeHoach::danhSach() : [];
            // Đơn đã được giám đốc xác nhận, kho chưa xuất đủ: hiện ngay trên trang Xuất kho thành phẩm (không phải mở form mới thấy).
            $pendingSaleOrders = [];
            if ($isPrimary && $pagePath === 'finished-goods/issues' && isset($allowed['issues.allocate']) && $selection === 'issues.list') {
                foreach ($ops->doc('/lookups/allocation-sources', [], $request, $principal)->data as $source) {
                    // Đơn được đưa vào hàng chờ xuất sau khi đã nhập thành phẩm từ kế hoạch.
                    // Đơn đã lập phiếu xuất cho đủ số lượng thì không hiện nữa.
                    if (($source->family ?? '') === 'ISSUE' && ($source->kind ?? '') === 'SALE' && DonHangSanSangXuat::sanSang((string) $source->id)
                        && DonHangSanSangXuat::conPhaiLapPhieu((string) $source->id)) {
                        $pendingSaleOrders[] = $source;
                    }
                }
            }
            $references = new ThamChieuYeuCauGiaoDien($ops, $request, $principal);
            $purpose = $resource['endpoint'] === '/product-requests' ? 'PRODUCT' : 'MATERIAL';
            $requestAssignments = in_array($selection, ['materialRequests.list', 'productRequests.list'], true) && $rows !== null
                ? $references->choDanhSach($rows, $purpose) : [];
            $materialRequestReference = null;
            if (in_array($selection, ['materialRequests.read', 'productRequests.read'], true) && isset($detail->id)) {
                $materialRequestReference = $references->choDanhSach([$detail], $purpose)[(string) $detail->id] ?? null;
                $detail->planLineName = ThamChieuYeuCauGiaoDien::nhanPhanCong($materialRequestReference, $detail->planLineId ?? '');
                if (($materialRequestReference->workshopName ?? null) !== null) {
                    $detail->workshopName = $materialRequestReference->workshopName;
                }
            }
            $issueSource = $materialIssuePage && $selection === 'issues.read' && isset($detail->sourceId, $allowed['materialAssignments.list'])
                ? $this->phieuXuongXuat($ops, $request, $principal, $detail->sourceId) : null;
            $names = TenThamChieuGiaoDien::cho($request, $principal, $ops);
            $lotPackagingLabel = $selection === 'productLots.read' && $detail !== null
                ? $this->nhanQuyCachLo($detail) : null;
            $locationOverview = $isPrimary && $pagePath === 'storage-locations' && $status === 200
                ? $this->tongQuanViTri($ops, $request, $principal) : null;
            if ($selection === 'stocktakes.read' && $detail !== null) {
                $context['contextQuery'] = ['stocktakeId' => (string) $detail->id];
            }
            return GiaoDienController::hienThi('workflows/danh_sach', $context + compact(
                'selection', 'query', 'filterFields', 'paramFields', 'rows', 'meta', 'detail', 'isPrimary',
                'message', 'contextId', 'params', 'label', 'inbox', 'assignOptions', 'pendingOrders', 'pendingSaleOrders', 'materialRequestReference', 'requestAssignments', 'issueQueue', 'issueSource',
                'names', 'locationOverview', 'productRequestReminders', 'lotPackagingLabel',
            ), $status);
        }

        [$fields, $required] = $this->contract->fields($definition);
        $record = $this->banGhi($ops, $allowed, $endpoint, $path, $params, $request, $principal);
        if ($selection === 'warehouses.updateLocation' && isset($params['id'], $params['locationId'])) {
            $record = $this->viTriKho($ops, $request, $principal, $params['id'], $params['locationId']);
        }
        $this->kiemTraLoai($record, $defaults);
        $uiFields = BieuMauDong::truong($this->contract, $resource, $selection, $path);
        $names = TenThamChieuGiaoDien::cho($request, $principal, $ops);
        $fixedFields = [];
        if ($selection === 'materialLots.create') {
            $defaults['code'] = 'AUTO';
            $fixedFields['code'] = 'Hệ thống tự sinh theo nguyên liệu';
        } elseif ($selection === 'materialLots.update') {
            unset($fields['code'], $fields['itemId']);
            $fixedFields = ['code' => $record->code, 'itemId' => $record->itemName ?? $record->itemId];
        }
        $historicalProductLot = $selection === 'productLots.update' && ($record->hasHistory ?? false);
        if ($selection === 'productLots.create') {
            $fixedFields['code'] = 'Hệ thống tự sinh theo thành phẩm';
        } elseif ($historicalProductLot) {
            $fixedFields = [
                'code' => $record->code,
                'itemId' => $record->itemName ?? $record->itemId,
                'manufacturedOn' => (new \DateTimeImmutable($record->manufacturedOn))->format('d/m/Y'),
                'expiresOn' => (new \DateTimeImmutable($record->expiresOn))->format('d/m/Y'),
                'packagingVersionId' => $this->nhanQuyCachLo($record),
            ];
        }
        $values = $method === 'PUT' ? self::mang($record) : [];
        $values['expectedVersion'] = ($request->query['version'] ?? '') !== '' ? $request->query['version'] : ($record->version ?? null);
        if ($selection === 'stocktakes.submitCount' && ($request->query['version'] ?? '') === '') {
            $counts = array_column((array) ($record->counts ?? []), null, 'id');
            $values['expectedVersion'] = $counts[$params['countId'] ?? '']->version ?? null;
        }
        $values['expectedAllocationVersion'] = $record->allocationVersion ?? null;
        $values['scopeGeneration'] = $record->scopeGeneration ?? null;
        foreach ($fields as $name => $schema) {
            if (($request->query[$name] ?? '') !== '' && !isset($values[$name]) && ($schema['type'] ?? 'string') === 'string') {
                $values[$name] = $request->query[$name];
            }
        }
        $values += $defaults;
        if ($selection === 'orders.create') {
            $delivery = $ops->doc('/orders/delivery-defaults', [], $request, $principal);
            $values += (array) ($delivery->data ?? $delivery);
        }
        // Ngữ cảnh (giữ qua GET và POST): biên bản của chênh lệch kiểm kê, phiếu/biên bản của bằng chứng.
        $contextQuery = [];
        foreach (['stocktakeId', 'issueId', 'warehouseId'] as $contextKey) {
            $contextValue = self::text($request->method === 'POST' ? ($_POST['context'][$contextKey] ?? null) : ($request->query[$contextKey] ?? null));
            if (ctype_digit($contextValue)) {
                $contextQuery[$contextKey] = $contextValue;
            }
        }
        if ($selection === 'evidence.create') {
            if ($key === 'stocktakes') {
                $values['stocktakeId'] = $contextQuery['stocktakeId'] ?? null;
            } elseif (in_array($key, ['materialIssues', 'saleIssues'], true)) {
                $values['issueId'] = $contextQuery['issueId'] ?? null;
            }
            $values['warehouseId'] ??= $contextQuery['warehouseId'] ?? null;
        }
        $adjustment = null;
        if ($selection === 'adjustments.decide') {
            if (!isset($contextQuery['stocktakeId'], $params['id'])
                || !in_array($values['decision'] ?? null, ['APPROVE', 'REJECT'], true)) {
                throw new LoiHttp(422, 'ADJUSTMENT_CONTEXT_REQUIRED', 'Hãy mở chi tiết biên bản rồi chọn Duyệt hoặc Từ chối ở đề nghị.');
            }
            $result = $ops->doc('/stocktakes/{id}', [], $request, $principal, ['id' => $contextQuery['stocktakeId']]);
            $record = $result->data ?? $result;
            $adjustment = array_column((array) ($record->adjustments ?? []), null, 'id')[$params['id']] ?? null;
            if ($adjustment === null) {
                throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy đề nghị trong biên bản này.');
            }
            $values['expectedVersion'] = $request->query['version'] ?? $adjustment->version;
            $values['scopeGeneration'] = $record->scopeGeneration;
        }
        $stocktake = null;
        if ($selection === 'variances.verify' && isset($contextQuery['stocktakeId'])) {
            $stocktake = $ops->doc('/stocktakes/{id}', [], $request, $principal, ['id' => $contextQuery['stocktakeId']]);
            $stocktake = $stocktake->data ?? $stocktake;
        } elseif ($selection === 'stocktakes.count') {
            $stocktake = $record;
        }
        if ($selection === 'materialDeliveries.create' && isset($params['id'])) {
            $values['purchaseId'] = $params['id'];
        }
        $keyToken = YeuCau::maNgauNhien();
        $message = null;
        $fieldErrors = [];
        $evidenceErrors = [];
        $stale = false;
        $shortages = [];
        $status = 200;
        $generic = !in_array($selection, ['materialRequests.create', 'plans.create', 'plans.update'], true)
            && !in_array($selection, ['issues.allocate', 'issues.updateAllocation'], true);
        $lookups = [];
        if ($generic) {
            $lookups = $this->lookups($ops, $resource, $uiFields, $request, $principal, $selection);
            if ($stocktake !== null) {
                $lookups['/count-locations'] = array_map(static fn (stdClass $location): stdClass => (object) [
                    'id' => (string) ($location->locationId ?? $location->id),
                    // Tên vị trí do biên bản gắn sẵn (Hội đồng kiểm kê không có quyền tra danh mục kho).
                    'name' => $location->locationName ?? $names->resolve('locationId', $location->locationId ?? $location->id, $location),
                ], (array) ($stocktake->locations ?? []));
                $statusLabels = $this->contract->statusLabels();
                $lookups['/stocktake-rounds'] = array_map(static fn (stdClass $count): stdClass => (object) [
                    'id' => (string) ($count->sequence ?? $count->round ?? ''),
                    'name' => 'Vòng ' . ($count->sequence ?? $count->round ?? '') . (isset($count->status) ? ' — ' . TenThamChieuGiaoDien::nhan($count->status, $statusLabels) : ''),
                ], (array) ($stocktake->counts ?? []));
                $values['_stocktakeId'] = (string) $stocktake->id;
                $values['_evidenceWarehouse'] = (string) ($stocktake->warehouseId ?? '');
            }
        }
        if ($selection === 'stocktakes.count' && $request->method !== 'POST' && $record !== null) {
            $values = BieuMauDong::kiemKeMacDinh($record, KetNoi::pdo()) + $values;
        }
        if ($selection === 'purchases.update' && $request->method !== 'POST' && ($request->query['suggest'] ?? '') !== '1') {
            $values['planId'] ??= $record->planId ?? null;
        }
        if ($request->method === 'POST') {
            $this->auth->kiemTraNguon($request);
            $keyToken = self::text($_POST['_key'] ?? null);
            $csrf = self::text($_POST['_csrf'] ?? null);
            $posted = BieuMauDong::hopNhat(is_array($_POST['body'] ?? null) ? $_POST['body'] : [],
                is_array($_POST['ui'] ?? null) ? $_POST['ui'] : []);
            $values = $posted + array_intersect_key($values, array_flip(['_stocktakeId', '_evidenceWarehouse', 'purchaseId']));
            foreach ($defaults as $field => $default) {
                $values[$field] = $default;
            }
            self::apDungTonDaChon($values);
            if ($generic) {
                $values['_record'] = $record;
                BieuMauDong::apDungCopy($uiFields, $values, $lookups, $resource);
                self::donViCoDinh($uiFields, $values, $lookups, $resource);
                unset($values['_record']);
            }
            try {
                $this->taiBangChung($ops, $request, $principal, $uiFields, $values, $record, $csrf, $evidenceErrors);
                $body = $this->contract->body($fields, $required, $values);
                if ($selection === 'evidence.create') {
                    $this->dinhKem($body, $_FILES['evidence'] ?? []);
                }
                $result = $ops->ghi($method, $path, $request, $principal, $params, $body, $csrf, $keyToken);
                $returnId = $path === $endpoint
                    ? ($result->id ?? $result->data->id ?? null)
                    : ($params['id'] ?? $result->id ?? $result->data->id ?? null);
                if ($selection === 'evidence.create' && ($result->id ?? $result->data->id ?? null) !== null) {
                    return PhanHoi::chuyenHuong($baseUrl . '?' . http_build_query($choices + ['evidenceId' => $result->id ?? $result->data->id]));
                }
                if ($selection === 'warehouses.createLocation') {
                    return PhanHoi::chuyenHuong($baseUrl . '?' . http_build_query(['op' => 'locations.list', 'id' => $params['id']]));
                }
                $read = $this->operationId($allowed, $endpoint . '/{id}', 'GET');
                $noticeQuery = self::successNotice($selection, $allowed[$selection], $resource) === null
                    ? [] : ['notice' => $selection];
                if ($read !== null && $selection === 'adjustments.decide') {
                    $notice = $values['decision'] === 'APPROVE' ? 'adjustment.approved' : 'adjustment.rejected';
                    return PhanHoi::chuyenHuong($baseUrl . '?' . http_build_query($choices + [
                        'op' => $read, 'id' => $contextQuery['stocktakeId'], 'notice' => $notice,
                    ] + $listQuery));
                }
                if ($read !== null && isset($contextQuery['stocktakeId']) && $selection === 'variances.verify') {
                    return PhanHoi::chuyenHuong($baseUrl . '?' . http_build_query($choices + ['op' => $read, 'id' => $contextQuery['stocktakeId']] + $noticeQuery + $listQuery));
                }
                if ($selection === 'plans.cancel') {
                    return PhanHoi::chuyenHuong($baseUrl . '?' . http_build_query($choices + $noticeQuery
                        + array_diff_key($listQuery, ['page' => true])));
                }
                if ($read !== null && $returnId !== null && $method !== 'DELETE'
                    && ($path === $endpoint || str_starts_with($path, $endpoint . '/{id}'))) {
                    return PhanHoi::chuyenHuong($baseUrl . '?' . http_build_query($choices + ['op' => $read, 'id' => $returnId] + $noticeQuery + $listQuery));
                }
                $returnQuery = $choices + $noticeQuery + array_diff_key($listQuery, ['page' => true]);
                return PhanHoi::chuyenHuong($baseUrl . ($returnQuery === [] ? '' : '?' . http_build_query($returnQuery)));
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [409, 422], true)) {
                    throw $error;
                }
                $status = $error->status;
                $message = $error->getMessage();
                $fieldErrors = $error->details['fieldErrors'] ?? [];
                $stale = $error->errorCode === 'STALE_VERSION';
            }
        }
        if ($record !== null && (in_array($selection, ['materialRequests.submit', 'productRequests.submit', 'productQc.confirm', 'materialQc.confirm', 'returnQc.confirm', 'receipts.postProduct', 'receipts.postReturn', 'receipts.postRejected', 'receipts.postMaterial', 'materialRequests.confirmReceipt', 'issues.postMaterial', 'stocktakes.confirm', 'stocktakes.submitCount'], true)
            || in_array($selection, ['adjustments.decide', 'plans.cancel'], true)
            || ($materialIssuePage && $selection === 'issues.cancel')
            || ($pagePath === 'finished-goods/issues' && in_array($selection, ['issues.cancel', 'issues.confirmAllocation', 'issues.postSale'], true))
            || (in_array($pagePath, ['finished-goods/receipts', 'returns/receipts', 'returns/rejected-receipts', 'materials/receipts'], true) && $selection === 'receipts.cancel')
            || ($selection === 'plans.decide' && in_array($values['decision'] ?? null, ['APPROVE', 'REJECT'], true)))) {
            // Xác nhận phiếu xuất bán: chọn nhân viên giao hàng thuộc kho của phiếu.
            $staffOptions = [];
            if ($pagePath === 'finished-goods/issues' && $selection === 'issues.confirmAllocation') {
                try {
                    foreach ($ops->doc('/issue-assignment-options', [], $request, $principal)->data ?? [] as $staff) {
                        if (in_array((string) ($record->warehouseId ?? ''), explode(' ', (string) ($staff->warehouseId ?? '')), true)) $staffOptions[] = $staff;
                    }
                } catch (LoiHttp) {
                    $staffOptions = [];
                }
            }
            return GiaoDienController::hienThi('workflows/xac_nhan_thao_tac', $context + compact(
                'selection', 'record', 'params', 'values', 'keyToken', 'message', 'stale', 'staffOptions', 'pagePath', 'adjustment',
            ), $status);
        }
        if ($selection === 'materialRequests.create') {
            $sources = ViecChoXuLy::phanCongCapNguyenLieu($ops, $request, $principal);
            if ($request->method !== 'POST' && ($request->query['planLineId'] ?? '') !== '') {
                $values['planLineId'] = self::text($request->query['planLineId']);
            }
            return GiaoDienController::hienThi('workflows/yeu_cau_cap_nguyen_lieu', $context + compact(
                'selection', 'sources', 'values', 'keyToken', 'message', 'fieldErrors',
            ), $status);
        }
        if (in_array($selection, ['issues.allocate', 'issues.updateAllocation'], true)) {
            $editing = $selection === 'issues.updateAllocation';
            if (!$editing && $request->method !== 'POST' && self::text($request->query['sourceId'] ?? null) !== '') {
                $values['sourceId'] = self::text($request->query['sourceId']);
            }
            if ($editing && $request->method !== 'POST' && $record !== null) {
                $values['sourceId'] ??= $record->sourceId ?? null;
                $values['warehouseId'] ??= $record->warehouseId ?? null;
                $values['lines'] = self::mang($record->lines ?? []);
            }
            if ($materialIssuePage) {
                $issueForm = $this->bieuMauXuatNguyenLieu($ops, $request, $principal, $values, $editing ? $record : null);
                if ($message === null && $issueForm['previewError'] !== null) {
                    $message = $issueForm['previewError'];
                }
                return GiaoDienController::hienThi('workflows/lap_phieu_xuat_nguyen_lieu', $context + $issueForm + compact(
                    'values', 'keyToken', 'message', 'fieldErrors', 'selection', 'record', 'params', 'editing', 'stale',
                ), $status);
            }
            // Nhân viên giao hàng (tùy chọn khi lập/sửa, lọc theo kho trong form).
            if ($editing && $request->method !== 'POST' && $record !== null) {
                $values['staffIds'] ??= (array) ($record->staffIds ?? []);
            }
            $staffOptions = [];
            try {
                $staffOptions = (array) ($ops->doc('/issue-assignment-options', [], $request, $principal)->data ?? []);
            } catch (LoiHttp) {
                $staffOptions = [];
            }
            $issueForm = $this->bieuMauXuatThanhPham($ops, $request, $principal, $values, $editing ? $record : null);
            if ($message === null && $issueForm['previewError'] !== null) {
                $message = $issueForm['previewError'];
            }
            return GiaoDienController::hienThi('workflows/lap_phieu_xuat_thanh_pham', $context + $issueForm + compact(
                'values', 'keyToken', 'message', 'fieldErrors', 'selection', 'record', 'params', 'editing', 'names', 'stale', 'staffOptions',
            ), $status);
        }
        if ($selection === 'plans.create' || $selection === 'plans.update') {
            if ($request->method === 'POST') {
                // Số đã nhập dùng định dạng Việt Nam. Bảng tồn cần cùng giá trị chuẩn như lúc lưu.
                $normalized = $this->contract->body(['lines' => $fields['lines']], [], $values);
                $values['lines'] = self::mang($normalized->lines ?? []);
            }
            return $this->bieuMauKeHoach($ops, $request, $principal, $context, $selection, $label, $values, $record, $params,
                $keyToken, $message, $fieldErrors, $status, $stale);
        }
        if ($request->method !== 'POST' && isset($values['planId'])
            && ($selection === 'purchases.create' || ($selection === 'purchases.update' && ($request->query['suggest'] ?? '') === '1'))) {
            $this->goiYMuaHang($values, $lookups);
        }
        if ($request->method !== 'POST') {
            $values['_record'] = $record;
            BieuMauDong::apDungCopy($uiFields, $values, $lookups, $resource);
            unset($values['_record']);
        }
        if ($stocktake !== null) {
            $contextQuery['stocktakeId'] = (string) $stocktake->id;
        }
        return GiaoDienController::hienThi('workflows/bieu_mau', $context + compact(
            'selection', 'label', 'paramFields', 'params', 'fields', 'required', 'values', 'keyToken', 'record', 'path',
            'message', 'fieldErrors', 'lookups', 'defaults', 'method', 'stale', 'shortages', 'fixedFields', 'uiFields', 'historicalProductLot',
            'names', 'evidenceErrors', 'contextQuery',
        ), $status);
    }

    private function phieuXuongXuat(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal, ?string $id = null): array|stdClass|null
    {
        $sources = [];
        for ($page = 1; ; $page++) {
            $result = $ops->doc('/material-assignments', ['page' => (string) $page, 'pageSize' => '100'], $request, $principal);
            foreach ($result->data as $source) {
                if ($id !== null && $source->id === $id) {
                    return $source;
                }
                if ($id === null && in_array($source->status, ['DA_GUI', 'DANG_CAP'], true)
                    && ($source->canAssign || $source->staff !== [])) {
                    $sources[] = $source;
                }
            }
            if ($result->data === [] || $page * 100 >= $result->meta->total) {
                return $id === null ? $sources : null;
            }
        }
    }

    /** ID các kho đang hoạt động trong phạm vi người dùng có loại $type (MATERIAL, FINISHED...), giữ thứ tự của lookup. */
    private static function khoTheoLoai(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal, string $type): array
    {
        $ids = [];
        foreach ($ops->doc('/lookups/warehouses', [], $request, $principal)->data as $kho) {
            if (($kho->type ?? '') === $type) {
                $ids[] = (string) $kho->id;
            }
        }
        return $ids;
    }

    private function bieuMauXuatNguyenLieu(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal, array &$values, ?stdClass $record = null): array
    {
        if ($record !== null) {
            $entry = $this->phieuXuongXuat($ops, $request, $principal, (string) $record->sourceId);
            $sources = $entry === null ? [] : [$entry];
        } else {
            $sources = $this->phieuXuongXuat($ops, $request, $principal);
        }
        $options = $ops->doc('/material-assignment-options', [], $request, $principal)->data;
        $source = array_column($sources, null, 'id')[self::text($values['sourceId'] ?? null)] ?? null;
        // Kho xuất cố định là kho nguyên liệu: lấy kho đã phân công của phiếu, không có thì kho nguyên liệu đầu tiên trong phạm vi.
        $khoNguyenLieu = self::khoTheoLoai($ops, $request, $principal, 'MATERIAL');
        if ($source !== null && self::text($values['warehouseId'] ?? null) === '') {
            $values['warehouseId'] = $source->warehouseId ?: ($khoNguyenLieu[0] ?? '');
        }
        $warehouseId = self::text($values['warehouseId'] ?? null);
        $options->warehouses = array_values(array_filter($options->warehouses,
            static fn (object $kho): bool => in_array((string) $kho->id, $khoNguyenLieu, true) || (string) $kho->id === $warehouseId));
        $warehouse = array_column($options->warehouses, null, 'id')[$warehouseId] ?? null;
        $preview = $previewError = null;
        $locations = [];
        if ($source !== null && $warehouse !== null) {
            try {
                $preview = $ops->doc('/material-requests/{id}/issue-suggestions', ['warehouseId' => $warehouseId],
                    $request, $principal, ['id' => $source->id])->data;
                $locationResult = $ops->doc('/warehouses/{id}/locations', [], $request, $principal, ['id' => $warehouseId]);
                $locations = array_column($locationResult->data ?? $locationResult, 'name', 'id');
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [403, 404, 409, 422], true)) {
                    throw $error;
                }
                $previewError = $error->getMessage();
            }
        }
        if ($request->method === 'GET' && $preview !== null && ($record === null || ($request->query['suggest'] ?? '') === '1')) {
            $values['lines'] = self::mang($preview->lines);
        }
        return compact('sources', 'options', 'source', 'warehouse', 'preview', 'previewError', 'locations');
    }

    /** Biểu mẫu xuất thành phẩm (tạo và sửa phân bổ), theo SaleIssueForm.jsx. */
    private function bieuMauXuatThanhPham(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal, array &$values, ?stdClass $record = null): array
    {
        $sources = [];
        try {
            foreach ($ops->doc('/lookups/allocation-sources', [], $request, $principal)->data as $item) {
                if (($item->family ?? '') === 'ISSUE' && ($item->kind ?? '') === 'SALE'
                    && ($record !== null || (DonHangSanSangXuat::sanSang((string) $item->id) && DonHangSanSangXuat::conPhaiLapPhieu((string) $item->id)))) {
                    $sources[(string) $item->id] = $item;
                }
            }
        } catch (LoiHttp $error) {
            if ($error->status !== 403) {
                throw $error;
            }
        }
        if ($record !== null && !isset($sources[(string) $record->sourceId])) {
            $sources[(string) $record->sourceId] = (object) ['id' => (string) $record->sourceId, 'code' => $record->sourceCode ?? ('#' . $record->sourceId), 'lines' => []];
        }
        $warehouses = $ops->doc('/lookups/warehouses', [], $request, $principal)->data;
        $units = $ops->doc('/lookups/units', [], $request, $principal)->data;
        $sourceId = self::text($values['sourceId'] ?? null);
        $warehouseId = self::text($values['warehouseId'] ?? null);
        // Kho xuất cố định là kho thành phẩm (phiếu cũ đã lập ở kho khác vẫn giữ nguyên kho của phiếu).
        if ($warehouseId === '' && $record === null) {
            foreach ($warehouses as $kho) {
                if (($kho->type ?? '') === 'FINISHED') {
                    $warehouseId = (string) $kho->id;
                    $values['warehouseId'] = $warehouseId;
                    break;
                }
            }
        }
        $warehouses = array_values(array_filter($warehouses,
            static fn (object $kho): bool => ($kho->type ?? '') === 'FINISHED' || (string) $kho->id === $warehouseId));
        $source = $sources[$sourceId] ?? null;
        $preview = $previewError = null;
        $balances = [];
        if ($source !== null && $warehouseId !== '') {
            try {
                $preview = $ops->doc('/orders/{id}/issue-suggestions', ['warehouseId' => $warehouseId], $request, $principal, ['id' => $sourceId])->data;
                foreach ($preview->balances ?? [] as $balance) {
                    $balances[(string) $balance->id] = $balance;
                }
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [403, 404, 409, 422], true)) {
                    throw $error;
                }
                $previewError = $error->getMessage();
            }
            if (in_array('inventory.search', $principal->permissions, true)) {
                $productIds = array_map(static fn ($line): string => (string) ($line->productId ?? ''), $source->lines ?? []);
                foreach ($ops->docTatCa('/inventory', ['warehouseId' => $warehouseId, 'lotKind' => 'PRODUCT', 'qualityBucket' => 'DAT'], $request, $principal)->rows as $balance) {
                    if (in_array((string) ($balance->itemId ?? ''), $productIds, true)) {
                        $balances[(string) $balance->id] ??= $balance;
                    }
                }
            }
        }
        if ($request->method === 'GET' && $preview !== null && ($record === null || ($request->query['suggest'] ?? '') === '1')) {
            $lines = [];
            foreach ($preview->lines ?? [] as $line) {
                $lines[] = ['sourceLineId' => (string) $line->sourceLineId, 'lotKind' => 'PRODUCT', '_balance' => (string) ($line->balanceId ?? ''),
                    'lotId' => (string) $line->lotId, 'locationId' => (string) $line->locationId, 'unitId' => (string) $line->unitId, 'quantity' => (string) $line->quantity];
            }
            $sourceLines = array_column(array_map(static fn ($l): array => (array) $l, $source->lines ?? []), null, 'id');
            foreach ($preview->shortages ?? [] as $shortage) {
                if (!($shortage->hasPartial ?? false)) {
                    $lines[] = ['sourceLineId' => (string) $shortage->sourceLineId, 'lotKind' => 'PRODUCT',
                        'unitId' => (string) ($sourceLines[(string) $shortage->sourceLineId]['unitId'] ?? '')];
                }
            }
            $values['lines'] = $lines;
        }
        return compact('sources', 'warehouses', 'units', 'source', 'preview', 'previewError', 'balances');
    }

    /** Lập (plans.create) hoặc sửa (plans.update) kế hoạch, theo ProductionPlanForm.jsx (editingPlanId). */
    private function bieuMauKeHoach(
        TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal, array $context, string $selection, string $label,
        array $values, ?stdClass $record, array $params, string $keyToken, ?string $message, array $fieldErrors, int $status, bool $stale,
    ): PhanHoi {
        $editing = $selection === 'plans.update';
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        $planning = null;
        if ($editing) {
            if ($record === null) {
                throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy kế hoạch sản xuất.');
            }
            $values['orderId'] = (string) $record->orderId;
            if ($request->method !== 'POST') {
                $values['startDate'] = self::text($request->query['startDate'] ?? '') ?: (string) $record->startDate;
                $values['endDate'] = self::text($request->query['endDate'] ?? '') ?: (string) $record->endDate;
            }
            $pendingOrders = [(object) ['id' => (string) $record->orderId, 'code' => $record->orderCode ?? ('#' . $record->orderId), 'dueDate' => $record->endDate]];
        } else {
            $pendingOrders = DonHangChoLapKeHoach::danhSach();
        }
        $orderId = self::text($values['orderId'] ?? null);
        foreach ($pendingOrders as $order) {
            if ($orderId !== (string) $order->id) {
                continue;
            }
            $values += ['startDate' => $today, 'endDate' => max($today, (string) $order->dueDate)];
            try {
                $query = ['startDate' => self::text($values['startDate']), 'endDate' => self::text($values['endDate'])];
                if ($editing) {
                    $query['editPlanId'] = (string) $record->id;
                }
                $planning = $ops->doc('/production-plans/order-context/{id}', $query, $request, $principal, ['id' => $orderId]);
                $planning = $planning->data ?? $planning;
                if ($request->method === 'GET') {
                    $values['lines'] = $editing ? $this->dongKeHoachDaLuu($record, $planning, $values) : $this->goiYPhanCong($planning, $values);
                }
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [404, 409, 422], true)) {
                    throw $error;
                }
                $message ??= $error->getMessage();
            }
            break;
        }
        if ($planning === null && $orderId !== '') {
            $message ??= 'Đơn hàng không còn trong danh sách chờ lập kế hoạch hoặc lịch chưa hợp lệ.';
        }
        [$stockRows, $stockState] = $this->tongHopVatTu($planning, (array) ($values['lines'] ?? []));
        return GiaoDienController::hienThi('workflows/lap_ke_hoach', $context + compact(
            'selection', 'label', 'values', 'keyToken', 'message', 'fieldErrors', 'planning', 'pendingOrders', 'today',
            'stockRows', 'stockState', 'editing', 'record', 'params', 'stale',
        ), $status);
    }

    /** Dòng phân công đã lưu của kế hoạch đang sửa (giữ xưởng, định mức gốc, lịch và vật tư đã chốt). */
    private function dongKeHoachDaLuu(stdClass $record, stdClass $planning, array $values): array
    {
        $sources = array_column($planning->order->lines ?? [], null, 'id');
        $lines = [];
        foreach ($record->lines ?? [] as $line) {
            $source = $sources[(string) $line->orderLineId] ?? null;
            $bomIds = array_map(static fn ($bom): string => (string) $bom->id, $source->boms ?? []);
            $bom = in_array((string) $line->bomVersionId, $bomIds, true) ? (string) $line->bomVersionId : (string) ($line->sourceBomVersionId ?? $line->bomVersionId);
            $lines[] = [
                'orderLineId' => (string) $line->orderLineId, 'productId' => (string) $line->productId,
                'workshopId' => (string) $line->workshopId, 'bomVersionId' => $bom, 'quantityBase' => (string) $line->quantityBase,
                'startDate' => (string) ($line->startDate ?? $values['startDate']), 'endDate' => (string) ($line->endDate ?? $values['endDate']),
                'materials' => array_map(static fn ($m): array => [
                    'materialId' => (string) $m->materialId, 'unitId' => (string) $m->unitId, 'quantityBase' => (string) $m->quantityBase,
                ], (array) ($line->materials ?? [])),
            ];
        }
        return $lines;
    }

    private function viTriKho(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal, string $warehouseId, string $locationId): ?stdClass
    {
        $result = $ops->doc('/warehouses/{id}/locations', [], $request, $principal, ['id' => $warehouseId]);
        foreach ($result->data ?? $result as $location) {
            if ((string) $location->id === $locationId) {
                return $location;
            }
        }
        throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy vị trí trong kho.');
    }

    /** Tổng quan vị trí tất cả kho (LocationOverview.jsx). */
    private function tongQuanViTri(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal): array
    {
        $groups = [];
        try {
            $warehouses = $ops->docTatCa('/warehouses', [], $request, $principal)->rows;
            $units = [];
            try {
                foreach ($ops->doc('/lookups/units', [], $request, $principal)->data as $unit) {
                    $units[(string) $unit->id] = $unit->name;
                }
            } catch (LoiHttp) {
            }
            foreach ($warehouses as $warehouse) {
                $locations = $ops->doc('/warehouses/{id}/locations', [], $request, $principal, ['id' => (string) $warehouse->id]);
                $groups[] = (object) ['warehouse' => $warehouse, 'unit' => $units[(string) ($warehouse->capacityUnitId ?? '')] ?? '',
                    'locations' => $locations->data ?? $locations];
            }
        } catch (LoiHttp $error) {
            if ($error->status !== 403) {
                throw $error;
            }
        }
        usort($groups, static fn (stdClass $a, stdClass $b): int => (int) ($b->warehouse->type === 'MATERIAL') <=> (int) ($a->warehouse->type === 'MATERIAL'));
        return $groups;
    }

    /**
     * Tải bằng chứng (EvidencePicker.jsx) khi bấm Lưu: mỗi tệp gọi evidence.create, ID nhận về được
     * thêm vào evidenceIds rồi mới gửi thao tác chính. Chạy được khi tắt JavaScript.
     */
    private function taiBangChung(TruyVanGiaoDien $ops, YeuCau $request, stdClass $principal, array $uiFields, array &$values,
        ?stdClass $record, string $csrf, array &$errors): void
    {
        foreach ($uiFields as $f) {
            if (($f['type'] ?? '') !== 'evidence') {
                continue;
            }
            $name = $f['name'];
            $values[$name] = array_values(array_filter(array_map([self::class, 'text'], (array) ($values[$name] ?? [])), 'ctype_digit'));
            $files = $_FILES['evidence_' . preg_replace('/[^A-Za-z0-9_]/', '', $name)] ?? null;
            if (!is_array($files) || !is_array($files['name'] ?? null)) {
                continue;
            }
            $warehouseId = self::text($values[$f['warehouseField'] ?? 'warehouseId'] ?? null) ?: self::text($record->warehouseId ?? null);
            $issueId = isset($f['issueField']) ? self::text($values[$f['issueField']] ?? null) : '';
            $stocktakeId = isset($f['stocktakeField']) ? self::text($values[$f['stocktakeField']] ?? null) : '';
            foreach ($files['name'] as $index => $fileName) {
                if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($warehouseId === '' || ($issueId === '' && $stocktakeId === '')) {
                    throw new LoiHttp(422, 'EVIDENCE_CONTEXT', 'Chọn nguồn đối chiếu trước khi tải bằng chứng.');
                }
                $evidence = (object) array_filter(['warehouseId' => $warehouseId, 'issueId' => $issueId, 'stocktakeId' => $stocktakeId],
                    static fn (string $value): bool => $value !== '');
                $this->dinhKem($evidence, [
                    'name' => $fileName, 'tmp_name' => $files['tmp_name'][$index] ?? null, 'error' => $files['error'][$index] ?? null,
                    'size' => $files['size'][$index] ?? 0,
                ]);
                $result = $ops->ghi('POST', '/evidence', $request, $principal, [], $evidence, $csrf, YeuCau::maNgauNhien());
                $id = $result->id ?? $result->data->id ?? null;
                if ($id !== null) {
                    $values[$name][] = (string) $id;
                }
            }
        }
    }

    /** Ô transient _balance có giá trị "lotId|locationId[|unitId]": điền lotId, locationId, unitId của dòng. */
    private static function apDungTonDaChon(array &$values): void
    {
        foreach ($values['lines'] ?? [] as $index => $line) {
            if (!is_array($line)) {
                continue;
            }
            $parts = explode('|', self::text($line['_balance'] ?? ''));
            if (count($parts) >= 2 && ctype_digit($parts[0]) && ctype_digit($parts[1])) {
                $values['lines'][$index]['lotId'] = $parts[0];
                $values['lines'][$index]['locationId'] = $parts[1];
                if (isset($parts[2]) && ctype_digit($parts[2])) {
                    $values['lines'][$index]['unitId'] = $parts[2];
                }
            }
        }
    }

    /** Đơn vị cố định: material-base-unit theo nguyên liệu, fixed-material-issue-unit theo dòng nguồn. */
    private static function donViCoDinh(array $uiFields, array &$values, array $lookups, array $resource): void
    {
        foreach ($uiFields as $f) {
            if (($f['type'] ?? '') !== 'array' || !is_array($values[$f['name']] ?? null)) {
                continue;
            }
            foreach ($f['fields'] ?? [] as $child) {
                foreach ($values[$f['name']] as $index => $row) {
                    if (($child['type'] ?? '') === 'material-base-unit') {
                        foreach ($lookups['/lookups/materials'] ?? [] as $material) {
                            if ((string) $material->id === self::text($row['materialId'] ?? null) && isset($material->baseUnitId)) {
                                $values[$f['name']][$index][$child['name']] = (string) $material->baseUnitId;
                            }
                        }
                    }
                    if (($child['type'] ?? '') === 'fixed-material-issue-unit') {
                        foreach ($lookups['/lookups/allocation-sources'] ?? [] as $source) {
                            if (($source->family ?? '') !== 'ISSUE' || (string) $source->id !== self::text($values['sourceId'] ?? null)) {
                                continue;
                            }
                            foreach ($source->lines ?? [] as $line) {
                                if ((string) $line->id === self::text($row['sourceLineId'] ?? null) && isset($line->unitId)) {
                                    $values[$f['name']][$index][$child['name']] = (string) $line->unitId;
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    /** Chuyển sâu stdClass → mảng (giá trị biểu mẫu). */
    private static function mang(mixed $value): array
    {
        if ($value === null) {
            return [];
        }
        $decoded = json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        return is_array($decoded) ? $decoded : [];
    }

    private function goiYPhanCong(stdClass $planning, array $values = []): array
    {
        $result = $allocated = [];
        foreach ($planning->order->lines as $source) {
            // Gợi ý lập dư trong tỷ lệ hao hụt để bù hàng QC không đạt (HaoHutSanXuat).
            $quantity = $source->maxRemainingBase ?? $source->remainingBase;
            if (bccomp($quantity, '0', 6) <= 0) {
                continue;
            }
            $workshopId = '';
            foreach ($source->workshops as $workshop) {
                $bucket = $source->productId . ':' . $workshop->id;
                $used = $allocated[$bucket] ?? '0';
                if (bccomp(bcsub($workshop->freeCapacityBase, $used, 6), $quantity, 6) >= 0) {
                    $workshopId = $workshop->id;
                    $allocated[$bucket] = bcadd($used, $quantity, 6);
                    break;
                }
            }
            $bom = $source->boms[array_key_last($source->boms)] ?? null;
            $materials = [];
            foreach (($bom->materials ?? []) as $material) {
                if ($material->status === 'ACTIVE' && $material->unitValid) {
                    $materials[] = [
                        'materialId' => $material->materialId, 'unitId' => $material->unitId,
                        'quantityBase' => SoThapPhan::demand($quantity, $material->quantityPerOutputBase,
                            $bom->outputQuantityBase, $material->discrete),
                    ];
                }
            }
            $result[] = [
                'orderLineId' => $source->id, 'workshopId' => $workshopId, 'bomVersionId' => $bom->id ?? '',
                'quantityBase' => $quantity, 'materials' => $materials,
                'startDate' => self::text($values['startDate'] ?? null), 'endDate' => self::text($values['endDate'] ?? null),
            ];
        }
        return $result;
    }

    private function tongHopVatTu(?stdClass $planning, array $lines): array
    {
        $materials = array_column($planning->materials ?? [], null, 'materialId');
        $sources = array_column($planning->order->lines ?? [], null, 'id');
        $required = [];
        $complete = $lines !== [];
        foreach ($lines as $line) {
            $line = (array) $line;
            $source = $sources[self::text($line['orderLineId'] ?? null)] ?? null;
            if ($source === null) {
                $complete = false;
                continue;
            }
            $items = (array) ($line['materials'] ?? []);
            $bomId = self::text($line['bomVersionId'] ?? null);
            $output = self::text($line['quantityBase'] ?? null);
            $boms = array_column($source->boms, null, 'id');
            $complete = $complete && $items !== [] && isset($boms[$bomId])
                && preg_match('/\A[0-9]{1,14}(?:\.[0-9]{1,6})?\z/', $output) && bccomp($output, '0', 6) > 0;
            $seen = [];
            foreach ($items as $item) {
                $item = (array) $item;
                $id = self::text($item['materialId'] ?? null);
                $quantity = self::text($item['quantityBase'] ?? null);
                if (!isset($materials[$id]) || !preg_match('/\A[0-9]{1,14}(?:\.[0-9]{1,6})?\z/', $quantity)
                    || bccomp($quantity, '0', 6) <= 0) {
                    $complete = false;
                    continue;
                }
                $complete = $complete && !isset($seen[$id])
                    && (!$materials[$id]->discrete || bccomp($quantity, bcadd($quantity, '0', 0), 6) === 0);
                $seen[$id] = true;
                $required[$id] = bcadd($required[$id] ?? '0', $quantity, 6);
            }
        }
        $rows = [];
        $state = $complete ? 'enough' : 'incomplete';
        foreach ($required as $id => $quantity) {
            $item = $materials[$id];
            $shortage = bccomp($quantity, $item->availableBase, 6) > 0;
            $rows[] = [
                'item' => $item, 'quantity' => $quantity, 'shortage' => $shortage,
                'missing' => $shortage ? bcsub($quantity, $item->availableBase, 6) : '0',
            ];
            if ($shortage) {
                $state = 'shortage';
            }
        }
        return [$rows, $state];
    }

    private function goiYMuaHang(array &$values, array $lookups): void
    {
        foreach ($lookups['/lookups/approved-plans'] ?? [] as $plan) {
            if ((string) $plan->id !== (string) $values['planId']) {
                continue;
            }
            $lines = [];
            foreach ($plan->demands as $row) {
                $quantity = $row->purchaseRequiredBase ?? $row->shortageBase;
                if (bccomp($quantity, '0', 6) > 0) {
                    $lines[] = (object) ['demandId' => $row->id, 'materialId' => $row->materialId,
                        'unitId' => $row->unitId, 'quantity' => $quantity];
                }
            }
            $values['lines'] = $lines;
            if ($lines === []) {
                return;
            }
            $best = null;
            foreach ($lookups['/lookups/suppliers'] ?? [] as $supplier) {
                $prices = [];
                foreach ($supplier->quotes ?? [] as $quote) {
                    $prices[$quote->materialId . ':' . $quote->unitId] = $quote->unitPrice;
                }
                $total = '0';
                $suggested = [];
                foreach ($lines as $line) {
                    $price = $prices[$line->materialId . ':' . $line->unitId] ?? null;
                    if ($price === null) {
                        continue 2;
                    }
                    $total = bcadd($total, bcmul($line->quantity, $price, 12), 12);
                    $suggested[] = (object) ((array) $line + ['unitPrice' => $price]);
                }
                if ($best === null || bccomp($total, $best, 12) < 0) {
                    $best = $total;
                    $values['supplierId'] = $supplier->id;
                    $values['lines'] = $suggested;
                }
            }
            return;
        }
    }

    private function banGhi(TruyVanGiaoDien $ops, array $allowed, string $endpoint, string $path, array $params, YeuCau $request, stdClass $principal): ?stdClass
    {
        if (!isset($params['id']) || !str_starts_with($path, $endpoint . '/{id}')
            || $this->operationId($allowed, $endpoint . '/{id}', 'GET') === null) {
            return null;
        }
        $result = $ops->doc($endpoint . '/{id}', [], $request, $principal, ['id' => $params['id']]);
        return $result->data ?? $result;
    }

    private function nhanQuyCachLo(stdClass $lot): string
    {
        if (!isset($lot->packagingVersionId)) {
            return 'Chưa gán quy cách';
        }
        $repo = CacMoDun::lay('modules/warehouse/repository');
        $pack = ($repo->lotPackaging)(new PhienTruyVan(KetNoi::pdo()), (string) $lot->itemId, (string) $lot->packagingVersionId);
        if ($pack === null) {
            return 'Chưa có thông tin quy cách';
        }
        $label = 'Phiên bản ' . $pack->revision . ' · ';
        if ($pack->unit_id === $pack->base_unit_id) {
            return $label . $pack->base_unit_name . ' lẻ';
        }
        return $label . '1 ' . mb_strtolower($pack->pack_unit_name, 'UTF-8')
            . ' = ' . SoLuongHienThi::dinhDang((string) $pack->units_per_pack) . ' ' . mb_strtolower($pack->base_unit_name, 'UTF-8');
    }

    private function kiemTraLoai(mixed $record, array $defaults): void
    {
        if (isset($defaults['kind'], $record->kind) && $record->kind !== $defaults['kind']) {
            throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy phiếu trong nhóm nghiệp vụ này.');
        }
    }

    private static function successNotice(string $selection, array $operation, array $resource): ?string
    {
        [$path, $method] = $operation;
        if ($method === 'GET') {
            return null;
        }

        foreach ($resource['actions'] ?? [] as $action) {
            if ($action['name'] === basename($path) && isset($action['successMessage'])) {
                return $action['successMessage'];
            }
        }

        return match ($selection) {
            'plans.create' => 'Đã lập kế hoạch sản xuất.',
            'materialRequests.create' => 'Đã tạo yêu cầu cấp nguyên liệu.',
            'productRequests.create' => 'Đã tạo yêu cầu nhập thành phẩm.',
            'materialRequests.submit' => 'Đã gửi yêu cầu cấp nguyên liệu.',
            'materialRequests.confirmReceipt' => 'Đã xác nhận nhận nguyên liệu.',
            'productRequests.submit' => 'Đã gửi yêu cầu nhập thành phẩm.',
            'issues.allocate' => 'Đã lưu phân bổ cho phiếu xuất kho.',
            'issues.cancel' => 'Đã hủy phiếu xuất kho.',
            default => match ($method) {
                'PUT' => 'Đã cập nhật bản ghi.',
                'DELETE' => 'Đã xóa bản ghi.',
                default => null,
            },
        };
    }

    private function operationId(array $allowed, string $path, string $verb): ?string
    {
        foreach ($allowed as $id => [$route, $method]) {
            if ($path === $route && $verb === $method) {
                return $id;
            }
        }
        return null;
    }

    /**
     * Danh mục cho biểu mẫu của thao tác đang mở. Endpoint có phân trang (không phải /lookups/*) được đọc đủ mọi trang
     * (pageSize = 100) tới meta.total, như ResourcePage.jsx. Lỗi quyền (403) được bỏ qua: không mở rộng phạm vi.
     */
    private function lookups(TruyVanGiaoDien $ops, array $resource, array $uiFields, YeuCau $request, stdClass $principal, string $selection): array
    {
        $paths = ['/lookups/warehouses' => [], '/lookups/units' => []];
        $queryParams = fn (string $path): array => $this->contract->thamSoTruyVan($path);
        $want = static function (string $path, array $query = []) use (&$paths): void {
            if (!array_key_exists($path, $paths)) {
                $paths[$path] = $query;
            } elseif ($paths[$path] !== $query) {
                $paths[$path] = [];
            }
        };
        $walk = static function (array $fields) use (&$walk, $want, $queryParams): void {
            foreach ($fields as $f) {
                $type = $f['type'] ?? '';
                $lookup = $f['lookup'] ?? null;
                if ($lookup !== null && !in_array($lookup, ['/count-locations', '/stocktake-rounds'], true)) {
                    $query = [];
                    if (!str_starts_with($lookup, '/lookups/')) {
                        $supported = $queryParams($lookup);
                        foreach ($f['filter'] ?? [] as $key => $value) {
                            if (in_array($key, $supported, true)) {
                                $query[$key] = $value;
                            }
                        }
                    }
                    $want($lookup, $query);
                }
                if ($type === 'packaging' || !empty($f['productUnits']) || !empty($f['autoExpiry']) || ($f['name'] === 'packagingVersionId' && $type !== 'hidden')) {
                    $want('/lookups/products');
                }
                if ($type === 'material-base-unit' || $type === 'child-select') {
                    $want('/lookups/materials');
                }
                if (in_array($type, ['qc-source-line', 'qc-source-lot'], true)) {
                    $want('/lookups/rework-batches');
                }
                if ($type === 'fixed-material-issue-unit') {
                    $want('/lookups/allocation-sources');
                }
                if (isset($f['fields'])) {
                    $walk($f['fields']);
                }
            }
        };
        $walk($uiFields);
        if ($selection === 'materialDeliveries.create') {
            $want('/lookups/approved-purchases');
        }
        $result = [];
        foreach ($paths as $path => $query) {
            if ($path === '/lookups/plan-lines') {
                $query = ['purpose' => $resource['endpoint'] === '/product-requests' ? 'PRODUCT' : 'MATERIAL'];
            }
            try {
                if ($path === '/material-assignment-options') {
                    $data = $ops->doc($path, [], $request, $principal);
                    $result[$path] = $data->data->staff ?? $data->staff ?? [];
                    continue;
                }
                $result[$path] = $ops->docTatCa($path, $query, $request, $principal)->rows;
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [403, 422], true)) {
                    throw $error;
                }
            }
        }
        if (!isset($result['/lookups/products']) && array_key_exists('/lookups/products', $paths)
            && in_array('products.read', $principal->permissions, true)) {
            $result['/products'] = $ops->docTatCa('/products', [], $request, $principal)->rows;
        }
        return $result;
    }

    private function dinhKem(stdClass $body, array $file): void
    {
        $tmp = $file['tmp_name'] ?? null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp)
            || !is_uploaded_file($tmp) || ($file['size'] ?? 0) > BangChung::KICH_THUOC_TOI_DA) {
            throw new LoiHttp(422, 'EVIDENCE_INVALID', 'Chọn tệp PNG, JPEG hoặc PDF tối đa ' . (BangChung::KICH_THUOC_TOI_DA / 1024) . ' KiB.');
        }
        $bytes = file_get_contents($tmp, length: BangChung::KICH_THUOC_TOI_DA + 1);
        if ($bytes === false || strlen($bytes) > BangChung::KICH_THUOC_TOI_DA) {
            throw new LoiHttp(422, 'EVIDENCE_INVALID', 'Không thể đọc tệp bằng chứng.');
        }
        $body->contentBase64 = base64_encode($bytes);
        $body->fileName = basename(str_replace('\\', '/', self::text($file['name'] ?? null)));
        $body->mediaType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    }

    private function principal(YeuCau $request): ?stdClass
    {
        try {
            return $this->auth->kiemTra($request);
        } catch (LoiHttp $error) {
            if ($error->status !== 401 || $request->method === 'POST') {
                throw $error;
            }
            return null;
        }
    }

    private function login(): PhanHoi
    {
        return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/login');
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
