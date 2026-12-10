<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Room;
use App\Models\RoomImage;
use App\Models\RoomType;
use App\Services\ReportService;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function index(Request $r, ReportService $rep)
    {
        $statuses = $rep->roomStatuses();
        $rooms = Room::with(['type', 'images'])->orderBy('number')->get();
        if ($s = $r->query('etat')) $rooms = $rooms->where('operational_state', $s);
        if ($c = $r->query('statut')) $rooms = $rooms->filter(fn ($room) => ($statuses[$room->id] ?? null) === $c);
        return view('admin.rooms.index', ['rooms' => $rooms, 'statuses' => $statuses, 'types' => RoomType::orderBy('sort')->get()]);
    }

    public function create() { return view('admin.rooms.form', ['room' => new Room(['capacity' => 2, 'operational_state' => 'clean', 'is_active' => true]), 'types' => RoomType::orderBy('name')->get()]); }

    public function edit(Room $room) { return view('admin.rooms.form', ['room' => $room->load('images'), 'types' => RoomType::orderBy('name')->get()]); }

    private function rules(?Room $room = null): array
    {
        return [
            'number' => ['required', 'string', 'max:30', Rule::unique('rooms', 'number')->ignore($room?->id)],
            'name' => 'nullable|string|max:120', 'room_type_id' => 'required|exists:room_types,id',
            'description' => 'nullable|string|max:3000', 'capacity' => 'required|integer|min:1|max:20',
            'amenities' => 'nullable|string|max:1000', 'price_per_night' => 'required|integer|min:0',
            'special_price' => 'nullable|integer|min:0',
        ];
    }

    private function payload(array $v, Request $r): array
    {
        $v['amenities'] = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', $v['amenities'] ?? ''))));
        $v['special_price'] = $v['special_price'] ?? null;
        $v['is_active'] = $r->boolean('is_active');
        return $v;
    }

    public function store(Request $r)
    {
        $room = Room::create($this->payload($r->validate($this->rules()), $r) + ['operational_state' => Status::CLEAN]);
        AuditLog::record('room.created', $room);
        return redirect()->route('admin.rooms.edit', $room)->with('success', 'Chambre créée. Ajoutez maintenant des photos.');
    }

    public function update(Request $r, Room $room)
    {
        $old = [$room->price_per_night, $room->special_price];
        $room->update($this->payload($r->validate($this->rules($room)), $r));
        // Les réservations existantes gardent leur tarif (instantané) : rien à recalculer.
        AuditLog::record('room.updated', $room, ['old_price' => $old, 'new_price' => [$room->price_per_night, $room->special_price]]);
        return back()->with('success', 'Chambre mise à jour. Les réservations existantes conservent leur tarif d\'origine.');
    }

    public function state(Request $r, Room $room)
    {
        $v = $r->validate(['state' => ['required', Rule::in([Status::CLEAN, Status::TO_CLEAN, Status::CLEANING, Status::MAINTENANCE, Status::OUT_OF_SERVICE])]]);
        if (in_array($v['state'], Status::notBookable(), true) && !$r->user()->can('rooms.manage')) {
            return back()->with('error', 'Seul un gérant peut placer une chambre en maintenance ou hors service.');
        }
        $room->update(['operational_state' => $v['state']]);
        AuditLog::record('room.state', $room, ['state' => $v['state']]);
        return back()->with('success', 'Chambre ' . $room->number . ' : ' . Status::label($v['state']) . '.');
    }

    public function imageStore(Request $r, Room $room)
    {
        $r->validate(['photos' => 'required|array|max:10', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096']);
        foreach ($r->file('photos') as $f) {
            $img = $room->images()->create(['path' => $f->store('rooms', 'public'), 'sort' => $room->images()->count()]);
            if (!$room->images()->where('is_cover', true)->exists()) $img->update(['is_cover' => true]);
        }
        return back()->with('success', 'Photos ajoutées.');
    }

    public function imageCover(RoomImage $image)
    {
        RoomImage::where('room_id', $image->room_id)->update(['is_cover' => false]);
        $image->update(['is_cover' => true]);
        return back()->with('success', 'Photo de couverture définie.');
    }

    public function imageDestroy(RoomImage $image)
    {
        Storage::disk('public')->delete($image->path);
        $image->delete();
        return back()->with('success', 'Photo supprimée.');
    }

    // Catégories
    public function types() { return view('admin.rooms.types', ['types' => RoomType::withCount('rooms')->orderBy('sort')->orderBy('name')->get()]); }

    public function typeStore(Request $r)
    {
        RoomType::create($r->validate(['name' => 'required|string|max:80|unique:room_types,name', 'description' => 'nullable|string|max:500']));
        return back()->with('success', 'Catégorie créée.');
    }

    public function typeUpdate(Request $r, RoomType $type)
    {
        $type->update($r->validate(['name' => ['required', 'string', 'max:80', Rule::unique('room_types', 'name')->ignore($type->id)], 'description' => 'nullable|string|max:500']));
        return back()->with('success', 'Catégorie mise à jour.');
    }

    public function typeDestroy(RoomType $type)
    {
        if ($type->rooms()->exists()) return back()->with('error', 'Cette catégorie contient des chambres : déplacez-les d\'abord.');
        $type->delete();
        return back()->with('success', 'Catégorie supprimée.');
    }
}
