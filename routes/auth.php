<?php
declare(strict_types=1);

use Kho\DangNhapController;
use Kho\DinhTuyen;
use Kho\PhienWebController;
use Kho\XacThuc;

return static function (DinhTuyen $router, XacThuc $auth): void {
    $web = new PhienWebController($auth);
    $router->them('GET', '/login', $web->dangNhap(...));
    $router->them('POST', '/login', $web->dangNhap(...));
    $router->them('POST', '/logout', $web->dangXuat(...));
    $controller = new DangNhapController($auth);
    $router->them('POST', '/api/v1/auth/login', $controller->dangNhap(...));
    $router->them('GET', '/api/v1/auth/me', $controller->phienHienTai(...));
    $router->them('POST', '/api/v1/auth/logout', $controller->dangXuat(...));
};
