<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MinibarProduct;
use App\Models\Room;
use App\Services\MinibarService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MinibarController extends Controller
{
    public function index()
    {
        return view('admin.minibar.index', [
            'products' => MinibarProduct::with('roomStocks.room')->orderBy('name')->get(),
            'rooms' => Room::orderBy('number')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $product = MinibarProduct::create($request->validate([
            'name' => 'required|string|max:120|unique:minibar_products,name',
            'price' => 'required|integer|min:0',
        ]) + ['is_active' => true]);
        AuditLog::record('refrigerator.product_created', $product);

        return back()->with('success', 'Boisson du réfrigérateur ajoutée.');
    }

    public function update(Request $request, MinibarProduct $product)
    {
        $product->update($request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('minibar_products', 'name')->ignore($product->id)],
            'price' => 'required|integer|min:0',
        ]) + ['is_active' => $request->boolean('is_active')]);
        AuditLog::record('refrigerator.product_updated', $product);

        return back()->with('success', 'Boisson du réfrigérateur mise à jour.');
    }

    public function destroy(MinibarProduct $product)
    {
        AuditLog::record('refrigerator.product_deleted', $product, ['name' => $product->name]);
        $product->delete();

        return back()->with('success', 'Boisson supprimée. Les consommations déjà facturées sont conservées.');
    }

    public function stock(Request $request, MinibarProduct $product, Room $room, MinibarService $minibar)
    {
        $values = $request->validate(['quantity' => 'required|integer|min:0|max:9999']);
        $minibar->setRoomStock($room, $product, (int) $values['quantity'], $request->user());

        return back()->with('success', 'Stock du réfrigérateur mis à jour.');
    }
}
