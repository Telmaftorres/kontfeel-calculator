@extends('admin.layouts.app')

@section('title', 'Modifier Type d\'impression')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier Type d'impression</h2>
    <a href="{{ route('admin.print-types.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.print-types.update', $printType->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" value="{{ $printType->name }}" required>
        </div>
        
        <div class="form-group">
            <label>Spécification</label>
            <input type="text" name="specification" value="{{ $printType->specification }}">
        </div>
        
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="mode_prod" value="1" {{ $printType->mode_prod ? 'checked' : '' }} style="width: auto; margin-right: 8px;">
                Mode Production
            </label>
        </div>
        
        <h3 style="margin: 30px 0 15px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
            📄 Recto / Verso
        </h3>
        
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer; margin-bottom: 10px;">
                <input type="checkbox" name="recto" value="1" {{ old('recto', $printType->recto ?? true) ? 'checked' : '' }} style="width: auto; margin-right: 8px;">
                Recto
            </label>
            
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="verso" value="1" id="versoCheck" style="width: auto; margin-right: 8px;" onchange="toggleRectoVersoType()">
                Verso
            </label>
        </div>
        
        <div class="form-group" id="rectoVersoTypeField" style="display: none;">
            <label>Type Recto/Verso</label>
            <div style="display: flex; gap: 20px;">
                <label style="display: flex; align-items: center; cursor: pointer;">
                    <input type="radio" name="recto_verso_type" value="identique" style="width: auto; margin-right: 8px;">
                    Identique
                </label>
                <label style="display: flex; align-items: center; cursor: pointer;">
                    <input type="radio" name="recto_verso_type" value="différent" style="width: auto; margin-right: 8px;">
                    Différent
                </label>
            </div>
        </div>
        
        <div class="form-group">
            <label>Prix par m²</label>
            <input type="number" step="0.01" name="price_per_m2" placeholder="0.00">
        </div>
        
        <button type="submit" class="btn btn-success">✅ Créer le Type</button>
    </form>
</div>

<script>
function toggleRectoVersoType() {
    const versoChecked = document.getElementById('versoCheck').checked;
    const typeField = document.getElementById('rectoVersoTypeField');
    
    if (versoChecked) {
        typeField.style.display = 'block';
    } else {
        typeField.style.display = 'none';
    }
}
</script>

@endsection