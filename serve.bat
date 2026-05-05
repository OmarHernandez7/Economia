@echo off
cd /d "%~dp0ml-economia-dashboard"
php composer.phar run serve:forever
pause
