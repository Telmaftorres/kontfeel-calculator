@extends('admin.layouts.app')

@section('title', 'Options Produits')

@section('content')
<div class="page-header">
    <h2>⚙️ Options Produits</h2>
    <a href="{{ route('admin.options.create') }}" class="btn">➕ Nouvelle Option</a>
</div>

<div class="card">
    @if($options->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">⚙️</div>
            <p>Aucune option pour le moment</p>
            <p style="margin-top: 10px;">
                <a href="{{ route('admin.options.create') }}" class="btn">Créer la première option</a>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Ordre</th>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Valeurs possibles</th>
                    <th>Valeur par défaut</th>
                    <th>Requis</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($options as $option)
                <tr>
                    <td>{{ $option->order }}</td>
                    <td><strong>{{ $option->name }}</strong></td>
                    <td>
                        @if($option->type === 'select')
                            📋 Liste
                        @elseif($option->type === 'checkbox')
                            ☑️ Case à cocher
                        @elseif($option->type === 'text')
                            📝 Texte
                        @else
                            🔢 Nombre
                        @endif
                    </td>
                    <td>{{ $option->values ?: '-' }}</td>
                    <td>{{ $option->default_value ?: '-' }}</td>
                    <td>
                        @if($option->is_required)
                            <span style="color: #f56565;">★ Oui</span>
                        @else
                            <span style="color: #999;">○ Non</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.options.edit', $option->id) }}" class="btn btn-small">✏️ Modifier</a>
                        <form action="{{ route('admin.options.destroy', $option->id) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('Supprimer cette option ?')">🗑️</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection