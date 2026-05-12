# ============================================
# Script PowerShell pour corriger la base esprit_museum
# Date: 8 Mai 2026
# ============================================

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "CORRECTION DE LA BASE esprit_museum" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Chemins
$mysqlPath = "C:\xampp\mysql\bin\mysql.exe"
$projectPath = "C:\Users\moham\ArtTN"
$backupScript = "$projectPath\backup_before_fix.sql"
$fixScript = "$projectPath\fix_esprit_museum_schema.sql"

# Vérifier que MySQL existe
if (-not (Test-Path $mysqlPath)) {
    Write-Host "ERREUR: MySQL introuvable à $mysqlPath" -ForegroundColor Red
    Write-Host "Veuillez vérifier que XAMPP est installé." -ForegroundColor Red
    exit 1
}

# Vérifier que les scripts existent
if (-not (Test-Path $fixScript)) {
    Write-Host "ERREUR: Script de correction introuvable: $fixScript" -ForegroundColor Red
    exit 1
}

Write-Host "Étape 1: Vérification de la connexion MySQL..." -ForegroundColor Yellow
Write-Host ""

# Demander le mot de passe root
$password = Read-Host "Entrez le mot de passe root MySQL (laisser vide si pas de mot de passe)" -AsSecureString
$passwordPlain = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($password))

# Tester la connexion
$testConnection = if ($passwordPlain) {
    & $mysqlPath -u root -p"$passwordPlain" -e "SELECT 1;" 2>&1
} else {
    & $mysqlPath -u root -e "SELECT 1;" 2>&1
}

if ($LASTEXITCODE -ne 0) {
    Write-Host "ERREUR: Impossible de se connecter à MySQL" -ForegroundColor Red
    Write-Host "Vérifiez que XAMPP MySQL est démarré et que le mot de passe est correct." -ForegroundColor Red
    exit 1
}

Write-Host "✓ Connexion MySQL réussie" -ForegroundColor Green
Write-Host ""

# Étape 2: Sauvegarde
Write-Host "Étape 2: Création de la sauvegarde..." -ForegroundColor Yellow
$backupFile = "$projectPath\backup_esprit_museum_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql"

$mysqldumpPath = "C:\xampp\mysql\bin\mysqldump.exe"
if (Test-Path $mysqldumpPath) {
    if ($passwordPlain) {
        & $mysqldumpPath -u root -p"$passwordPlain" esprit_museum > $backupFile 2>&1
    } else {
        & $mysqldumpPath -u root esprit_museum > $backupFile 2>&1
    }
    
    if ($LASTEXITCODE -eq 0) {
        Write-Host "✓ Sauvegarde créée: $backupFile" -ForegroundColor Green
    } else {
        Write-Host "⚠ Impossible de créer la sauvegarde (la base n'existe peut-être pas encore)" -ForegroundColor Yellow
    }
} else {
    Write-Host "⚠ mysqldump introuvable, sauvegarde ignorée" -ForegroundColor Yellow
}
Write-Host ""

# Étape 3: Exécution du script de correction
Write-Host "Étape 3: Exécution du script de correction..." -ForegroundColor Yellow
Write-Host "Cela peut prendre quelques secondes..." -ForegroundColor Yellow
Write-Host ""

if ($passwordPlain) {
    & $mysqlPath -u root -p"$passwordPlain" esprit_museum < $fixScript 2>&1
} else {
    & $mysqlPath -u root esprit_museum < $fixScript 2>&1
}

if ($LASTEXITCODE -eq 0) {
    Write-Host "✓ Script de correction exécuté avec succès" -ForegroundColor Green
} else {
    Write-Host "⚠ Des erreurs peuvent s'être produites" -ForegroundColor Yellow
    Write-Host "Vérifiez les messages ci-dessus" -ForegroundColor Yellow
}
Write-Host ""

# Étape 4: Vérification
Write-Host "Étape 4: Vérification des tables..." -ForegroundColor Yellow
Write-Host ""

$verifyQuery = "USE esprit_museum; SHOW TABLES;"
if ($passwordPlain) {
    $tables = & $mysqlPath -u root -p"$passwordPlain" -e $verifyQuery 2>&1
} else {
    $tables = & $mysqlPath -u root -e $verifyQuery 2>&1
}

Write-Host $tables
Write-Host ""

# Compter les tables
$tableCount = ($tables | Select-String "Tables_in_esprit_museum" -NotMatch | Measure-Object).Count - 1

if ($tableCount -ge 17) {
    Write-Host "✓ Base de données corrigée avec succès!" -ForegroundColor Green
    Write-Host "  Nombre de tables: $tableCount / 17" -ForegroundColor Green
} else {
    Write-Host "⚠ Attention: Seulement $tableCount tables trouvées (17 attendues)" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "CORRECTION TERMINÉE" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Prochaines étapes:" -ForegroundColor Yellow
Write-Host "1. Valider le schéma Doctrine: php bin/console doctrine:schema:validate" -ForegroundColor White
Write-Host "2. Tester la connexion Java" -ForegroundColor White
Write-Host "3. Tester les opérations CRUD" -ForegroundColor White
Write-Host ""

# Pause pour voir les résultats
Read-Host "Appuyez sur Entrée pour fermer"
