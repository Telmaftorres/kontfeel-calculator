@extends('admin.layouts.app')

@section('title', 'Types d\'impression')

@section('content')
<div class="page-header">
    <h2>🖨️ Types d'impression</h2>
    <a href="{{ route('admin.print-types.create') }}" class="btn">➕ Nouveau Type</a>
</div>

<div class="card">
    @if($printTypes->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">🖨️</div>
            <p>Aucun type d'impression pour le moment</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.print-types.create') }}" class="btn">Créer le premier type</a>
            </p>
        </div>
    @else
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Spécification</th>
                <th>Mode Prod</th>
                <th>Recto/Verso</th>
                <th>Prix / m²</th>
                <th style="text-align: center; width: 80px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($printTypes as $printType)
            <tr>
                <td><strong>{{ $printType->name }}</strong></td>
                <td>{{ $printType->specification ?? '-' }}</td>
                <td>
                    @if($printType->mode_prod)
                        <span style="color: #48bb78;">✓</span>
                    @else
                        -
                    @endif
                </td>
                <td>
                    @if($printType->recto && $printType->verso)
                        Recto/Verso 
                        @if($printType->recto_verso_type)
                            ({{ ucfirst($printType->recto_verso_type) }})
                        @endif
                    @elseif($printType->recto)
                        Recto seul
                    @elseif($printType->verso)
                        Verso seul
                    @else
                        -
                    @endif
                </td>
                <td>{{ $printType->price_per_m2 ? number_format($printType->price_per_m2, 2) . '€' : '-' }}</td>
                <td style="text-align: center;">
                    <a href="{{ route('admin.print-types.edit', $printType->id) }}" style="text-decoration: none; font-size: 18px; margin-right: 10px;" title="Modifier">✏️</a>
                    <form action="{{ route('admin.print-types.destroy', $printType->id) }}" method="POST" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background: none; border: none; cursor: pointer; font-size: 18px; color: #f56565;" onclick="return confirm('Supprimer ce type ?')" title="Supprimer">🗑️</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection