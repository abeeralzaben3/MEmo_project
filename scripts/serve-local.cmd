@echo off
setlocal
set "MEMO_PROJECT=%~dp0.."
set "MEMO_UPLOAD_TMP=%MEMO_PROJECT%\storage\app\private\upload-tmp"
set "MEMO_PORT=%~1"
if not defined MEMO_PORT set "MEMO_PORT=8080"
if not exist "%MEMO_UPLOAD_TMP%" mkdir "%MEMO_UPLOAD_TMP%" || exit /b 1
pushd "%MEMO_PROJECT%\public" || exit /b 1
php -d "upload_tmp_dir=%MEMO_UPLOAD_TMP%" -d "display_errors=0" -d "log_errors=1" -d "error_log=%MEMO_PROJECT%\storage\logs\php-local.log" -S "127.0.0.1:%MEMO_PORT%" "%MEMO_PROJECT%\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
set "MEMO_EXIT=%ERRORLEVEL%"
popd
exit /b %MEMO_EXIT%
