<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PaymentAccount;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    private const KEYS = [
        'guesthouse_name' => 'required|string|max:120', 'address' => 'nullable|string|max:255', 'phone' => 'nullable|string|max:60',
        'email' => 'nullable|email|max:120', 'whatsapp_number' => ['nullable', 'regex:/^[0-9+\s]{8,20}$/'],
        'checkin_hour' => 'required|integer|between:0,23', 'checkout_hour' => 'required|integer|between:0,23',
        'deposit_single_pct' => 'required|numeric|between:0,100', 'deposit_multi_pct' => 'required|numeric|between:0,100',
        'early_departure_penalty_pct' => 'required|numeric|between:0,100', 'pending_expiry_minutes' => 'required|integer|between:10,10080',
        'late_checkout_grace_minutes' => 'required|integer|between:0,720',
        'welcome_message' => 'nullable|string|max:500', 'invoice_footer' => 'nullable|string|max:300', 'booking_instructions' => 'nullable|string|max:500',
    ];

    public function index()
    {
        return view('admin.settings.index', [
            's' => Setting::all_(), 'accounts' => PaymentAccount::orderBy('sort')->orderBy('id')->get(),
            'services' => Service::orderBy('name')->get(),
        ]);
    }

    public function update(Request $r)
    {
        $v = $r->validate(self::KEYS + ['logo' => 'nullable|image|max:1024']);
        foreach (array_keys(self::KEYS) as $k) Setting::set($k, $v[$k] ?? '');
        if ($r->hasFile('logo')) {
            if ($old = Setting::get('logo_path')) Storage::disk('public')->delete($old);
            Setting::set('logo_path', $r->file('logo')->store('branding', 'public'));
        }
        AuditLog::record('settings.updated');
        return back()->with('success', 'Paramètres enregistrés.');
    }

    public function accountStore(Request $r)
    {
        $v = $r->validate(['network' => 'required|in:mtn,moov,celtiis', 'number' => 'required|string|max:30', 'beneficiary' => 'required|string|max:120']);
        $a = PaymentAccount::create($v + ['is_active' => true]);
        AuditLog::record('payment_account.created', $a, ['network' => $a->network]);
        return back()->with('success', 'Moyen de paiement ajouté.');
    }

    public function accountUpdate(Request $r, PaymentAccount $account)
    {
        $v = $r->validate(['number' => 'required|string|max:30', 'beneficiary' => 'required|string|max:120']);
        $account->update($v + ['is_active' => $r->boolean('is_active')]);
        AuditLog::record('payment_account.updated', $account);
        return back()->with('success', 'Moyen de paiement mis à jour.');
    }

    public function accountDestroy(PaymentAccount $account)
    {
        AuditLog::record('payment_account.deleted', $account);
        $account->delete();
        return back()->with('success', 'Moyen de paiement supprimé.');
    }

    public function serviceStore(Request $r)
    {
        Service::create($r->validate(['name' => 'required|string|max:120', 'price' => 'required|integer|min:0']) + ['is_active' => true]);
        return back()->with('success', 'Prestation ajoutée.');
    }

    public function serviceUpdate(Request $r, Service $service)
    {
        $service->update($r->validate(['name' => 'required|string|max:120', 'price' => 'required|integer|min:0']) + ['is_active' => $r->boolean('is_active')]);
        return back()->with('success', 'Prestation mise à jour.');
    }

    /** Page de test d'impression thermique 80 mm. */
    public function printerTest()
    {
        return view('print.test');
    }
}
