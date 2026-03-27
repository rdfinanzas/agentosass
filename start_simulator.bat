@echo off
echo Starting AI Simulator Services...
echo.

REM Start Queue Worker in background
start /B cmd /c "php artisan queue:listen > logs\queue.log 2>&1"

REM Start Webhook Processor loop
start /B cmd /c "php artisan whatsapp:webhooks:process 1 > logs\webhook.log 2>&1"

echo Services started!
echo - Queue Worker: processing AI responses
echo - Webhook Processor: processing incoming messages
echo.
echo Check logs in:
echo   - logs\queue.log
echo   - logs\webhook.log
echo.
echo Press Ctrl+C to stop all services

REM Keep script running
:loop
timeout /t 5 >nul
goto loop
