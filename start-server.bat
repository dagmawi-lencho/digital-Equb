REM Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
@echo off
cd /d "%~dp0"
echo Starting Digital Equb at http://127.0.0.1:8080
php -c "%~dp0php.ini" -S 127.0.0.1:8080 router.php
