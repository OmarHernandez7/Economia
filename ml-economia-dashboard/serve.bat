@echo off
cd /d "%~dp0"
composer run serve:forever
pause
