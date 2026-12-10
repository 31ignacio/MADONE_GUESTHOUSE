# Windows PowerShell — à lancer depuis le dossier du projet Laravel
$ErrorActionPreference = 'Stop'
Write-Host '→ Nettoyage des fichiers Tailwind du squelette Laravel'
Remove-Item -Force -ErrorAction SilentlyContinue postcss.config.js, tailwind.config.js, resources\views\welcome.blade.php
Write-Host '→ Dépendances'
composer install --no-interaction
npm install
php artisan storage:link
Write-Host '→ Migrations et données de base'
php artisan migrate --force
php artisan db:seed --class='Database\Seeders\DatabaseSeeder' --force
Write-Host '→ Compilation des assets'
npm run build
if ($LASTEXITCODE -ne 0) {
    throw "Échec de npm run build (code $LASTEXITCODE). Consultez le message ci-dessus."
}
if (-not (Test-Path 'public\build\manifest.json')) {
    throw 'Build terminé sans manifeste Vite : public\build\manifest.json est introuvable.'
}
Write-Host 'Terminé. Lancez : php artisan serve  puis http://localhost:8000/connexion'
