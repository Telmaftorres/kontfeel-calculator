@extends('admin.layouts.app')

@section('title', 'Nouvelle Catégorie')

@section('content')
<div class="page-header">
    <h2>➕ Nouvelle Catégorie</h2>
    <a href="{{ route('admin.categories.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.categories.store') }}" method="POST">
        @csrf
        
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" required placeholder="Ex: Totem, Stop Rayon, Présentoir...">
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3" placeholder="Description de la catégorie (optionnel)"></textarea>
        </div>
        
        <button type="submit" class="btn btn-success">✅ Créer la Catégorie</button>
    </form>
</div>
@endsection