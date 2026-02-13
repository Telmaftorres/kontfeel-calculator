@extends('admin.layouts.app')

@section('title', 'Modifier Catégorie')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier Catégorie</h2>
    <a href="{{ route('admin.categories.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.categories.update', $category->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" value="{{ $category->name }}" required>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3">{{ $category->description }}</textarea>
        </div>
        
        <button type="submit" class="btn btn-success">✅ Enregistrer</button>
    </form>
</div>
@endsection
