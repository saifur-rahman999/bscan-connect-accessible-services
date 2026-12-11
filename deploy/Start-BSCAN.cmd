@echo off
setlocal
pushd "%~dp0"
if not exist ".\runtime\php.exe" (
    echo The Windows PHP files are missing. Extract the entire Windows defense ZIP before starting.
    pause
    exit /b 1
)
".\runtime\php.exe" -c ".\php.ini" -d "extension_dir=%CD%\runtime\ext" ".\deploy\portable-defense.php"
if errorlevel 1 (
    echo.
    echo B-SCAN Connect did not open. See the error above.
    pause
    exit /b 1
)
popd
