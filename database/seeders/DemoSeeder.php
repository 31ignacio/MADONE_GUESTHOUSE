<?php

namespace Database\Seeders;

use App\Models\BarCategory;
use App\Models\BarProduct;
use App\Models\PaymentAccount;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Données de démonstration (facultatif) : php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set('guesthouse_name', 'Résidence La Madone & Fils');
        Setting::set('address', 'Ouidah, Bénin');
        Setting::set('phone', '+229 01 00 00 00 00');
        Setting::set('whatsapp_number', '22901000000000');

        $types = [];
        foreach (['Standard' => 10000, 'VIP' => 15000, 'Deluxe' => 20000, 'Suite' => 30000] as $name => $price) {
            $types[$name] = [RoomType::firstOrCreate(['name' => $name]), $price];
        }
        $n = 1;
        foreach ($types as $name => [$type, $price]) {
            for ($i = 0; $i < 3; $i++, $n++) {
                Room::firstOrCreate(['number' => sprintf('%02d', $n)], [
                    'room_type_id' => $type->id, 'capacity' => $name === 'Suite' ? 4 : 2, 'price_per_night' => $price,
                    'description' => 'Chambre ' . $name . ' lumineuse et confortable.',
                    'amenities' => ['Climatisation', 'Wi-Fi', 'Douche chaude', 'Télévision'], 'operational_state' => 'clean',
                ]);
            }
        }
        foreach (['mtn' => 'MTN Mobile Money', 'moov' => 'Moov Money', 'celtiis' => 'Celtiis Cash'] as $net => $label) {
            PaymentAccount::firstOrCreate(['network' => $net], ['number' => '01 00 00 00 00', 'beneficiary' => 'Nom du bénéficiaire']);
        }
        $cats = ['Softs' => [['Coca-Cola', 500], ['Eau minérale', 500], ['Fanta', 500]], 'Bières' => [['Bière locale', 1000], ['Bière importée', 1500]], 'Spiritueux' => [['Whisky (verre)', 2000]]];
        foreach ($cats as $cat => $products) {
            $c = BarCategory::firstOrCreate(['name' => $cat]);
            foreach ($products as [$name, $price]) BarProduct::firstOrCreate(['name' => $name], ['bar_category_id' => $c->id, 'price' => $price, 'stock_qty' => 48, 'alert_threshold' => 6]);
        }
        foreach ([['Petit-déjeuner', 2500], ['Blanchisserie', 1500], ['Arrivée anticipée', 5000], ['Départ tardif', 5000]] as [$name, $price]) {
            Service::firstOrCreate(['name' => $name], ['price' => $price]);
        }
    }
}
