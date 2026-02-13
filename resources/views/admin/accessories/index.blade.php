@extends('admin.layouts.app')

@section('title', 'Accessoires')

@section('content')
<div class="page-header">
    <h2>🔩 Accessoires</h2>
    <a href="{{ route('admin.accessories.create') }}" class="btn">➕ Nouvel Accessoire</a>
</div>

<div class="card">
    @if($accessories->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">🔩</div>
            <p>Aucun accessoire pour le moment</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.accessories.create') }}" class="btn">Créer le premier accessoire</a>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th>Prix</th>
                    <th>Fournisseur</th>
                    <th>Poids</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($accessories as $accessory)
                <tr>
                    <td><strong>{{ $accessory->name }}</strong></td>
                    <td>{{ $accessory->description }}</td>
                    <td>{{ $accessory->price ? number_format($accessory->price, 2) . '€' : '-' }}</td>
                    <td>{{ $accessory->supplier?->name ?? '-' }}</td>
                    <td>{{ $accessory->weight_g !== null ? $accessory->weight_g . ' g' : '—' }}</td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.accessories.edit', $accessory->id) }}" class="btn btn-small">✏️ Modifier</a>
                        <form action="{{ route('admin.accessories.destroy', $accessory->id) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('Supprimer cet accessoire ?')">🗑️</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection