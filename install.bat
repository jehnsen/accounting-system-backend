@echo off
echo ========================================
echo Accounting System - Installation Script
echo ========================================
echo.

echo [1/7] Checking PHP version...
php -v || (echo ERROR: PHP not found! && pause && exit /b 1)
echo.

echo [2/7] Installing Composer dependencies...
call composer install || (echo ERROR: Composer install failed! && pause && exit /b 1)
echo.

echo [3/7] Copying environment file...
if not exist .env (
    copy .env.example .env
    echo .env file created
) else (
    echo .env file already exists
)
echo.

echo [4/7] Generating application key...
php artisan key:generate
echo.

echo [5/7] Creating database...
echo Please create a MySQL database named 'accounting_system'
echo Update .env file with your database credentials
pause
echo.

echo [6/7] Running migrations...
php artisan migrate || (echo WARNING: Migration failed. Check database connection. && pause)
echo.

echo [7/7] Seeding database with demo data...
php artisan db:seed || (echo WARNING: Seeding failed. Check logs. && pause)
echo.

echo ========================================
echo Installation Complete!
echo ========================================
echo.
echo Next steps:
echo 1. Start queue worker:  php artisan queue:work
echo 2. Start dev server:    php artisan serve
echo 3. Login with: john@example.com / password
echo.
echo Full documentation: INSTALLATION_GUIDE.md
echo.
pause
