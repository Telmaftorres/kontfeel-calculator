@extends('admin.layouts.app')

@section('title', $category->name)

@section('content')
<div class="page-header">
    <div>
        <h2>📋 {{ $category->name }}</h2>
        @if($category->description)
            <p style="color: #666; margin-top: 5px;">{{ $category->description }}</p>
        @endif
    </div>
    <div style="display: flex; gap: 10px;">
        <a href="{{ route('admin.templates.create') }}?category={{ $category->id }}" class="btn" style="background: #48bb78;">➕ Nouveau produit</a>
        <a href="{{ route('admin.categories.edit', $category->id) }}" class="btn">✏️ Modifier</a>
        <a href="{{ route('admin.categories.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
    </div>
</div>

<div class="card">
    @if($category->productTemplates->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">📦</div>
            <p>Aucun produit dans cette catégorie</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.templates.create') }}?category={{ $category->id }}" class="btn">Créer le premier produit</a>
            </p>
        </div>
    @else
        <div style="padding: 20px; border-bottom: 1px solid #e0e0e0;">
            <h3>📦 Produits ({{ $category->productTemplates->count() }})</h3>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Matière</th>
                    <th>Dimensions</th>
                    <th>Prix de base</th>
                </tr>
            </thead>
            <tbody>
                @foreach($category->productTemplates as $product)
                <tr style="cursor: pointer;" onclick="window.location='{{ route('admin.templates.show', $product->id) }}'">
                    <td><strong>{{ $product->name }}</strong></td>
                    <td>{{ $product->material?->name ?? '-' }}</td>
                    <td>
                        @if($product->default_dimensions)
                            @if(isset($product->default_dimensions['largeur']) && isset($product->default_dimensions['hauteur']))
                                {{ $product->default_dimensions['largeur'] }} × {{ $product->default_dimensions['hauteur'] }} mm
                            @else
                                -
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $product->base_price ? number_format($product->base_price, 2) . '€' : '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@endsection