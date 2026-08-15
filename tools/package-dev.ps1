<#
Development package generator.

Responsibilities:
- Keep source, tests, documentation, and build resources.
- Exclude instance configuration, runtime data, Git metadata, Node dependencies, and production artifacts.
- Produce a package for development, audit, and regression work only.
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $false)]
    [ValidatePattern('^\d+\.\d+\.\d+$')]
    [string]$Version
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$buildRoot = Join-Path $projectRoot 'build'

if ([string]::IsNullOrWhiteSpace($Version)) {
    $Version = '0.1.85'
}

$devRoot = Join-Path $buildRoot 'dev'
$archive = Join-Path $buildRoot "AqTide-$Version-dev.zip"
$stage = Join-Path $devRoot ("aqtide-dev-stage-$Version-" + [guid]::NewGuid().ToString('N'))

function Assert-BuildPath([string]$Path) {
    $resolvedBuild = [IO.Path]::GetFullPath($buildRoot).TrimEnd('\', '/')
    $resolvedPath = [IO.Path]::GetFullPath($Path)
    $prefix = "$resolvedBuild$([IO.Path]::DirectorySeparatorChar)"
    if (-not $resolvedPath.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase)) {
        throw "Development package path is outside build: $resolvedPath"
    }
}

New-Item -ItemType Directory -Path $devRoot -Force | Out-Null
Assert-BuildPath $archive
Assert-BuildPath $stage

# Remove only versioned temporary stages left by this development package script.
$staleStages = @(Get-ChildItem -LiteralPath $devRoot -Directory -Filter "aqtide-dev-stage-$Version-*" -ErrorAction SilentlyContinue)
foreach ($staleStage in $staleStages) {
    Assert-BuildPath $staleStage.FullName
    if (Test-Path -LiteralPath $staleStage.FullName) {
        Remove-Item -LiteralPath $staleStage.FullName -Recurse -Force
    }
}

if (Test-Path -LiteralPath $archive) {
    Remove-Item -LiteralPath $archive -Force
}
New-Item -ItemType Directory -Path $stage -Force | Out-Null

$allow = @(
    '.agent-skills', '.gitignore', '.htaccess', 'AGENTS.md', 'app.php', 'aq-config-sample.php',
    'autoload.php', 'bug.md', 'composer.json', 'LICENSE', 'README.md', 'updata-log-dev.md',
    'updata-log.md', 'admin', 'bin', 'config', 'docs', 'extensions', 'install', 'modules',
    'public', 'source', 'tests', 'tools'
)

foreach ($relative in $allow) {
    $source = Join-Path $projectRoot $relative
    if (Test-Path -LiteralPath $source) {
        if ($relative -eq 'admin') {
            $adminStage = Join-Path $stage 'admin'
            New-Item -ItemType Directory -Path $adminStage -Force | Out-Null
            Get-ChildItem -LiteralPath $source -Force |
                Where-Object { $_.Name -ne 'node_modules' } |
                ForEach-Object {
                    Copy-Item -LiteralPath $_.FullName -Destination $adminStage -Recurse -Force
                }
        } else {
            Copy-Item -LiteralPath $source -Destination $stage -Recurse -Force
        }
    }
}

$storage = Join-Path $stage 'storage'
New-Item -ItemType Directory -Path $storage -Force | Out-Null
Set-Content -LiteralPath (Join-Path $storage 'README.md') -Value 'Runtime data directory. Keep this directory writable for PHP.' -Encoding utf8

Compress-Archive -LiteralPath $stage -DestinationPath $archive -CompressionLevel Optimal -Force
Remove-Item -LiteralPath $stage -Recurse -Force

Write-Output "Development package generated: $archive"
