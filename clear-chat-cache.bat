@echo off
echo ================================================
echo   CLEARING CACHE AFTER CHAT FIX
echo ================================================
echo.

cd /d c:\xampp\htdocs\genomics

echo [1/3] Clearing Laravel cache...
php artisan cache:clear

echo [2/3] Clearing view cache...
php artisan view:clear

echo [3/3] Clearing route cache...
php artisan route:clear

echo.
echo ================================================
echo   CACHE CLEARED SUCCESSFULLY!
echo ================================================
echo.
echo NEXT STEPS:
echo 1. Clear browser cache (Ctrl + Shift + Delete)
echo 2. Or hard refresh (Ctrl + F5)
echo 3. Test chat widget
echo.
pause
