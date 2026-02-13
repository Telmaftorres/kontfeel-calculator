@extends('admin.layouts.app')

@section('title', 'Nouvelle Option')

@section('content')
<div class="page-header">
    <h2>➕ Nouvelle Option Produit</h2>
    <a href="{{ route('admin.options.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.options.store') }}" method="POST" id="optionForm">
        @csrf
        
        <div class="form-group">
            <label>Nom de l'option *</label>
            <input type="text" name="name" required placeholder="Ex: Épaisseur, Couleur, Classement M1">
        </div>
        
        <div class="form-group">
            <label>Type *</label>
            <select name="type" id="optionType" required>
                <option value="">-- Choisir --</option>
                <option value="select">📋 Liste déroulante (select)</option>
                <option value="checkbox">☑️ Case à cocher (checkbox)</option>
                <option value="text">📝 Texte libre</option>
                <option value="number">🔢 Nombre</option>
            </select>
        </div>
        
        <!-- Valeurs multiples (pour select) -->
        <div class="form-group" id="valuesField" style="display: none;">
            <label>Valeurs possibles *</label>
            <div id="valuesList" style="margin-bottom: 10px;">
                <!-- Les valeurs seront ajoutées ici -->
            </div>
            <button type="button" onclick="addValue()" class="btn btn-small" style="background: #48bb78;">+ Ajouter une valeur</button>
            <input type="hidden" name="values" id="valuesInput">
            <input type="hidden" name="default_value" id="defaultValueInput">
        </div>
        
        <!-- Catégories applicables -->
        <div class="form-group">
            <label>Applicable aux catégories</label>
            <div style="border: 1px solid #ddd; padding: 15px; border-radius: 6px; max-height: 200px; overflow-y: auto;">
                <label style="display: flex; align-items: center; margin-bottom: 10px; cursor: pointer;">
                    <input type="checkbox" id="allCategories" checked style="width: auto; margin-right: 8px;" onchange="toggleAllCategories(this)">
                    <strong>Toutes les catégories</strong>
                </label>
                <hr style="margin: 10px 0;">
                @foreach($categories as $category)
                    <label style="display: flex; align-items: center; margin-bottom: 8px; cursor: pointer;">
                        <input type="checkbox" name="applicable_categories[]" value="{{ $category->id }}" class="category-checkbox" style="width: auto; margin-right: 8px;">
                        {{ $category->name }}
                    </label>
                @endforeach
            </div>
            <small style="color: #666; display: block; margin-top: 5px;">
                Si aucune catégorie n'est cochée, l'option s'appliquera à toutes
            </small>
        </div>
        
        <div class="form-group">
            <label>Ordre d'affichage</label>
            <input type="number" name="order" value="0">
        </div>
        
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="is_required" value="1" style="width: auto; margin-right: 8px;">
                Option obligatoire
            </label>
        </div>
        
        <button type="submit" class="btn btn-success">✅ Créer l'Option</button>
    </form>
</div>

<script>
let values = [];
let defaultValueIndex = null;

document.getElementById('optionType').addEventListener('change', function() {
    const valuesField = document.getElementById('valuesField');
    if (this.value === 'select') {
        valuesField.style.display = 'block';
    } else {
        valuesField.style.display = 'none';
    }
});

function addValue() {
    const value = prompt('Entrez une valeur :');
    if (value && value.trim()) {
        values.push(value.trim());
        renderValues();
    }
}

function removeValue(index) {
    values.splice(index, 1);
    if (defaultValueIndex === index) {
        defaultValueIndex = null;
    } else if (defaultValueIndex > index) {
        defaultValueIndex--;
    }
    renderValues();
}

function setDefault(index) {
    defaultValueIndex = index;
    renderValues();
}

function renderValues() {
    const container = document.getElementById('valuesList');
    container.innerHTML = '';
    
    values.forEach((val, index) => {
        const div = document.createElement('div');
        div.style.cssText = 'display: flex; align-items: center; gap: 10px; margin-bottom: 8px; padding: 8px; background: #f8f9fa; border-radius: 4px;';
        
        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'default_radio';
        radio.checked = defaultValueIndex === index;
        radio.style.width = 'auto';
        radio.onclick = () => setDefault(index);
        
        const label = document.createElement('span');
        label.textContent = val;
        label.style.flex = '1';
        
        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.textContent = '🗑️';
        deleteBtn.className = 'btn btn-danger btn-small';
        deleteBtn.onclick = () => removeValue(index);
        
        div.appendChild(radio);
        div.appendChild(label);
        div.appendChild(deleteBtn);
        container.appendChild(div);
    });
    
    // Mettre à jour les inputs cachés
    document.getElementById('valuesInput').value = values.join('|');
    document.getElementById('defaultValueInput').value = defaultValueIndex !== null ? values[defaultValueIndex] : '';
}

function toggleAllCategories(checkbox) {
    const checkboxes = document.querySelectorAll('.category-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = false;
        cb.disabled = checkbox.checked;
    });
}

// Désactiver "Toutes les catégories" si on coche une catégorie spécifique
document.querySelectorAll('.category-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const allCategoriesCheckbox = document.getElementById('allCategories');
        const anyChecked = Array.from(document.querySelectorAll('.category-checkbox')).some(cb => cb.checked);
        allCategoriesCheckbox.checked = !anyChecked;
    });
});
</script>
@endsection