Write-Host "Starting Laravel Queue Worker..." -ForegroundColor Green
Write-Host "Press Ctrl+C to stop" -ForegroundColor Yellow
php artisan queue:work --tries=3 --timeout=90 