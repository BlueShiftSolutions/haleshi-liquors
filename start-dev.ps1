#Requires -Version 5.1
[CmdletBinding()]
param(
    [string] $RuntimeRoot = (Join-Path $env:LOCALAPPDATA 'HaleshiMart'),
    [switch] $NoBrowser
)

$ErrorActionPreference = 'Stop'
$RuntimeRoot = [IO.Path]::GetFullPath($RuntimeRoot)
$project = $PSScriptRoot
$public = Join-Path $project 'public'
$php = Join-Path $RuntimeRoot 'php\php.exe'
$maria = Join-Path $RuntimeRoot 'mariadb'
$db = Join-Path $maria 'bin\mariadbd.exe'
$data = Join-Path $RuntimeRoot 'data'
$logs = Join-Path $RuntimeRoot 'logs'
$router = Join-Path $project 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
$url = 'http://127.0.0.1:8000'

foreach ($file in @($php, $db, $router, (Join-Path $project '.env'), (Join-Path $public 'assets\app.css'))) {
    if (-not (Test-Path -LiteralPath $file -PathType Leaf)) {
        throw "Required local file is missing: $file. See the README for setup."
    }
}
if (-not (Test-Path -LiteralPath (Join-Path $data 'mysql') -PathType Container)) {
    throw "Existing MariaDB data directory is missing: $data"
}
[IO.Directory]::CreateDirectory($logs) | Out-Null

function Get-LocalListener([int] $Port, [string] $Executable, [string] $Marker) {
    $listeners = @(Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue)
    foreach ($listener in $listeners) {
        $owner = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener.OwningProcess)"
        if ($listener.LocalAddress -ne '127.0.0.1' -or
            $owner.ExecutablePath -ne $Executable -or
            -not $owner.CommandLine -or
            $owner.CommandLine.IndexOf($Marker, [StringComparison]::OrdinalIgnoreCase) -lt 0) {
            throw "Port $Port is already in use by a different service (PID $($listener.OwningProcess))."
        }
    }
    return $listeners.Count -gt 0
}

function Wait-LocalListener([int] $Port, [string] $Executable, [string] $Marker, [Diagnostics.Process] $Process) {
    for ($attempt = 0; $attempt -lt 25; $attempt++) {
        if (Get-LocalListener $Port $Executable $Marker) { return }
        if ($Process.HasExited) { break }
        Start-Sleep -Milliseconds 250
    }
    throw "Service on port $Port did not start. Check the logs in $logs."
}

if (-not (Get-LocalListener 34318 $db $data)) {
    $dbArgs = @('--no-defaults', ('"--basedir={0}"' -f $maria), ('"--datadir={0}"' -f $data),
        '--port=34318', '--bind-address=127.0.0.1', '--console')
    $options = @{
        FilePath = $db
        ArgumentList = $dbArgs
        WorkingDirectory = $maria
        WindowStyle = 'Hidden'
        PassThru = $true
        RedirectStandardOutput = Join-Path $logs 'mariadb.stdout.log'
        RedirectStandardError = Join-Path $logs 'mariadb.stderr.log'
    }
    $process = Start-Process @options
    Wait-LocalListener 34318 $db $data $process
}

Push-Location -LiteralPath $project
try {
    @"
<?php
require 'vendor/autoload.php';
try {
    (require 'bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if (config('app.env') !== 'local' || config('app.url') !== 'http://127.0.0.1:8000' ||
        config('site.indexable') || !in_array(config('database.default'), ['mysql', 'mariadb'], true) ||
        config('database.connections.'.config('database.default').'.url') ||
        config('database.connections.'.config('database.default').'.host') !== '127.0.0.1' ||
        (int) config('database.connections.'.config('database.default').'.port') !== 34318) {
        file_put_contents('php://stderr', "Expected local environment, loopback APP_URL, MariaDB at 127.0.0.1:34318 and SITE_INDEXABLE=false.\n");
        exit(2);
    }
    \Illuminate\Support\Facades\App::make('encrypter');
    \Illuminate\Support\Facades\DB::selectOne('SELECT 1');
    echo "MariaDB connected. Existing products: ", \App\Models\Product::count(), PHP_EOL;
} catch (Throwable) {
    file_put_contents('php://stderr', "Laravel did not validate the key, connect to the database or read the products table. Check .env and the local logs.\n");
    exit(3);
}
"@ | & $php
    if ($LASTEXITCODE -ne 0) { throw 'Local Laravel configuration check failed.' }
} finally {
    Pop-Location
}

if (-not (Get-LocalListener 8000 $php $router)) {
    $webArgs = @('-S', '127.0.0.1:8000', '-t', ('"{0}"' -f $public), ('"{0}"' -f $router))
    $options = @{
        FilePath = $php
        ArgumentList = $webArgs
        WorkingDirectory = $public
        WindowStyle = 'Hidden'
        PassThru = $true
        RedirectStandardOutput = Join-Path $logs 'website.stdout.log'
        RedirectStandardError = Join-Path $logs 'website.stderr.log'
    }
    $process = Start-Process @options
    Wait-LocalListener 8000 $php $router $process
}

$response = Invoke-WebRequest -Uri "$url/" -UseBasicParsing -TimeoutSec 10
if ($response.StatusCode -ne 200 -or $response.Headers['X-Robots-Tag'] -notmatch 'noindex') {
    throw "Local preview did not return the expected HTTP 200 and noindex header. Check $logs."
}

Write-Host "Haleshi Liquors is ready at $url"
if (-not $NoBrowser) { Start-Process $url }
