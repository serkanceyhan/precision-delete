param(
    [string]$Username = "flux360",
    [string]$Version = "3.2.2"
)

$svnUrl = "https://plugins.svn.wordpress.org/flux360-precision-delete"
$svnDir = "svn_repo"

# 1. Check if SVN is installed
try {
    $svnVersion = svn --version 2>&1
} catch {
    Write-Host "ERROR: svn command not found." -ForegroundColor Red
    Write-Host "Please install an SVN client (like TortoiseSVN or SlikSvn) and make sure 'command line client tools' are installed and added to your system PATH." -ForegroundColor Yellow
    exit 1
}

# 2. Checkout the repository if it doesn't exist
if (-not (Test-Path $svnDir)) {
    Write-Host "Checking out SVN repository to ./$svnDir..." -ForegroundColor Cyan
    svn co $svnUrl $svnDir
} else {
    Write-Host "Updating existing SVN repository in ./$svnDir..." -ForegroundColor Cyan
    svn up $svnDir
}

# 3. Copy plugin files to trunk
Write-Host "Copying plugin files to trunk..." -ForegroundColor Cyan
$pluginFiles = @("languages", "src", "views", "flux360-precision-delete.php", "readme.txt", "uninstall.php", "index.php")

foreach ($file in $pluginFiles) {
    if (Test-Path $file) {
        Copy-Item -Path $file -Destination "$svnDir/trunk" -Recurse -Force
    }
}

# Copy plugin-specific assets to trunk (not wp-org ones)
if (Test-Path "assets") {
    Copy-Item -Path "assets" -Destination "$svnDir/trunk" -Recurse -Force
}

# 4. Copy WordPress.org specific assets (banners, icons) to assets directory
if (Test-Path "wp-org-assets") {
    Write-Host "Copying WordPress.org assets to SVN assets folder..." -ForegroundColor Cyan
    # Copy contents of wp-org-assets to svn_repo/assets
    Get-ChildItem -Path "wp-org-assets" | ForEach-Object {
        Copy-Item -Path $_.FullName -Destination "$svnDir/assets" -Recurse -Force
    }
}

Write-Host "`n--- Files successfully staged locally! ---" -ForegroundColor Green
Write-Host "To complete the release, you need to add and commit these files to SVN:`n" -ForegroundColor Yellow
Write-Host "1. cd $svnDir"
Write-Host "2. svn stat  (To see what changed)"
Write-Host "3. svn add --force * --auto-props=diff"
Write-Host "4. svn ci -m `"Initial release $Version`" --username $Username"
Write-Host "`nNote: When you commit, SVN will ask for your WordPress.org SVN password."
