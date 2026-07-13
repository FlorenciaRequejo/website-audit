@echo off
echo Iniciando el cron local de auditorias...
echo Presiona Ctrl+C para detenerlo.
echo ========================================

:loop
C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe api\worker.php
timeout /t 10 /nobreak
goto loop
