<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Site\BookingController;
use Illuminate\Support\Facades\Route;

// ───────────── Site public ─────────────
Route::get('/', [BookingController::class, 'home'])->name('home');
Route::get('/chambres', [BookingController::class, 'rooms'])->name('public.rooms');
Route::get('/chambres/{room}', [BookingController::class, 'room'])->name('public.room')->whereNumber('room');
Route::get('/reserver', [BookingController::class, 'form'])->name('public.book');
Route::post('/reserver', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('public.book.store');
Route::get('/reservation/{reference}', [BookingController::class, 'payment'])->name('public.payment');
Route::post('/reservation/{reference}/paiement', [BookingController::class, 'declare'])->middleware('throttle:10,1')->name('public.payment.declare');
Route::post('/reservation/{reference}/minibar', [BookingController::class, 'minibar'])->middleware('throttle:10,1')->name('public.payment.minibar');
Route::get('/suivi', [BookingController::class, 'trackForm'])->name('public.track');
Route::post('/suivi', [BookingController::class, 'track'])->middleware('throttle:8,1')->name('public.track.check');
Route::get('/recu/{token}', [BookingController::class, 'receipt'])->middleware('throttle:30,1')->name('public.receipt');

// ───────────── Authentification ─────────────
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'show'])->name('login');
    Route::post('/connexion', [LoginController::class, 'attempt'])->middleware('throttle:6,1')->name('login.attempt');
});
Route::post('/deconnexion', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// ───────────── Administration ─────────────
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Paramètres, utilisateurs, rôles
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/parametres', [Admin\SettingController::class, 'index'])->name('settings');
        Route::post('/parametres', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('/parametres/comptes', [Admin\SettingController::class, 'accountStore'])->name('accounts.store');
        Route::put('/parametres/comptes/{account}', [Admin\SettingController::class, 'accountUpdate'])->name('accounts.update');
        Route::delete('/parametres/comptes/{account}', [Admin\SettingController::class, 'accountDestroy'])->name('accounts.destroy');
        Route::post('/parametres/services', [Admin\SettingController::class, 'serviceStore'])->name('services.store');
        Route::put('/parametres/services/{service}', [Admin\SettingController::class, 'serviceUpdate'])->name('services.update');
    });
    Route::get('/test-impression', [Admin\SettingController::class, 'printerTest'])->name('printer.test');
    Route::middleware('can:users.manage')->group(function () {
        Route::get('/utilisateurs', [Admin\UserController::class, 'index'])->name('users');
        Route::post('/utilisateurs', [Admin\UserController::class, 'store'])->name('users.store');
        Route::put('/utilisateurs/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::get('/roles', [Admin\UserController::class, 'roles'])->name('roles');
        Route::put('/roles/{role}', [Admin\UserController::class, 'roleUpdate'])->name('roles.update');
    });

    // Chambres
    Route::middleware('can:rooms.view')->group(function () {
        Route::get('/chambres', [Admin\RoomController::class, 'index'])->name('rooms');
    });
    Route::middleware('can:rooms.manage')->group(function () {
        Route::get('/chambres/nouvelle', [Admin\RoomController::class, 'create'])->name('rooms.create');
        Route::post('/chambres', [Admin\RoomController::class, 'store'])->name('rooms.store');
        Route::get('/chambres/{room}/modifier', [Admin\RoomController::class, 'edit'])->name('rooms.edit');
        Route::put('/chambres/{room}', [Admin\RoomController::class, 'update'])->name('rooms.update');
        Route::post('/chambres/{room}/photos', [Admin\RoomController::class, 'imageStore'])->name('rooms.images.store');
        Route::post('/photos/{image}/couverture', [Admin\RoomController::class, 'imageCover'])->name('rooms.images.cover');
        Route::delete('/photos/{image}', [Admin\RoomController::class, 'imageDestroy'])->name('rooms.images.destroy');
        Route::get('/categories-chambres', [Admin\RoomController::class, 'types'])->name('room-types');
        Route::post('/categories-chambres', [Admin\RoomController::class, 'typeStore'])->name('room-types.store');
        Route::put('/categories-chambres/{type}', [Admin\RoomController::class, 'typeUpdate'])->name('room-types.update');
        Route::delete('/categories-chambres/{type}', [Admin\RoomController::class, 'typeDestroy'])->name('room-types.destroy');
    });
    Route::post('/chambres/{room}/etat', [Admin\RoomController::class, 'state'])->middleware('can:rooms.housekeeping')->name('rooms.state');

    // Réservations
    Route::middleware('can:reservations.view')->group(function () {
        Route::get('/reservations', [Admin\ReservationController::class, 'index'])->name('reservations');
        Route::get('/reservations/{reservation}', [Admin\ReservationController::class, 'show'])->name('reservations.show')->whereNumber('reservation');
        Route::get('/paiements/{payment}/justificatif', [Admin\ReservationController::class, 'proof'])->name('payments.proof');
    });
    Route::middleware('can:reservations.manage')->group(function () {
        Route::get('/reservations/nouvelle', [Admin\ReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservations', [Admin\ReservationController::class, 'store'])->name('reservations.store');
        Route::post('/reservations/{reservation}/annuler', [Admin\ReservationController::class, 'cancel'])->name('reservations.cancel');
    });
    Route::post('/paiements/{payment}/verifier', [Admin\ReservationController::class, 'verify'])->middleware('can:reservations.verify_payment')->name('payments.verify');
    Route::post('/reservations/{reservation}/acompte', [Admin\ReservationController::class, 'deposit'])->middleware('can:cashier.use')->name('reservations.deposit');

    // Réception, clients, séjours
    Route::middleware('can:stays.manage')->group(function () {
        Route::get('/reception', [Admin\ReceptionController::class, 'index'])->name('reception');
        Route::get('/reception/passage', [Admin\ReceptionController::class, 'walkinForm'])->name('reception.walkin');
        Route::post('/reception/passage', [Admin\ReceptionController::class, 'walkinStore'])->name('reception.walkin.store');
        Route::get('/reservations/{reservation}/checkin', [Admin\ReceptionController::class, 'checkinForm'])->name('reservations.checkin');
        Route::post('/reservations/{reservation}/checkin', [Admin\ReceptionController::class, 'checkin'])->name('reservations.checkin.store');
        Route::get('/sejours/{stay}', [Admin\StayController::class, 'show'])->name('stays.show');
        Route::post('/sejours/{stay}/prolonger', [Admin\StayController::class, 'extend'])->name('stays.extend');
        Route::post('/sejours/{stay}/changer-chambre', [Admin\StayController::class, 'changeRoom'])->name('stays.change-room');
        Route::post('/sejours/{stay}/prestations', [Admin\StayController::class, 'addService'])->name('stays.services.store');
        Route::post('/prestations/{consumption}/annuler', [Admin\StayController::class, 'voidService'])->name('stays.services.void');
        Route::get('/sejours/{stay}/depart', [Admin\StayController::class, 'checkoutForm'])->name('stays.checkout');
        Route::post('/sejours/{stay}/depart', [Admin\StayController::class, 'checkout'])->name('stays.checkout.store');
        Route::get('/sejours/{stay}/ticket', [Admin\StayController::class, 'ticket'])->middleware('can:stays.reprint')->name('stays.ticket');
        Route::get('/sejours/{stay}/compte', [Admin\StayController::class, 'folioPrint'])->name('stays.folio');
        Route::get('/clients', [Admin\ReceptionController::class, 'customers'])->name('customers');
        Route::get('/clients/{customer}', [Admin\ReceptionController::class, 'customer'])->name('customers.show');
        Route::put('/clients/{customer}', [Admin\ReceptionController::class, 'customerUpdate'])->name('customers.update');
        Route::get('/clients/{customer}/piece', [Admin\ReceptionController::class, 'customerDocument'])->name('customers.document');
    });
    Route::middleware('can:cashier.use')->group(function () {
        Route::post('/sejours/{stay}/paiement', [Admin\StayController::class, 'pay'])->name('stays.pay');
        Route::get('/caisse', [Admin\CashierController::class, 'index'])->name('cashier');
        Route::post('/caisse/ouvrir', [Admin\CashierController::class, 'open'])->name('cashier.open');
        Route::post('/caisse/{register}/cloturer', [Admin\CashierController::class, 'close'])->name('cashier.close');
        Route::post('/sejours/{stay}/minibar', [Admin\StayController::class, 'addMinibar'])->name('stays.minibar.store');
    });

        Route::middleware('can:minibar.manage')->group(function () {
            Route::get('/minibar', [Admin\MinibarController::class, 'index'])->name('minibar');
            Route::post('/minibar', [Admin\MinibarController::class, 'store'])->name('minibar.store');
            Route::put('/minibar/{product}', [Admin\MinibarController::class, 'update'])->name('minibar.update');
            Route::delete('/minibar/{product}', [Admin\MinibarController::class, 'destroy'])->name('minibar.destroy');
            Route::put('/minibar/{product}/chambres/{room}', [Admin\MinibarController::class, 'stock'])->name('minibar.stock');
        });
    Route::post('/sejours/{stay}/remboursement', [Admin\StayController::class, 'refund'])->middleware('can:refunds.create')->name('stays.refund');

    // Bar
    Route::middleware('can:bar.sell')->group(function () {
        Route::get('/bar', [Admin\BarController::class, 'pos'])->name('bar');
        Route::post('/bar/commandes', [Admin\BarController::class, 'orderStore'])->name('bar.orders.store');
        Route::get('/bar/commandes', [Admin\BarController::class, 'orders'])->name('bar.orders');
        Route::get('/bar/commandes/{order}/ticket', [Admin\BarController::class, 'ticket'])->name('bar.orders.ticket');
    });
    Route::get('/bar/refrigerateur', [Admin\BarController::class, 'refrigerator'])->middleware('can:cashier.use')->name('bar.refrigerator');
    Route::middleware('can:bar.manage')->group(function () {
        Route::post('/bar/commandes/{order}/annuler', [Admin\BarController::class, 'orderCancel'])->name('bar.orders.cancel');
        Route::get('/bar/produits', [Admin\BarController::class, 'products'])->name('bar.products');
        Route::post('/bar/produits', [Admin\BarController::class, 'productStore'])->name('bar.products.store');
        Route::put('/bar/produits/{product}', [Admin\BarController::class, 'productUpdate'])->name('bar.products.update');
        Route::post('/bar/categories', [Admin\BarController::class, 'categoryStore'])->name('bar.categories.store');
        Route::post('/bar/produits/{product}/stock', [Admin\BarController::class, 'stock'])->name('bar.products.stock');
        Route::get('/bar/stock', [Admin\BarController::class, 'movements'])->name('bar.stock');
    });

    // Factures
    Route::middleware('can:invoices.view')->group(function () {
        Route::get('/factures', [Admin\InvoiceController::class, 'index'])->name('invoices');
        Route::get('/factures/{invoice}', [Admin\InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/factures/{invoice}/a4', [Admin\InvoiceController::class, 'a4'])->name('invoices.a4');
        Route::get('/factures/{invoice}/ticket', [Admin\InvoiceController::class, 'thermal'])->name('invoices.thermal');
    });
    Route::post('/factures/{invoice}/annuler', [Admin\InvoiceController::class, 'void'])->middleware('can:invoices.manage')->name('invoices.void');
    Route::post('/sejours/{stay}/facture', [Admin\InvoiceController::class, 'issue'])->middleware('can:invoices.manage')->name('invoices.issue');

    // Rapports, journal, sauvegardes
    Route::get('/rapports', [Admin\ReportController::class, 'index'])->middleware('can:reports.view')->name('reports');
    Route::get('/rapports/export', [Admin\ReportController::class, 'export'])->middleware('can:reports.view')->name('reports.export');
    Route::get('/journal', [Admin\ReportController::class, 'audit'])->middleware('can:audit.view')->name('audit');
    Route::middleware('can:backup.manage')->group(function () {
        Route::get('/sauvegardes', [Admin\ReportController::class, 'backups'])->name('backups');
        Route::post('/sauvegardes', [Admin\ReportController::class, 'backupCreate'])->name('backups.create');
        Route::get('/sauvegardes/{file}', [Admin\ReportController::class, 'backupDownload'])->name('backups.download');
    });
});
