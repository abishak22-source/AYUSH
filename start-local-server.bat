@echo off
rem =========================================================
rem  AYUSH AYURVEDA - START THE LOCAL TEST SERVER
rem  Double-click this file to test the website with PHP on
rem  your own computer. Close the black window to stop it.
rem  (Lines that start with "rem" are comments.)
rem =========================================================

rem Go to the folder this file is in (the website folder).
cd /d "%~dp0"

rem ----- Find PHP -----
rem First try the normal way: "php" is known to Windows.
rem ("where php" prints the full path of php.exe; we keep the first one.)
set "PHP_EXE="
for /f "delims=" %%P in ('where php 2^>nul') do (
  if not defined PHP_EXE set "PHP_EXE=%%P"
)

rem If that did not work, look where "winget" installs PHP.
rem (Right after installing, Windows sometimes does not know the
rem  "php" command until you sign out and in again.)
if not defined PHP_EXE (
  for /d %%D in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP*") do (
    if exist "%%D\php.exe" set "PHP_EXE=%%D\php.exe"
  )
)

if not defined PHP_EXE (
  echo.
  echo  PHP was not found on this computer.
  echo  Install it first - see docsMAIL-SETUP.md, section 8.
  echo.
  pause
  exit /b 1
)

echo.
echo  The website is now running at:  http://localhost:8000
echo  Keep this window open while you test. Close it to stop the server.
echo.

rem Open the website in the default browser.
start "" http://localhost:8000

rem ----- Switch on the extensions the email code needs -----
rem Gmail only accepts an ENCRYPTED connection. PHP does that with its
rem "openssl" extension, which is switched off in a fresh PHP install.
rem The two "-d" options below switch it on just for this server
rem (and "mbstring", which counts letters of all languages correctly).
rem %%~dpI means "the folder that php.exe is in".
rem If PHP already has "openssl" switched on (in its php.ini file),
rem nothing extra is needed and the options stay empty.
for %%I in ("%PHP_EXE%") do set "PHP_DIR=%%~dpI"
set "PHP_OPTIONS="
"%PHP_EXE%" -r "exit(extension_loaded('openssl') ? 0 : 1);" >nul 2>nul
if errorlevel 1 (
  if exist "%PHP_DIR%ext\php_openssl.dll" (
    set PHP_OPTIONS=-d extension_dir="%PHP_DIR%ext" -d extension=openssl -d extension=mbstring
  )
)

rem Start PHP's built-in web server with the local blocking rules.
"%PHP_EXE%" %PHP_OPTIONS% -S localhost:8000 local-server.php

pause
