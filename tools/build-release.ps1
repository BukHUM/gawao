<#
.SYNOPSIS
  Build clean WordPress-installable ZIP packages for Gawao Suite products
  and update catalog.json for GitHub Releases auto-updates.

.EXAMPLE
  # Build a single plugin ZIP (output: dist\gawao-content-audit.zip)
  .\tools\build-release.ps1 -Product gawao-content-audit

  # Build all products (theme + plugins) and update catalog.json
  .\tools\build-release.ps1 -Product all

  # Build AND create/upload GitHub Release via gh CLI
  .\tools\build-release.ps1 -Product gawao-content-audit -Publish -Notes "Bug fixes and performance improvements"
#>
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet("gawao", "gawao-content-audit", "gawao-site-auditor", "all")]
    [string]$Product,

    [switch]$Publish,

    [string]$Notes = ""
)

$ErrorActionPreference = "Stop"

$RepoRoot    = Split-Path -Parent $PSScriptRoot
$DistDir     = Join-Path $RepoRoot "dist"
$CatalogPath = Join-Path $RepoRoot "catalog.json"
$RepoSlug    = "BukHUM/gawao"

$ProductMap = @{
    "gawao" = @{
        Type       = "theme"
        SourceDir  = Join-Path $RepoRoot "wp-content\themes\gawao"
        HeaderFile = "style.css"
    }
    "gawao-content-audit" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-content-audit"
        HeaderFile = "gawao-content-audit.php"
    }
    "gawao-site-auditor" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-site-auditor"
        HeaderFile = "gawao-site-auditor.php"
    }
}

function Get-ProductVersion {
    param([string]$HeaderPath)
    $content = Get-Content -Path $HeaderPath -Raw -Encoding UTF8
    if ($content -match '(?mi)^\s*(?:\*\s*)?Version:\s*([0-9]+\.[0-9]+(?:\.[0-9]+)?(?:-[A-Za-z0-9.]+)?)') {
        return $Matches[1].Trim()
    }
    throw "Could not detect Version header in $HeaderPath"
}

function Build-ProductZip {
    param([string]$Slug)

    $info = $ProductMap[$Slug]
    $srcDir = $info.SourceDir
    if (-not (Test-Path $srcDir)) {
        throw "Source directory not found: $srcDir"
    }

    $version = Get-ProductVersion -HeaderPath (Join-Path $srcDir $info.HeaderFile)
    $tag     = "$Slug-v$version"
    $zipName = "$Slug-v$version.zip"
    $zipPath = Join-Path $DistDir $zipName

    if (-not (Test-Path $DistDir)) {
        New-Item -ItemType Directory -Path $DistDir | Out-Null
    }
    if (Test-Path $zipPath) {
        Remove-Item -Force $zipPath
    }

    # Stage clean copy in system %TEMP% so the ZIP always has exact root folder `<slug>/`
    $stageRoot = Join-Path $env:TEMP ("gawao-stage-" + [Guid]::NewGuid().ToString("N"))
    $stageDir  = Join-Path $stageRoot $Slug
    New-Item -ItemType Directory -Path $stageDir -Force | Out-Null

    try {
        Copy-Item -Path (Join-Path $srcDir "*") -Destination $stageDir -Recurse -Force

        # Remove dev/junk files if any
        $excludePatterns = @("node_modules", ".git", ".DS_Store", "Thumbs.db", "*.log", "*.zip", ".env", "secret.txt")
        foreach ($pat in $excludePatterns) {
            Get-ChildItem -Path $stageDir -Recurse -Force -Filter $pat -ErrorAction SilentlyContinue |
                Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
        }

        # Build ZIP with POSIX forward slashes ('/') for 100% compatibility on Linux WordPress servers
        $py = Get-Command python -ErrorAction SilentlyContinue
        if ($py) {
            $pyScript = "import os, sys, zipfile; root, out = sys.argv[1], sys.argv[2]`nwith zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as zf:`n  for dp, _, fns in os.walk(root):`n    for fn in sorted(fns):`n      fp = os.path.join(dp, fn)`n      zf.write(fp, os.path.relpath(fp, root).replace(os.sep, '/'))`n"
            & $py.Source -c $pyScript $stageRoot $zipPath
            if ($LASTEXITCODE -ne 0) { throw "Python zipfile failed" }
        }
        else {
            Add-Type -AssemblyName System.IO.Compression.FileSystem
            [System.IO.Compression.ZipFile]::CreateFromDirectory($stageRoot, $zipPath, [System.IO.Compression.CompressionLevel]::Optimal, $false)
        }
    }
    finally {
        if (Test-Path $stageRoot) {
            Remove-Item -Recurse -Force $stageRoot -ErrorAction SilentlyContinue
        }
    }

    $sizeKB = [Math]::Round((Get-Item $zipPath).Length / 1KB, 1)
    Write-Host "[OK] Built $zipName (v$version, ${sizeKB} KB) -> $zipPath" -ForegroundColor Green

    # Update catalog.json
    $catalog = Get-Content -Path $CatalogPath -Raw -Encoding UTF8 | ConvertFrom-Json
    $today   = (Get-Date).ToString("yyyy-MM-dd")
    $dlUrl   = "https://github.com/$RepoSlug/releases/download/$tag/$zipName"

    if ($catalog.products.PSObject.Properties.Name -contains $Slug) {
        $catalog.products.$Slug.version      = $version
        $catalog.products.$Slug.released_at  = $today
        $catalog.products.$Slug.download_url = $dlUrl
        $catalog.updated_at                  = $today
        $catalog | ConvertTo-Json -Depth 10 | Set-Content -Path $CatalogPath -Encoding UTF8
        Write-Host "[OK] Updated catalog.json -> $Slug v$version ($dlUrl)" -ForegroundColor Cyan
    }

    if ($Publish) {
        $releaseTitle = "$($catalog.products.$Slug.name) v$version"
        $releaseNotes = if ($Notes) { $Notes } else { "Release $releaseTitle ($today)." }
        Write-Host "[RUN] Publishing GitHub Release $tag ..." -ForegroundColor Yellow
        & gh release create $tag $zipPath --repo $RepoSlug --title $releaseTitle --notes $releaseNotes
        if ($LASTEXITCODE -ne 0) {
            throw "gh release create failed for $tag"
        }
        Write-Host "[OK] Published https://github.com/$RepoSlug/releases/tag/$tag" -ForegroundColor Green
    }
    else {
        Write-Host "     To publish: gh release create $tag `"$zipPath`" --repo $RepoSlug --title `"$Slug v$version`" --notes `"Release v$version`"" -ForegroundColor DarkGray
    }
}

$targets = if ($Product -eq "all") { @("gawao", "gawao-content-audit", "gawao-site-auditor") } else { @($Product) }
foreach ($t in $targets) {
    Build-ProductZip -Slug $t
}
