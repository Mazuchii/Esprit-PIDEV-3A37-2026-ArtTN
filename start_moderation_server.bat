@echo off
echo ========================================
echo   Demarrage du serveur de moderation
echo ========================================
echo.

REM Verifier si Python est installe
python --version >nul 2>&1
if errorlevel 1 (
    echo [ERREUR] Python n'est pas installe ou n'est pas dans le PATH
    echo Veuillez installer Python 3.8+ depuis https://www.python.org/
    pause
    exit /b 1
)

echo [OK] Python est installe
echo.

REM Verifier si les dependances sont installees
echo Verification des dependances...
pip show flask >nul 2>&1
if errorlevel 1 (
    echo [INFO] Installation des dependances...
    pip install -r requirements.txt
    if errorlevel 1 (
        echo [ERREUR] Echec de l'installation des dependances
        pause
        exit /b 1
    )
) else (
    echo [OK] Dependances deja installees
)

echo.
echo ========================================
echo   Serveur demarre sur http://localhost:5001
echo   Appuyez sur Ctrl+C pour arreter
echo ========================================
echo.

REM Demarrer le serveur
python app_bilingual.py

pause
