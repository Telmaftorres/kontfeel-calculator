@extends('admin.layouts.app')

@section('title', 'Produits')

@section('content')
<div class="page-header">
    <h2>📦 Catalogue Produits</h2>
    <a href="{{ route('admin.templates.create') }}" class="btn">➕ Nouveau Produit</a>
</div>

<div class="card">
    @if($templates->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">📦</div>
            <p>Aucun produit dans le catalogue</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.templates.create') }}" class="btn">Créer le premier produit</a>
            </p>
        </div>
    @else

    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Type</th>
                <th>Schéma</th>
                <th>Catégorie</th>
                <th>Matière</th>
                <th>Dimensions</th>
                <th>Composants</th>
                <th style="width: 50px;"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($templates as $template)
                @php
                    $dims = $template->default_dimensions ?? [];
                    $hasWH = isset($dims['largeur']) && isset($dims['hauteur']);
                    $hasHWD = isset($dims['largeur']) && isset($dims['hauteur']) && isset($dims['profondeur']);
                @endphp

                <tr>
                    {{-- NOM --}}
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        <strong>{{ $template->name }}</strong>
                    </td>

                    {{-- TYPE --}}
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        @if($template->type === 'simple')
                            <span style="color:green;font-weight:700;">Simple</span>
                        @else
                            <span style="color:#667eea;font-weight:700;">Kit</span>
                        @endif
                    </td>

                    {{-- SCHÉMA DIMENSIONNEL --}}
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        <span style="font-weight:600;">
                            {{ $template->dimension_schema ?? 'WH' }}
                        </span>
                    </td>

                    {{-- CATÉGORIE --}}
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        {{ $template->category?->name ?? '-' }}
                    </td>

                    {{-- MATIÈRE --}}
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        {{ $template->material?->name ?? '-' }}
                    </td>

                    {{-- DIMENSIONS --}}
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        @if($hasHWD)
                            {{ $dims['largeur'] }} × {{ $dims['hauteur'] }} × {{ $dims['profondeur'] }} mm
                        @elseif($hasWH)
                            {{ $dims['largeur'] }} × {{ $dims['hauteur'] }} mm
                        @else
                            -
                        @endif
                    </td>

                    {{-- COMPOSANTS --}}
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        @if($template->type === 'composed')
                            <span style="font-weight:700;">
                                {{ $template->components()->count() }}
                            </span>
                        @else
                            -
                        @endif
                    </td>

                    {{-- ACTIONS --}}
                    <td style="text-align:center;">
                        <form action="{{ route('admin.templates.destroy', $template->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                style="background:none;border:none;cursor:pointer;font-size:18px;color:#f56565;"
                                onclick="return confirm('Supprimer ce produit ?')"
                                title="Supprimer">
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
