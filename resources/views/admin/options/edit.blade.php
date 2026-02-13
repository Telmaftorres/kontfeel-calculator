@extends('admin.layouts.app')

@section('title', 'Modifier Option')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier Option</h2>
    <a href="{{ route('admin.options.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.options.update', $option->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-group">
            <label>Nom de l'option *</label>
            <input type="text" name="name" value="{{ $option->name }}" required>
        </div>
        
        <div class="form-group">
            <label>Type *</label>
            <select name="type" id="optionType" required>
                <option value="select" {{ $option->type === 'select' ? 'selected' : '' }}>📋 Liste déroulante</option>
                <option value="checkbox" {{ $option->type === 'checkbox' ? 'selected' : '' }}>☑️ Case à cocher</option>
                <option value="text" {{ $option->type === 'text' ? 'selected' : '' }}>📝 Texte libre</option>
                <option value="number" {{ $option->type === 'number' ? 'selected' : '' }}>🔢 Nombre</option>
            </select>
        </div>
        
        <div class="form-group" id="valuesField" style="display: {{ $option->type === 'select' ? 'block' : 'none' }};">
            <label>Valeurs possibles (séparées par |)</label>
            <input type="text" name="values" value="{{ $option->values }}">
        </div>
        
        <div class="form-group">
            <label>Valeur par défaut</label>
            <input type="text" name="default_value" value="{{ $option->default_value }}">
        </div>
        
        <div class="form-group">
            <label>Ordre d'affichage</label>
            <input type="number" name="order" value="{{ $option->order }}">
        </div>
        
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="is_required" value="1" {{ $option->is_required ? 'checked' : '' }} style="width: auto; margin-right: 8px;">
                Option obligatoire
            </label>
        </div>
        
        <button type="submit" class="btn btn-success">✅ Enregistrer</button>
    </form>
</div>

<script>
    document.getElementById('optionType').addEventListener('change', function() {
        const valuesField = document.getElementById('valuesField');
        if (this.value === 'select') {
            valuesField.style.display = 'block';
        } else {
            valuesField.style.display = 'none';
        }
    });
</script>
@endsection