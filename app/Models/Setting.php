<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $guarded = [];

    public const DEFAULTS = [
        'guesthouse_name' => 'Guest House',
        'address' => '',
        'phone' => '',
        'email' => '',
        'whatsapp_number' => '',
        'logo_path' => '',
        'checkin_hour' => '14',
        'checkout_hour' => '12',
        'deposit_single_pct' => '100',
        'deposit_multi_pct' => '50',
        'early_departure_penalty_pct' => '25',
        'pending_expiry_minutes' => '120',
        'late_checkout_grace_minutes' => '60',
        'welcome_message' => "Nous vous souhaitons un agréable séjour. Votre départ est prévu au plus tard à 12h00. Merci de présenter ce ticket à la réception lors de votre départ.",
        'invoice_footer' => 'Merci de votre confiance.',
        'booking_instructions' => "Effectuez le dépôt du montant exact indiqué, puis renseignez la référence de la transaction.",
    ];

    public static function all_(): array
    {
        return Cache::remember('gh.settings', 3600, function () {
            return array_merge(self::DEFAULTS, self::query()->pluck('value', 'key')->all());
        });
    }

    public static function get(string $key, $default = null)
    {
        $v = self::all_()[$key] ?? null;
        return ($v === null || $v === '') ? ($default ?? self::DEFAULTS[$key] ?? null) : $v;
    }

    public static function set(string $key, $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('gh.settings');
    }

    public static function logoUrl(): string
    {
        $path = self::get('logo_path');

        return $path ? asset('storage/' . ltrim($path, '/')) : asset('images/madone-fils-mark.svg');
    }
}
