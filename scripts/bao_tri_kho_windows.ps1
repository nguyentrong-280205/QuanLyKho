# Chạy tác vụ bảo trì kho ở chế độ theo dõi (mỗi 30 giây), tương đương vòng bảo trì của bản Express:
# giải phóng giữ tồn hết hạn và gỡ khóa kiểm kê hết hạn. Không sửa logic, chỉ gọi scripts/bao_tri_kho.php.
#
# Dùng:  powershell -NoProfile -ExecutionPolicy Bypass -File scripts\bao_tri_kho_windows.ps1 [-Php D:\xampp\php\php.exe]
param(
    [string]$Php = 'D:\xampp\php\php.exe'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
if (-not (Test-Path $Php)) {
    $command = Get-Command php -ErrorAction SilentlyContinue
    if ($null -eq $command) {
        Write-Error "Không tìm thấy php.exe. Truyền đường dẫn bằng -Php."
        exit 1
    }
    $Php = $command.Source
}

Set-Location $root
while ($true) {
    & $Php (Join-Path $root 'scripts\bao_tri_kho.php') '--theo-doi'
    # bao_tri_kho.php --theo-doi chỉ thoát khi lỗi khởi động; chờ rồi chạy lại để không dừng hẳn.
    Write-Warning "Tác vụ bảo trì dừng với mã $LASTEXITCODE. Chạy lại sau 30 giây."
    Start-Sleep -Seconds 30
}
