param(
    [switch]$NapDuLieuMau
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$configDir = Join-Path $root 'infra/environments'
$dbFile = Join-Path $configDir '.env.docker-db'
$webFile = Join-Path $configDir '.env.docker-web'
$demoName = 'quan_ly_kho_demo'
$utf8 = [System.Text.UTF8Encoding]::new($false)

function New-Secret {
    $bytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $rng.GetBytes($bytes)
        return [BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant()
    } finally {
        $rng.Dispose()
    }
}

Push-Location $root
try {
    docker compose version --short
    if ($LASTEXITCODE -ne 0) { throw 'Docker Compose is required.' }

    $hasDb = Test-Path -LiteralPath $dbFile
    $hasWeb = Test-Path -LiteralPath $webFile
    if ($hasDb -ne $hasWeb) {
        throw 'Only one Docker env file exists. Restore the matching file before continuing.'
    }

    if (-not $hasDb) {
        $password = New-Secret
        $dbConfig = [IO.File]::ReadAllText("$dbFile.example") -replace '(?m)^MYSQL_PASSWORD=(?=\r?$)', "MYSQL_PASSWORD=$password"
        $dbConfig = $dbConfig -replace '(?m)^MYSQL_ROOT_PASSWORD=(?=\r?$)', ('MYSQL_ROOT_PASSWORD=' + (New-Secret))
        $webConfig = [IO.File]::ReadAllText("$webFile.example") -replace '(?m)^DB_PASSWORD=(?=\r?$)', "DB_PASSWORD=$password"
        $webConfig = $webConfig -replace '(?m)^CSRF_SECRET=(?=\r?$)', ('CSRF_SECRET=' + (New-Secret))
        if ($NapDuLieuMau) {
            $dbConfig = $dbConfig -replace '(?m)^MYSQL_DATABASE=kho_docker(?=\r?$)', "MYSQL_DATABASE=$demoName"
            $webConfig = $webConfig -replace '(?m)^DB_DATABASE=kho_docker(?=\r?$)', "DB_DATABASE=$demoName"
        }
        [IO.File]::WriteAllText($dbFile, $dbConfig, $utf8)
        [IO.File]::WriteAllText($webFile, $webConfig, $utf8)
    }

    if ($NapDuLieuMau -and (
        [IO.File]::ReadAllText($dbFile) -notmatch '(?m)^MYSQL_DATABASE=quan_ly_kho_demo\r?$' -or
        [IO.File]::ReadAllText($webFile) -notmatch '(?m)^DB_DATABASE=quan_ly_kho_demo\r?$'
    )) {
        throw 'Demo seed requires a fresh checkout configured for quan_ly_kho_demo.'
    }

    docker compose up -d --build --wait
    if ($LASTEXITCODE -ne 0) { throw 'Docker Compose failed to start. Check docker compose ps and docker compose logs.' }

    if ($NapDuLieuMau) {
        $mysql = 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD exec mysql --default-character-set=utf8mb4 -uroot -N -B quan_ly_kho_demo'
        $seeded = 'SELECT EXISTS(SELECT 1 FROM TaiKhoan);' | docker compose exec -T db sh -c $mysql
        if ($LASTEXITCODE -ne 0) { throw 'Could not check the demo database.' }

        if ($seeded -eq '0') {
            $fixture = Join-Path $root '.artifacts/demo-php/nap_mau.sql'
            if (-not (Test-Path -LiteralPath $fixture)) {
                docker compose run --rm --no-deps --volume "$($root):/checkout" web php /checkout/database/tao_mat_khau_mau.php
                if ($LASTEXITCODE -ne 0) { throw 'Could not generate the demo accounts.' }
            }
            $OutputEncoding = $utf8
            [IO.File]::ReadAllText($fixture) | docker compose exec -T db sh -c $mysql
            if ($LASTEXITCODE -ne 0) { throw 'Could not import the demo data.' }
        }
        Write-Host 'Demo logins: .artifacts/demo-php/dang_nhap.local.md'
    }

    Write-Host 'Warehouse: http://localhost:8080'
    Write-Host 'phpMyAdmin: http://localhost:8081'
} finally {
    Pop-Location
}
