@extends('admin.layouts.app')

@section('title', 'Nouveau Produit')

@section('content')
<div class="page-header">
    <h2>➕ Nouveau Produit</h2>
    <a href="{{ route('admin.templates.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.templates.store') }}" method="POST">
        @csrf

        <div class="form-group">
            <label>Nom du produit *</label>
            <input type="text" name="name" required placeholder="Ex: Totem Rectangle 600x1600mm" value="{{ old('name') }}">
        </div>

        <div class="form-group">
            <label>Type de produit *</label>
            <select name="type" id="productType" required>
                <option value="simple" {{ old('type', 'simple') === 'simple' ? 'selected' : '' }}>🔹 Produit simple (vendu seul)</option>
                <option value="composed" {{ old('type') === 'composed' ? 'selected' : '' }}>📦 Produit composé (kit)</option>
            </select>
            <small style="color: #666; display: block; margin-top: 5px;">
                Simple : Fronton, Joue, Ossature...<br>
                Composé : Présentoir complet qui contient plusieurs produits simples
            </small>
        </div>

        {{-- ✅ Composant uniquement (uniquement si produit simple) --}}
        <div class="form-group" id="componentOnlyGroup" style="margin-top:10px;">
            <label>Composant uniquement ?</label>
            <select name="is_component_only" id="isComponentOnly">
                <option value="0" {{ old('is_component_only', '0') === '0' ? 'selected' : '' }}>Non (vendable seul)</option>
                <option value="1" {{ old('is_component_only') === '1' ? 'selected' : '' }}>Oui (utilisable seulement comme composant)</option>
            </select>
            <small style="color:#666; display:block; margin-top:6px;">
                Exemple : une entretoise, un renfort, un croisillon… que tu ne vends jamais seul.
            </small>
        </div>

        {{-- ✅ BLOC COMPOSANTS (KIT) --}}
        <div id="componentsContainer" style="display:none; border: 1px solid #e0e0e0; padding: 20px; border-radius: 6px; margin: 20px 0; background: #f8f9fa;">
            <h3 style="margin-bottom: 15px; color: #333;">🧩 Composants du kit</h3>

            <p style="margin-top:-5px; color:#666;">
                Ajoute les produits simples qui composent ce kit.
            </p>

            <div id="componentsList"></div>

            <button type="button" class="btn" style="margin-top:10px; background:#667eea; color:#fff;" id="addComponentRowBtn">
                ➕ Ajouter un composant
            </button>

            <small style="display:block; margin-top:10px; color:#666;">
                Astuce : si tu veux imposer au moins 1 composant, c’est la validation côté controller qui gère.
            </small>
        </div>

        <div class="form-group">
            <label>Catégorie *</label>
            <select name="category_id" id="categorySelect" required>
                <option value="">-- Choisir une catégorie --</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string)old('category_id') === (string)$category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group" id="materialGroup">
            <label>Matière <span id="materialRequired">*</span></label>
            <select name="material_id" id="materialSelect">
                <option value="">-- Choisir une matière --</option>
                @foreach($materials as $material)
                    <option value="{{ $material->id }}" {{ (string)old('material_id') === (string)$material->id ? 'selected' : '' }}>
                        {{ $material->name }}
                        @if($material->specification)
                            {{ $material->specification }}
                        @endif
                        @if($material->sheet_width && $material->sheet_height)
                            - {{ (int)$material->sheet_width }}×{{ (int)$material->sheet_height }}mm
                        @endif
                    </option>
                @endforeach
            </select>
        </div>

        <!-- BLOC OPTIONS -->
        <div id="optionsContainer" style="border: 1px solid #e0e0e0; padding: 20px; border-radius: 6px; margin: 20px 0; background: #f8f9fa;">
            <h3 style="margin-bottom: 15px; color: #333;">⚙️ Caractéristiques du produit</h3>
            <div id="optionsList">
                <p style="color: #999;">Sélectionnez une catégorie pour voir les options disponibles</p>
            </div>
        </div>

        <div class="form-group">
            <label>Prix de base (optionnel)</label>
            <input type="number" step="0.01" name="base_price" placeholder="0.00" value="{{ old('base_price') }}">
            <small style="color: #666; display: block; margin-top: 5px;">Prix de départ avant personnalisation</small>
        </div>

        {{-- Choix du schéma dimensionnel --}}
        <h3 style="margin: 30px 0 15px; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
            📐 Dimensions
        </h3>

        <div class="form-group">
            <label>Schéma dimensionnel</label>
            <select name="dimension_schema" id="dimension_schema">
                @foreach($schemas as $schema)
                    <option value="{{ $schema }}" {{ old('dimension_schema', 'WH') === $schema ? 'selected' : '' }}>
                        {{ $schema }}
                    </option>
                @endforeach
            </select>
            <small style="color:#666; display:block; margin-top:6px;">
                WH = largeur/hauteur • HWD = hauteur/largeur/profondeur • NONE = pas de dimensions
            </small>
        </div>

        {{-- ✅ NOUVEAU : dimensions personnalisées requises --}}
        <div class="form-group" id="customDimensionsGroup">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="requires_custom_dimensions" id="requiresCustomDimensions" value="1" {{ old('requires_custom_dimensions') ? 'checked' : '' }} style="width: auto; margin-right: 10px;">
                <span>Dimensions personnalisées requises (à saisir lors du devis)</span>
            </label>
            <small style="color:#666; display:block; margin-top:6px;">
                Cochez si ce produit nécessite des dimensions spécifiques pour chaque devis client.<br>
                Exemple : Ceinture, Podium sur mesure, etc.
            </small>
        </div>

        {{-- impression requise --}}
        <div class="form-group">
            <label style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" name="requires_printing" id="requiresPrinting" value="1" {{ old('requires_printing', '1') === '1' ? 'checked' : '' }} style="width: auto; margin-right: 10px;">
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
                    <input type="number" name="dimension_width" placeholder="600" value="{{ old('dimension_width') }}">
                </div>

                <div class="form-group">
                    <label>Hauteur (mm)</label>
                    <input type="number" name="dimension_height" placeholder="180" value="{{ old('dimension_height') }}">
                </div>
            </div>
        </div>

        {{-- Bloc HWD --}}
        <div id="dims_hwd" style="display:none;">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Hauteur (mm)</label>
                    <input type="number" name="dimension_height" placeholder="180" value="{{ old('dimension_height') }}">
                </div>

                <div class="form-group">
                    <label>Largeur (mm)</label>
                    <input type="number" name="dimension_width" placeholder="600" value="{{ old('dimension_width') }}">
                </div>

                <div class="form-group">
                    <label>Profondeur (mm)</label>
                    <input type="number" name="dimension_depth" placeholder="100" value="{{ old('dimension_depth') }}">
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-success">✅ Créer le Produit</button>
    </form>
</div>

<script>
    const options = @json($options);
    const simpleProducts = @json($simpleProducts);

    // --- OPTIONS
    const categorySelect = document.getElementById('categorySelect');

    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            const categoryId = parseInt(this.value);
            displayOptions(categoryId);
        });

        // si une catégorie est déjà sélectionnée (old), on affiche direct les options
        if (categorySelect.value) {
            displayOptions(parseInt(categorySelect.value));
        }
    }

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

                const values = option.values.split('|');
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

    // --- ✅ COMPOSITION (kit)
    const productTypeSelect = document.getElementById('productType');
    const componentsContainer = document.getElementById('componentsContainer');
    const componentsList = document.getElementById('componentsList');
    const addComponentRowBtn = document.getElementById('addComponentRowBtn');

    function refreshComponentsVisibility() {
        if (!productTypeSelect || !componentsContainer || !componentsList) return;

        const isComposed = productTypeSelect.value === 'composed';
        componentsContainer.style.display = isComposed ? 'block' : 'none';

        if (!isComposed) {
            componentsList.innerHTML = '';
        }

        // Gérer le champ matière (optionnel pour les kits)
        const materialSelect = document.getElementById('materialSelect');
        const materialRequired = document.getElementById('materialRequired');
        
        if (materialSelect && materialRequired) {
            if (isComposed) {
                materialSelect.removeAttribute('required');
                materialRequired.textContent = '(optionnel)';
                materialRequired.style.color = '#999';
            } else {
                materialSelect.setAttribute('required', 'required');
                materialRequired.textContent = '*';
                materialRequired.style.color = '';
            }
        }
    }

    function createComponentRow() {
        const row = document.createElement('div');
        row.style.display = 'grid';
        row.style.gridTemplateColumns = '1.4fr .5fr .6fr .6fr .3fr auto';
        row.style.gap = '10px';
        row.style.alignItems = 'end';
        row.style.marginBottom = '10px';

        // 1) SELECT PRODUIT
        const selectWrap = document.createElement('div');
        selectWrap.className = 'form-group';
        const label1 = document.createElement('label');
        label1.textContent = 'Produit composant *';
        const select = document.createElement('select');
        select.name = 'component_ids[]';
        select.required = true;

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '-- Choisir un produit simple --';
        select.appendChild(placeholder);

        simpleProducts.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = p.name;
            select.appendChild(opt);
        });

        selectWrap.appendChild(label1);
        selectWrap.appendChild(select);

        // 2) QUANTITÉ
        const qtyWrap = document.createElement('div');
        qtyWrap.className = 'form-group';
        const label2 = document.createElement('label');
        label2.textContent = 'Qté *';
        const qty = document.createElement('input');
        qty.type = 'number';
        qty.min = '1';
        qty.value = '1';
        qty.name = 'component_quantities[]';
        qty.required = true;
        qtyWrap.appendChild(label2);
        qtyWrap.appendChild(qty);

        // 3) RÈGLE DIMENSIONNELLE
        const dimModeWrap = document.createElement('div');
        dimModeWrap.className = 'form-group';
        const label3 = document.createElement('label');
        label3.textContent = 'Règle dim. *';
        const dimMode = document.createElement('select');
        dimMode.name = 'component_dimension_modes[]';
        dimMode.required = true;

        const opt1 = document.createElement('option');
        opt1.value = 'inherit';
        opt1.textContent = 'Hériter';
        dimMode.appendChild(opt1);

        const opt2 = document.createElement('option');
        opt2.value = 'same';
        opt2.textContent = 'Identique';
        dimMode.appendChild(opt2);

        const opt3 = document.createElement('option');
        opt3.value = 'shrink';
        opt3.textContent = 'Réduire';
        dimMode.appendChild(opt3);

        dimModeWrap.appendChild(label3);
        dimModeWrap.appendChild(dimMode);

        // 4) RÉDUCTION (MM)
        const shrinkWrap = document.createElement('div');
        shrinkWrap.className = 'form-group';
        const label4 = document.createElement('label');
        label4.textContent = 'Réduction (mm)';
        const shrink = document.createElement('input');
        shrink.type = 'number';
        shrink.min = '0';
        shrink.value = '10';
        shrink.name = 'component_shrink_mms[]';
        shrink.placeholder = '10';
        shrink.disabled = true; // Désactivé par défaut
        shrinkWrap.appendChild(label4);
        shrinkWrap.appendChild(shrink);

        // Activer/désactiver selon le mode
        dimMode.addEventListener('change', () => {
            shrink.disabled = (dimMode.value !== 'shrink');
            if (dimMode.value !== 'shrink') {
                shrink.value = '';
            } else {
                shrink.value = '10';
            }
        });

        // 5) PRIX OVERRIDE
        const priceWrap = document.createElement('div');
        priceWrap.className = 'form-group';
        const label5 = document.createElement('label');
        label5.textContent = 'Prix override';
        const price = document.createElement('input');
        price.type = 'number';
        price.step = '0.01';
        price.min = '0';
        price.placeholder = 'optionnel';
        price.name = 'component_price_overrides[]';
        priceWrap.appendChild(label5);
        priceWrap.appendChild(price);

        // 6) BOUTON SUPPRIMER
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn';
        removeBtn.style.background = '#dc3545';
        removeBtn.style.color = '#fff';
        removeBtn.textContent = '🗑️';
        removeBtn.addEventListener('click', () => row.remove());

        row.appendChild(selectWrap);
        row.appendChild(qtyWrap);
        row.appendChild(dimModeWrap);
        row.appendChild(shrinkWrap);
        row.appendChild(priceWrap);
        row.appendChild(removeBtn);

        return row;
    }

    if (addComponentRowBtn) {
        addComponentRowBtn.addEventListener('click', () => {
            if (componentsList) componentsList.appendChild(createComponentRow());
        });
    }

    if (productTypeSelect) {
        productTypeSelect.addEventListener('change', refreshComponentsVisibility);
        refreshComponentsVisibility();

        productTypeSelect.addEventListener('change', () => {
            if (productTypeSelect.value === 'composed' && componentsList && componentsList.children.length === 0) {
                componentsList.appendChild(createComponentRow());
            }
        });
    }

    // --- ✅ Dimensions : afficher les bons champs + gérer custom dimensions
    (function() {
        const schema = document.getElementById('dimension_schema');
        const wh = document.getElementById('dims_wh');
        const hwd = document.getElementById('dims_hwd');
        const requiresCustom = document.getElementById('requiresCustomDimensions');

        function refreshDims() {
            if (!schema || !wh || !hwd) return;

            const v = (schema.value || 'WH').toUpperCase();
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
                    inp.placeholder = inp.name.includes('width') ? '600' : '180';
                });
                hwd.querySelectorAll('input').forEach(inp => {
                    inp.style.background = '';
                    inp.disabled = false;
                    inp.placeholder = inp.name.includes('depth') ? '100' : (inp.name.includes('width') ? '600' : '180');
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

    // --- ✅ Composant uniquement : masquer si kit
    (function() {
        const componentOnlyGroup = document.getElementById('componentOnlyGroup');
        const isComponentOnly = document.getElementById('isComponentOnly');

        function refreshComponentOnlyVisibility() {
            if (!productTypeSelect || !componentOnlyGroup || !isComponentOnly) return;

            const isComposed = productTypeSelect.value === 'composed';
            if (isComposed) {
                componentOnlyGroup.style.display = 'none';
                isComponentOnly.value = '0';
            } else {
                componentOnlyGroup.style.display = 'block';
            }
        }

        if (productTypeSelect) {
            productTypeSelect.addEventListener('change', refreshComponentOnlyVisibility);
            refreshComponentOnlyVisibility();
        }
    })();
</script>

@endsection
