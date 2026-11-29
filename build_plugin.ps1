$version = "3.2.2"
$zipName = "flux360-precision-delete.zip"
$buildDir = "build/flux360-precision-delete"

# Clean up previous build
if (Test-Path "build") { Remove-Item "build" -Recurse -Force }
if (Test-Path $zipName) { Remove-Item $zipName -Force }

# Create build directory structure
New-Item -ItemType Directory -Path $buildDir -Force | Out-Null

# Copy files
$filesToCopy = @(
    "assets",
    "languages",
    "src",
    "views",
    "flux360-precision-delete.php",
    "LICENSE",
    "readme.txt",
    "uninstall.php",
    "index.php"
)

foreach ($file in $filesToCopy) {
    if (Test-Path $file) {
        Copy-Item -Path $file -Destination $buildDir -Recurse -Force
    }
}

# Cleanup: Remove Directory Assets (Screenshots, Banners, etc.) from Build Folder
# As per WP.org Review Guidelines, these should not be in the plugin zip.
if (Test-Path "$buildDir/assets") {
    Get-ChildItem -Path "$buildDir/assets" -Include *.png, *.jpg, *.jpeg, *.gif -Recurse | Remove-Item -Force
}
if (Test-Path "$buildDir/wp-org-assets") {
    Remove-Item -Path "$buildDir/wp-org-assets" -Recurse -Force
}

# Create Zip
# Method: Zip the CONTENT of the plugin directory directly (Flat Zip).
# Many users reported issues with nested folders. 
# WordPress will create a folder named 'flux360-precision-delete' from the zip filename.
# Create Zip
# Method: Custom .NET Zip creation to enforce Forward Slashes (/) for Linux compatibility.
Add-Type -AssemblyName System.IO.Compression.FileSystem
Add-Type -AssemblyName System.IO.Compression

$zipFile = Join-Path $PSScriptRoot $zipName
$sourceDir = Join-Path $PSScriptRoot "build/flux360-precision-delete"

# Ensure zip does not exist
if (Test-Path $zipFile) { Remove-Item $zipFile -Force }

# Create config for Zip
$compressionLevel = [System.IO.Compression.CompressionLevel]::Optimal
$includeBaseDirectory = $false

# We use ZipFile.Open to get the archive object
$zipArchive = [System.IO.Compression.ZipFile]::Open($zipFile, [System.IO.Compression.ZipArchiveMode]::Create)

try {
    $files = Get-ChildItem -Path $sourceDir -Recurse -File
    foreach ($file in $files) {
        # Get relative path
        $relativePath = $file.FullName.Substring($sourceDir.Length + 1)
        # FORCE Forward Slashes for Zip Spec - Critical for Linux
        $entryName = $relativePath -replace '\\', '/'
        
        # Add entry
        # CreateEntryFromFile(sourceFileName, entryName, compressionLevel)
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zipArchive, $file.FullName, $entryName, $compressionLevel)
    }
} finally {
    $zipArchive.Dispose()
}

# Clean up build dir
Remove-Item "build" -Recurse -Force

Write-Host "Build Complete: $zipName"

# Verify Zip Contents
Write-Host "Verifying Zip Structure..."
Add-Type -AssemblyName System.IO.Compression.FileSystem
$zipPath = Join-Path $PSScriptRoot $zipName
try {
    $zip = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
    $entries = $zip.Entries | Select-Object -First 50 FullName
    foreach ($entry in $entries) {
        Write-Host " - " $entry.FullName
    }
    $zip.Dispose()
} catch {
    Write-Host "Could not list zip contents: $_"
}
