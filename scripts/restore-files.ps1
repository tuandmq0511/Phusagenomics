# Script restore files cho Laravel Genomics
# Chạy script này sau khi deploy để restore files

param(
    [Parameter(Mandatory=$true)]
    [string]$BackupPath
)

if (-not (Test-Path $BackupPath)) {
    Write-Host "❌ Không tìm thấy thư mục backup: $BackupPath" -ForegroundColor Red
    exit 1
}

Write-Host "=== RESTORE FILES ===" -ForegroundColor Green
Write-Host "Từ backup: $BackupPath" -ForegroundColor Yellow

# Đọc manifest
$manifestPath = Join-Path $BackupPath "manifest.json"
if (Test-Path $manifestPath) {
    $manifest = Get-Content $manifestPath | ConvertFrom-Json
    Write-Host "Backup từ: $($manifest.timestamp)" -ForegroundColor Cyan
}

# Restore từng thư mục
$backupDirs = Get-ChildItem -Path $BackupPath -Directory | Where-Object { $_.Name -ne "manifest.json" }

foreach ($backupDir in $backupDirs) {
    $dirName = $backupDir.Name
    
    # Xác định đường dẫn đích
    $destPath = switch ($dirName) {
        "storage" { "public\storage" }
        "uploads" { "public\uploads" }
        "userfiles" { "public\userfiles" }
        "public" { "storage\app\public" }
        default { "public\$dirName" }
    }
    
    Write-Host "Đang restore: $dirName -> $destPath ..." -ForegroundColor Cyan
    
    # Tạo thư mục đích nếu chưa có
    $destParent = Split-Path $destPath -Parent
    if (-not (Test-Path $destParent)) {
        New-Item -ItemType Directory -Force -Path $destParent | Out-Null
    }
    
    # Copy files
    Copy-Item -Path $backupDir.FullName -Destination $destPath -Recurse -Force
    Write-Host "✓ Đã restore: $destPath" -ForegroundColor Green
}

# Tạo symbolic link nếu chưa có
$storageLink = "public\storage"
$storageTarget = "..\storage\app\public"

if (-not (Test-Path $storageLink)) {
    Write-Host "Đang tạo symbolic link: $storageLink ..." -ForegroundColor Cyan
    try {
        # Trên Windows, cần quyền admin hoặc Developer Mode
        New-Item -ItemType SymbolicLink -Path $storageLink -Target $storageTarget -Force | Out-Null
        Write-Host "✓ Đã tạo symbolic link" -ForegroundColor Green
    } catch {
        Write-Host "⚠ Không thể tạo symbolic link. Chạy: php artisan storage:link" -ForegroundColor Yellow
    }
}

Write-Host "`n=== HOÀN TẤT ===" -ForegroundColor Green
Write-Host "Đã restore tất cả files!" -ForegroundColor Yellow

