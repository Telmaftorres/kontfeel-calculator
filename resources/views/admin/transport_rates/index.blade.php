@extends('admin.layouts.app')

@section('title', 'Transport')

@section('content')
<div class="page-header">
    <h2>🚚 Grille Transport</h2>
</div>

{{-- ✅ Onglets --}}
<div class="card" style="padding:14px 18px; margin-bottom:16px;">
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a
            href="{{ route('admin.transport_rates.index', array_filter(['mode' => 'affretement', 'year' => $year])) }}"
            class="btn {{ $mode === 'affretement' ? 'btn-success' : '' }}"
            style="{{ $mode === 'affretement' ? '' : 'background:#6c757d;' }}"
        >
            🚛 Affrètement
        </a>

        <a
            href="{{ route('admin.transport_rates.index', array_filter(['mode' => 'messagerie_plus', 'year' => $year])) }}"
            class="btn {{ $mode === 'messagerie_plus' ? 'btn-success' : '' }}"
            style="{{ $mode === 'messagerie_plus' ? '' : 'background:#6c757d;' }}"
        >
            📦 Messagerie Plus
        </a>

        <a
            href="{{ route('admin.transport_rates.index', array_filter(['mode' => 'pack30', 'year' => $year])) }}"
            class="btn {{ $mode === 'pack30' ? 'btn-success' : '' }}"
            style="{{ $mode === 'pack30' ? '' : 'background:#6c757d;' }}"
        >
            📮 Pack30
        </a>

        <div style="margin-left:auto; opacity:.75; display:flex; align-items:center;">
            <span style="font-size:13px;">
                Mode actif :
                <strong>
                    @if($mode === 'affretement') Affrètement
                    @elseif($mode === 'messagerie_plus') Messagerie Plus
                    @else Pack30
                    @endif
                </strong>
            </span>
        </div>
    </div>
</div>

{{-- ✅ Filtres --}}
<div class="card" style="padding:18px; margin-bottom:16px;">
    <form method="GET" action="{{ route('admin.transport_rates.index') }}"
          style="display:grid; grid-template-columns: 160px 160px {{ $mode === 'affretement' ? '160px' : '1fr' }} 1fr; gap:12px; align-items:end;">

        {{-- garder le mode --}}
        <input type="hidden" name="mode" value="{{ $mode }}">

        <div class="form-group" style="margin:0;">
            <label>Année</label>
            <select name="year">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ (int)$year === (int)$y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group" style="margin:0;">
            <label>Département</label>
            <input type="text" name="dept" maxlength="2" value="{{ $dept }}" placeholder="Ex: 75">
        </div>

        @if($mode === 'affretement')
            <div class="form-group" style="margin:0;">
                <label>Palettes</label>
                <input type="number" name="pallet" min="2" max="29" value="{{ $pallet }}" placeholder="Ex: 10">
            </div>
        @else
            {{-- pour garder le grid propre --}}
            <div></div>
        @endif

        <div style="display:flex; gap:10px;">
            <button class="btn btn-success" type="submit">🔎 Rechercher</button>

            <a class="btn"
               href="{{ route('admin.transport_rates.index', array_filter(['mode' => $mode, 'year' => $year])) }}"
               style="background:#6c757d;">
                ↩︎ Reset
            </a>
        </div>
    </form>

    {{-- petit texte d’aide selon mode --}}
    <div style="margin-top:10px; font-size:13px; opacity:.75;">
        @if($mode === 'affretement')
            Affrètement = gros envois (palettes + paliers de poids).
        @elseif($mode === 'messagerie_plus')
            Messagerie Plus = grille par tranches (certaines tranches peuvent être au /100kg).
        @else
            Pack30 = petits colis (paliers de poids à partir de 1 kg).
        @endif
    </div>
</div>

{{-- ✅ Tableau --}}
<div class="card">
    @if($rates->count() === 0)
        <div class="empty-state">
            <div class="empty-state-icon">🚚</div>
            <p>Aucun tarif trouvé</p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Année</th>
                    <th>Département</th>
                    <th>Nom</th>
                    <th>{{ $mode === 'affretement' ? 'Palettes' : 'Palettes' }}</th>

                    @if($mode === 'messagerie_plus')
                        <th>Tranche</th>
                        <th>Tarif</th>
                    @else
                        <th>Max kg</th>
                    @endif

                    <th>Prix HT</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rates as $r)
                <tr>
                    <td>{{ $r->year }}</td>
                    <td><strong>{{ $r->department_code }}</strong></td>
                    <td>{{ $r->department_name ?? '-' }}</td>

                    <td>
                        @if($mode === 'affretement')
                            {{ $r->pallet_count ?? '-' }}
                        @else
                            —
                        @endif
                    </td>

                    @if($mode === 'messagerie_plus')
                        {{-- ✅ Tranche --}}
                        <td>
                            @php
                                $min = $r->min_kg ?? null;
                                $max = $r->max_kg ?? null;
                            @endphp

                            @if(!is_null($min) && !is_null($max))
                                {{ number_format($min, 0, ',', ' ') }} - {{ number_format($max, 0, ',', ' ') }} kg
                            @elseif(!is_null($max))
                                ≤ {{ number_format($max, 0, ',', ' ') }} kg
                            @else
                                -
                            @endif
                        </td>

                        {{-- ✅ Tarif --}}
                        <td>
                            @php
                                $unit = $r->pricing_unit ?? 'FORFAIT';
                            @endphp

                            @if($unit === 'PER_100KG')
                                <strong>/100kg</strong>
                            @else
                                <span style="opacity:.85;">Forfait</span>
                            @endif
                        </td>
                    @else
                        {{-- ✅ Ancien affichage --}}
                        <td>
                            {{ $r->max_kg ? number_format($r->max_kg, 0, ',', ' ') . ' kg' : '-' }}
                        </td>
                    @endif

                    <td><strong>{{ number_format((float)$r->price_ht, 2, ',', ' ') }} €</strong></td>

                    <td style="white-space:nowrap;">
                        <a class="btn"
                           href="{{ route('admin.transport_rates.edit', $r->id) }}"
                           style="background:#0d6efd;">
                            ✏️
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div style="padding:12px 14px;">
            {{ $rates->links() }}
        </div>
    @endif
</div>
@endsection


