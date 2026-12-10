<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public const PERMISSIONS = [
        'dashboard.view' => ['Voir le tableau de bord', 'Général'],
        'settings.manage' => ['Gérer les paramètres, tarifs et moyens de paiement', 'Administration'],
        'users.manage' => ['Gérer utilisateurs et rôles', 'Administration'],
        'backup.manage' => ['Sauvegarder la base de données', 'Administration'],
        'audit.view' => ['Consulter le journal d\'audit', 'Administration'],
        'reports.view' => ['Consulter les rapports', 'Administration'],
        'rooms.view' => ['Consulter les chambres', 'Chambres'],
        'rooms.manage' => ['Créer / modifier chambres, catégories, tarifs', 'Chambres'],
        'rooms.housekeeping' => ['Changer l\'état opérationnel (nettoyage, maintenance)', 'Chambres'],
        'reservations.view' => ['Consulter les réservations', 'Réservations'],
        'reservations.manage' => ['Créer / annuler des réservations', 'Réservations'],
        'reservations.verify_payment' => ['Valider ou rejeter les paiements déclarés', 'Réservations'],
        'customers.manage' => ['Gérer les clients', 'Réception'],
        'stays.manage' => ['Check-in, check-out, prolongation, changement de chambre', 'Réception'],
        'stays.reprint' => ['Imprimer / réimprimer les tickets de séjour', 'Réception'],
        'early_departure.waive' => ['Annuler la pénalité de départ anticipé', 'Réception'],
        'bar.sell' => ['Prendre des commandes au bar', 'Bar'],
        'bar.charge_room' => ['Imputer une consommation sur une chambre', 'Bar'],
        'bar.manage' => ['Gérer produits, stock, annulations du bar', 'Bar'],
        'minibar.manage' => ['Gérer les boissons et stocks des réfrigérateurs', 'Réfrigérateur'],
        'cashier.use' => ['Utiliser la caisse (encaissements, clôture)', 'Caisse'],
        'refunds.create' => ['Effectuer des remboursements', 'Caisse'],
        'invoices.view' => ['Consulter et imprimer les factures', 'Caisse'],
        'invoices.manage' => ['Émettre / annuler (avoir) des factures', 'Caisse'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $name => [$label, $group]) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label, 'group' => $group]);
        }
        $all = array_keys(self::PERMISSIONS);
        $roles = [
            'admin' => ['Administrateur', $all],
            'manager' => ['Gérant', array_values(array_diff($all, ['users.manage', 'settings.manage', 'backup.manage']))],
            'receptionist' => ['Réceptionniste', ['dashboard.view', 'rooms.view', 'rooms.housekeeping', 'reservations.view', 'reservations.manage', 'customers.manage', 'stays.manage', 'stays.reprint', 'invoices.view']],
            'cashier' => ['Caissier', ['dashboard.view', 'rooms.view', 'reservations.view', 'reservations.verify_payment', 'stays.manage', 'stays.reprint', 'cashier.use', 'invoices.view']],
            'barman' => ['Barman', ['bar.sell', 'bar.charge_room']],
        ];
        foreach ($roles as $name => [$label, $perms]) {
            $role = Role::updateOrCreate(['name' => $name], ['label' => $label]);
            // Les rôles existants conservent leurs réglages ; on ne les écrase qu'à la première création.
            if ($role->wasRecentlyCreated) $role->permissions()->sync(Permission::whereIn('name', $perms)->pluck('id'));
            if ($name === 'admin') $role->permissions()->sync(Permission::pluck('id')); // l'admin a toujours tout
        }
        $minibarPermission = Permission::where('name', 'minibar.manage')->value('id');
        foreach (['manager', 'receptionist', 'cashier'] as $name) {
            Role::where('name', $name)->first()?->permissions()->syncWithoutDetaching([$minibarPermission]);
        }

        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@guesthouse.local')], [
            'name' => 'Administrateur', 'password' => env('ADMIN_PASSWORD', 'ChangeMe!2026'),
            'role_id' => Role::where('name', 'admin')->value('id'), 'is_active' => true,
        ]);
    }
}
