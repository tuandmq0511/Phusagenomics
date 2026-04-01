# ========================================
# GENOMICS DEPLOYMENT SCRIPT
# Run: .\deploy.ps1
# ========================================

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "🚀 GENOMICS DEPLOYMENT SCRIPT" -ForegroundColor Green
Write-Host "========================================`n" -ForegroundColor Cyan

# Check if running in project directory
if (-not (Test-Path "artisan")) {
    Write-Host "❌ Error: Not in Laravel project directory!" -ForegroundColor Red
    Write-Host "Please run this script from project root." -ForegroundColor Yellow
    exit 1
}

# Step 1: Clear Laravel Caches
Write-Host "📦 Step 1: Clearing Laravel caches..." -ForegroundColor Yellow
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan clear-compiled
Write-Host "✅ Laravel caches cleared!`n" -ForegroundColor Green

# Step 2: Clear View Cache Manually
Write-Host "🗑️  Step 2: Clearing view cache manually..." -ForegroundColor Yellow
$viewCachePath = "storage\framework\views"
if (Test-Path $viewCachePath) {
    $files = Get-ChildItem -Path $viewCachePath -File
    $count = $files.Count
    Remove-Item "$viewCachePath\*" -Force -ErrorAction SilentlyContinue
    Write-Host "✅ Deleted $count view cache files!`n" -ForegroundColor Green
} else {
    Write-Host "ℹ️  View cache directory not found`n" -ForegroundColor Gray
}

# Step 3: Clear Bootstrap Cache
Write-Host "🧹 Step 3: Clearing bootstrap cache..." -ForegroundColor Yellow
$bootstrapCachePath = "bootstrap\cache"
if (Test-Path $bootstrapCachePath) {
    $cacheFiles = @(
        "$bootstrapCachePath\config.php",
        "$bootstrapCachePath\routes-v7.php",
        "$bootstrapCachePath\packages.php",
        "$bootstrapCachePath\services.php"
    )
    
    foreach ($file in $cacheFiles) {
        if (Test-Path $file) {
            Remove-Item $file -Force
            Write-Host "  ✓ Deleted: $file" -ForegroundColor Gray
        }
    }
    Write-Host "✅ Bootstrap cache cleared!`n" -ForegroundColor Green
} else {
    Write-Host "ℹ️  Bootstrap cache directory not found`n" -ForegroundColor Gray
}

# Step 4: Update APP_VERSION
Write-Host "🔢 Step 4: Updating APP_VERSION..." -ForegroundColor Yellow
$timestamp = [int](Get-Date -UFormat %s)
$newVersion = "1.0.$timestamp"

if (Test-Path ".env") {
    $envContent = Get-Content ".env" -Raw
    
    if ($envContent -match "APP_VERSION=") {
        # Update existing version
        $envContent = $envContent -replace "APP_VERSION=.*", "APP_VERSION=$newVersion"
    } else {
        # Add new version
        $envContent += "`nAPP_VERSION=$newVersion`n"
    }
    
    Set-Content ".env" -Value $envContent -NoNewline
    Write-Host "✅ APP_VERSION updated to: $newVersion`n" -ForegroundColor Green
} else {
    Write-Host "⚠️  Warning: .env file not found!`n" -ForegroundColor Yellow
}

# Step 5: Optimize for Production (Optional)
Write-Host "⚡ Step 5: Optimizing for production..." -ForegroundColor Yellow
$optimize = Read-Host "Do you want to optimize caches? (y/N)"
if ($optimize -eq "y" -or $optimize -eq "Y") {
    php artisan config:cache
    php artisan route:cache
    Write-Host "✅ Production optimization completed!`n" -ForegroundColor Green
} else {
    Write-Host "⏭️  Skipped optimization`n" -ForegroundColor Gray
}

# Step 6: Summary
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "✅ DEPLOYMENT COMPLETED SUCCESSFULLY!" -ForegroundColor Green
Write-Host "========================================`n" -ForegroundColor Cyan

Write-Host "📋 Next Steps:" -ForegroundColor Cyan
Write-Host "  1. Upload changed files to hosting" -ForegroundColor White
Write-Host "  2. Upload public/clear-cache.php" -ForegroundColor White
Write-Host "  3. Access: https://your-domain.com/clear-cache.php" -ForegroundColor White
Write-Host "  4. DELETE clear-cache.php after running" -ForegroundColor Yellow
Write-Host "  5. Hard reload browser: Ctrl+Shift+R" -ForegroundColor White
Write-Host "  6. Test notification functionality`n" -ForegroundColor White

Write-Host "📦 Files to upload:" -ForegroundColor Cyan
Write-Host "  • config/app.php" -ForegroundColor Gray
Write-Host "  • resources/views/..." -ForegroundColor Gray
Write-Host "  • public/clear-cache.php (delete after use!)`n" -ForegroundColor Yellow

Write-Host "🌐 Remember to:" -ForegroundColor Cyan
Write-Host "  • Update .env on hosting with: APP_VERSION=$newVersion" -ForegroundColor White
Write-Host "  • Clear CDN/Cloudflare cache if using" -ForegroundColor White
Write-Host "  • Test in Incognito mode`n" -ForegroundColor White

Write-Host "Current version: $newVersion" -ForegroundColor Green
Write-Host "`nPress any key to exit..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")








