@extends('admin.layouts.app')

@section('title', 'Modifier Matière')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier Matière</h2>
    <a href="{{ route('admin.materials.index') }}" class="btn" style="background:#6c757d;">← Retour</a>
</div>

<div class="card" style="padding:30px;">
    <form action="{{ route('admin.materials.update', $material->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" value="{{ old('name', $material->name) }}" required>
        </div>

        <div class="form-group">
            <label>Spécification</label>
            <input type="text" name="specification" value="{{ old('specification', $material->specification) }}">
        </div>

        <h3 style="margin:30px 0 15px; color:#333; border-bottom:2px solid #667eea; padding-bottom:10px;">
            📐 Dimensions de la feuille
        </h3>

        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:15px;">
            <div class="form-group">
                <label>Largeur (mm)</label>
                <input type="number" name="sheet_width" min="0" step="1"
                       value="{{ old('sheet_width', $material->sheet_width) }}">
            </div>

            <div class="form-group">
                <label>Hauteur (mm)</label>
                <input type="number" name="sheet_height" min="0" step="1"
                       value="{{ old('sheet_height', $material->sheet_height) }}">
            </div>

            <div class="form-group">
                <label>Prix par feuille (€)</label>
                <input type="number" step="0.01" min="0" name="sheet_price"
                       value="{{ old('sheet_price', $material->sheet_price) }}">
            </div>
        </div>

        <div class="form-group" style="margin-top:15px;">
            <label style="display:flex; align-items:center; gap:10px;">
                <input type="checkbox" name="double_printing" style="width:auto;"
                       {{ old('double_printing', $material->double_printing) ? 'checked' : '' }}>
                Double impression (2 plaques à la fois si ça rentre sur la machine)
            </label>
        </div>

        <div class="form-group">
            <label>Poids (g/m²)</label>
            <input type="number" name="weight_g_m2" min="0" step="1"
                   value="{{ old('weight_g_m2', $material->weight_g_m2) }}"
                   placeholder="Ex : 870">
            <small style="color:#666; display:block; margin-top:5px;">
                Grammage en g/m² (utilisé pour calculer le poids transport via la surface).
            </small>
        </div>

        <h3 style="margin:30px 0 15px; color:#333; border-bottom:2px solid #667eea; padding-bottom:10px;">
            🏭 Fournisseurs
        </h3>

        <div class="form-group">
            <label>Rechercher un fournisseur</label>
            <input type="text" id="supplierSearch" placeholder="Tapez pour rechercher..." autocomplete="off">

            <div id="supplierResults"
                 style="border:1px solid #ddd; border-radius:6px; max-height:200px; overflow-y:auto; display:none; background:white; position:relative; z-index:10;">
            </div>

            <div id="selectedSuppliers" style="margin-top:15px; display:flex; flex-wrap:wrap; gap:8px;"></div>
        </div>

        <script>
        const suppliers = @json($suppliers);

        // Force en nombres (évite le bug "includes" string vs number)
        let selectedSuppliers = (@json($material->suppliers->pluck('id')->values()) || []).map(Number);

        const searchInput = document.getElementById('supplierSearch');
        const resultsDiv = document.getElementById('supplierResults');
        const selectedDiv = document.getElementById('selectedSuppliers');

        // ---------- Helpers ----------
        function hideResults() {
            resultsDiv.style.display = 'none';
        }

        function showResults() {
            resultsDiv.style.display = 'block';
        }

        function clearResults() {
            resultsDiv.innerHTML = '';
        }

        function renderSelected() {
            selectedDiv.innerHTML = '';

            selectedSuppliers.forEach((id) => {
                const supplier = suppliers.find(s => Number(s.id) === Number(id));
                if (!supplier) return;

                const badge = document.createElement('div');
                badge.style.cssText =
                    'background:#667eea; color:white; padding:6px 12px; border-radius:20px; display:inline-flex; align-items:center; gap:8px;';

                const close = document.createElement('span');
                close.textContent = '×';
                close.style.cssText = 'cursor:pointer; font-weight:bold;';
                close.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    removeSupplier(id);
                });

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'suppliers[]';
                hidden.value = String(id);

                badge.append(document.createTextNode(supplier.name), close, hidden);
                selectedDiv.appendChild(badge);
            });
        }

        function addSupplier(id) {
            id = Number(id);
            if (selectedSuppliers.includes(id)) return;

            selectedSuppliers.push(id);
            renderSelected();

            searchInput.value = '';
            hideResults();
        }

        function removeSupplier(id) {
            id = Number(id);
            selectedSuppliers = selectedSuppliers.filter(x => Number(x) !== id);
            renderSelected();
        }

        // ---------- Initial ----------
        renderSelected();

        // ---------- Search ----------
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();

            if (!query) {
                hideResults();
                return;
            }

            const filtered = suppliers.filter(s => {
                const sid = Number(s.id);
                return s.name.toLowerCase().startsWith(query) && !selectedSuppliers.includes(sid);
            });

            clearResults();

            if (filtered.length === 0) {
                resultsDiv.innerHTML = '<div style="padding:10px; color:#999;">Aucun résultat</div>';
                showResults();
                return;
            }

            filtered.forEach(s => {
                const item = document.createElement('div');
                item.textContent = s.name;
                item.style.cssText = 'padding:10px; cursor:pointer; border-bottom:1px solid #f0f0f0;';

                // IMPORTANT: mousedown pour éviter le blur + click outside
                item.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    addSupplier(s.id);
                });

                resultsDiv.appendChild(item);
            });

            showResults();
        });

        // ---------- Click outside ----------
        document.addEventListener('mousedown', function(e) {
            if (
                !searchInput.contains(e.target) &&
                !resultsDiv.contains(e.target) &&
                !selectedDiv.contains(e.target)
            ) {
                hideResults();
            }
        });
    </script>

        <button type="submit" class="btn btn-success">✅ Enregistrer</button>
    </form>
</div>
@endsection
