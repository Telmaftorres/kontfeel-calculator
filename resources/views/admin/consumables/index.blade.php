@extends('admin.layouts.app')

@section('title', 'Conditionnement')

@section('content')
<div class="page-header">
    <h2>📦 Conditionnement</h2>
    <a href="{{ route('admin.consumables.create') }}" class="btn">➕ Nouvelle référence</a>
</div>

<div class="card">
    @if($consumables->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">📦</div>
            <p>Aucune référence pour le moment</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.consumables.create') }}" class="btn">Créer la première référence</a>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Format</th>
                    <th>Poids</th>
                    <th>Prix unitaire</th>
                    <th>Fournisseur</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($consumables as $c)
                <tr>
                    <td><strong>{{ $c->name }}</strong></td>
                    <td>{{ $c->format ?: '-' }}</td>
                    <td>{{ $c->weight_g !== null ? $c->weight_g . ' g' : '-' }}</td>
                    <td>{{ number_format((float)$c->unit_price, 4) }} €</td>
                    <td>{{ optional($c->supplier)->name ?? '-' }}</td>
                    <td style="text-align:right;">
                        <a href="{{ route('admin.consumables.edit', $c->id) }}" class="btn btn-small">✏️ Modifier</a>
                        <form action="{{ route('admin.consumables.destroy', $c->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="btn btn-danger btn-small"
                                    onclick="return confirm('Supprimer cette référence ?')">
                                🗑️
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection


