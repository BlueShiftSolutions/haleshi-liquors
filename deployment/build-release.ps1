#Requires -Version 5.1
[CmdletBinding()]
param(
    [Parameter(Mandatory)]
    [string] $OutputDirectory,

    [string] $Php = 'php',

    [string] $ComposerPhar
)

$ErrorActionPreference = 'Stop'
$repo = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$commit = (& git -C $repo rev-parse HEAD).Trim()
if ($LASTEXITCODE -ne 0 -or $commit -notmatch '^[a-f0-9]{40}$') { throw 'A committed source revision is required.' }
if ((& git -C $repo status --porcelain) -or $LASTEXITCODE -ne 0) { throw 'Commit or set aside source changes before building a release.' }

$output = [IO.Directory]::CreateDirectory($OutputDirectory).FullName
$scratch = Join-Path ([IO.Path]::GetTempPath()) ('hm-release-' + [Guid]::NewGuid().ToString('N'))
$source = Join-Path $scratch 'source'
$release = Join-Path $scratch 'release'
$zip = Join-Path $output ('haleshi-liquors-' + $commit.Substring(0, 7) + '.zip')
if (Test-Path -LiteralPath $zip) { throw "Release already exists: $zip" }

Add-Type -AssemblyName System.IO.Compression.FileSystem
[IO.Directory]::CreateDirectory($scratch) | Out-Null
try {
    & git -C $repo archive --format=zip "--output=$scratch/source.zip" $commit
    if ($LASTEXITCODE) { throw 'Could not export the Git revision.' }
    [IO.Compression.ZipFile]::ExtractToDirectory("$scratch/source.zip", $source)

    Push-Location -LiteralPath $source
    try {
        $composerArgs = @('install', '--no-dev', '--prefer-dist', '--optimize-autoloader', '--no-interaction', '--no-progress')
        if ($ComposerPhar) { & $Php $ComposerPhar @composerArgs }
        else { & composer @composerArgs }
        if ($LASTEXITCODE) { throw 'The production Composer install failed.' }
        if ($ComposerPhar) { & $Php $ComposerPhar check-platform-reqs --no-dev }
        else { & composer check-platform-reqs --no-dev }
        if ($LASTEXITCODE) { throw 'The build PHP runtime does not meet platform requirements.' }
        & npm ci --ignore-scripts
        if ($LASTEXITCODE) { throw 'The frontend lockfile install failed.' }
        & npm run build
        if ($LASTEXITCODE) { throw 'The production CSS build failed.' }
    } finally {
        Pop-Location
    }

    # Copy only runtime paths from the clean export. The local database, uploads and .env are never read.
    $paths = @('app', 'artisan', 'bootstrap/app.php', 'bootstrap/providers.php', 'bootstrap/cache/.gitignore',
        'composer.json', 'composer.lock', 'config', 'database/migrations', 'resources/views', 'routes',
        'vendor', 'public/.htaccess', 'public/index.php', 'public/favicon.png', 'public/assets', 'public/js', 'public/fonts',
        'deployment/production.env.example', 'deployment/fixed-public-index.php.example',
        'docs/DEPLOYMENT.md', 'docs/OWNER_GUIDE.md', 'docs/MAINTENANCE.md')

    foreach ($relative in $paths) {
        $target = Join-Path $release $relative
        [IO.Directory]::CreateDirectory([IO.Path]::GetDirectoryName($target)) | Out-Null
        Copy-Item -LiteralPath (Join-Path $source $relative) -Destination $target -Recurse
    }

    foreach ($directory in @('storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs')) {
        [IO.Directory]::CreateDirectory((Join-Path $release $directory)) | Out-Null
    }

    [IO.File]::WriteAllText((Join-Path $release 'RELEASE_COMMIT'), $commit + [Environment]::NewLine)
    [IO.Compression.ZipFile]::CreateFromDirectory($release, $zip)
    $hash = (Get-FileHash -Algorithm SHA256 -LiteralPath $zip).Hash.ToLowerInvariant()
    "$hash  $([IO.Path]::GetFileName($zip))" | Set-Content -LiteralPath "$zip.sha256" -Encoding ascii
    Write-Output $zip
} finally {
    $resolved = (Resolve-Path -LiteralPath $scratch).Path
    $expected = [IO.Path]::GetFullPath($scratch)
    if ($resolved -eq $expected -and [IO.Path]::GetFileName($resolved) -match '^hm-release-[a-f0-9]{32}$') {
        Remove-Item -LiteralPath $resolved -Recurse -Force
    } else {
        throw 'Temporary release path was unexpected. It has been left in place.'
    }
}
