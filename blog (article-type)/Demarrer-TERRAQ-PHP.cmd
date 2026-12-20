@echo off
cd /d "%~dp0"
set "TERRAQ_PHP=%~dp0runtime\php.exe"
if not exist "%TERRAQ_PHP%" if exist "%~dp0..\php-runtime\php.exe" set "TERRAQ_PHP=%~dp0..\php-runtime\php.exe"
if not exist "%TERRAQ_PHP%" if exist "C:\xampp\php\php.exe" set "TERRAQ_PHP=C:\xampp\php\php.exe"
if not exist "%TERRAQ_PHP%" for /f "delims=" %%I in ('where php.exe 2^>nul') do if not exist "%TERRAQ_PHP%" set "TERRAQ_PHP=%%I"
if not exist "%TERRAQ_PHP%" (
  echo PHP introuvable. Consultez README.md.
  pause
  exit /b 1
)
for %%I in ("%TERRAQ_PHP%") do set "TERRAQ_EXT=%%~dpIext"
"%TERRAQ_PHP%" -n -d "extension_dir=%TERRAQ_EXT%" -d extension=pdo_mysql -d extension=curl -d extension=fileinfo -d extension=mbstring -r "exit(extension_loaded('pdo_mysql') && extension_loaded('curl') && extension_loaded('fileinfo') && extension_loaded('mbstring') ? 0 : 1);"
if errorlevel 1 (
  echo Impossible de charger les extensions PHP MySQL, cURL, fileinfo et mbstring.
  pause
  exit /b 1
)
echo Ouvrez http://127.0.0.1:3081 dans le navigateur. Gardez cette fenetre ouverte.
"%TERRAQ_PHP%" -n -d "extension_dir=%TERRAQ_EXT%" -d extension=pdo_mysql -d extension=curl -d extension=fileinfo -d extension=mbstring -d upload_max_filesize=26M -d post_max_size=28M -S 127.0.0.1:3081 -t FrontOffice\views router.php
pause
