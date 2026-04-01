@echo off
echo ========================================
echo   GENOMICS - Clear All Cache
echo ========================================
echo.

echo [1/5] Clearing application cache...
php artisan cache:clear

echo [2/5] Clearing config cache...
php artisan config:clear

echo [3/5] Clearing route cache...
php artisan route:clear

echo [4/5] Clearing view cache...
php artisan view:clear

echo [5/5] Clearing compiled classes...
php artisan clear-compiled

echo.
echo ========================================
echo   Cache cleared successfully!
echo ========================================
echo.
echo Next steps:
echo 1. Refresh your browser
echo 2. Check if website loads normally
echo 3. Monitor performance in next 24h
echo.
pause










