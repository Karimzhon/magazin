@echo off
chcp 65001 >nul

rem Открывает кассу отдельным окном и печатает чеки без вопросов
rem на принтер, который выбран в Windows по умолчанию.

set "PROFILE=%LOCALAPPDATA%\MagazinKassa"
set "OPTIONS=--app=http://localhost:8000 --kiosk-printing --user-data-dir="%PROFILE%""

set "CHROME=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if not exist "%CHROME%" set "CHROME=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if not exist "%CHROME%" set "CHROME=%LOCALAPPDATA%\Google\Chrome\Application\chrome.exe"
if not exist "%CHROME%" set "CHROME=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"

if not exist "%CHROME%" (
    echo Не найден Chrome или Edge. Установите Google Chrome.
    pause
    exit /b 1
)

start "" "%CHROME%" %OPTIONS%
