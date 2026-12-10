#!/usr/bin/env bash
# Usage : depuis le dossier du projet Laravel (après avoir copié ce paquet par-dessus).
set -e
echo "→ Nettoyage des fichiers Tailwind du squelette Laravel (non utilisés)"
rm -f postcss.config.js tailwind.config.js resources/views/welcome.blade.php
echo "→ Dépendances PHP / JS"
composer install --no-interaction
npm install
echo "→ Lien du stockage public (photos de chambres, logo)"
php artisan storage:link || true
echo "→ Migrations et données de base (rôles, permissions, administrateur)"
php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder --force
echo "→ Compilation des assets"
npm run build
echo "Terminé. Lancez : php artisan serve   puis ouvrez http://localhost:8000/connexion"
echo "Données de démonstration (facultatif) : php artisan db:seed --class=Database\\Seeders\\DemoSeeder"
