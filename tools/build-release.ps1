<#
.SYNOPSIS
  Build clean WordPress-installable ZIP packages for Gawao Suite products
  (auto-syncing core/gawao-suite/ into plugins) and update catalog.json.

.EXAMPLE
  .\tools\build-release.ps1 -Product all
  .\tools\build-release.ps1 -Product gawao-user-avatar -Publish -Notes "Initial release"
#>
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet("gawao-suite-core", "gawao", "gawao-content-audit", "gawao-site-auditor", "gawao-web-tools", "gawao-user-avatar", "gawao-link-page", "gawao-timeline", "gawao-media-optimizer", "gawao-smart-toc", "gawao-code-snippets", "gawao-lite-embed", "gawao-login-shield", "gawao-instant-search", "gawao-review-box", "gawao-interactive-blocks", "gawao-cookie-consent", "all")]
    [string]$Product,

    [switch]$Publish,

    [string]$Notes = ""
)

$ErrorActionPreference = "Stop"

$RepoRoot    = Split-Path -Parent $PSScriptRoot
$DistDir     = Join-Path $RepoRoot "dist"
$CatalogPath = Join-Path $RepoRoot "catalog.json"
$SuiteCore   = Join-Path $RepoRoot "core\gawao-suite"
$RepoSlug    = "BukHUM/gawao"

$ProductMap = @{
    "gawao-suite-core" = @{
        Type       = "core"
        SourceDir  = Join-Path $RepoRoot "core\gawao-suite"
        HeaderFile = "class-gawao-suite-core.php"
    }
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
    "gawao-web-tools" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-web-tools"
        HeaderFile = "gawao-web-tools.php"
    }
    "gawao-user-avatar" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-user-avatar"
        HeaderFile = "gawao-user-avatar.php"
    }
    "gawao-link-page" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-link-page"
        HeaderFile = "gawao-link-page.php"
    }
    "gawao-timeline" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-timeline"
        HeaderFile = "gawao-timeline.php"
    }
    "gawao-media-optimizer" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-media-optimizer"
        HeaderFile = "gawao-media-optimizer.php"
    }
    "gawao-smart-toc" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-smart-toc"
        HeaderFile = "gawao-smart-toc.php"
    }
    "gawao-code-snippets" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-code-snippets"
        HeaderFile = "gawao-code-snippets.php"
    }
    "gawao-lite-embed" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-lite-embed"
        HeaderFile = "gawao-lite-embed.php"
    }
    "gawao-login-shield" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-login-shield"
        HeaderFile = "gawao-login-shield.php"
    }
    "gawao-instant-search" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-instant-search"
        HeaderFile = "gawao-instant-search.php"
    }
    "gawao-review-box" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-review-box"
        HeaderFile = "gawao-review-box.php"
    }
    "gawao-interactive-blocks" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-interactive-blocks"
        HeaderFile = "gawao-interactive-blocks.php"
    }
    "gawao-cookie-consent" = @{
        Type       = "plugin"
        SourceDir  = Join-Path $RepoRoot "wp-content\plugins\gawao-cookie-consent"
        HeaderFile = "gawao-cookie-consent.php"
    }
}

function Get-ProductVersion {
    param([string]$HeaderPath)
    $content = Get-Content -Path $HeaderPath -Raw -Encoding UTF8
    if ($content -match '(?mi)^\s*(?:\*\s*(?:@version|Version:)\s*|Version:\s*)([0-9]+\.[0-9]+(?:\.[0-9]+)?(?:-[A-Za-z0-9.]+)?)') {
        return $Matches[1].Trim()
    }
    throw "Could not detect Version header in $HeaderPath"
}

function Build-ProductZip {
    param([string]$Slug)

    $info   = $ProductMap[$Slug]
    $srcDir = $info.SourceDir
    if (-not (Test-Path $srcDir)) {
        throw "Source directory not found: $srcDir"
    }

    # Keep bundled gawao-suite core in sync across all plugins
    if ($info.Type -eq "plugin" -and (Test-Path $SuiteCore)) {
        $pluginCoreDest = Join-Path $srcDir "includes\gawao-suite"
        New-Item -ItemType Directory -Path $pluginCoreDest -Force | Out-Null
        Copy-Item -Path (Join-Path $SuiteCore "*") -Destination $pluginCoreDest -Force
    }
    elseif ($info.Type -eq "theme" -and (Test-Path (Join-Path $SuiteCore "class-gawao-github-updater.php"))) {
        Copy-Item -Path (Join-Path $SuiteCore "class-gawao-github-updater.php") -Destination (Join-Path $srcDir "inc\class-gawao-github-updater.php") -Force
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

    $stageRoot = Join-Path $env:TEMP ("gawao-stage-" + [Guid]::NewGuid().ToString("N"))
    $stageDir  = Join-Path $stageRoot $Slug
    New-Item -ItemType Directory -Path $stageDir -Force | Out-Null

    try {
        Copy-Item -Path (Join-Path $srcDir "*") -Destination $stageDir -Recurse -Force

        $excludePatterns = @("node_modules", ".git", ".DS_Store", "Thumbs.db", "*.log", "*.zip", ".env", "secret.txt")
        foreach ($pat in $excludePatterns) {
            Get-ChildItem -Path $stageDir -Recurse -Force -Filter $pat -ErrorAction SilentlyContinue |
                Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
        }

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

    # Clean UTF-8 JSON update via Python so HTML tags & Unicode aren't escaped
    $today = (Get-Date).ToString("yyyy-MM-dd")
    $dlUrl = "https://github.com/$RepoSlug/releases/download/$tag/$zipName"
    $pyJson = "import json, sys; p, slug, ver, dt, url = sys.argv[1:6]; d = json.load(open(p, encoding='utf-8-sig'));`nif slug == 'gawao-suite-core':`n  d['core'] = {'slug': 'gawao-suite-core', 'name': 'Gawao Suite Core', 'version': ver, 'released_at': dt, 'download_url': url}; d['updated_at'] = dt`nelif slug in d.get('products', {}):`n  d['products'][slug]['version'] = ver; d['products'][slug]['released_at'] = dt; d['products'][slug]['download_url'] = url; d['updated_at'] = dt`njson.dump(d, open(p, 'w', encoding='utf-8'), indent=2, ensure_ascii=False)"
    & python -c $pyJson $CatalogPath $Slug $version $today $dlUrl
    Write-Host "[OK] Updated catalog.json -> $Slug v$version ($dlUrl)" -ForegroundColor Cyan

    if ($Publish) {
        $catalog      = Get-Content -Path $CatalogPath -Raw -Encoding UTF8 | ConvertFrom-Json
        $prodName     = if ($Slug -eq "gawao-suite-core") { "Gawao Suite Core" } else { $catalog.products.$Slug.name }
        $releaseTitle = "$prodName v$version"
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

$targets = if ($Product -eq "all") { @("gawao-suite-core", "gawao", "gawao-content-audit", "gawao-site-auditor", "gawao-web-tools", "gawao-user-avatar", "gawao-link-page", "gawao-timeline", "gawao-media-optimizer", "gawao-smart-toc", "gawao-code-snippets", "gawao-lite-embed", "gawao-login-shield", "gawao-instant-search", "gawao-review-box", "gawao-interactive-blocks", "gawao-cookie-consent") } else { @($Product) }
foreach ($t in $targets) {
    Build-ProductZip -Slug $t
}
