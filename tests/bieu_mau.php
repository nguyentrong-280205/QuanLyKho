<?php
declare(strict_types=1);

/*
 * Kiểm thử biểu mẫu PHP không cần CSDL: dựng workflows/bieu_mau cho mọi resource và mọi thao tác ghi
 * trong cau_hinh.json với $lookups giả, rồi kiểm tra nhãn, ô chọn, ô cha, transient và chuẩn hóa dữ liệu.
 */
require dirname(__DIR__) . '/core/bootstrap.php';

use Kho\BieuMauDong;
use Kho\GiaoDienController;
use Kho\HopDongBieuMau;
use Kho\TenThamChieuGiaoDien;

$failures = [];
$fail = static function (string $message) use (&$failures): void {
    $failures[] = $message;
};
$o = static fn (array $value): stdClass => json_decode(json_encode($value, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);

$contract = new HopDongBieuMau();
$api = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
$permissions = [];
foreach ($api->paths as $methods) {
    foreach ($methods as $operation) {
        array_push($permissions, ...($operation->{'x-permissions'} ?? []));
    }
}
$permissions = array_values(array_unique(array_filter($permissions, static fn (string $p): bool => !in_array($p, ['PUBLIC', 'AUTHENTICATED'], true))));
$principal = $o([
    'accountId' => '1', 'displayName' => 'Kiểm thử', 'role' => 'Kiểm thử', 'permissions' => $permissions, 'customerId' => null,
    'csrfToken' => str_repeat('A', 43), 'idleExpiresAt' => '2030-01-01T00:00:00.000Z', 'absoluteExpiresAt' => '2030-01-01T08:00:00.000Z',
    'warehouseIds' => ['1', '2', '3'], 'workshopIds' => ['1'],
]);

$baseLookups = static fn () => [
    '/lookups/warehouses' => [
        $o(['id' => '1', 'code' => 'KNL', 'name' => 'Kho nguyên liệu', 'type' => 'MATERIAL', 'locations' => [['id' => '11', 'code' => 'A', 'name' => 'Vị trí A1']]]),
        $o(['id' => '2', 'code' => 'KTP', 'name' => 'Kho thành phẩm', 'type' => 'FINISHED', 'locations' => [['id' => '21', 'code' => 'B', 'name' => 'Vị trí B1']]]),
        $o(['id' => '3', 'code' => 'KL', 'name' => 'Kho hàng lỗi', 'type' => 'CONTROLLED', 'locations' => [['id' => '31', 'code' => 'C', 'name' => 'Vị trí C1']]]),
    ],
    '/lookups/units' => [
        $o(['id' => '1', 'code' => 'BOTTLE', 'name' => 'Chai', 'dimension' => 'COUNT']),
        $o(['id' => '2', 'code' => 'KG', 'name' => 'Kilôgam', 'dimension' => 'MASS']),
        $o(['id' => '3', 'code' => 'CAN', 'name' => 'Lon', 'dimension' => 'COUNT']),
        $o(['id' => '4', 'code' => 'CARTON', 'name' => 'Thùng', 'dimension' => 'COUNT']),
        $o(['id' => '6', 'code' => 'M3', 'name' => 'Mét khối', 'dimension' => 'CAPACITY_VOLUME']),
    ],
    '/lookups/products' => [$o(['id' => '5', 'code' => 'NC', 'name' => 'Nước cam', 'baseUnitId' => '1', 'containerType' => 'PET', 'shelfLifeDays' => 180,
        'packaging' => [['id' => '51', 'unitId' => '4', 'unitCode' => 'CARTON', 'unitsPerPack' => '24.000000000', 'revision' => 1, 'effectiveFrom' => '2020-01-01']]])],
    '/lookups/materials' => [$o(['id' => '7', 'code' => 'DUONG', 'name' => 'Đường', 'baseUnitId' => '2'])],
    '/lookups/approved-purchases' => [
        $o(['id' => '55', 'code' => 'PO-55', 'lines' => [['id' => '551', 'materialId' => '7', 'materialName' => 'Đường', 'quantityBase' => '10']]]),
        $o(['id' => '56', 'code' => 'PO-56', 'lines' => [['id' => '561', 'materialId' => '7', 'materialName' => 'Muối', 'quantityBase' => '5']]]),
    ],
    '/lookups/material-lots' => [$o(['id' => '71', 'code' => 'LO-DUONG-01'])],
    '/lookups/qc-sources' => [$o(['id' => '81', 'kind' => 'MATERIAL', 'lines' => [['id' => '811', 'lotId' => '71', 'remainingBase' => '10']]])],
    '/lookups/rework-batches' => [],
    '/lookups/allocation-sources' => [
        $o(['id' => '91', 'family' => 'RECEIPT', 'kind' => 'MATERIAL', 'lotId' => '71', 'lotKind' => 'MATERIAL', 'unitId' => '2', 'itemId' => '7', 'acceptedBase' => '5', 'rejectedBase' => '1', 'sourceQcType' => 'MATERIAL']),
        $o(['id' => '92', 'family' => 'ISSUE', 'kind' => 'SALE', 'code' => 'DH-61', 'lines' => [['id' => '921', 'productId' => '5', 'productName' => 'Nước cam', 'quantityBase' => '24', 'unitId' => '1', 'unitName' => 'Chai']]]),
    ],
    '/return-requests' => [$o(['id' => '93', 'code' => 'YCT-93', 'version' => 3, 'orderId' => '61',
        'lines' => [['id' => '931', 'productLotId' => '95', 'originalIssueId' => '32', 'originalWarehouseId' => '2', 'quantityBase' => '5']]])],
    '/deliveries' => [$o(['id' => '41', 'code' => 'GH-41', 'orderId' => '61', 'lines' => [['id' => '411', 'issueLineId' => '311', 'productLotId' => '95', 'quantityDeliveredBase' => '5']]])],
    '/orders' => [$o(['id' => '61', 'code' => 'DH-61'])],
    '/lookups/orders' => [$o(['id' => '61', 'code' => 'DH-61', 'lines' => []])],
    '/lookups/plan-lines' => [$o(['id' => '101', 'name' => 'KH-1 — Nước cam — Xưởng 1', 'productId' => '5', 'demands' => [['id' => '1011', 'materialName' => 'Đường', 'qtyRequired' => '3']]])],
    '/lookups/approved-plans' => [$o(['id' => '111', 'code' => 'KH-111', 'demands' => [['id' => '1111', 'materialName' => 'Đường', 'materialId' => '7', 'unitId' => '2', 'purchaseRequiredBase' => '4']]])],
    '/lookups/suppliers' => [$o(['id' => '121', 'code' => 'NCC', 'name' => 'Nhà cung cấp A'])],
    '/lookups/workshops' => [$o(['id' => '1', 'name' => 'Xưởng 1'])],
    '/lookups/product-lots' => [$o(['id' => '95', 'code' => 'LOT-95', 'itemId' => '5'])],
    '/lookups/count-lots' => [$o(['id' => '71', 'code' => 'LO-DUONG-01 / DUONG', 'lotKind' => 'MATERIAL', 'itemId' => '7'])],
    '/lookups/count-members' => [$o(['id' => '131', 'username' => 'kiemke', 'warehouse_id' => '1', 'warehouseId' => '1'])],
    '/lookups/alert-items' => [$o(['id' => '7', 'name' => 'Đường', 'itemKind' => 'MATERIAL']), $o(['id' => '5', 'name' => 'Nước cam', 'itemKind' => 'PRODUCT'])],
    '/material-assignment-options' => [$o(['id' => '141', 'name' => 'Nhân viên A', 'warehouseId' => '1'])],
    '/inventory' => [$o(['id' => '151', 'itemName' => 'Nước cam', 'lotCode' => 'LOT-95', 'lotId' => '95', 'locationId' => '21', 'warehouseId' => '2', 'qualityBucket' => 'FAILED', 'onHand' => '3', 'unitId' => '1'])],
    '/count-locations' => [$o(['id' => '11', 'name' => 'Vị trí A1'])],
    '/stocktake-rounds' => [$o(['id' => '1', 'name' => 'Vòng 1'])],
];
$names = TenThamChieuGiaoDien::tuDanhMuc([
    'warehouses' => $baseLookups()['/lookups/warehouses'], 'units' => $baseLookups()['/lookups/units'],
    'products' => $baseLookups()['/lookups/products'], 'materials' => $baseLookups()['/lookups/materials'],
    'productLots' => $baseLookups()['/lookups/product-lots'],
]);
$record = $o(['id' => '1', 'code' => 'CT-1', 'version' => 4, 'status' => 'NHAP', 'warehouseId' => '1', 'allocationVersion' => 2,
    'scopeGeneration' => 1, 'locations' => [['locationId' => '11']], 'counts' => [['id' => '9', 'sequence' => 1, 'status' => 'NHAP']],
    'snapshots' => [], 'lines' => [['issueLineId' => '311', 'productLotId' => '95', 'quantityDispatchedBase' => '5', 'quantityDeliveredBase' => '0']]]);

$putenv = getenv('APP_URL');
putenv('APP_URL=http://localhost/quanLyKho');

$render = static function (string $key, string $selection, array $lookups, array $params = [], array $values = []) use ($contract, $principal, $names, $record): array {
    $resource = $contract->resource($key);
    $allowed = $contract->allowed($resource, $key, $principal);
    [$path, $method, $definition, $label] = $allowed[$selection];
    [$fields, $required] = $contract->fields($definition);
    $paramFields = [];
    foreach ($definition->parameters ?? [] as $parameter) {
        if ($parameter->in === 'path') {
            $paramFields[$parameter->name] = $contract->schema($parameter->schema);
            $params[$parameter->name] ??= '1';
        }
    }
    $uiFields = BieuMauDong::truong($contract, $resource, $selection, $path);
    $hasRecord = str_starts_with($path, $resource['endpoint'] . '/{id}');
    $values += ['expectedVersion' => 4];
    if ($selection === 'materialDeliveries.create') {
        $values['purchaseId'] = $params['id'];
    }
    $values['_record'] = $hasRecord ? $record : null;
    BieuMauDong::apDungCopy($uiFields, $values, $lookups, $resource);
    unset($values['_record']);
    $response = GiaoDienController::hienThi('workflows/bieu_mau', [
        'principal' => $principal, 'pagePath' => 'kiem-thu', 'title' => $resource['title'], 'logoutKey' => 'x', 'resource' => $resource,
        'allowed' => $allowed, 'choices' => [], 'listQuery' => [], 'presentation' => $contract, 'selection' => $selection, 'label' => $label,
        'paramFields' => $paramFields, 'params' => $params, 'fields' => $fields, 'required' => $required, 'values' => $values,
        'keyToken' => 'k', 'record' => $hasRecord ? $record : null, 'path' => $path, 'message' => null, 'fieldErrors' => [],
        'lookups' => $lookups, 'defaults' => $resource['listParams'] ?? [], 'method' => $method, 'stale' => false, 'shortages' => [],
        'fixedFields' => [], 'uiFields' => $uiFields, 'names' => $names, 'evidenceErrors' => [], 'contextQuery' => [],
        'warehouseNotices' => [],
    ]);
    return [$response->body, $uiFields, $fields];
};

$dom = static function (string $html): DOMXPath {
    $document = new DOMDocument();
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    return new DOMXPath($document);
};
$form = static fn (DOMXPath $xpath): ?DOMElement => $xpath->query('//form[@data-workflow-fields]')->item(0);

$checked = 0;
$config = $contract->config();
foreach (array_keys($config) as $configKey) {
    if (!str_starts_with($configKey, 'resource/')) {
        continue;
    }
    $key = substr($configKey, 9);
    $resource = $contract->resource($key);
    foreach ($contract->allowed($resource, $key, $principal) as $selection => [$path, $method]) {
        if ($method === 'GET') {
            continue;
        }
        $checked++;
        [$html, $uiFields, $fields] = $render($key, $selection, $baseLookups());
        $xpath = $dom($html);
        $where = $key . ' / ' . $selection;
        $root = $form($xpath);
        if ($root === null) {
            $fail("$where: không dựng được biểu mẫu.");
            continue;
        }
        // 1. Không còn nhãn là tên khóa tiếng Anh thô.
        $schemaNames = [];
        $collect = static function (array $props) use (&$collect, &$schemaNames): void {
            foreach ($props as $name => $schema) {
                $schemaNames[$name] = true;
                $collect($schema['properties'] ?? $schema['items']['properties'] ?? []);
            }
        };
        $collect($fields);
        foreach ($xpath->query('.//label | .//legend', $root) as $node) {
            $text = '';
            foreach ($node->childNodes as $child) {
                if ($child instanceof DOMText) {
                    $text .= $child->textContent;
                }
            }
            $text = trim(str_replace('*', '', $text));
            if ($text !== '' && (isset($schemaNames[$text]) || preg_match('/\A[a-z]+[A-Z][A-Za-z]*\z/', $text))) {
                $fail("$where: nhãn thô \"$text\".");
            }
        }
        // 2. Mọi trường có lookup được dựng thành <select> (hoặc danh sách chọn nhiều).
        $walk = static function (array $list, string $prefix) use (&$walk, $xpath, $root, $fields, $fail, $where): void {
            foreach ($list as $f) {
                if (isset($f['fields'])) {
                    $walk($f['fields'], $prefix . '[' . $f['name'] . ']');
                }
                if (!isset($f['lookup']) || in_array($f['type'] ?? '', ['hidden'], true)) {
                    continue;
                }
                $pattern = '/\A(body|ui|params)' . preg_quote($prefix, '/') . '(\[[^\]]+\])?\[' . preg_quote($f['name'], '/') . '\](\[\])?\z/';
                $found = false;
                foreach ($xpath->query('.//*[@name]', $root) as $control) {
                    $name = $control->getAttribute('name');
                    $nested = preg_replace('/\[(\d+|__row_\d+__)\]/', '', $name);
                    if (!preg_match($pattern, $name) && !preg_match('/\A(body|ui)' . preg_quote($prefix, '/') . '\[' . preg_quote($f['name'], '/') . '\](\[\])?\z/', $nested)) {
                        continue;
                    }
                    $found = true;
                    $ok = $control->nodeName === 'select' || ($control->nodeName === 'input' && in_array($control->getAttribute('type'), ['checkbox', 'hidden'], true));
                    if (!$ok) {
                        $fail("$where: trường {$f['name']} có lookup nhưng là <{$control->nodeName} type=\"{$control->getAttribute('type')}\">.");
                    }
                }
                unset($found);
            }
        };
        $walk($uiFields, '');
        // 3. data-parent / data-row-parent có ô cha tương ứng.
        foreach ($xpath->query('.//select[@data-parent!="" or @data-row-parent!=""]', $root) as $select) {
            $parent = $select->getAttribute('data-parent');
            if ($parent !== '' && $xpath->query('.//*[@name="body[' . $parent . ']" or @name="ui[' . $parent . ']" or @data-root-field="' . $parent . '"]', $root)->length === 0) {
                $fail("$where: {$select->getAttribute('name')} phụ thuộc $parent nhưng không có ô cha.");
            }
            $rowParent = $select->getAttribute('data-row-parent');
            if ($rowParent !== '') {
                $sibling = preg_replace('/\[[^\]]+\]$/', '[' . $rowParent . ']', $select->getAttribute('name'));
                $variants = [$sibling, preg_replace('/^ui\[/', 'body[', $sibling), preg_replace('/^body\[/', 'ui[', $sibling)];
                $exists = false;
                foreach ($variants as $variant) {
                    $exists = $exists || $xpath->query('.//*[@name="' . $variant . '"]', $root)->length > 0;
                }
                if (!$exists) {
                    $fail("$where: {$select->getAttribute('name')} phụ thuộc dòng $rowParent nhưng không có ô cha cùng dòng.");
                }
            }
        }
        // 6. Trường transient không có trong body gửi API.
        $transient = [];
        $findTransient = static function (array $list) use (&$findTransient, &$transient): void {
            foreach ($list as $f) {
                if (!empty($f['transient'])) $transient[] = $f['name'];
                $findTransient($f['fields'] ?? []);
            }
        };
        $findTransient($uiFields);
        if ($transient !== []) {
            $ui = array_fill_keys($transient, '93');
            $body = $contract->body($fields, [], BieuMauDong::hopNhat([], $ui));
            foreach ($transient as $name) {
                if (property_exists($body, $name)) {
                    $fail("$where: trường transient $name bị gửi lên API.");
                }
                if ($xpath->query('.//*[@name="ui[' . $name . ']" or starts-with(@name, "ui[") and contains(@name, "[' . $name . ']")]', $root)->length === 0
                    && $xpath->query('.//template', $root)->length === 0) {
                    $fail("$where: trường transient $name không được dựng bằng ui[...].");
                }
            }
        }
    }
}

// 4. materialDeliveries.create với params[id]=55 chỉ có dòng của đơn mua 55 (lỗi 1.1).
foreach (['purchases', 'materialDeliveries'] as $page) {
    [$html] = $render($page, 'materialDeliveries.create', $baseLookups(), ['id' => '55']);
    $xpath = $dom($html);
    $options = array_map(static fn (DOMElement $o): string => $o->getAttribute('value'),
        iterator_to_array($xpath->query('//select[contains(@name, "[purchaseLineId]")]/option[@value!=""]')));
    $options = array_values(array_unique($options));
    if ($options !== ['551']) {
        $fail("$page / materialDeliveries.create: dòng đơn mua phải chỉ gồm 551, nhận được [" . implode(',', $options) . '].');
    }
    foreach ($xpath->query('//select[contains(@name, "[purchaseLineId]")]') as $select) {
        if ($select->getAttribute('data-parent') !== '') {
            $fail("$page / materialDeliveries.create: purchaseLineId vẫn gắn data-parent khi cha đã cố định.");
        }
    }
    foreach (['purchaseLineId', 'lotId', 'quantityReceivedBase'] as $raw) {
        if (preg_match('/<label>\s*' . $raw . '\b/', $html)) {
            $fail("$page / materialDeliveries.create: còn nhãn thô $raw.");
        }
    }
}

// 1.2: unknownReturns.resolve dựng _requestId và lọc đúng dòng giao thành công.
[$html] = $render('unknownReturns', 'unknownReturns.resolve', $baseLookups(), ['id' => '1'], ['_requestId' => '93', 'returnLineId' => '931']);
$xpath = $dom($html);
if ($xpath->query('//select[@name="ui[_requestId]"]')->length !== 1) {
    $fail('unknownReturns.resolve: thiếu ô transient ui[_requestId].');
}
if ($xpath->query('//select[@name="body[returnLineId]"]/option[@value="931"]')->length !== 1) {
    $fail('unknownReturns.resolve: dòng nguồn 931 không có trong lựa chọn.');
}
if (!str_contains($html, 'name="body[expectedReturnRequestVersion]" value="3"')) {
    $fail('unknownReturns.resolve: chưa copy phiên bản yêu cầu trả từ _requestId.');
}
if (!str_contains($html, 'name="ui[_issueId]" value="32"') || !str_contains($html, 'name="ui[_evidenceWarehouse]" value="2"')) {
    $fail('unknownReturns.resolve: chưa copy _issueId/_evidenceWarehouse từ dòng nguồn.');
}

// 5. Lọc ra rỗng → "Không có lựa chọn phù hợp", không dùng danh sách chưa lọc (lỗi 1.3).
[$html] = $render('productQc', 'productQc.create', $baseLookups());
$xpath = $dom($html);
$source = $xpath->query('//select[@name="body[sourceId]"]')->item(0);
if ($source === null || !$source->hasAttribute('disabled') || !str_contains($source->textContent, 'Không có lựa chọn phù hợp')
    || $xpath->query('//select[@name="body[sourceId]"]/option[@value="81"]')->length > 0) {
    $fail('productQc.create: nguồn QC rỗng phải hiện "Không có lựa chọn phù hợp" và vô hiệu hóa, không gợi ý nguồn nguyên liệu.');
}
if ($xpath->query('//select[contains(@name, "[sourceLineId]")]/option[@value="811"]')->length > 0) {
    $fail('productQc.create: dòng nguồn gợi ý nhầm dòng nguyên liệu.');
}
$noMaterialWarehouse = $baseLookups();
$noMaterialWarehouse['/lookups/warehouses'] = array_values(array_filter($noMaterialWarehouse['/lookups/warehouses'], static fn ($w): bool => $w->type !== 'MATERIAL'));
[$html] = $render('materialDeliveries', 'materialDeliveries.register', $noMaterialWarehouse);
$xpath = $dom($html);
$warehouse = $xpath->query('//select[@name="body[warehouseId]"]')->item(0);
if ($warehouse === null || !$warehouse->hasAttribute('disabled') || $xpath->query('//select[@name="body[warehouseId]"]/option[@value="2" or @value="3"]')->length > 0) {
    $fail('materialDeliveries.register: kho nhận NL rỗng phải hiện "Không có lựa chọn phù hợp", không gợi ý kho khác loại.');
}
if (preg_match('/<input[^>]+name="body\[warehouseId\]"[^>]+type="text"/', $html)) {
    $fail('materialDeliveries.register: kho nhận NL rơi xuống ô chữ.');
}

// 7. Chuẩn hóa số và ngày giờ phía server (lỗi 1.4).
[$fields, $required] = $contract->fields($contract->allowed($contract->resource('materialIssues'), 'materialIssues', $principal)['reservations.renew'][2]);
$body = $contract->body($fields, $required, ['expectedVersion' => '1', 'requestedExpiresAt' => '2026-12-01T08:00', 'reason' => 'x']);
if (($body->requestedExpiresAt ?? null) !== '2026-12-01T08:00+07:00') {
    $fail('HopDongBieuMau::body: date-time chưa thêm +07:00 (nhận ' . var_export($body->requestedExpiresAt ?? null, true) . ').');
}
[$fields, $required] = $contract->fields($contract->allowed($contract->resource('materialIssues'), 'materialIssues', $principal)['issues.allocate'][2]);
$body = $contract->body($fields, $required, ['kind' => 'MATERIAL', 'lines' => [['quantity' => '1.234,5', 'sourceLineId' => '1']]]);
if (($body->lines[0]->quantity ?? null) !== '1234.5') {
    $fail('HopDongBieuMau::body: số "1.234,5" phải thành "1234.5" (nhận ' . var_export($body->lines[0]->quantity ?? null, true) . ').');
}
$body = $contract->body($fields, $required, ['kind' => 'MATERIAL', 'lines' => [['quantity' => '99999999999999.999999', 'sourceLineId' => '1']]]);
if (($body->lines[0]->quantity ?? null) !== '99999999999999.999999') {
    $fail('HopDongBieuMau::body: làm thay đổi số dạng API.');
}

// 8. Các view chuyên biệt dựng được, không có cảnh báo PHP, chạy được khi tắt JS.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$shared = ['principal' => $principal, 'logoutKey' => 'x', 'choices' => [], 'listQuery' => [], 'presentation' => $contract, 'successNotice' => null,
    'warehouseNotices' => [], 'names' => $names, 'keyToken' => 'k', 'message' => null, 'fieldErrors' => [], 'stale' => false];
$view = static function (string $name, array $data, callable $check, string $label) use ($fail, $shared): void {
    try {
        $html = GiaoDienController::hienThi($name, $data + $shared)->body;
        $check($html);
    } catch (Throwable $error) {
        $fail("$label: " . $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')');
    }
};
$saleSource = $baseLookups()['/lookups/allocation-sources'][1];
$balance = $o(['id' => '161', 'itemId' => '5', 'itemName' => 'Nước cam', 'lotId' => '95', 'lotCode' => 'LOT-95', 'locationId' => '21',
    'unitId' => '1', 'available' => '20', 'expiresOn' => '2027-01-01', 'warehouseId' => '2', 'qualityBucket' => 'DAT', 'lotKind' => 'PRODUCT']);
foreach ([false, true] as $editing) {
    $view('workflows/lap_phieu_xuat_thanh_pham', [
        'pagePath' => 'finished-goods/issues', 'title' => 'Xuất thành phẩm', 'resource' => $contract->resource('saleIssues'), 'allowed' => [],
        'sources' => ['92' => $saleSource], 'warehouses' => $baseLookups()['/lookups/warehouses'], 'units' => $baseLookups()['/lookups/units'],
        'source' => $saleSource, 'preview' => $o(['lines' => [], 'shortages' => [], 'balances' => [$balance]]), 'previewError' => null,
        'balances' => ['161' => $balance], 'values' => ['sourceId' => '92', 'warehouseId' => '2', 'expectedVersion' => 3,
            'lines' => [['sourceLineId' => '921', 'lotId' => '95', 'locationId' => '21', 'unitId' => '1', 'quantity' => '24']]],
        'selection' => $editing ? 'issues.updateAllocation' : 'issues.allocate', 'record' => $editing ? $o(['id' => '7', 'code' => 'PX-7']) : null,
        'params' => $editing ? ['id' => '7'] : [], 'editing' => $editing,
    ], static function (string $html) use ($fail, $editing): void {
        if (!str_contains($html, 'name="ui[lines][0][_balance]"') || !str_contains($html, 'value="95|21|1" selected')) {
            $fail('Xuất TP: ô chọn tồn phải là ui[...][_balance] và chọn sẵn lô/vị trí đã phân bổ.');
        }
        // Từ commit 85e0046: đã có đơn nguồn thì đơn hàng được cố định (input ẩn), chưa có thì là <select>.
        if (!preg_match('/<input type="hidden" name="sourceId" value="92"/', $html) && !preg_match('/<select[^>]+name="sourceId"/', $html)) {
            $fail('Xuất TP: thiếu đơn hàng nguồn (cố định hoặc <select>).');
        }
        if ($editing && !str_contains($html, 'name="params[id]" value="7"')) {
            $fail('Xuất TP (sửa): thiếu params[id].');
        }
    }, 'Xuất TP ' . ($editing ? 'sửa' : 'tạo'));
}
$issueSource = $o(['id' => '201', 'code' => 'YCX-1', 'planCode' => 'KH-1', 'productName' => 'Nước cam', 'workshopName' => 'Xưởng 1', 'warehouseId' => '1',
    'canAssign' => false, 'staff' => [['id' => '141', 'name' => 'Nhân viên A']], 'version' => 2, 'notes' => null, 'status' => 'DANG_CAP',
    'materials' => [['id' => '2011', 'materialId' => '7', 'code' => 'DUONG', 'name' => 'Đường', 'unitId' => '2', 'unitName' => 'Kilôgam', 'quantityBase' => '5']]]);
$view('workflows/lap_phieu_xuat_nguyen_lieu', [
    'pagePath' => 'materials/issues', 'title' => 'Xuất NL', 'resource' => $contract->resource('materialIssues'), 'allowed' => [],
    'sources' => [$issueSource], 'options' => $o(['staff' => [], 'warehouses' => [['id' => '1', 'name' => 'Kho nguyên liệu']]]),
    'source' => $issueSource, 'warehouse' => $o(['id' => '1', 'name' => 'Kho nguyên liệu']), 'previewError' => null, 'locations' => ['11' => 'Vị trí A1'],
    'preview' => $o(['lines' => [], 'shortages' => [], 'balances' => [['id' => '1', 'itemId' => '7', 'itemName' => 'Đường', 'lotId' => '71', 'lotCode' => 'LO-1',
        'locationId' => '11', 'expiresOn' => null, 'available' => '9']]]),
    'values' => ['sourceId' => '201', 'warehouseId' => '1', 'expectedVersion' => 5, 'lines' => [['sourceLineId' => '2011', 'lotId' => '71', 'locationId' => '12', 'quantity' => '2']]],
    'selection' => 'issues.updateAllocation', 'record' => $o(['id' => '8', 'code' => 'PX-8']), 'params' => ['id' => '8'], 'editing' => true,
], static function (string $html) use ($fail): void {
    if (!str_contains($html, 'value="71|12" selected data-historical')) {
        $fail('Sửa phân bổ xuất NL: phải giữ lô/vị trí đã phân bổ khi không còn trong gợi ý.');
    }
    if (str_contains($html, 'data-issue-save disabled')) {
        $fail('Sửa phân bổ xuất NL: nút lưu bị khóa sẵn khi tắt JS.');
    }
}, 'Sửa phân bổ xuất NL');
$planning = $o(['order' => ['id' => '61', 'code' => 'DH-61', 'customerName' => 'KH', 'dueDate' => '2026-12-30', 'recipient' => 'A', 'recipientPhone' => '1',
    'deliveryAddress' => 'HN', 'totalAmount' => '100000', 'lines' => [['id' => '611', 'productId' => '5', 'productCode' => 'NC', 'productName' => 'Nước cam',
        'quantity' => '1', 'unitName' => 'Thùng', 'quantityBase' => '24', 'baseUnitName' => 'Chai', 'plannedBase' => '0', 'remainingBase' => '24',
        'unitPrice' => '100000', 'amount' => '100000', 'productStatus' => 'ACTIVE', 'workshops' => [['id' => '1', 'name' => 'Xưởng 1', 'freeCapacityBase' => '100']],
        'boms' => [['id' => '301', 'revision' => 1, 'outputQuantityBase' => '24', 'materials' => []]]]]],
    'materials' => [['materialId' => '7', 'name' => 'Đường', 'unitId' => '2', 'unitName' => 'Kilôgam', 'onHandBase' => '10', 'reservedBase' => '0', 'availableBase' => '10', 'discrete' => false]]]);
$view('workflows/lap_ke_hoach', [
    'pagePath' => 'production-plans', 'title' => 'Kế hoạch', 'resource' => $contract->resource('plans'), 'allowed' => [], 'selection' => 'plans.update',
    'label' => 'Cập nhật', 'planning' => $planning, 'pendingOrders' => [$o(['id' => '61', 'code' => 'DH-61', 'dueDate' => '2026-12-30'])], 'today' => '2026-12-01',
    'stockRows' => [], 'stockState' => 'incomplete', 'editing' => true, 'record' => $o(['id' => '9', 'code' => 'KH-9']), 'params' => ['id' => '9'],
    'values' => ['orderId' => '61', 'startDate' => '2026-12-01', 'endDate' => '2026-12-20', 'expectedVersion' => 2, 'lines' => [[
        'orderLineId' => '611', 'productId' => '5', 'workshopId' => '1', 'bomVersionId' => '301', 'quantityBase' => '24',
        'startDate' => '2026-12-02', 'endDate' => '2026-12-10', 'materials' => [['materialId' => '7', 'unitId' => '2', 'quantityBase' => '3']]]]],
], static function (string $html) use ($fail): void {
    foreach (['name="body[lines][0][startDate]" value="2026-12-02"', 'name="body[expectedVersion]" value="2"', 'name="params[id]" value="9"', 'Thành tiền', '100.000 ₫'] as $needle) {
        if (!str_contains($html, $needle)) {
            $fail("Sửa kế hoạch: thiếu \"$needle\".");
        }
    }
    if (str_contains($html, 'data-plan-save disabled')) {
        $fail('Sửa kế hoạch: nút lưu bị khóa sẵn khi tắt JS.');
    }
}, 'Sửa kế hoạch');
$view('workflows/yeu_cau_cap_nguyen_lieu', [
    'pagePath' => 'material-requests', 'title' => 'Yêu cầu cấp NL', 'resource' => $contract->resource('materialRequests'), 'allowed' => [],
    'selection' => 'materialRequests.create', 'values' => [], 'sources' => [$o(['id' => '101', 'name' => 'KH-1 — Nước cam', 'productName' => 'Nước cam',
        'planCode' => 'KH-1', 'workshopName' => 'Xưởng 1', 'qtyBase' => '24', 'unitName' => 'Chai', 'startDate' => '2026-12-01', 'endDate' => '2026-12-05',
        'canCreateRequest' => true, 'demands' => []])],
], static function (string $html) use ($fail): void {
    if (!preg_match('/<form method="get"[^>]*data-material-request-load/', $html) || !str_contains($html, 'Tải nhu cầu')) {
        $fail('Yêu cầu cấp NL: thiếu nút "Tải nhu cầu" (GET) khi tắt JS.');
    }
}, 'Yêu cầu cấp NL');
$listResource = $contract->resource('materialRequests');
$view('workflows/danh_sach', [
    'pagePath' => 'material-requests', 'title' => 'Yêu cầu cấp NL', 'resource' => $listResource,
    'allowed' => $contract->allowed($listResource, 'materialRequests', $principal), 'selection' => 'materialRequests.list', 'query' => [],
    'filterFields' => [], 'paramFields' => [], 'rows' => [$o(['id' => '1', 'code' => 'YCX-1', 'planLineId' => '101', 'workshopId' => '1', 'status' => 'DA_GUI', 'version' => 1])],
    'meta' => $o(['page' => 1, 'pageSize' => 20, 'total' => 1]), 'detail' => null, 'isPrimary' => true, 'contextId' => null, 'params' => [], 'label' => 'Danh sách',
    'inbox' => [], 'pendingOrders' => [], 'materialRequestReference' => null, 'issueQueue' => null, 'issueSource' => null,
    'requestAssignments' => ['1' => $o(['planCode' => 'KH-1', 'productCode' => 'NC', 'productName' => 'Nước cam', 'workshopName' => 'Xưởng 1'])],
    'locationOverview' => [$o(['warehouse' => ['id' => '1', 'name' => 'Kho nguyên liệu', 'type' => 'MATERIAL'], 'unit' => 'Kilôgam',
        'locations' => [['id' => '11', 'code' => 'A', 'name' => 'Vị trí A1', 'capacity' => '100', 'occupiedCapacity' => '5', 'status' => 'ACTIVE']]])],
], static function (string $html) use ($fail): void {
    foreach (['KH-1 — NC — Nước cam', 'Xưởng 1', 'Danh sách vị trí lưu kho', 'Vị trí A1'] as $needle) {
        if (!str_contains($html, $needle)) {
            $fail("Danh sách yêu cầu cấp NL: thiếu \"$needle\".");
        }
    }
}, 'Danh sách yêu cầu cấp NL');
$view('inventory/tra_cuu', [
    'pagePath' => 'inventory', 'title' => 'Tra cứu kho', 'tabs' => ['0' => ['Tồn theo lô/vị trí']], 'view' => '0',
    'columns' => ['warehouseId', 'locationId', 'lotId', 'itemId', 'unitId', 'qualityBucket', 'itemKind'], 'filter' => 'q', 'alertTypes' => [],
    'values' => [], 'warehouses' => [], 'names' => ['1' => 'Kho nguyên liệu'], 'missing' => [], 'total' => 1, 'page' => 1, 'last' => 1,
    'data' => [$o(['warehouseId' => '1', 'locationId' => '11', 'lotId' => '95', 'lotKind' => 'PRODUCT', 'itemId' => '5', 'itemKind' => 'PRODUCT', 'unitId' => '1', 'qualityBucket' => 'QUARANTINE'])],
    'references' => $names, 'statusLabels' => $contract->statusLabels(),
], static function (string $html) use ($fail): void {
    foreach (['Vị trí A1', 'LOT-95', 'Nước cam', 'Chai', 'Cách ly (chờ kiểm tra)', 'Thành phẩm'] as $needle) {
        if (!str_contains($html, $needle)) {
            $fail("Tra cứu kho: chưa hiện \"$needle\" thay cho ID/mã thô.");
        }
    }
}, 'Tra cứu kho');
$stocktakes = $contract->resource('stocktakes');
// Báo cáo chênh lệch kiểm kê: thẻ chỉ hiện tên, số định dạng, nhãn tiếng Việt; "Xem biên bản" mở đúng biên bản (03/12/2026).
$view('workflows/danh_sach', [
    'pagePath' => 'inventory-counts', 'title' => 'Kiểm kê kho', 'resource' => $stocktakes,
    'allowed' => $contract->allowed($stocktakes, 'stocktakes', $principal), 'selection' => 'reports.stocktake-variances', 'query' => [],
    'filterFields' => [], 'paramFields' => [], 'meta' => (object) ['page' => 1, 'pageSize' => 20, 'total' => 1], 'isPrimary' => false, 'contextId' => null, 'params' => [],
    'label' => 'Chênh lệch kiểm kê', 'inbox' => [], 'pendingOrders' => [], 'materialRequestReference' => null, 'issueQueue' => null, 'issueSource' => null,
    'requestAssignments' => [], 'locationOverview' => null, 'detail' => null,
    'rows' => [$o(['id' => '20', 'stocktakeId' => '1', 'stocktakeCode' => 'KK01', 'scopeGeneration' => 1, 'snapshotId' => null, 'acceptedCountId' => '2',
        'locationId' => '6', 'locationName' => 'Vị trí vật tư khởi tạo', 'materialLotId' => '20', 'lotCode' => 'LO-CO2-01', 'itemId' => '24', 'itemName' => 'CO2 thực phẩm',
        'warehouseId' => '1', 'warehouseName' => 'Kho nguyên liệu', 'qualityBucket' => 'DAT', 'qtySystem' => '0.000000', 'qtyCounted' => '100.000000',
        'delta' => '100.000000', 'status' => 'DA_DIEU_CHINH', 'cutoffAt' => '2026-11-20T12:21:28.223Z', 'reason' => 'Khởi tạo số liệu', 'varianceRatio' => null, 'version' => 2])],
], static function (string $html) use ($fail): void {
    foreach (['KK01', 'Kho nguyên liệu', 'CO2 thực phẩm', 'LO-CO2-01', '+100 (thừa)', 'Đã điều chỉnh tồn', '20/11/2026 19:21', 'op=stocktakes.read&amp;id=1'] as $needle) {
        if (!str_contains($html, $needle)) $fail("Chênh lệch kiểm kê: thiếu \"$needle\".");
    }
    foreach (['acceptedCountId', 'snapshotId', 'qtySystem', 'Thế hệ phạm vi', 'DA_DIEU_CHINH', 'cutoffAt'] as $needle) {
        if (str_contains($html, $needle)) $fail("Chênh lệch kiểm kê: vẫn còn \"$needle\".");
    }
}, 'Chênh lệch kiểm kê');
$view('workflows/danh_sach', [
    'pagePath' => 'inventory-counts', 'title' => 'Kiểm kê kho', 'resource' => $stocktakes,
    'allowed' => $contract->allowed($stocktakes, 'stocktakes', $principal), 'selection' => 'stocktakes.read', 'query' => [],
    'filterFields' => [], 'paramFields' => ['id' => []], 'rows' => null, 'meta' => null, 'isPrimary' => false, 'contextId' => '1', 'params' => ['id' => '1'],
    'label' => 'Chi tiết', 'inbox' => [], 'pendingOrders' => [], 'materialRequestReference' => null, 'issueQueue' => null, 'issueSource' => null,
    'requestAssignments' => [], 'locationOverview' => null,
    'detail' => $o(['id' => '1', 'code' => 'KK-1', 'status' => 'CHO_XAC_NHAN', 'version' => 3, 'warehouseId' => '1',
        'locationIds' => ['11'], 'locations' => [['id' => '5', 'locationId' => '11']], 'members' => ['19'], 'memberNames' => 'kiemke01', 'scopeGeneration' => 1,
        'variances' => [['id' => '71', 'version' => 2, 'locationId' => '11', 'lotId' => '95', 'lotKind' => 'PRODUCT', 'qualityBucket' => 'DAT', 'delta' => '-1']]]),
], static function (string $html) use ($fail): void {
    foreach (['Kho nguyên liệu', 'Vị trí A1', 'LOT-95', 'stocktakeId=1', 'kiemke01'] as $needle) {
        if (!str_contains($html, $needle)) {
            $fail("Chi tiết kiểm kê: thiếu \"$needle\".");
        }
    }
    // Yêu cầu 03/12/2026: bỏ mục "Phạm vi vị trí" (mã vị trí, trùng bảng Vị trí kiểm kê) và "Thế hệ phạm vi"; thành viên hiện tên đăng nhập.
    foreach (['Phạm vi vị trí', 'Thế hệ phạm vi'] as $needle) {
        if (str_contains($html, $needle)) {
            $fail("Chi tiết kiểm kê: vẫn còn \"$needle\".");
        }
    }
}, 'Chi tiết kiểm kê');
restore_error_handler();

putenv($putenv === false ? 'APP_URL' : 'APP_URL=' . $putenv);
if ($failures !== []) {
    fwrite(STDERR, "FAIL (" . count($failures) . "):\n - " . implode("\n - ", array_unique($failures)) . "\n");
    exit(1);
}
echo "PASS: $checked thao tác ghi dựng đúng nhãn, ô chọn, ô cha, transient và chuẩn hóa dữ liệu.\n";
