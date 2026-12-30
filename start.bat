@echo off
chcp 65001 >nul
cd /d "%~dp0"

if not exist .env (
    echo Нет файла .env. Скопируйте .env.example в .env и впишите ADMIN_PASSWORD.
    pause
    exit /b 1
)

docker info >nul 2>nul
if errorlevel 1 (
    echo Docker не запущен. Откройте Docker Desktop, дождитесь запуска и повторите.
    pause
    exit /b 1
)

echo Запускаем систему. Первый раз это занимает несколько минут.
docker compose up --detach --build --wait app
if errorlevel 1 (
    echo Не получилось запустить. Подробности: docker compose logs app
    pause
    exit /b 1
)

start http://localhost:8000
