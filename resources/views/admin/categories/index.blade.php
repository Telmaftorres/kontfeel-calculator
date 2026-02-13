@extends('admin.layouts.app')

@section('title', 'Catégories')

@section('content')
<div class="page-header">
    <h2>📋 Catégories de Produits</h2>
    <a href="{{ route('admin.categories.create') }}" class="btn">➕ Nouvelle Catégorie</a>
</div>

<div class="card">
    @if($categories->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">📋</div>
            <p>Aucune catégorie pour le moment</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.categories.create') }}" class="btn">Créer la première catégorie</a>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($categories as $category)
            <tr>
                <td style="cursor: pointer;" onclick="window.location='{{ route('admin.categories.show', $category->id) }}'">
                    <strong>{{ $category->name }}</strong>
                </td>
                <td style="cursor: pointer;" onclick="window.location='{{ route('admin.categories.show', $category->id) }}'">
                    {{ $category->description }}
                </td>
                <td style="text-align: center;">
                    <a href="{{ route('admin.categories.edit', $category->id) }}" style="text-decoration: none; font-size: 18px; margin-right: 10px;" title="Modifier">✏️</a>
                    <form action="{{ route('admin.categories.destroy', $category->id) }}" method="POST" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background: none; border: none; cursor: pointer; font-size: 18px; color: #f56565;" onclick="return confirm('Supprimer cette catégorie ?')" title="Supprimer">🗑️</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
        </table>
    @endif
</div>
@endsection