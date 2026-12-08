<?php
declare(strict_types=1);

use Kho\DinhTuyen;
use Kho\HoSoKhachWebController;
use Kho\HopDongBieuMau;
use Kho\LoiHttp;
use Kho\NguyenLieuController;
use Kho\PhanHoi;
use Kho\QuyTrinhController;
use Kho\TongQuanKhoController;
use Kho\TraCuuKhoController;
use Kho\TrangChuController;
use Kho\XacThuc;
use Kho\YeuCau;

return static function (DinhTuyen $router, string $basePath, XacThuc $auth): void {
    $traCuu = new TraCuuKhoController($auth);
    $tongQuan = new TongQuanKhoController($auth);
    $nguyenLieu = new NguyenLieuController($auth);
    $hoSoKhach = new HoSoKhachWebController($auth);
    $contract = new HopDongBieuMau();
    $workflows = new QuyTrinhController($auth, $contract);

    $router->them('GET', '/', $workflows->trangChu(...));
    $router->them('GET', '/profile', $hoSoKhach->hienThi(...));
    $router->them('POST', '/profile', $hoSoKhach->hienThi(...));
    $router->them('GET', '/dashboard', $tongQuan->hienThi(...));
    $router->them('GET', '/materials/catalog', $nguyenLieu->hienThi(...));
    $router->them('GET', '/materials/catalog/them', $nguyenLieu->hienThi(...));
    $router->them('POST', '/materials/catalog/them', $nguyenLieu->hienThi(...));
    $router->them('GET', '/materials/catalog/{id}', $nguyenLieu->hienThi(...));
    $router->them('GET', '/materials/catalog/{id}/{action}', $nguyenLieu->hienThi(...));
    $router->them('POST', '/materials/catalog/{id}/{action}', $nguyenLieu->hienThi(...));
    $router->them('GET', '/inventory', $traCuu->tonKho(...));
    $router->them('GET', '/reports', $traCuu->baoCao(...));
    $router->them('GET', '/work-queue-counts', $workflows->demViecChoXuLy(...));
    $router->them('GET', '/production-plans/pending-orders', $workflows->demDonChoLapKeHoach(...));
    $router->them('GET', '/material-requests/pending-assignments', $workflows->demPhanCongChoCapNguyenLieu(...));
    $router->them('GET', '/health', TrangChuController::sucKhoe(...));
    $router->them('GET', '/api/v1/health', TrangChuController::sucKhoe(...));
    $router->them('GET', '/docs', TrangChuController::taiLieuApi(...));
    $router->them('GET', '/warehouse-assignments', static fn () => PhanHoi::chuyenHuong($basePath . '/materials/issues'));
    $router->them('GET', '/users', static function (): never {
        throw new LoiHttp(403, 'FORBIDDEN', 'Vai trò hiện hành không có màn hình quản trị tài khoản.');
    });
    foreach ($contract->routes() as $page => $resource) {
        $handler = static fn (YeuCau $request): PhanHoi => $workflows->chucNang($request, $page, $resource);
        $router->them('GET', '/' . $page, $handler);
        $router->them('POST', '/' . $page, $handler);
    }
};
