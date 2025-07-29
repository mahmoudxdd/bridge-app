# Script pour installer Redis sur Windows
# Exécuter en tant qu'administrateur

Write-Host "Installation de Redis sur Windows..." -ForegroundColor Green

# Créer le dossier Redis
$redisPath = "C:\Redis"
if (!(Test-Path $redisPath)) {
    New-Item -ItemType Directory -Path $redisPath
}

# Télécharger Redis pour Windows
$redisUrl = "https://github.com/microsoftarchive/redis/releases/download/win-3.0.504/Redis-x64-3.0.504.zip"
$zipPath = "$redisPath\redis.zip"

Write-Host "Téléchargement de Redis..." -ForegroundColor Yellow
Invoke-WebRequest -Uri $redisUrl -OutFile $zipPath

# Extraire l'archive
Write-Host "Extraction de Redis..." -ForegroundColor Yellow
Expand-Archive -Path $zipPath -DestinationPath $redisPath -Force

# Supprimer le fichier zip
Remove-Item $zipPath

# Ajouter Redis au PATH
$env:PATH += ";$redisPath"
[Environment]::SetEnvironmentVariable("PATH", $env:PATH, [EnvironmentVariableTarget]::Machine)

Write-Host "Redis installé avec succès!" -ForegroundColor Green
Write-Host "Pour démarrer Redis, exécutez: redis-server" -ForegroundColor Cyan
Write-Host "Pour tester Redis, exécutez: redis-cli ping" -ForegroundColor Cyan

# Démarrer Redis en arrière-plan
Write-Host "Démarrage de Redis..." -ForegroundColor Yellow
Start-Process -FilePath "$redisPath\redis-server.exe" -WindowStyle Hidden

Write-Host "Redis est maintenant en cours d'exécution!" -ForegroundColor Green
