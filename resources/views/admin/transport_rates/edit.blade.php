@extends('admin.layouts.app')

@section('title', 'Modifier Tarif Transport')

@section('content')
<div class="page-header" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
    <div>
        <h2 style="margin:0;">✏️ Modifier tarif transport</h2>
        <p style="margin:6px 0 0; opacity:.8;">
            Mode : <strong>{{ $rate->mode }}</strong> — Année : <strong>{{ $rate->year }}</strong>
        </p>
    </div>

    <a href="{{ route('admin.transport_rates.index', ['mode' => $rate->mode, 'year' => $rate->year]) }}"
       class="btn" style="background:#6c757d;">
        ← Retour grille
    </a>
</div>

<div class="card" style="padding:30px; max-width:900px;">
    <h3 style="margin-top:0;">📌 Informations ligne</h3>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:20px;">
        <div style="background:#f8f9fa; padding:12px; border-radius:10px;">
            <div style="font-size:13px; opacity:.7;">Département</div>
            <div style="font-weight:700; font-size:16px;">
                {{ $rate->department_code }} — {{ $rate->department_name ?? '-' }}
            </div>
        </div>

        @if($rate->mode === 'messagerie_plus')
            <div style="background:#f8f9fa; padding:12px; border-radius:10px;">
                <div style="font-size:13px; opacity:.7;">Tranche</div>
                <div style="font-weight:700; font-size:16px;">
                    @if(!is_null($rate->min_kg) && !is_null($rate->max_kg))
                        {{ number_format($rate->min_kg, 0, ',', ' ') }} - {{ number_format($rate->max_kg, 0, ',', ' ') }} kg
                    @elseif(!is_null($rate->max_kg))
                        ≤ {{ number_format($rate->max_kg, 0, ',', ' ') }} kg
                    @else
                        —
                    @endif
                </div>
            </div>

            <div style="background:#f8f9fa; padding:12px; border-radius:10px;">
                <div style="font-size:13px; opacity:.7;">Type de tarif</div>
                <div style="font-weight:700; font-size:16px;">
                    @if(($rate->pricing_unit ?? 'FORFAIT') === 'PER_100KG')
                        /100kg
                    @else
                        Forfait
                    @endif
                </div>
            </div>
        @else
            <div style="background:#f8f9fa; padding:12px; border-radius:10px;">
                <div style="font-size:13px; opacity:.7;">Max kg</div>
                <div style="font-weight:700; font-size:16px;">
                    {{ $rate->max_kg ? number_format($rate->max_kg, 0, ',', ' ') . ' kg' : '—' }}
                </div>
            </div>
        @endif

        @if($rate->mode === 'affretement')
            <div style="background:#f8f9fa; padding:12px; border-radius:10px;">
                <div style="font-size:13px; opacity:.7;">Palettes</div>
                <div style="font-weight:700; font-size:16px;">
                    {{ $rate->pallet_count ?? '—' }}
                </div>
            </div>
        @endif

        <div style="background:#f8f9fa; padding:12px; border-radius:10px;">
            <div style="font-size:13px; opacity:.7;">Prix actuel</div>
            <div style="font-weight:700; font-size:16px;">
                {{ number_format((float)$rate->price_ht, 2, ',', ' ') }} €
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.transport_rates.update', $rate->id) }}">
        @csrf
        @method('PUT')

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px; align-items:end;">

            <div class="form-group" style="margin:0;">
                <label>Prix HT (€)</label>
                <input type="number" step="0.01" name="price_ht" value="{{ old('price_ht', $rate->price_ht) }}" required>
                @error('price_ht') <div style="color:#dc3545; font-size:13px;">{{ $message }}</div> @enderror
            </div>

            @if($rate->mode === 'messagerie_plus')
                <div class="form-group" style="margin:0;">
                    <label>Tranche min (kg)</label>
                    <input type="number" step="0.01" name="min_kg" value="{{ old('min_kg', $rate->min_kg) }}">
                    @error('min_kg') <div style="color:#dc3545; font-size:13px;">{{ $message }}</div> @enderror
                </div>

                <div class="form-group" style="margin:0;">
                    <label>Tranche max (kg)</label>
                    <input type="number" step="0.01" name="max_kg" value="{{ old('max_kg', $rate->max_kg) }}">
                    @error('max_kg') <div style="color:#dc3545; font-size:13px;">{{ $message }}</div> @enderror
                </div>

                <div class="form-group" style="margin:0;">
                    <label>Tarif</label>
                    <select name="pricing_unit">
                        <option value="FORFAIT" {{ old('pricing_unit', $rate->pricing_unit ?? 'FORFAIT') === 'FORFAIT' ? 'selected' : '' }}>
                            Forfait (prix fixe)
                        </option>
                        <option value="PER_100KG" {{ old('pricing_unit', $rate->pricing_unit ?? 'FORFAIT') === 'PER_100KG' ? 'selected' : '' }}>
                            Prix au 100 kg
                        </option>
                    </select>
                    @error('pricing_unit') <div style="color:#dc3545; font-size:13px;">{{ $message }}</div> @enderror
                </div>
            @else
                <div class="form-group" style="margin:0;">
                    <label>Max kg</label>
                    <input type="number" step="0.01" name="max_kg" value="{{ old('max_kg', $rate->max_kg) }}">
                    @error('max_kg') <div style="color:#dc3545; font-size:13px;">{{ $message }}</div> @enderror
                </div>
            @endif

            @if($rate->mode === 'affretement')
                <div class="form-group" style="margin:0;">
                    <label>Nombre de palettes</label>
                    <input type="number" name="pallet_count" min="2" max="29" value="{{ old('pallet_count', $rate->pallet_count) }}">
                    @error('pallet_count') <div style="color:#dc3545; font-size:13px;">{{ $message }}</div> @enderror
                </div>
            @endif

            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <a class="btn" href="{{ route('admin.transport_rates.index', ['mode' => $rate->mode, 'year' => $rate->year]) }}"
                   style="background:#6c757d;">
                    Annuler
                </a>

                <button class="btn btn-success" type="submit">
                    💾 Enregistrer
                </button>
            </div>

        </div>
    </form>

    <div style="margin-top:18px; font-size:13px; opacity:.75;">
        Astuce : pour Messagerie Plus, pense à indiquer si la tranche est au forfait ou au /100kg.
    </div>
</div>
@endsection
