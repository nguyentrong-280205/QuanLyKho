<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class HopDongBieuMau
{
    private readonly stdClass $contract;
    private readonly array $config;
    private readonly array $operations;

    public function __construct()
    {
        $this->contract = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
        $this->config = json_decode(file_get_contents(KHO_ROOT . '/app/views/workflows/cau_hinh.json'), true, 256, JSON_THROW_ON_ERROR);
        $operations = [];
        foreach ($this->contract->paths as $path => $methods) {
            foreach ($methods as $method => $operation) {
                $operations[$operation->operationId] = [$path, strtoupper($method), $operation];
            }
        }
        $this->operations = $operations;
    }

    public function routes(): array
    {
        return $this->config['routes'];
    }

    public function resource(string $key): array
    {
        return $this->config['resource/' . $key];
    }

    /** Nhãn bổ sung riêng của bản PHP (không đổi cau_hinh.json). */
    public const NHAN_BO_SUNG = [
        'id' => 'Mã bản ghi', 'expectedVersion' => 'Phiên bản bản ghi', 'countId' => 'Lượt đếm',
        'fileName' => 'Tên tệp', 'mediaType' => 'Loại tệp', 'contentBase64' => 'Tệp bằng chứng',
        'decision' => 'Quyết định', 'expectedAllocationVersion' => 'Phiên bản phân bổ',
        'staffIds' => 'Nhân viên thực hiện', 'stocktakeId' => 'Biên bản kiểm kê', 'issueId' => 'Phiếu xuất',
        'requestedExpiresAt' => 'Hạn mới', 'round' => 'Vòng đếm', 'emptyLocationIds' => 'Xác nhận vị trí trống',
        'locationId' => 'Vị trí', 'lotKind' => 'Loại hàng', 'lotId' => 'Lô đã đăng ký',
        'qualityBucket' => 'Chất lượng thực tế', 'packagingVersionId' => 'Phiên bản quy cách',
        'pallets' => 'Pallet nguyên', 'cartons' => 'Thùng lẻ', 'packs' => 'Lốc lẻ', 'looseUnits' => 'Chai/lon lẻ',
        'materialQuantityBase' => 'Lượng NL / hàng chưa định danh', 'condition' => 'Tình trạng',
        'acceptedCountRound' => 'Vòng đếm được chấp nhận', 'evidenceIds' => 'Bằng chứng',
        'proposeAdjustment' => 'Đề nghị điều chỉnh tồn', 'area' => 'Khu vực', 'storageRule' => 'Quy tắc lưu trữ',
        'capacityUnitId' => 'Đơn vị sức chứa', 'assignment' => 'Phân công nhân viên',
        'counterAccountIds' => 'Hội đồng được phân công', 'locationIds' => 'Phạm vi vị trí',
        'plannedCutoff' => 'Dự kiến chốt số liệu', 'deliveredAt' => 'Thời điểm giao thực tế',
        'balanceId' => 'Tồn FAILED vật lý', 'expectedReturnRequestVersion' => 'Phiên bản yêu cầu trả',
        'returnLineId' => 'Dòng yêu cầu trả', 'productLotId' => 'Lô thành phẩm', 'mode' => 'Phương thức',
        'kind' => 'Loại phiếu', 'sourceLineId' => 'Dòng nguồn', 'qcLineId' => 'Kết quả QC',
        'unitId' => 'Đơn vị', 'unitPrice' => 'Đơn giá VND', 'currency' => 'Tiền tệ', 'notes' => 'Ghi chú',
        'quantityReceivedBase' => 'Lượng giao cơ sở', 'purchaseLineId' => 'Dòng đơn mua',
        'demandId' => 'Nhu cầu định mức', 'quantityCompletedBase' => 'Sản lượng hoàn thành',
        'quantityInspectedBase' => 'Lượng kiểm', 'acceptedBase' => 'Lượng đạt', 'rejectedBase' => 'Lượng không đạt',
        'rejectionReason' => 'Lý do không đạt', 'batchSequence' => 'Số đợt', 'markDelivered' => 'Giao hàng thành công (giao đủ)', 'issueLineId' => 'Dòng đã xuất',
        'quantityDeliveredBase' => 'Lượng giao thành công', 'originalDeliveryLineId' => 'Dòng giao thành công',
        'originalIssueLineId' => 'Dòng xuất gốc', 'itemKind' => 'Loại mặt hàng', 'lines' => 'Chi tiết',
        'materials' => 'Nguyên vật liệu', 'orderLineId' => 'Dòng đơn hàng', 'bomVersionId' => 'Phiên bản định mức',
        'startDate' => 'Bắt đầu', 'endDate' => 'Kết thúc', 'description' => 'Mô tả',
        'shelfLifeDays' => 'Hạn sử dụng (ngày)', 'packaging' => 'Quy cách đóng gói', 'salesPrices' => 'Giá bán',
        'unitCode' => 'Đơn vị đóng gói', 'unitsPerPack' => 'Số chai/lon cơ sở', 'cartonFactorSnapshot' => 'Hệ số thùng quy đổi', 'effectiveFrom' => 'Hiệu lực từ', 'effectiveAt' => 'Hiệu lực từ',
        'cartonsPerPallet' => 'Số thùng trên một pallet', 'requiresExpiry' => 'Quản lý hạn sử dụng',
        'storageCondition' => 'Điều kiện bảo quản', 'deliveryAddress' => 'Địa chỉ giao hàng',
        'recipientPhone' => 'Điện thoại nhận hàng', 'type' => 'Loại kho', 'username' => 'Tên đăng nhập',
        'password' => 'Mật khẩu', 'locationName' => 'Vị trí', 'unitName' => 'Đơn vị', 'lotCode' => 'Mã lô',
        'warehouseName' => 'Kho', 'itemName' => 'Mặt hàng', 'createdAt' => 'Thời điểm tạo',
        'quantityDispatchedBase' => 'Đã xuất', 'sequence' => 'Vòng đếm', 'lotSummary' => 'Lô xuất', 'progress' => 'Tiến độ xử lý',
    ];

    public function label(string $key): string
    {
        return $this->config['labels'][$key] ?? self::NHAN_BO_SUNG[$key] ?? $key;
    }

    public function statusLabels(): array
    {
        return $this->config['status'];
    }

    public function value(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            is_bool($value) => $value ? 'Có' : 'Không',
            // Số thập phân dạng chuỗi (24.000000000, 500.000000) → bỏ phần thập phân thừa: 24, 500; còn lẻ thật thì giữ (2,5).
            is_string($value) && preg_match('~^-?\d+\.\d+$~D', $value) === 1 => SoLuongHienThi::dinhDang($value),
            // Thời điểm ISO (UTC) → "15:30 06/12/2026" theo giờ Việt Nam; ngày thuần → "06/12/2026".
            is_string($value) && preg_match('~^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?$~D', $value) === 1
                => (new \DateTimeImmutable($value, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i d/m/Y'),
            is_string($value) && preg_match('~^(\d{4})-(\d{2})-(\d{2})$~D', $value, $d) === 1 => "$d[3]/$d[2]/$d[1]",
            is_string($value) => TenThamChieuGiaoDien::NHAN[$value] ?? $this->config['status'][$value] ?? $value,
            is_scalar($value) => (string) $value,
            default => '—',
        };
    }

    /** Tên tham số query của thao tác GET tại $path. */
    public function thamSoTruyVan(string $path): array
    {
        $names = [];
        foreach ($this->contract->paths->{$path}->get->parameters ?? [] as $parameter) {
            if ($parameter->in === 'query') {
                $names[] = $parameter->name;
            }
        }
        return $names;
    }

    private static ?stdClass $hopDongTinh = null;

    /** Quyền x-permissions của endpoint GET (dùng để kiểm tra huy hiệu menu); null nếu không phải endpoint API. */
    public static function quyenDoc(string $path): ?array
    {
        self::$hopDongTinh ??= json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
        $operation = self::$hopDongTinh->paths->{$path}->get ?? null;
        return $operation === null ? null : (array) ($operation->{'x-permissions'} ?? []);
    }

    /** Toàn bộ cấu hình (để tìm cấu hình trường theo resource khác, ví dụ materialDeliveries). */
    public function config(): array
    {
        return $this->config;
    }

    public function allowed(array $resource, string $key, stdClass $principal): array
    {
        $extrasByPage = [
            'plans' => ['/production-plans/receiving-queue', '/production-plans/order-context/{id}'],
            'materialRequests' => ['/material-assignments', '/material-assignment-options'],
            'materialIssues' => ['/material-assignments', '/material-assignment-options', '/material-requests/{id}/assign', '/material-requests/{id}/issue-suggestions', '/evidence'],
            'productReceipts' => ['/receipt-assignment-options'],
            'returnReceipts' => ['/receipt-assignment-options'],
            'rejectedReceipts' => ['/receipt-assignment-options'],
            'saleIssues' => ['/orders/{id}/issue-suggestions', '/evidence', '/issue-assignment-options'],
            'stocktakes' => ['/stocktake-variances/{id}/verify', '/adjustments/{id}/decision', '/evidence', '/reports/stocktake-variances'],
            'materialDeliveries' => ['/purchases/{id}/deliveries'],
            'purchases' => ['/production-plans/receiving-queue'],
        ];
        $explicit = $extrasByPage[$key] ?? [];
        $list = [];
        foreach ($this->operations as $id => [$path, $method, $operation]) {
            $endpoint = $resource['endpoint'];
            if ($path !== $endpoint && !str_starts_with($path, $endpoint . '/{id}') && !in_array($path, $explicit, true)) {
                continue;
            }
            if (!array_intersect($operation->{'x-permissions'} ?? [], $principal->permissions)) {
                continue;
            }
            $kind = $resource['listParams']['kind'] ?? null;
            if ($kind !== null && str_contains($path, '/post-')
                && !in_array(basename($path), array_column($resource['actions'] ?? [], 'name'), true)) {
                continue;
            }
            $label = $this->config['extras'][$path] ?? match ($method) {
                'GET' => $path === $endpoint ? 'Danh sách' : 'Chi tiết',
                'PUT' => 'Cập nhật',
                'DELETE' => 'Xóa bản nháp',
                default => $path === $endpoint ? 'Thêm mới' : match (basename($path)) {
                    'lock' => 'Khóa bản ghi', 'unlock' => 'Mở khóa bản ghi', 'decision' => 'Duyệt hoặc từ chối',
                    default => $id,
                }
            };
            if ($method !== 'GET' && $path !== $endpoint && $method !== 'DELETE' && $method !== 'PUT') {
                foreach ($resource['actions'] ?? [] as $action) {
                    if ($action['name'] === basename($path) && !isset($action['decision'])) {
                        $label = $action['label'];
                        break;
                    }
                }
            }
            $list[$id] = [$path, $method, $operation, $label];
        }
        return $list;
    }

    public function schema(?stdClass $schema): array
    {
        if ($schema === null) {
            return [];
        }
        if (isset($schema->{'$ref'})) {
            return $this->schema($this->contract->components->schemas->{basename($schema->{'$ref'})} ?? null);
        }
        $plain = (array) $schema;
        if (isset($schema->properties)) {
            $plain['properties'] = array_map($this->schema(...), (array) $schema->properties);
        }
        if (isset($schema->items)) {
            $plain['items'] = $this->schema($schema->items);
        }
        return $plain;
    }

    public function fields(stdClass $operation): array
    {
        $schema = $this->schema($operation->requestBody->content->{'application/json'}->schema ?? null);
        return [$schema['properties'] ?? [], $schema['required'] ?? []];
    }

    public function body(array $fields, array $required, array $raw): stdClass
    {
        $out = [];
        foreach ($fields as $key => $schema) {
            $value = $this->input($schema, $raw[$key] ?? null);
            if ($value !== null && (!($value instanceof stdClass) || get_object_vars($value) !== [])) {
                $out[$key] = $value;
            } elseif (in_array($key, $required, true) && ($schema['nullable'] ?? false)) {
                $out[$key] = null;
            } elseif (in_array($key, $required, true) && ($schema['type'] ?? '') === 'array'
                && ($schema['minItems'] ?? 0) === 0) {
                $out[$key] = [];
            }
        }
        return (object) $out;
    }

    private function input(array $schema, mixed $value): mixed
    {
        $type = $schema['type'] ?? 'string';
        if ($type === 'object') {
            return is_array($value) ? $this->body($schema['properties'] ?? [], $schema['required'] ?? [], $value) : null;
        }
        if ($type === 'array') {
            if (!is_array($value)) {
                return null;
            }
            return array_values(array_filter(array_map(fn ($row) => $this->input($schema['items'] ?? [], $row), $value),
                static fn (mixed $item): bool => $item !== null && (!($item instanceof stdClass) || get_object_vars($item) !== [])));
        }
        if (!is_string($value)) {
            return null;
        }
        if (trim($value) === '') {
            return $type === 'string' && !isset($schema['pattern']) && !isset($schema['enum'])
                && empty($schema['format']) && isset($schema['maxLength']) && empty($schema['minLength']) ? '' : null;
        }
        $value = self::chuanHoa($schema, $value);
        return match ($type) {
            'boolean' => match ($value) {'true' => true, 'false' => false, default => $value},
            'integer' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? $value,
            'number' => is_numeric($value) ? (float) $value : $value,
            default => $value,
        };
    }

    /**
     * Chuẩn hóa phía server cho trường hợp tắt JavaScript:
     * - số dạng Việt Nam ("1.234,5") → dạng API ("1234.5") với trường có pattern thập phân;
     * - date-time chưa có múi giờ ("2026-12-01T08:00") → thêm +07:00 (giờ Việt Nam).
     */
    public static function chuanHoa(array $schema, string $value): string
    {
        $value = trim($value);
        $type = $schema['type'] ?? 'string';
        if (($schema['format'] ?? '') === 'date-time'
            && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?\z/', $value)) {
            return $value . '+07:00';
        }
        $pattern = (string) ($schema['pattern'] ?? '');
        $decimal = $type === 'string' && str_contains($pattern, '[0-9]') && str_contains($pattern, '\\.');
        if (($decimal || $type === 'integer' || $type === 'number')
            && (preg_match('/\A[1-9]\d{0,2}(?:\.\d{3})+(?:,\d+)?\z/', $value) || preg_match('/\A\d+,\d+\z/', $value))) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }
        return $value;
    }
}
