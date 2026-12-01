# Chạy kiểm thử WMS trên quan_ly_kho_test.
# - Đọc cấu hình test, nạp biến vào môi trường CỦA TIẾN TRÌNH NÀY (không setx, không ghi biến người dùng).
# - Không in giá trị biến; chỉ báo tên biến còn thiếu.
# - Mở `php -S` cho site test, chờ /health, chạy lệnh kiểm thử, rồi tắt server.
#
# Dùng:
#   powershell -NoProfile -ExecutionPolicy Bypass -File tests\e2e\chay_kiem_thu.ps1 -Lenh 'tests/kiem_thu_wms.php --nhom=1'
#   powershell -NoProfile -ExecutionPolicy Bypass -File tests\e2e\chay_kiem_thu.ps1 -LayMarker
#   powershell -NoProfile -ExecutionPolicy Bypass -File tests\e2e\chay_kiem_thu.ps1 -Lenh 'tests/xac_thuc.php --sqlsrv' -KhongMoSite
param(
    [string]$Lenh = 'tests/kiem_thu_wms.php',
    [string]$Php = 'php',
    [string]$EnvFile = 'infra/environments/.env.mysql-test',
    [switch]$LayMarker,
    [switch]$KhongMoSite
)

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
if ($EnvFile -in @('.env.mysql-test', '.env.mysql-docker-test') -and -not (Test-Path -LiteralPath (Join-Path $root $EnvFile))) {
    $EnvFile = 'infra/environments/' + $EnvFile
}
$envFile = Join-Path $root $EnvFile
if (-not (Test-Path $envFile)) { Write-Error 'Thiếu file cấu hình kiểm thử.'; exit 2 }

$batBuoc = @('APP_ENV', 'APP_URL', 'DB_DRIVER', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
    'TEST_INSTANCE_ID', 'TEST_ALLOWED_ENDPOINTS', 'CSRF_SECRET', 'WMS_TEST_HTTP', 'WMS_TEST_PASSWORD', 'WMS_TEST_DEMO_PASSWORD',
    'EVIDENCE_STORAGE', 'AUTH_ALLOW_SIMPLE_DEMO')
$giaTri = @{}
foreach ($dong in Get-Content -LiteralPath $envFile -Encoding UTF8) {
    if ($dong -match '^\s*([A-Z0-9_]+)\s*=\s*"?(.*?)"?\s*$' -and -not $dong.TrimStart().StartsWith(';')) {
        $giaTri[$Matches[1]] = $Matches[2]
    }
}
foreach ($ten in $giaTri.Keys) {
    Set-Item -Path "Env:$ten" -Value $giaTri[$ten]
}

if ($LayMarker) {
    # Chỉ đọc marker của quan_ly_kho_test rồi ghi vào .env.test. Không in giá trị.
    $thieu = @('DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD') | Where-Object { -not $giaTri[$_] }
    if ($thieu) { Write-Host ('Thiếu biến: ' + ($thieu -join ', ')); exit 2 }
    & $Php (Join-Path $PSScriptRoot 'lay_marker.php') $envFile
    exit $LASTEXITCODE
}

$thieu = $batBuoc | Where-Object { -not $giaTri[$_] }
if ($thieu) { Write-Host ('Thiếu biến trong .env.test: ' + ($thieu -join ', ')); exit 2 }
if ($giaTri['APP_ENV'] -ne 'test' -or $giaTri['DB_DATABASE'] -ne 'quan_ly_kho_test') {
    Write-Host 'APP_ENV phải là test và DB_DATABASE phải là quan_ly_kho_test.'; exit 2
}

$server = $null
try {
    if (-not $KhongMoSite) {
        $uri = [Uri]$giaTri['APP_URL']
        $listen = '127.0.0.1:' + $uri.Port
        $log = Join-Path $env:TEMP ('wms_php_s_' + $uri.Port + '.log')
        $server = Start-Process -FilePath $Php -ArgumentList @('-S', $listen, '-t', 'public', 'public/router.php') `
            -WorkingDirectory $root -PassThru -WindowStyle Hidden -RedirectStandardError $log
        $health = 'http://' + $listen + $uri.AbsolutePath.TrimEnd('/') + '/health'
        $ok = $false
        for ($i = 0; $i -lt 40; $i++) {
            Start-Sleep -Milliseconds 250
            try {
                $r = Invoke-WebRequest -Uri $health -UseBasicParsing -TimeoutSec 5 -Headers @{ Host = $uri.Authority }
                if ($r.StatusCode -eq 200) { $ok = $true; break }
            } catch { }
        }
        if (-not $ok) { Write-Host "Site test không trả /health 200 tại cổng $($uri.Port)."; exit 3 }
        Write-Host "Site test sẵn sàng tại cổng $($uri.Port)."
    }
    Push-Location $root
    try {
        $phan = $Lenh -split ' '
        & $Php -d zend.exception_ignore_args=1 @phan
        $code = $LASTEXITCODE
    } finally { Pop-Location }
    exit $code
} finally {
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id -Force }
}
