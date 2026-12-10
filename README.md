# Guest House — gestion hôtelière (Laravel 12 · Blade · Bootstrap 5 + Tabler)

Projet 100 % Laravel : back-end Laravel, front-end **Blade** (aucun Vue/React). Vite ne sert qu'à compiler le CSS et le JavaScript de base.

Réservation en ligne (Mobile Money), réception, séjours, bar avec imputation chambre, caisse, facturation avec avoirs,
tableau de bord, rôles et permissions, journal d'audit. Voir `INSTALL.md` pour l'installation.

## Architecture
- `app/Support` : `Money` (FCFA en entiers, aucun flottant), `StayMath` (nuitées, acompte, pénalité — fonctions pures testées), `Status`, `Codes`.
- `app/Services` : toute la logique métier (jamais dans les contrôleurs) — `AvailabilityService`, `PricingService`, `ReservationService`,
  `StayService`, `PaymentService`, `InvoiceService`, `BarOrderService`, `ReportService`.
- `app/Http/Controllers/{Site,Auth,Admin}` ; vues Blade dans `resources/views` (`layouts/`, `public/`, `admin/`, `print/`).
- Permissions : 23 permissions, 5 rôles modifiables (Administration → Rôles). Contrôle serveur via `can:` sur les routes + `Gate::before`.

## Garanties métier implémentées
- **Anti double réservation** : verrou `SELECT … FOR UPDATE` sur la chambre + revérification des chevauchements dans la même transaction (création, check-in, prolongation, changement de chambre).
- **Montants calculés côté serveur** ; tarif figé dans la réservation et le séjour ; acompte 100 % (1 nuit) / 50 % (plusieurs nuits), configurable.
- **Paiement mobile** : déclaré → « Paiement à vérifier » → seul un agent le valide. Le bouton WhatsApp n'a aucun effet sur le statut. Référence de transaction unique par réseau.
- **Expiration** des réservations non payées (tâche planifiée).
- **Départ anticipé** : pénalité = % (25 par défaut) des nuits restantes ; détail affiché au caissier ; raison obligatoire ; annulation de pénalité réservée à une permission et tracée.
- **Paiements idempotents** (clé unique par formulaire) ; jamais modifiés ; remboursements = sorties de caisse tracées.
- **Bar** : une commande = une vente = un seul décrément de stock (jeton unique) ; imputation chambre ≠ encaissement ; annulation tracée qui remet le stock une fois et retire la ligne du compte.
- **Factures** : numérotation séquentielle, jamais modifiées ; correction par **avoir**.
- **Journal d'audit** de toutes les opérations sensibles.

## Hypothèses retenues (à valider — modifiables)
1. Nuit commencée après 12h00 + tolérance (60 min, réglable) au départ = nuit supplémentaire facturée.
2. Arrivée tardive : les nuits restent comptées à partir de la date réservée (la chambre était bloquée).
3. Check-in refusé si la chambre n'est pas « propre » (le check-out la passe en « à nettoyer »).
4. Réservation en « Paiement à vérifier » : la chambre reste bloquée tant qu'un agent n'a pas tranché (pas d'expiration automatique).
5. Réservation saisie à la réception : confirmée immédiatement ; l'acompte s'encaisse ensuite.
6. La pénalité de départ anticipé s'applique à tout séjour, réservé en ligne ou non.
7. Arrivée anticipée / départ tardif : à saisir comme **prestations** (pas de supplément automatique).
8. Tarif spécial : remplace le prix normal tant qu'il est renseigné (pas de période de validité).
9. Réceptionniste sans accès caisse par défaut : le solde se règle à la caisse avant le départ (réglable dans les rôles).

## Limites actuelles (honnêtes)
- **Non exécuté sur un Laravel/MySQL réel** (voir INSTALL.md) ; tests PHPUnit écrits mais non lancés.
- **Impression** : navigateur uniquement. Pas d'ESC/POS direct, pas de tiroir-caisse, pas de coupe forcée. Le rendu réel sur XPrinter 80C doit être validé sur place.
- **Restauration** de base : volontairement en ligne de commande ; la sauvegarde nécessite `mysqldump`.
- Pas de paiement automatisé (API opérateurs), ni d'envoi e-mail/SMS.
- Pas de miniatures d'images ; pas de mise en cache applicative.
- Interface publique : pas de calendrier visuel de disponibilité (sélection de dates + liste).
