<#
正式发布包生成器。

主要职责：只打包运行时文件与已编译的 Vue 后台资源，排除开发依赖、实例配置和运行数据，并生成 SHA-256。

#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [ValidatePattern('^\d+\.\d+\.\d+$')]
    [string]$Version,

    [switch]$KeepStage
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$buildRoot = Join-Path $projectRoot 'build'
$releaseRoot = Join-Path $buildRoot 'release'
$packageName = "AqTide-$Version-release"
$stage = Join-Path $releaseRoot $packageName
$archive = Join-Path $buildRoot "$packageName.zip"
$checksum = "$archive.sha256"

function Assert-BuildPath([string]$Path) {
    $resolvedBuild = [IO.Path]::GetFullPath($buildRoot).TrimEnd('\', '/')
    $resolvedPath = [IO.Path]::GetFullPath($Path)
    $prefix = "$resolvedBuild$([IO.Path]::DirectorySeparatorChar)"
    if (-not $resolvedPath.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase)) {
        throw "Release output path is outside build: $resolvedPath"
    }
}

function Remove-ReleaseItem([string]$Path) {
    if (-not (Test-Path -LiteralPath $Path)) {
        return
    }

    Assert-BuildPath $Path
    Remove-Item -LiteralPath $Path -Recurse -Force -ErrorAction Stop
}

$required = @(
    'app.php',
    'autoload.php',
    'config/config_global.php',
    'public/index.php',
    'public/static/admin/admin.js',
    'public/static/admin/admin.css',
    'source/app/admin/Admin.php',
    'source/app/admin/views/app.php'
)

foreach ($relative in $required) {
    if (-not (Test-Path -LiteralPath (Join-Path $projectRoot $relative))) {
        throw "Required release file is missing: $relative"
    }
}

New-Item -ItemType Directory -Path $releaseRoot -Force | Out-Null
Remove-ReleaseItem $stage
Remove-ReleaseItem $archive
Remove-ReleaseItem $checksum
New-Item -ItemType Directory -Path $stage | Out-Null

$runtimeDirectories = @('config', 'extensions', 'install', 'modules', 'public', 'source')
foreach ($relative in $runtimeDirectories) {
    Copy-Item -LiteralPath (Join-Path $projectRoot $relative) -Destination (Join-Path $stage $relative) -Recurse -Force
}

$runtimeFiles = @('LICENSE', 'README.md', 'app.php', 'aq-config-sample.php', 'autoload.php', 'updata-log.md')
foreach ($relative in $runtimeFiles) {
    $source = Join-Path $projectRoot $relative
    if (Test-Path -LiteralPath $source) {
        Copy-Item -LiteralPath $source -Destination (Join-Path $stage $relative) -Force
    }
}

$storageDirectories = @('storage', 'storage/cache', 'storage/locks', 'storage/logs', 'storage/private', 'storage/queue', 'storage/sessions', 'storage/temp', 'storage/uploads')
foreach ($relative in $storageDirectories) {
    New-Item -ItemType Directory -Path (Join-Path $stage $relative) -Force | Out-Null
}

Set-Content -LiteralPath (Join-Path $stage 'storage/README.md') -Value 'Runtime data directory. Keep this directory writable for PHP.' -Encoding ascii

if (Test-Path -LiteralPath (Join-Path $stage 'aq-config.php')) {
    throw 'Release package unexpectedly contains aq-config.php.'
}
if (Test-Path -LiteralPath (Join-Path $stage 'admin')) {
    throw 'Release package unexpectedly contains the Vue development source directory.'
}
if (Test-Path -LiteralPath (Join-Path $stage 'node_modules')) {
    throw 'Release package unexpectedly contains Node dependencies.'
}
if (Test-Path -LiteralPath (Join-Path $stage 'AGENTS.md')) {
    throw 'Release package unexpectedly contains AGENTS.md.'
}
if (Test-Path -LiteralPath (Join-Path $stage '.agent-skills')) {
    throw 'Release package unexpectedly contains .agent-skills.'
}

$manifest = [ordered]@{
    product = 'AqTide'
    version = $Version
    generated_at = (Get-Date).ToUniversalTime().ToString('o')
    admin_asset_sha256 = @{
        'admin.js' = (Get-FileHash -LiteralPath (Join-Path $stage 'public/static/admin/admin.js') -Algorithm SHA256).Hash.ToLowerInvariant()
        'admin.css' = (Get-FileHash -LiteralPath (Join-Path $stage 'public/static/admin/admin.css') -Algorithm SHA256).Hash.ToLowerInvariant()
    }
}
$manifest | ConvertTo-Json -Depth 4 | Set-Content -LiteralPath (Join-Path $stage 'RELEASE-MANIFEST.json') -Encoding utf8

Compress-Archive -LiteralPath $stage -DestinationPath $archive -CompressionLevel Optimal -Force
$hash = (Get-FileHash -LiteralPath $archive -Algorithm SHA256).Hash.ToLowerInvariant()
"$hash  $(Split-Path -Leaf $archive)" | Set-Content -LiteralPath $checksum -Encoding ascii

if (-not $KeepStage) {
    Remove-ReleaseItem $stage
}

Write-Output "Release package generated: $archive"
Write-Output "SHA-256 file: $checksum"
