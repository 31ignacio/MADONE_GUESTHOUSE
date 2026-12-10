<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarCategory;
use App\Models\BarOrder;
use App\Models\BarProduct;
use App\Models\StockMovement;
use App\Services\BarOrderService;
use App\Support\Status;
use App\Models\Stay;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BarController extends Controller
{
    public function __construct(private BarOrderService $bar) {}

    public function pos(Request $r)
    {
        return view('admin.bar.pos', [
            'categories' => BarCategory::with(['products' => fn ($q) => $q->where('is_active', true)->orderBy('name')])->orderBy('sort')->orderBy('name')->get()->filter(fn ($c) => $c->products->isNotEmpty()),
            'stays' => $r->user()->can('bar.charge_room') ? Stay::with(['room', 'customer'])->where('status', Status::STAY_ACTIVE)->get()->sortBy(fn ($s) => $s->room->number) : collect(),
            'token' => (string) Str::uuid(),
        ]);
    }

    public function orderStore(Request $r)
    {
        $v = $r->validate([
            'items' => 'required|array|min:1', 'items.*.product_id' => 'required|integer|exists:bar_products,id', 'items.*.qty' => 'required|integer|min:1|max:200',
            'mode' => 'required|in:paid_now,charged_to_stay', 'stay_id' => 'nullable|integer|exists:stays,id',
            'method' => 'nullable|in:cash,mtn,moov,celtiis,card', 'transaction_reference' => 'nullable|string|max:80', 'client_token' => 'required|string|max:64',
        ]);
        $order = $this->bar->create($r->user(), $v);
        $msg = $order->mode === 'charged_to_stay' ? 'Commande ' . $order->number . ' imputée sur la chambre ' . $order->stay->room->number . '.' : 'Commande ' . $order->number . ' encaissée.';
        return redirect()->route('admin.bar')->with('success', $msg)->with('ticket_url', route('admin.bar.orders.ticket', ['order' => $order, 'auto' => 1]));
    }

    public function orders(Request $r)
    {
        $q = BarOrder::with(['items', 'stay.room', 'creator'])->latest('id');
        if ($d = $r->query('date')) $q->whereDate('created_at', $d);
        if ($s = $r->query('statut')) $q->where('status', $s);
        if (!$r->user()->can('bar.manage')) $q->where('created_by', $r->user()->id); // un barman ne voit que ses ventes
        return view('admin.bar.orders', ['orders' => $q->paginate(25)->withQueryString()]);
    }

    public function refrigerator()
    {
        $activeStays = Stay::where('status', Status::STAY_ACTIVE)
            ->with(['customer', 'room.minibarStocks.product'])
            ->orderByDesc('check_in_at')
            ->get();

        return view('admin.bar.refrigerator', compact('activeStays'));
    }

    public function orderCancel(Request $r, BarOrder $order)
    {
        $this->bar->cancel($r->user(), $order, (string) $r->input('reason'));
        return back()->with('success', 'Commande annulée, stock remis et compte corrigé.');
    }

    public function ticket(Request $r, BarOrder $order)
    {
        abort_unless($r->user()->can('bar.manage') || $order->created_by === $r->user()->id, 403);
        $order->load(['items', 'stay.room', 'creator', 'payment']);
        return view('print.bar-ticket', ['order' => $order, 'auto' => $r->boolean('auto')]);
    }

    public function products()
    {
        return view('admin.bar.products', ['categories' => BarCategory::orderBy('sort')->orderBy('name')->get(), 'products' => BarProduct::with('category')->orderBy('name')->get()]);
    }

    public function productStore(Request $r)
    {
        $v = $r->validate(['name' => 'required|string|max:120', 'bar_category_id' => 'required|exists:bar_categories,id', 'price' => 'required|integer|min:0', 'alert_threshold' => 'required|integer|min:0', 'initial_stock' => 'nullable|integer|min:0']);
        $p = BarProduct::create(['name' => $v['name'], 'bar_category_id' => $v['bar_category_id'], 'price' => $v['price'], 'alert_threshold' => $v['alert_threshold'], 'stock_qty' => 0, 'is_active' => true]);
        if (!empty($v['initial_stock'])) $this->bar->adjustStock($r->user(), $p, 'in', (int) $v['initial_stock'], 'Stock initial');
        return back()->with('success', 'Produit créé.');
    }

    public function productUpdate(Request $r, BarProduct $product)
    {
        $product->update($r->validate(['name' => 'required|string|max:120', 'bar_category_id' => 'required|exists:bar_categories,id', 'price' => 'required|integer|min:0', 'alert_threshold' => 'required|integer|min:0']) + ['is_active' => $r->boolean('is_active')]);
        return back()->with('success', 'Produit mis à jour.');
    }

    public function categoryStore(Request $r)
    {
        BarCategory::create($r->validate(['name' => 'required|string|max:80|unique:bar_categories,name']));
        return back()->with('success', 'Catégorie créée.');
    }

    public function stock(Request $r, BarProduct $product)
    {
        $v = $r->validate(['type' => 'required|in:in,out,adjust', 'qty' => 'required|integer|min:0', 'reason' => 'nullable|string|max:255']);
        $this->bar->adjustStock($r->user(), $product, $v['type'], (int) $v['qty'], $v['reason'] ?? null);
        return back()->with('success', 'Stock mis à jour.');
    }

    public function movements(Request $r)
    {
        $q = StockMovement::with(['product', 'user'])->latest('id');
        if ($p = $r->query('produit')) $q->where('bar_product_id', $p);
        return view('admin.bar.stock', ['movements' => $q->paginate(30)->withQueryString(), 'products' => BarProduct::orderBy('name')->get()]);
    }
}
