@echo off
setlocal
set "ROOT=%~dp0"

echo === Le Musee des Paris Temporels • 2046 ===

where php >nul 2>nul || (echo Erreur : PHP introuvable dans le PATH. & exit /b 1)
where composer >nul 2>nul || (echo Erreur : Composer introuvable dans le PATH. & exit /b 1)
where node >nul 2>nul || (echo Erreur : Node.js introuvable dans le PATH. & exit /b 1)

echo [1/2] Preparation du backend Laravel (SQLite)...
pushd "%ROOT%backend"
if not exist vendor (
  call composer install --no-interaction || exit /b 1
)
if not exist .env (
  copy .env.example .env >nul
  call php artisan key:generate || exit /b 1
)
if not exist database\database.sqlite (
  type nul > database\database.sqlite
)
call php artisan migrate --seed --force || exit /b 1
popd

echo [2/2] Preparation du frontend Angular...
pushd "%ROOT%frontend"
if not exist node_modules (
  call npm install || exit /b 1
)
popd

echo Lancement des serveurs...
start "Musee 2046 - Backend (8000)" cmd /k "cd /d "%ROOT%backend" && php artisan serve --host=127.0.0.1 --port=8000"
start "Musee 2046 - Frontend (4200)" cmd /k "cd /d "%ROOT%frontend" && npm start"

echo.
echo Backend API : http://localhost:8000/api/inventions
echo Application : http://localhost:4200
endlocal
