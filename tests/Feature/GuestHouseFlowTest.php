<?php

namespace Tests\Feature;

use App\Models\BarOrder;
use App\Models\BarProduct;
use App\Models\Invoice;
use App\Models\MinibarProduct;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomMinibarStock;
use App\Models\Stay;
use App\Models\StayConsumption;
use App\Models\User;
use App\Services\BarOrderService;
use App\Services\PaymentService;
use App\Services\InvoiceService;
use App\Services\MinibarService;
use App\Services\ReservationService;
use App\Services\StayService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Nécessite MySQL (voir phpunit.xml). Créez la base « guesthouse_test » avant de lancer. */
class GuestHouseFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->admin = User::first();
        $this->actingAs($this->admin);
    }

    private function room(string $number = '01'): Room { return Room::where('number', $number)->firstOrFail(); }

    private function customerData(): array
    {
        return ['last_name' => 'Kora', 'first_name' => 'Jean', 'phone' => '+22997000000'];
    }

    private function book(Room $room, int $nights = 3): array
    {
        return app(ReservationService::class)->create($this->customerData() + [
            'room_id' => $room->id, 'check_in_date' => today()->addDays(5)->toDateString(),
            'check_out_date' => today()->addDays(5 + $nights)->toDateString(), 'guests_count' => 1,
        ]);
    }

    public function test_reservation_en_ligne_montants_calcules_cote_serveur(): void
    {
        $room = $this->room();
        $this->post('/reserver', $this->customerData() + [
            'room_id' => $room->id, 'check_in_date' => today()->addDays(5)->toDateString(),
            'check_out_date' => today()->addDays(8)->toDateString(), 'guests_count' => 1,
            'total_amount' => 1, 'deposit_required' => 1, // valeurs falsifiées : doivent être ignorées
        ])->assertRedirect();
        $r = Reservation::firstOrFail();
        $this->assertEquals(30000, $r->total_amount);
        $this->assertEquals(15000, $r->deposit_required);
        $this->assertSame('pending_payment', $r->status);
    }

    public function test_modal_admin_charge_les_chambres_disponibles_apres_recherche(): void
    {
        $arrivee = today()->addDays(5)->toDateString();
        $depart = today()->addDays(8)->toDateString();

        $this->get(route('admin.reservations', [
            'nouvelle' => 1, 'arrivee' => $arrivee, 'depart' => $depart, 'personnes' => 1,
        ]))
            ->assertOk()
            ->assertSee('data-rv-body', false)
            ->assertSee('name="room_id"', false)
            ->assertSee('data-total=', false)
            ->assertSee('name="check_in_date"', false);
    }

    public function test_menu_categories_est_dans_chambres_et_menus_reception_et_sauvegardes_absents(): void
    {
        $this->get(route('admin.rooms'))
            ->assertOk()
            ->assertSee(route('admin.room-types'), false)
            ->assertSee('Catégories')
            ->assertDontSee('Réception')
            ->assertDontSee('Sauvegardes');
    }

    public function test_menu_rapports_est_absent_et_pages_bar_accessibles_depuis_commandes(): void
    {
        $this->get(route('admin.bar'))
            ->assertOk()
            ->assertSee(route('admin.bar.orders'), false)
            ->assertSee(route('admin.bar.products'), false)
            ->assertSee(route('admin.bar.stock'), false)
            ->assertSee(route('admin.bar.refrigerator'), false)
            ->assertSee('Historique')
            ->assertSee('Produits')
            ->assertSee('Stock')
            ->assertDontSee('Rapports');
    }

    public function test_toutes_les_interfaces_bar_affichent_les_boutons_de_navigation(): void
    {
        foreach (['admin.bar', 'admin.bar.orders', 'admin.bar.products', 'admin.bar.stock', 'admin.bar.refrigerator'] as $page) {
            $response = $this->get(route($page))->assertOk();
            $response->assertSee(route('admin.bar'), false)
                ->assertSee(route('admin.bar.orders'), false)
                ->assertSee(route('admin.bar.products'), false)
                ->assertSee(route('admin.bar.stock'), false)
                ->assertSee(route('admin.bar.refrigerator'), false);
        }
    }

    public function test_caisse_accede_a_l_onglet_refrigerateur_sans_acces_aux_commandes_du_bar(): void
    {
        $cashierRole = \App\Models\Role::where('name', 'cashier')->firstOrFail();
        $cashier = User::create([
            'name' => 'Caissier test',
            'email' => 'cashier-test@example.test',
            'password' => 'password',
            'role_id' => $cashierRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)
            ->get(route('admin.bar.refrigerator'))
            ->assertOk()
            ->assertSee('Bar – commandes')
            ->assertSee(route('admin.bar.refrigerator'), false)
            ->assertDontSee('href="' . route('admin.bar') . '"', false);
    }

    public function test_double_reservation_refusee(): void
    {
        $room = $this->room();
        $this->book($room);
        $this->expectException(DomainException::class);
        $this->book($room);
    }

    public function test_declaration_puis_validation_confirme_la_reservation(): void
    {
        [$res] = $this->book($this->room());
        $p = app(ReservationService::class)->declarePayment($res, ['method' => 'mtn', 'transaction_reference' => 'tx12345']);
        $this->assertSame('payment_to_verify', $res->fresh()->status);   // le clic WhatsApp ne change rien
        $this->assertEquals(15000, $p->amount);
        app(ReservationService::class)->verifyPayment($p, $this->admin, true);
        $this->assertSame('confirmed', $res->fresh()->status);
        $this->withSession(['booking_access' => [$res->reference => true]])
            ->get(route('public.payment', $res->reference))
            ->assertOk()
            ->assertDontSee('Accélérez la confirmation');
    }

    public function test_boissons_minibar_sont_facturees_et_le_stock_est_propre_a_chaque_chambre(): void
    {
        $room = $this->room();
        $otherRoom = $this->room('02');
        $this->post(route('admin.minibar.store'), ['name' => 'Jus de test', 'price' => 1200])->assertRedirect();
        $product = MinibarProduct::where('name', 'Jus de test')->firstOrFail();
        $this->put(route('admin.minibar.update', $product), [
            'name' => 'Jus de test', 'price' => 1200, 'is_active' => 1,
        ])->assertRedirect();
        $this->put(route('admin.minibar.stock', [$product, $room]), ['quantity' => 4])->assertRedirect();
        $this->put(route('admin.minibar.stock', [$product, $otherRoom]), ['quantity' => 7])->assertRedirect();
        $this->get(route('admin.minibar'))->assertOk()->assertSee('Jus de test');

        [$reservation] = app(ReservationService::class)->create($this->customerData() + [
            'room_id' => $room->id,
            'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDay()->toDateString(),
            'guests_count' => 1,
        ], $this->admin);
        $stay = app(StayService::class)->checkInReservation($reservation, $this->admin);
        $this->get(route('admin.stays.show', $stay))->assertOk()->assertSee('Ajouter une boisson du réfrigérateur')->assertSee('Jus de test');

        $this->withSession(['booking_access' => [$reservation->reference => true]])
            ->get(route('public.payment', $reservation->reference))
            ->assertOk()
            ->assertSee('Boissons du réfrigérateur')
            ->assertSee('Jus de test')
            ->assertDontSee('Jus de test — 1 200 FCFA');

        $this->post(route('public.payment.minibar', $reservation->reference), [
            'product_id' => $product->id, 'quantity' => 2, 'idempotency_key' => '00000000-0000-4000-8000-000000000001',
        ])->assertRedirect(route('public.payment', $reservation->reference));
        $this->post(route('public.payment.minibar', $reservation->reference), [
            'product_id' => $product->id, 'quantity' => 2, 'idempotency_key' => '00000000-0000-4000-8000-000000000001',
        ])->assertRedirect(route('public.payment', $reservation->reference));

        $this->assertSame(2, (int) RoomMinibarStock::where('room_id', $room->id)->where('minibar_product_id', $product->id)->value('quantity'));
        $this->assertSame(7, (int) RoomMinibarStock::where('room_id', $otherRoom->id)->where('minibar_product_id', $product->id)->value('quantity'));
        $this->assertSame(2400, $stay->fresh()->folio()['minibar']);

        $this->post(route('admin.stays.minibar.store', $stay), [
            'product_id' => $product->id, 'quantity' => 1, 'idempotency_key' => '00000000-0000-4000-8000-000000000002',
        ])->assertRedirect();
        $this->assertSame(1, (int) RoomMinibarStock::where('room_id', $room->id)->where('minibar_product_id', $product->id)->value('quantity'));
        $this->assertSame(3600, $stay->fresh()->folio()['minibar']);
        $this->assertSame(3600, app(StayService::class)->previewCheckout($stay->fresh())['minibar']);
        $this->withSession(['booking_access' => [$reservation->reference => true]])
            ->get(route('public.payment', $reservation->reference))
            ->assertOk()
            ->assertSee('Prix unitaire :')
            ->assertSee('1 200 FCFA')
            ->assertSee('Boissons du réfrigérateur')
            ->assertSee('Total cumulé de la facture')
            ->assertSee('13 600 FCFA');
        $this->get(route('admin.cashier'))
            ->assertOk()
            ->assertDontSee('Ajouter une boisson à une chambre');
        $this->get(route('admin.bar.refrigerator'))
            ->assertOk()
            ->assertSee('Ajouter une boisson vérifiée à une chambre')
            ->assertSee('Après vérification')
            ->assertSee('Jus de test')
            ->assertSee('1 200 FCFA');

        $invoice = app(InvoiceService::class)->issueForStay($stay->fresh(), $this->admin);
        $minibarLines = $invoice->items()->where('kind', 'minibar');
        $this->assertSame(3.0, (float) $minibarLines->sum('qty'));
        $this->assertSame(3600, (int) $minibarLines->sum('total'));

        $this->delete(route('admin.minibar.destroy', $product))->assertRedirect();
        $this->assertNull($stay->consumptions()->where('source', 'minibar')->first()->fresh()->minibar_product_id);
        $this->assertDatabaseMissing('room_minibar_stocks', ['minibar_product_id' => $product->id]);
    }

    public function test_client_ne_peut_pas_declarer_plus_que_le_stock_de_sa_chambre(): void
    {
        $room = $this->room();
        $product = MinibarProduct::create(['name' => 'Eau de test', 'price' => 500, 'is_active' => true]);
        app(MinibarService::class)->setRoomStock($room, $product, 1, $this->admin);
        [$reservation] = app(ReservationService::class)->create($this->customerData() + [
            'room_id' => $room->id,
            'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDay()->toDateString(),
            'guests_count' => 1,
        ], $this->admin);
        app(StayService::class)->checkInReservation($reservation, $this->admin);

        $this->withSession(['booking_access' => [$reservation->reference => true]])
            ->postJson(route('public.payment.minibar', $reservation->reference), [
                'product_id' => $product->id, 'quantity' => 2, 'idempotency_key' => '00000000-0000-4000-8000-000000000003',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Stock insuffisant dans le réfrigérateur de cette chambre.');

        $this->assertSame(1, (int) RoomMinibarStock::where('room_id', $room->id)->where('minibar_product_id', $product->id)->value('quantity'));
        $this->assertDatabaseMissing('stay_consumptions', ['source' => 'minibar']);
    }

    public function test_reference_de_transaction_non_reutilisable(): void
    {
        [$a] = $this->book($this->room('01'));
        [$b] = $this->book($this->room('02'));
        app(ReservationService::class)->declarePayment($a, ['method' => 'mtn', 'transaction_reference' => 'DUP-1']);
        $this->expectException(DomainException::class);
        app(ReservationService::class)->declarePayment($b, ['method' => 'mtn', 'transaction_reference' => 'dup-1']);
    }

    public function test_expiration_des_reservations_abandonnees(): void
    {
        [$res] = $this->book($this->room());
        $res->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(1, app(ReservationService::class)->expirePending());
        $this->assertNull(Reservation::find($res->id));
        $this->assertDatabaseHas('customers', ['id' => $res->customer_id]);
    }

    public function test_expiration_conserve_une_reservation_avec_une_trace_de_paiement(): void
    {
        [$res] = $this->book($this->room());
        $payment = app(ReservationService::class)->declarePayment($res, [
            'method' => 'mtn', 'transaction_reference' => 'expired-payment',
        ]);
        app(ReservationService::class)->verifyPayment($payment, $this->admin, false);
        $res->refresh()->update(['expires_at' => now()->subMinute()]);

        $this->assertSame(1, app(ReservationService::class)->expirePending());
        $this->assertSame('expired', $res->fresh()->status);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    public function test_client_ne_peut_plus_suivre_une_reservation_terminee_avec_son_code(): void
    {
        [$res, $code] = $this->book($this->room());
        $res->update(['status' => 'completed']);

        $this->from(route('public.track'))
            ->post(route('public.track.check'), ['reference' => $res->reference, 'code' => $code])
            ->assertRedirect(route('public.track'))
            ->assertSessionHas('error', 'Votre code de suivi a expiré car cette réservation est terminée. Contactez l\'établissement si vous avez besoin d\'aide.')
            ->assertSessionMissing('booking_access');

        $this->get(route('public.track'))
            ->assertOk()
            ->assertSee('Votre code de suivi a expiré car cette réservation est terminée.')
            ->assertSee('Contactez')
            ->assertSee('si vous avez besoin d');
    }

    public function test_acces_deja_autorise_est_revoque_quand_la_reservation_est_terminee(): void
    {
        [$res] = $this->book($this->room());
        $res->update(['status' => 'completed']);

        $this->withSession(['booking_access' => [$res->reference => true]])
            ->get(route('public.payment', $res->reference))
            ->assertRedirect(route('public.track'))
            ->assertSessionHas('error', 'Votre code de suivi a expiré car cette réservation est terminée. Contactez l\'établissement si vous avez besoin d\'aide.')
            ->assertSessionMissing('booking_access');
    }

    public function test_paiement_idempotent(): void
    {
        $stay = app(StayService::class)->checkInWalkIn($this->admin, $this->customerData() + ['room_id' => $this->room()->id, 'nights' => 2, 'guests_count' => 1]);
        $d = ['stay_id' => $stay->id, 'amount' => 5000, 'method' => 'cash', 'idempotency_key' => 'K-1'];
        $p1 = app(PaymentService::class)->record($this->admin, $d);
        $p2 = app(PaymentService::class)->record($this->admin, $d);
        $this->assertSame($p1->id, $p2->id);
        $this->assertSame(1, Payment::count());
    }

    public function test_depart_anticipe_penalite_25_pourcent(): void
    {
        Carbon::setTestNow(today()->setTime(9, 0));
        $stay = app(StayService::class)->checkInWalkIn($this->admin, $this->customerData() + ['room_id' => $this->room()->id, 'nights' => 5, 'guests_count' => 1]);
        // On simule un séjour commencé il y a 2 jours (5 nuits à 10 000, départ prévu dans 3 jours)
        $stay->update(['start_date' => today()->subDays(2), 'segment_start_date' => today()->subDays(2), 'end_date' => today()->addDays(3)]);
        app(StayService::class)->recalc($stay->fresh());

        $p = app(StayService::class)->previewCheckout($stay->fresh());
        $this->assertSame('early', $p['type']);
        $this->assertSame(7500, $p['penalty']);
        $this->assertSame(27500, $p['billed']);

        app(PaymentService::class)->record($this->admin, ['stay_id' => $stay->id, 'amount' => 27500, 'method' => 'cash', 'idempotency_key' => 'K-2']);
        $out = app(StayService::class)->checkOut($stay->fresh(), $this->admin, ['reason' => 'Imprévu familial']);
        $this->assertSame('checked_out', $out->status);
        $this->assertEquals(7500, $out->early_departure_penalty);
        $this->assertSame(0, $out->folio()['balance']);
        $this->assertEquals(27500, Invoice::where('stay_id', $stay->id)->firstOrFail()->total);
        $this->assertSame('to_clean', $this->room()->operational_state);
        Carbon::setTestNow();
    }

    public function test_depart_anticipe_exige_une_raison(): void
    {
        Carbon::setTestNow(today()->setTime(9, 0));
        $stay = app(StayService::class)->checkInWalkIn($this->admin, $this->customerData() + ['room_id' => $this->room()->id, 'nights' => 5, 'guests_count' => 1]);
        $this->expectException(DomainException::class);
        app(StayService::class)->checkOut($stay, $this->admin, ['allow_debt' => true]);
    }

    public function test_prolongation_synchronise_la_date_et_le_montant_de_la_reservation(): void
    {
        [$reservation] = app(ReservationService::class)->create($this->customerData() + [
            'room_id' => $this->room()->id, 'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDays(2)->toDateString(), 'guests_count' => 1,
        ], $this->admin);
        $stay = app(StayService::class)->checkInReservation($reservation, $this->admin);
        $newEnd = today()->addDays(4)->toDateString();

        app(StayService::class)->extend($stay, $this->admin, $newEnd);

        $stay->refresh();
        $reservation->refresh();
        $expectedCheckout = Carbon::parse($newEnd)->setTime((int) \App\Models\Setting::get('checkout_hour'), 0);
        $this->assertSame($newEnd, $stay->end_date->toDateString());
        $this->assertSame($newEnd, $stay->expected_check_out_at->toDateString());
        $this->assertSame($newEnd, $reservation->check_out_date->toDateString());
        $this->assertSame($expectedCheckout->toDateTimeString(), $reservation->check_out_at->toDateTimeString());
        $this->assertSame(4, $reservation->nights);
        $this->assertEquals($stay->accommodation_amount, $reservation->total_amount);

        $this->withSession(['booking_access' => [$reservation->reference => true]])
            ->get(route('public.payment', $reservation->reference))
            ->assertOk()
            ->assertSee($expectedCheckout->format('d/m/Y'))
            ->assertSee('4 nuit(s)');
    }

    public function test_prolongation_propose_une_autre_chambre_si_la_chambre_actuelle_est_reservee(): void
    {
        $newEnd = today()->addDays(4)->toDateString();
        [$reservation] = app(ReservationService::class)->create($this->customerData() + [
            'room_id' => $this->room()->id, 'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDays(2)->toDateString(), 'guests_count' => 1,
        ], $this->admin);
        app(ReservationService::class)->create($this->customerData() + [
            'room_id' => $this->room()->id, 'check_in_date' => today()->addDays(2)->toDateString(),
            'check_out_date' => $newEnd, 'guests_count' => 1,
        ], $this->admin);
        $stay = app(StayService::class)->checkInReservation($reservation, $this->admin);
        $replacement = $this->room('02');

        $this->from(route('admin.stays.show', $stay))
            ->post(route('admin.stays.extend', $stay), ['new_end' => $newEnd])
            ->assertRedirect(route('admin.stays.show', $stay));
        $this->get(route('admin.stays.show', $stay))
            ->assertOk()
            ->assertSee('Chambre disponible pour toute la période')
            ->assertSee('value="' . $replacement->id . '"', false);

        $this->post(route('admin.stays.extend', $stay), ['new_end' => $newEnd, 'room_id' => $replacement->id])
            ->assertRedirect(route('admin.stays.show', $stay))
            ->assertSessionHas('success', 'Séjour prolongé.');

        $stay->refresh();
        $this->assertSame($newEnd, $stay->end_date->toDateString());
        $this->assertSame($replacement->id, $stay->room_id);
        $this->assertSame($replacement->id, $reservation->fresh()->room_id);
        $this->assertSame($newEnd, $reservation->fresh()->check_out_date->toDateString());
        $this->assertSame(4, $reservation->fresh()->nights);
        $this->assertEquals($stay->accommodation_amount, $reservation->fresh()->total_amount);
        $this->assertSame('to_clean', $this->room()->fresh()->operational_state);
        $this->assertSame(1, $stay->history()->where('room_id', $this->room()->id)->count());
    }

    public function test_bar_imputation_chambre_stock_decremente_une_seule_fois(): void
    {
        $stay = app(StayService::class)->checkInWalkIn($this->admin, $this->customerData() + ['room_id' => $this->room()->id, 'nights' => 1, 'guests_count' => 1]);
        $coca = BarProduct::where('name', 'Coca-Cola')->firstOrFail();
        $before = $coca->stock_qty;
        $d = ['items' => [['product_id' => $coca->id, 'qty' => 2]], 'mode' => 'charged_to_stay', 'stay_id' => $stay->id, 'client_token' => 'TOK-1'];
        $o1 = app(BarOrderService::class)->create($this->admin, $d);
        $o2 = app(BarOrderService::class)->create($this->admin, $d); // même jeton : pas de seconde vente
        $this->assertSame($o1->id, $o2->id);
        $this->assertSame($before - 2, $coca->fresh()->stock_qty);
        $this->assertSame(1, StayConsumption::where('bar_order_id', $o1->id)->count());
        $this->assertSame(0, Payment::count());                      // imputation ≠ encaissement
        $this->assertSame(1000, $stay->fresh()->folio()['bar']);

        app(BarOrderService::class)->cancel($this->admin, $o1, 'Erreur de saisie');
        $this->assertSame($before, $coca->fresh()->stock_qty);
        $this->assertSame(0, $stay->fresh()->folio()['bar']);
        $this->assertSame('cancelled', BarOrder::find($o1->id)->status);
    }

    public function test_suivi_public_affiche_uniquement_les_commandes_bar_du_sejour_de_la_reservation(): void
    {
        [$reservation] = app(ReservationService::class)->create($this->customerData() + [
            'room_id' => $this->room('01')->id, 'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDays(2)->toDateString(), 'guests_count' => 1,
        ], $this->admin);
        [$otherReservation] = app(ReservationService::class)->create([
            'last_name' => 'Mensah', 'first_name' => 'Afi', 'phone' => '+22997000001',
            'room_id' => $this->room('02')->id, 'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDays(2)->toDateString(), 'guests_count' => 1,
        ], $this->admin);

        $stay = app(StayService::class)->checkInReservation($reservation, $this->admin);
        $otherStay = app(StayService::class)->checkInReservation($otherReservation, $this->admin);
        $coca = BarProduct::where('name', 'Coca-Cola')->firstOrFail();
        $order = app(BarOrderService::class)->create($this->admin, [
            'items' => [['product_id' => $coca->id, 'qty' => 2]], 'mode' => 'charged_to_stay', 'stay_id' => $stay->id,
        ]);
        $otherOrder = app(BarOrderService::class)->create($this->admin, [
            'items' => [['product_id' => $coca->id, 'qty' => 1]], 'mode' => 'charged_to_stay', 'stay_id' => $otherStay->id,
        ]);

        $this->withSession(['booking_access' => [$reservation->reference => true]])
            ->get(route('public.payment', $reservation->reference))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('2 × Coca-Cola')
            ->assertDontSee($otherOrder->number);
    }

    public function test_stock_insuffisant_refuse(): void
    {
        $coca = BarProduct::where('name', 'Coca-Cola')->firstOrFail();
        $this->expectException(DomainException::class);
        app(BarOrderService::class)->create($this->admin, ['items' => [['product_id' => $coca->id, 'qty' => 9999]], 'mode' => 'paid_now', 'method' => 'cash']);
    }

    public function test_barman_ne_peut_pas_acceder_aux_rapports(): void
    {
        $barman = User::create(['name' => 'Barman', 'email' => 'bar@test.local', 'password' => 'Secret123', 'role_id' => \App\Models\Role::where('name', 'barman')->value('id'), 'is_active' => true]);
        $this->actingAs($barman)->get('/admin/rapports')->assertForbidden();
        $this->actingAs($barman)->get('/admin/bar')->assertOk();
    }
}
