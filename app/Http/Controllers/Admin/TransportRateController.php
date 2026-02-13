<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransportRate;
use Illuminate\Http\Request;

class TransportRateController extends Controller
{
    public function index(Request $request)
    {
        // 1) Mode (3 onglets)
        $mode = $request->get('mode', 'affretement');
        $allowedModes = ['affretement', 'messagerie_plus', 'pack30'];
        if (!in_array($mode, $allowedModes, true)) {
            $mode = 'affretement';
        }

        // 2) Filtres
        $year = (int)($request->get('year') ?? date('Y'));

        $dept = trim((string) $request->get('dept', ''));
        $dept = preg_replace('/\D+/', '', $dept);
        $dept = substr($dept, 0, 2);

        $pallet = $request->get('pallet');

        // 3) Query
        $query = TransportRate::query()
            ->where('mode', $mode)
            ->where('year', $year);

        if ($dept !== '') {
            $query->where('department_code', $dept);
        }

        // Palettes uniquement pour affrètement
        if ($mode === 'affretement' && $pallet !== null && $pallet !== '') {
            $query->where('pallet_count', (int) $pallet);
        }

        // Tri
        if ($mode === 'affretement') {
            $query->orderBy('department_code')
                  ->orderBy('pallet_count')
                  ->orderBy('max_kg');
        } else {
            $query->orderBy('department_code')
                  ->orderBy('max_kg');
        }

        $rates = $query->paginate(80)->withQueryString();

        // Années disponibles pour ce mode
        $years = TransportRate::query()
            ->where('mode', $mode)
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        if ($years->isEmpty()) {
            $years = collect([date('Y')]);
        }

        return view('admin.transport_rates.index', compact(
            'rates',
            'mode',
            'year',
            'dept',
            'pallet',
            'years'
        ));
    }

    public function edit(int $id)
    {
        $rate = TransportRate::findOrFail($id);
        return view('admin.transport_rates.edit', compact('rate'));
    }

    public function update(Request $request, int $id)
    {
        $rate = TransportRate::findOrFail($id);

        // Base commune
        $rules = [
            'price_ht' => 'required|numeric|min:0',
        ];

        if ($rate->mode === 'affretement') {
            $rules['max_kg'] = 'nullable|numeric|min:0';
            $rules['pallet_count'] = 'nullable|integer|min:1|max:29';
        } elseif ($rate->mode === 'messagerie_plus') {
            $rules['min_kg'] = 'nullable|numeric|min:0';
            $rules['max_kg'] = 'nullable|numeric|min:0';
            $rules['pricing_unit'] = 'required|in:FORFAIT,PER_100KG';
        } else { // pack30
            $rules['max_kg'] = 'nullable|numeric|min:0';
        }

        $validated = $request->validate($rules);

        // Sécurité : pas de palettes hors affretement
        if ($rate->mode !== 'affretement') {
            unset($validated['pallet_count']);
        }

        // Sécurité : pas de tranche/pricing_unit hors messagerie_plus
        if ($rate->mode !== 'messagerie_plus') {
            unset($validated['min_kg'], $validated['pricing_unit']);
        }

        $rate->update($validated);

        return redirect()->route('admin.transport_rates.index', [
            'mode' => $rate->mode,
            'year' => $rate->year,
        ])->with('success', 'Tarif mis à jour ✅');
    }

}

