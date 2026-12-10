# Installation (Windows : Laragon ou XAMPP)

Projet **Laravel 12** complet (squelette officiel + application). Le CSS/JS est **déjà compilé** (`public/build`) : Node.js n'est pas nécessaire pour utiliser l'application.
Seul `vendor/` est absent : `composer install` le télécharge. Aucun script `.bat` / `.ps1` / `.sh` n'est fourni.

> Si Windows bloque l'archive : clic droit sur le ZIP → **Propriétés** → cocher **Débloquer** → OK, *puis* extraire.

## Prérequis
PHP 8.2+ (extensions `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`), Composer, MySQL 8 ou MariaDB 10.6+.
Laragon contient tout cela.

## Étapes
1. Extrayez le projet (ex. `C:\laragon\www\guesthouse`) et ouvrez un terminal dans ce dossier.
2. Créez une base MySQL vide nommée `guesthouse` (HeidiSQL/phpMyAdmin) en `utf8mb4_unicode_ci`.
3. Ouvrez `.env` : adaptez `DB_USERNAME` / `DB_PASSWORD` si besoin (la clé `APP_KEY` est déjà générée).
4. Lancez, dans l'ordre :
```
composer install
php artisan storage:link
php artisan migrate
php artisan db:seed
php artisan serve
```
5. Ouvrez http://localhost:8000/connexion — compte : `admin@guesthouse.local` / `ChangeMe!2026`.
   **Changez ce mot de passe immédiatement** (Administration → Utilisateurs).
6. Données de démonstration (facultatif) : `php artisan db:seed --class=DemoSeeder`

## Modifier le design (facultatif, développeurs)
Node.js 20.19+ ou 22+ requis : `npm install`, puis `npm run build` (ou `npm run dev` pendant le développement).
Si vous voyez « Vite manifest not found », c'est que `public/build` est absent : lancez `npm install && npm run build`.

## Tâche planifiée (obligatoire)
Elle libère les chambres des réservations jamais payées. Windows : Planificateur de tâches → exécuter **chaque minute**
`php artisan schedule:run` dans le dossier du projet (ou laisser une fenêtre ouverte avec `php artisan schedule:work`).

## Premiers réglages (Administration → Paramètres)
Nom, logo, adresse, **numéro WhatsApp** (format international sans « + »), heures d'arrivée/départ, % d'acompte, % de pénalité (25),
validité d'une réservation non payée, **numéros Mobile Money**. Puis : Catégories de chambres → Chambres + photos → Produits du bar.
Pour associer plusieurs images à une chambre : Administration → Chambres → Modifier, puis sélectionnez jusqu'à 10 fichiers JPG, PNG ou WebP (4 Mo maximum chacun) par envoi. La première photo devient la couverture si aucune n'est encore définie.

## Imprimante XPrinter 80C
Impression par le navigateur (sans logiciel intermédiaire) :
1. Installez le pilote Windows XPrinter ; papier **80 mm** ; imprimante par défaut.
2. Boîte d'impression Chrome/Edge : marges **Aucune**, échelle **100 %**, en-têtes/pieds **désactivés**.
3. Sans boîte de dialogue (poste de caisse) : raccourci Chrome avec `--kiosk-printing` :
   `chrome.exe --kiosk-printing --app=http://localhost:8000/admin`
4. Testez : Paramètres → « Test d'impression thermique 80 mm ».

## Tests (facultatif)
Créez une base `guesthouse_test`, puis `php artisan test` (MySQL requis pour les tests de réservation).

## Production
`APP_ENV=production`, `APP_DEBUG=false`, HTTPS, serveur web pointant sur `public/`, `php artisan config:cache route:cache view:cache`,
sauvegarde quotidienne (Administration → Sauvegardes).




