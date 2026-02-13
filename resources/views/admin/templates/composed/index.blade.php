@extends('admin.layouts.app')

@section('title', 'Produits composés (kits)')

@section('content')
<div class="page-header" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
    <div>
        <h2 style="margin:0;">📦 Produits composés (kits)</h2>
        <p style="margin:6px 0 0; opacity:.75;">Kits qui contiennent plusieurs produits simples</p>
    </div>

    <div style="display:flex; gap:10px; align-items:center;">
        <a href="{{ route('admin.templates.simple') }}" class="btn" style="background:#6c757d;">Voir produits simples</a>
        <a href="{{ route('admin.templates.create') }}" class="btn">➕ Nouveau Produit</a>
    </div>
</div>

<div class="card">
    @if($templates->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">📦</div>
            <p>Aucun kit</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.templates.create') }}" class="btn">Créer le premier kit</a>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Catégorie</th>
                    <th>Matière</th>
                    <th>Dimensions</th>
                    <th style="text-align:center;">Composants</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($templates as $template)
                <tr>
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        <strong>{{ $template->name }}</strong>
                    </td>
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        {{ $template->category?->name ?? '-' }}
                    </td>
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        {{ $template->material?->name ?? '-' }}
                    </td>
                    <td style="cursor:pointer;" onclick="window.location='{{ route('admin.templates.show', $template->id) }}'">
                        @php($dims = $template->default_dimensions ?? null)
                        @if($dims && isset($dims['largeur']) && isset($dims['hauteur']))
                            {{ $dims['largeur'] }} × {{ $dims['hauteur'] }} mm
                        @else
                            -
                        @endif
                    </td>
                    <td style="text-align:center;">
                        {{ $template->components_count ?? 0 }}
                    </td>
                    <td style="text-align:center;">
                        <form action="{{ route('admin.templates.destroy', $template->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    style="background:none; border:none; cursor:pointer; font-size:18px; color:#f56565;"
                                    onclick="return confirm('Supprimer ce kit ?')"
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
