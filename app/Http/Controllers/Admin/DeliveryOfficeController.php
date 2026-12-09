<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOffice;
use Illuminate\Http\Request;

/** Bureaux de livraison (« stop desk ») proposés au client lors de la commande. */
class DeliveryOfficeController extends Controller
{
    public function index(Request $request)
    {
        $wilaya = (int) $request->query('wilaya');

        return view('admin.offices.index', [
            'offices' => DeliveryOffice::ordered()->when($wilaya, fn ($q) => $q->where('wilaya', $wilaya))->get(),
            'office' => new DeliveryOffice(['is_active' => true, 'wilaya' => $wilaya ?: null]),
            'wilaya' => $wilaya,
            'covered' => DeliveryOffice::active()->distinct()->count('wilaya'),
        ]);
    }

    public function store(Request $request)
    {
        $office = DeliveryOffice::create($this->data($request));

        return redirect()->route('admin.offices.index')->with('success', "Bureau « {$office->name} » ajouté ({$office->wilaya_label}).");
    }

    public function edit(DeliveryOffice $office)
    {
        return view('admin.offices.edit', compact('office'));
    }

    public function update(Request $request, DeliveryOffice $office)
    {
        $office->update($this->data($request));

        return redirect()->route('admin.offices.index')->with('success', 'Bureau mis à jour.');
    }

    public function toggle(DeliveryOffice $office)
    {
        $office->update(['is_active' => ! $office->is_active]);

        return back()->with('success', $office->is_active ? 'Bureau proposé aux clients.' : 'Bureau masqué : il n\'est plus proposé.');
    }

    public function destroy(DeliveryOffice $office)
    {
        $office->delete();

        return back()->with('success', 'Bureau supprimé.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'wilaya' => 'required|integer|between:1,'.count(config('shop.wilayas')),
            'name' => 'required|string|max:190',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:40',
            'fee' => 'nullable|numeric|min:0|max:9999999',
            'position' => 'nullable|integer|min:0',
        ], [], ['wilaya' => 'wilaya', 'name' => 'nom du bureau', 'address' => 'adresse', 'phone' => 'téléphone', 'fee' => 'tarif']);

        return $data + ['is_active' => $request->boolean('is_active'), 'position' => $data['position'] ?? 0];
    }
}
