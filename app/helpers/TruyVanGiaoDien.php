<?php
declare(strict_types=1);

namespace Kho;

use LogicException;
use stdClass;

final class TruyVanGiaoDien
{
    private stdClass $contract;
    private array $handlers;

    public function __construct()
    {
        $this->contract = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
        $this->handlers = NghiepVu::handlers($this->contract);
    }

    public function doc(string $path, array $query, YeuCau $request, stdClass $principal, array $params = []): mixed
    {
        $input = new YeuCau('GET', $path, ['HTTP_X_REQUEST_ID' => $request->correlationId]);
        $input->query = $query;
        $input->params = $params;
        [$handler, $permissions] = $this->kiemTra($input, $principal);
        return NghiepVu::doc($handler, $input, $principal, $permissions);
    }

    /**
     * Đọc mọi trang của một endpoint có phân trang (pageSize = 100) tới khi đủ meta.total,
     * giống ResourcePage.jsx. Endpoint /lookups/* hoặc không phân trang trả về một lần.
     */
    public function docTatCa(string $path, array $query, YeuCau $request, stdClass $principal, array $params = [], int $maxPages = 50): stdClass
    {
        $operation = $this->contract->paths->{$path}->get ?? null;
        $paged = false;
        foreach ($operation->parameters ?? [] as $parameter) {
            $paged = $paged || ($parameter->in === 'query' && $parameter->name === 'pageSize');
        }
        if (!$paged || str_starts_with($path, '/lookups/')) {
            $result = $this->doc($path, $query, $request, $principal, $params);
            return (object) ['rows' => is_array($result->data ?? null) ? $result->data : [], 'result' => $result];
        }
        $rows = [];
        $page = 1;
        do {
            $result = $this->doc($path, ['page' => (string) $page, 'pageSize' => '100'] + $query, $request, $principal, $params);
            $data = is_array($result->data ?? null) ? $result->data : [];
            array_push($rows, ...$data);
            $page++;
        } while ($data !== [] && count($rows) < (int) ($result->meta->total ?? 0) && $page <= $maxPages);
        return (object) ['rows' => $rows, 'result' => $result];
    }

    public function ghi(
        string $method, string $path, YeuCau $request, stdClass $principal,
        array $params, stdClass $body, string $csrf, string $key
    ): mixed {
        if ($request->method !== 'POST' || !hash_equals($principal->csrfToken, $csrf)) {
            throw new LoiHttp(403, 'CSRF_INVALID', 'Phiên biểu mẫu hết hạn. Hãy mở lại trang.');
        }
        $input = new YeuCau($method, $path, [
            'HTTP_X_REQUEST_ID' => $request->correlationId,
            'HTTP_X_CSRF_TOKEN' => $csrf,
            'HTTP_IDEMPOTENCY_KEY' => $key,
        ]);
        $input->params = $params;
        $input->body = $body;
        [$handler, $permissions] = $this->kiemTra($input, $principal);
        $response = $path === '/evidence'
            ? $handler($input, $principal)
            : NghiepVu::xuLy($handler, $input, $principal, $permissions);
        return $response->body === '' ? null : json_decode($response->body, false, 128, JSON_THROW_ON_ERROR);
    }

    private function kiemTra(YeuCau $input, stdClass $principal): array
    {
        $verb = strtolower($input->method);
        $operation = $this->contract->paths->{$input->path}->{$verb} ?? null;
        $operationId = $operation->operationId ?? '';
        $handler = $this->handlers[$operationId] ?? BangChungController::handlers()[$operationId] ?? null;
        if ($handler === null) {
            throw new LogicException('Thao tác nghiệp vụ chưa được đăng ký.');
        }
        $permissions = $operation->{'x-permissions'} ?? [];
        if (!array_intersect($permissions, $principal->permissions)) {
            throw new LoiHttp(403, 'FORBIDDEN', 'Không có quyền thực hiện chức năng.');
        }
        KiemTraHopDong::kiemTra($input, $operation, $this->contract);
        return [$handler, $permissions];
    }
}
