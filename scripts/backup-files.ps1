# Script backup files cho Laravel Genomics
# Chạy script này trước khi deploy để backup tất cả files

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$backupDir = "backups\files_$timestamp"
$filesToBackup = @(
    "public\storage",
    "public\uploads",
    "public\userfiles",
    "storage\app\public"
)

Write-Host "=== BACKUP FILES ===" -ForegroundColor Green
Write-Host "Thời gian: $timestamp" -ForegroundColor Yellow
Write-Host "Thư mục backup: $backupDir" -ForegroundColor Yellow

# Tạo thư mục backup
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

# Backup từng thư mục
foreach ($dir in $filesToBackup) {
    if (Test-Path $dir) {
        $dirName = Split-Path $dir -Leaf
        $destPath = Join-Path $backupDir $dirName
        
        Write-Host "Đang backup: $dir ..." -ForegroundColor Cyan
        Copy-Item -Path $dir -Destination $destPath -Recurse -Force
        Write-Host "✓ Đã backup: $dir" -ForegroundColor Green
    } else {
        Write-Host "⚠ Không tìm thấy: $dir" -ForegroundColor Yellow
    }
}

# Tạo file manifest
$manifest = @{
    timestamp = $timestamp
    directories = $filesToBackup
    total_size = (Get-ChildItem -Path $backupDir -Recurse | Measure-Object -Property Length -Sum).Sum
} | ConvertTo-Json

$manifest | Out-File -FilePath "$backupDir\manifest.json" -Encoding UTF8

Write-Host "`n=== HOÀN TẤT ===" -ForegroundColor Green
Write-Host "Backup được lưu tại: $backupDir" -ForegroundColor Yellow
Write-Host "Kích thước: $([math]::Round($manifest.total_size / 1MB, 2)) MB" -ForegroundColor Yellow

