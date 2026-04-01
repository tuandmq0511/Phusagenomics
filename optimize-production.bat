@echo off
echo ========================================
echo   GENOMICS - Production Optimization
echo ========================================
echo.
echo WARNING: Only run this in PRODUCTION!
echo This will cache routes and configs.
echo.
pause

echo [1/4] Caching routes...
php artisan route:cache

echo [2/4] Caching configs...
php artisan config:cache

echo [3/4] Caching views...
php artisan view:cache

echo [4/4] Optimizing autoloader...
composer dump-autoload --optimize --no-dev

echo.
echo ========================================
echo   Production optimization complete!
echo ========================================
echo.
echo Remember to run clear-cache.bat when:
echo - Updating routes
echo - Changing .env configs
echo - Modifying views
echo.
pause










