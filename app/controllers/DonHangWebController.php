<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class DonHangWebController
{
    private const ACTIONS = [
        'orders.create' => ['POST', '/orders', 'orders.create'],
        'orders.update' => ['PUT', '/orders/{id}', 'orders.create'],
        'orders.read' => ['GET', '/orders/{id}', 'orders.read'],
        'orders.submit' => ['POST', '/orders/{id}/submit', 'orders.submit'],
        'orders.confirm' => ['POST', '/orders/{id}/confirm', 'orders.confirm'],
        'orders.deleteDraft' => ['DELETE', '/orders/{id}', 'orders.create'],
    ];

    public function __construct(private readonly XacThuc $auth, private readonly HopDongBieuMau $contract)
    {
    }

    public function hienThi(YeuCau $request, stdClass $principal): PhanHoi
    {
        if (!in_array('orders.confirm', $principal->permissions, true)) {
            XacThuc::requirePermission($principal, 'orders.read');
        }
        $ops = new TruyVanGiaoDien();
        $query = array_filter(array_intersect_key($request->query, array_flip(['q', 'status', 'page'])), static fn ($value) => $value !== '');
        $selection = $request->query['op'] ?? (($request->query['create'] ?? '') === '1' ? 'orders.create' : '');
        $id = $request->query['id'] ?? '';
        $detail = null;
        $products = [];
        $unitNames = [];
        $values = [];
        $message = null;
        $fieldErrors = [];
        $status = 200;
        $keyToken = YeuCau::maNgauNhien();
        $stale = false;
        // Xác nhận/đặt hàng gồm 2 bước: xem nội dung đơn trước, rồi mới sang bước xác nhận (hộp thoại cảnh báo).
        $xemTruoc = false;
        $earliest = '';
        $completeProfile = false;
        $presentation = $this->contract;
        $resource = $presentation->resource('orders');

        if ($selection !== '') {
            if (!isset(self::ACTIONS[$selection])) {
                throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy thao tác đơn hàng.');
            }
            [$method, $path, $permission] = self::ACTIONS[$selection];
            XacThuc::requirePermission($principal, $permission);
            $params = $selection === 'orders.create' ? [] : ['id' => $id];
            if ($params !== [] && $request->method !== 'POST') {
                $detail = $ops->doc('/orders/{id}', [], $request, $principal, $params);
                $trangThaiCan = $selection === 'orders.confirm' ? 'CHO_XAC_NHAN' : 'NHAP';
                if ($selection !== 'orders.read' && $detail->status !== $trangThaiCan) {
                    throw new LoiHttp(409, 'INVALID_STATE', $selection === 'orders.confirm' ? 'Chỉ xác nhận đơn đang chờ xác nhận.' : 'Chỉ thao tác với đơn nháp.');
                }
            }
            $xemTruoc = in_array($selection, ['orders.confirm', 'orders.submit'], true) && $request->method !== 'POST'
                && ($request->query['buoc'] ?? '') !== 'xacnhan';
            if ($selection === 'orders.create' || $selection === 'orders.update') {
                $profile = $ops->doc('/orders/delivery-defaults', [], $request, $principal);
                $values = (array) $profile;
                $earliest = $profile->earliestDueDate;
                $completeProfile = !empty($values['deliveryAddress']) && !empty($values['recipient']) && !empty($values['recipientPhone']);
                if ($selection === 'orders.update' && $request->method !== 'POST') {
                    // Điền sẵn nội dung đơn Nháp hiện tại để khách chỉnh sửa.
                    $values = [
                        'dueDate' => $detail->dueDate, 'deliveryAddress' => $detail->deliveryAddress,
                        'recipient' => $detail->recipient, 'recipientPhone' => $detail->recipientPhone,
                        'expectedVersion' => $detail->version,
                        'lines' => array_map(static fn ($line) => [
                            'productId' => $line->productId, 'unitId' => $line->unitId,
                            'packagingVersionId' => $line->packagingVersionId, 'quantity' => rtrim(rtrim((string) $line->quantity, '0'), '.'),
                        ], $detail->lines),
                    ];
                }
                $products = $ops->doc('/lookups/products', [], $request, $principal)->data;
                foreach ($ops->doc('/lookups/units', [], $request, $principal)->data as $unit) {
                    $unitNames[(string) $unit->id] = $unit->name;
                }
            }
        }
        if ($request->method === 'POST') {
            if ($selection === '' || $selection === 'orders.read') {
                throw new LoiHttp(405, 'METHOD_NOT_ALLOWED', 'Chọn thao tác trên đơn hàng.');
            }
            $this->auth->kiemTraNguon($request);
            $keyToken = self::text($_POST['_key'] ?? null);
            $values = is_array($_POST['body'] ?? null) ? $_POST['body'] : [];
            if (in_array($selection, ['orders.create', 'orders.update'], true) && is_array($values['lines'] ?? null)) {
                // Quy cách luôn theo đơn vị đã chọn: lấy phiên bản mới nhất đã có hiệu lực, bỏ qua giá trị client gửi lên.
                $catalogPost = $ops->doc('/lookups/products', [], $request, $principal)->data;
                $homNay = date('Y-m-d');
                foreach ($values['lines'] as $i => $dong) {
                    if (!is_array($dong)) { continue; }
                    $chon = null;
                    foreach ($catalogPost as $sp) {
                        if ((string) $sp->id !== (string) ($dong['productId'] ?? '')) { continue; }
                        foreach ($sp->packaging as $qc) {
                            if ((string) $qc->unitId !== (string) ($dong['unitId'] ?? '')) { continue; }
                            $hl = substr((string) ($qc->effectiveFrom ?? ''), 0, 10);
                            if ($hl !== '' && $hl > $homNay && $chon !== null) { continue; }
                            if ($chon === null || (int) $qc->revision >= (int) $chon->revision) { $chon = $qc; }
                        }
                    }
                    if ($chon !== null) { $values['lines'][$i]['packagingVersionId'] = (string) $chon->id; }
                }
            }
            $definition = $presentation->allowed($resource, 'orders', $principal)[$selection][2];
            [$fields, $required] = $presentation->fields($definition);
            try {
                $ops->ghi($method, $path, $request, $principal, $params, $presentation->body($fields, $required, $values),
                    self::text($_POST['_csrf'] ?? null), $keyToken);
                $notice = match ($selection) {'orders.create' => 'saved', 'orders.update' => 'updated', 'orders.submit' => 'placed', 'orders.confirm' => 'confirmed', 'orders.deleteDraft' => 'deleted'};
                return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/orders?' . http_build_query(['notice' => $notice] + array_diff_key($query, ['page' => true])));
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [409, 422], true)) {
                    throw $error;
                }
                $status = $error->status;
                $message = $error->getMessage();
                $fieldErrors = $error->details['fieldErrors'] ?? [];
                $stale = $error->errorCode === 'STALE_VERSION';
                if ($params !== []) {
                    $detail = $ops->doc('/orders/{id}', [], $request, $principal, $params);
                }
            }
        }

        $title = 'Đơn hàng';
        $pagePath = 'orders';
        $logoutKey = YeuCau::maNgauNhien();
        $result = $ops->doc('/orders', $query + ['page' => '1', 'pageSize' => '20'], $request, $principal);
        $notice = [
            'saved' => 'Đã thêm đơn hàng thành công.', 'updated' => 'Đã cập nhật đơn hàng nháp.', 'placed' => 'Đã đặt hàng, đơn đang chờ giám đốc xác nhận.', 'confirmed' => 'Đã xác nhận đơn hàng.', 'deleted' => 'Đã xóa đơn hàng nháp.',
        ][self::text($request->query['notice'] ?? null)] ?? null;
        return GiaoDienController::hienThi('orders/danh_sach', compact(
            'title', 'pagePath', 'logoutKey', 'principal', 'presentation', 'query', 'selection', 'detail',
            'products', 'unitNames', 'values', 'earliest', 'completeProfile', 'keyToken', 'message', 'fieldErrors', 'stale', 'result', 'notice', 'xemTruoc',
        ), $status);
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
