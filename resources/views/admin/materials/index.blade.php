@extends('admin.layouts.app')

@section('title', 'Matières')

@section('content')
<div class="page-header">
    <h2>🎨 Matières</h2>
    <a href="{{ route('admin.materials.create') }}" class="btn">➕ Nouvelle Matière</a>
</div>

<div class="card">
    @if($materials->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">🎨</div>
            <p>Aucune matière pour le moment</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.materials.create') }}" class="btn">Créer la première matière</a>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Spécification</th>
                    <th>Dimensions feuille</th>
                    <th>Prix feuille</th>
                    <th>Fournisseurs</th>
                    <th>Poids (g/m²)</th>
                    <th style="text-align:center; width:110px;">Actions</th>
                </tr>
            </thead>

            <tbody>
                @foreach($materials as $material)
                <tr>
                    <td><strong>{{ $material->name }}</strong></td>

                    <td>{{ $material->specification ?? '—' }}</td>

                    <td>
                        @if($material->sheet_width && $material->sheet_height)
                            {{ $material->sheet_width }} × {{ $material->sheet_height }} mm
                        @else
                            —
                        @endif
                    </td>

                    <td>
                        {{ $material->sheet_price !== null ? number_format($material->sheet_price, 2, ',', ' ') . ' €' : '—' }}
                    </td>

                    <td>
                        @if($material->suppliers && $material->suppliers->count() > 0)
                            {{ $material->suppliers->pluck('name')->implode(', ') }}
                        @else
                            —
                        @endif
                    </td>

                    <td>
                        {{ $material->weight_g_m2 !== null ? $material->weight_g_m2 . ' g/m²' : '—' }}
                    </td>

                    <td style="text-align:center;">
                        <a href="{{ route('admin.materials.edit', $material->id) }}"
                           style="text-decoration:none; font-size:18px;"
                           title="Modifier">✏️</a>

                        <form action="{{ route('admin.materials.destroy', $material->id) }}"
                              method="POST"
                              style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    style="background:none; border:none; cursor:pointer; font-size:18px; color:#f56565; margin-left:10px;"
                                    onclick="return confirm('Supprimer cette matière ?')"
                                    title="Supprimer">🗑️</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
