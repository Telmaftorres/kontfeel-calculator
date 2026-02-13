@extends('admin.layouts.app')

@section('title', 'Fournisseurs')

@section('content')
<div class="page-header">
    <h2>🏭 Fournisseurs</h2>
    <a href="{{ route('admin.suppliers.create') }}" class="btn">➕ Nouveau Fournisseur</a>
</div>

<div class="card">
    @if($suppliers->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">🏭</div>
            <p>Aucun fournisseur pour le moment</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.suppliers.create') }}" class="btn">Créer le premier fournisseur</a>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th style="text-align: center; width: 80px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($suppliers as $supplier)
                <tr>
                    <td><strong>{{ $supplier->name }}</strong></td>
                    <td style="text-align: center;">
                        <a href="{{ route('admin.suppliers.edit', $supplier->id) }}" style="text-decoration: none; font-size: 18px; margin-right: 10px;" title="Modifier">✏️</a>
                        <form action="{{ route('admin.suppliers.destroy', $supplier->id) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="background: none; border: none; cursor: pointer; font-size: 18px; color: #f56565;" onclick="return confirm('Supprimer ce fournisseur ?')" title="Supprimer">🗑️</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@endsection