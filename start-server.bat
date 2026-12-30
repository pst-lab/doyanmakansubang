@echo off
title Doyanmakan.Sbg - Laravel Real-Time Server
echo Menjalankan server Laravel Doyanmakan.Sbg di http://127.0.0.1:8000 ...
echo Pelanggan langsung ke: http://127.0.0.1:8000/
echo Login Admin ^& Kasir:  http://127.0.0.1:8000/login
echo.
C:\xamppp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
pause
