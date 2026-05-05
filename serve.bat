@echo off
cd /d "%~dp0ml-economia-dashboard"
php composer.phar run serve:forever
pause
@echo off
cd /d "%~dp0"
php -S 127.0.0.1:8000 -t public public/router.php
