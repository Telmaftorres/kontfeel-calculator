@extends('admin.layouts.app')

@section('title', 'Modifier Produit')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier Produit</h2>
    <a href="{{ route('admin.templates.show', $template->id) }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.templates.update', $template->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label>Nom du produit *</label>
            <input type="text" name="name" value="{{ old('name', $template->name) }}" required>
        </div>

        <div class="form-group">
            <label>Type de produit *</label>
            <select name="type" id="productType" required>
                <option value="simple" {{ old('type', $template->type) === 'simple' ? 'selected' : '' }}>🔹 Produit simple (vendu seul)</option>
                <option value="composed" {{ old('type', $template->type) === 'composed' ? 'selected' : '' }}>📦 Produit composé (kit)</option>
            </select>
            <small style="color: #666; display: block; margin-top: 5px;">
                Simple : Fronton, Joue, Ossature...<br>
                Composé : Présentoir complet qui contient plusieurs produits simples
            </small>
        </div>

        <div class="form-group">
            <label>Catégorie *</label>
            <select name="category_id" id="categorySelect" required>
                <option value="">-- Choisir une catégorie --</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string)old('category_id', $template->category_id) === (string)$category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- ✅ Composant uniquement --}}
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="is_component_only" id="isComponentOnly" value="1" @checked(old('is_component_only', $template->is_component_only ?? false)) style="width: auto; margin-right: 10px;">
                <span>Composant uniquement (non sélectionnable comme produit final)</span>
            </label>
            <small style="color:#666; display:block; margin-top:6px;">
                Cochez si ce produit est uniquement un composant (ex: Ceinture, Croisillon)<br>
                et ne doit pas être sélectionnable directement dans le calculateur.
            </small>
        </div>

        {{-- ✅ BLOC OPTIONS DYNAMIQUE (comme create) --}}
        <div id="optionsContainer" style="border: 1px solid #e0e0e0; padding: 20px; border-radius: 6px; margin: 20px 0; background: #f8f9fa;">
            <h3 style="margin-bottom: 15px; color: #333;">⚙️ Caractéristiques du produit</h3>
            <div id="optionsList">
                <p style="color: #999;">Sélectionnez une catégorie pour voir les options disponibles</p>
            </div>
            <small style="color:#666; display:block; margin-top:10px;">
                ⚠️ Note : ici on affiche les champs d’options “génériques”.  
                L’attache réelle en BDD (pivot) peut rester gérée dans la fiche produit si tu veux.
            </small>
        </div>

        <div class="form-group">
            <label>Matière {{ $template->type === 'composed' ? '(optionnel)' : '*' }}</label>
            <select name="material_id" {{ $template->type === 'simple' ? 'required' : '' }}>
                <option value="">-- Choisir une matière --</option>
                @foreach($materials as $material)
                    <option value="{{ $material->id }}" {{ (string)old('material_id', $template->material_id) === (string)$material->id ? 'selected' : '' }}>
                        {{ $material->name }}
                        @if($material->specification)
                            {{ $material->specification }}
                        @endif
                        @if($material->sheet_width && $material->sheet_height)
                            - {{ (int)$material->sheet_width }}×{{ (int)$material->sheet_height }}mm
                        @endif
                        @if($material->sheet_price)
                            ({{ number_format((float)$material->sheet_price, 2) }}€)
                        @endif
                    </option>
                @endforeach
            </select>
        </div>

        {{-- ✅ Dimensions (avec schéma) --}}
        <h3 style="margin: 30px 0 15px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
            📐 Dimensions
        </h3>

        <div class="form-group">
            <label>Schéma dimensionnel</label>
            <select name="dimension_schema" id="dimension_schema">
                @foreach($schemas as $schema)
                    <option value="{{ $schema }}" {{ old('dimension_schema', $template->dimension_schema ?? 'WH') === $schema ? 'selected' : '' }}>
                        {{ $schema }}
                    </option>
                @endforeach
            </select>
            <small style="color:#666; display:block; margin-top:6px;">
                WH = largeur/hauteur • HWD = hauteur/largeur/profondeur • NONE = pas de dimensions
            </small>
        </div>

        {{-- ✅ NOUVEAU : dimensions personnalisées requises --}}
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="requires_custom_dimensions" id="requiresCustomDimensions" value="1" {{ old('requires_custom_dimensions', $template->requires_custom_dimensions) ? 'checked' : '' }} style="width: auto; margin-right: 10px;">
                <span>Dimensions personnalisées requises (à saisir lors du devis)</span>
            </label>
            <small style="color:#666; display:block; margin-top:6px;">
                Cochez si ce produit nécessite des dimensions spécifiques pour chaque devis client.<br>
                Exemple : Ceinture, Podium sur mesure, etc.
            </small>
        </div>

        @php
            $dims = $template->default_dimensions ?? [];
            $w = old('dimension_width', $dims['largeur'] ?? '');
            $h = old('dimension_height', $dims['hauteur'] ?? '');
            $d = old('dimension_depth', $dims['profondeur'] ?? '');
        @endphp

        {{-- ✅ NOUVEAU : impression requise --}}
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="requires_printing" id="requiresPrinting" value="1" {{ old('requires_printing', $template->requires_printing ?? true) ? 'checked' : '' }} style="width: auto; margin-right: 10px;">
                <span>Impression requise</span>
            </label>
            <small style="color:#666; display:block; margin-top:6px;">
                Cochez si ce produit nécessite une impression.<br>
                Décochez pour les composants structurels (croisillons, renforts, entretoises, etc.).
            </small>
        </div>

        {{-- Bloc WH --}}
        <div id="dims_wh" style="display:block;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Largeur (mm)</label>
                    <input type="number" name="dimension_width" value="{{ $w }}">
                </div>

                <div class="form-group">
                    <label>Hauteur (mm)</label>
                    <input type="number" name="dimension_height" value="{{ $h }}">
                </div>
            </div>
        </div>

        {{-- Bloc HWD --}}
        <div id="dims_hwd" style="display:none;">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Hauteur (mm)</label>
                    <input type="number" name="dimension_height" value="{{ $h }}">
                </div>

                <div class="form-group">
                    <label>Largeur (mm)</label>
                    <input type="number" name="dimension_width" value="{{ $w }}">
                </div>

                <div class="form-group">
                    <label>Profondeur (mm)</label>
                    <input type="number" name="dimension_depth" value="{{ $d }}">
                </div>
            </div>
        </div>

        <h3 style="margin: 30px 0 15px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
            ✂️ Découpe (interne prod)
        </h3>

        <div style="background:#f8f9fa; padding:20px; border-radius:8px; margin-bottom:20px;">

            <div class="form-group">
                <label>Temps machine par plaque (secondes)</label>
                <input
                    type="number"
                    name="cut_time_per_sheet_seconds"
                    min="0"
                    value="{{ old('cut_time_per_sheet_seconds', $template->cut_time_per_sheet_seconds ?? '') }}"
                    placeholder="Ex: 73"
                >
                <small style="color:#666; display:block; margin-top:5px;">
                    Temps estimé par la machine pour 1 plaque (ex: 1m13 = 73s). Laisse vide si inconnu.
                </small>
            </div>

            <div class="form-group">
                <label>Calage / manipulation par plaque (minutes)</label>
                <input
                    type="number"
                    name="cut_setup_minutes_per_sheet"
                    min="0"
                    step="0.1"
                    value="{{ old('cut_setup_minutes_per_sheet', $template->cut_setup_minutes_per_sheet ?? 15) }}"
                    placeholder="Ex: 15"
                >
                <small style="color:#666; display:block; margin-top:5px;">
                    Chargement + calage + déchargement + décorticage.
                </small>
            </div>

            <div class="form-group">
                <label>Note interne (optionnel)</label>
                <input
                    type="text"
                    name="cut_time_note"
                    value="{{ old('cut_time_note', $template->cut_time_note ?? '') }}"
                    placeholder="Ex: Contours 1000 mm/s + ronds 30 mm/s"
                >
            </div>

        </div>

        <button type="submit" class="btn btn-success">✅ Enregistrer</button>
    </form>
</div>

<script>
    const options = @json($options ?? []);

    // --- ✅ OPTIONS : afficher en fonction de la catégorie
    const categorySelect = document.getElementById('categorySelect');

    function displayOptions(categoryId) {
        const container = document.getElementById('optionsList');
        if (!container) return;

        if (!categoryId) {
            container.innerHTML = '<p style="color: #999;">Sélectionnez une catégorie pour voir les options disponibles</p>';
            return;
        }

        const applicableOptions = options.filter(opt => {
            if (!opt.applicable_categories || opt.applicable_categories.length === 0) return true;
            return opt.applicable_categories.includes(categoryId);
        });

        if (applicableOptions.length === 0) {
            container.innerHTML = '<p style="color: #999;">Aucune option pour cette catégorie</p>';
            return;
        }

        container.innerHTML = '';

        applicableOptions.forEach(option => {
            const div = document.createElement('div');
            div.className = 'form-group';

            const label = document.createElement('label');
            label.textContent = option.name + (option.is_required ? ' *' : '');
            div.appendChild(label);

            let input;

            if (option.type === 'select') {
                input = document.createElement('select');
                input.name = `option_${option.id}`;
                input.required = option.is_required;

                const values = (option.values || '').split('|').filter(Boolean);
                values.forEach(val => {
                    const opt = document.createElement('option');
                    opt.value = val.trim();
                    opt.textContent = val.trim();
                    if (val.trim() === option.default_value) opt.selected = true;
                    input.appendChild(opt);
                });

            } else if (option.type === 'checkbox') {
                input = document.createElement('input');
                input.type = 'checkbox';
                input.name = `option_${option.id}`;
                input.value = '1';
                input.style.width = 'auto';
                if (option.default_value === '1' || option.default_value === 'true') input.checked = true;

            } else if (option.type === 'number') {
                input = document.createElement('input');
                input.type = 'number';
                input.name = `option_${option.id}`;
                input.value = option.default_value || '';
                input.required = option.is_required;

            } else {
                input = document.createElement('input');
                input.type = 'text';
                input.name = `option_${option.id}`;
                input.value = option.default_value || '';
                input.required = option.is_required;
            }

            div.appendChild(input);
            container.appendChild(div);
        });
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            const categoryId = parseInt(this.value);
            displayOptions(categoryId);
        });

        // ✅ au chargement : si une catégorie est déjà sélectionnée, on affiche direct
        if (categorySelect.value) {
            displayOptions(parseInt(categorySelect.value));
        }
    }

    // --- ✅ Dimensions : afficher les bons champs + gérer custom dimensions
    (function() {
        const schema = document.getElementById('dimension_schema');
        const wh = document.getElementById('dims_wh');
        const hwd = document.getElementById('dims_hwd');
        const requiresCustom = document.getElementById('requiresCustomDimensions');

        function refreshDims() {
            const v = (schema?.value || 'WH').toUpperCase();
            const isCustom = requiresCustom && requiresCustom.checked;

            if (v === 'HWD') {
                hwd.style.display = 'block';
                wh.style.display = 'none';
            } else if (v === 'NONE') {
                hwd.style.display = 'none';
                wh.style.display = 'none';
            } else {
                wh.style.display = 'block';
                hwd.style.display = 'none';
            }

            // Si dimensions personnalisées cochées → griser les champs
            if (isCustom) {
                if (wh.style.display !== 'none') {
                    wh.querySelectorAll('input').forEach(inp => {
                        inp.style.background = '#f0f0f0';
                        inp.disabled = true;
                        inp.placeholder = 'Sera saisi lors du devis';
                    });
                }
                if (hwd.style.display !== 'none') {
                    hwd.querySelectorAll('input').forEach(inp => {
                        inp.style.background = '#f0f0f0';
                        inp.disabled = true;
                        inp.placeholder = 'Sera saisi lors du devis';
                    });
                }
            } else {
                // Réactiver les champs
                wh.querySelectorAll('input').forEach(inp => {
                    inp.style.background = '';
                    inp.disabled = false;
                });
                hwd.querySelectorAll('input').forEach(inp => {
                    inp.style.background = '';
                    inp.disabled = false;
                });
            }
        }

        if (schema) {
            schema.addEventListener('change', refreshDims);
        }

        if (requiresCustom) {
            requiresCustom.addEventListener('change', refreshDims);
        }

        refreshDims();
    })();
</script>

@endsection

