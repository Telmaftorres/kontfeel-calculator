@extends('admin.layouts.app')

@section('title', 'Nouvelle Matière')

@section('content')
<div class="page-header">
    <h2>➕ Nouvelle Matière</h2>
    <a href="{{ route('admin.materials.index') }}" class="btn" style="background:#6c757d;">← Retour</a>
</div>

<div class="card" style="padding:30px;">
    <form action="{{ route('admin.materials.store') }}" method="POST">
        @csrf

        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" required
                   value="{{ old('name') }}"
                   placeholder="Ex: PVC blanc 3mm, Carton micro, Carte 300g">
        </div>

        <div class="form-group">
            <label>Spécification</label>
            <input type="text" name="specification"
                   value="{{ old('specification') }}"
                   placeholder="Détails complémentaires">
        </div>

        <h3 style="margin:30px 0 15px; color:#333; border-bottom:2px solid #667eea; padding-bottom:10px;">
            📐 Dimensions de la feuille
        </h3>

        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:15px;">
            <div class="form-group">
                <label>Largeur (mm)</label>
                <input type="number" name="sheet_width" min="0" step="1"
                       value="{{ old('sheet_width') }}"
                       placeholder="2440">
            </div>

            <div class="form-group">
                <label>Hauteur (mm)</label>
                <input type="number" name="sheet_height" min="0" step="1"
                       value="{{ old('sheet_height') }}"
                       placeholder="1220">
            </div>

            <div class="form-group">
                <label>Prix par feuille (€)</label>
                <input type="number" step="0.01" min="0" name="sheet_price"
                       value="{{ old('sheet_price') }}"
                       placeholder="42.50">
            </div>
        </div>

        <div class="form-group" style="margin-top:15px;">
            <label style="display:flex; align-items:center; gap:10px;">
                <input type="checkbox" name="double_printing" style="width:auto;"
                       {{ old('double_printing') ? 'checked' : '' }}>
                Double impression (2 plaques à la fois si ça rentre sur la machine)
            </label>
        </div>

        <div class="form-group">
            <label>Poids (g/m²)</label>
            <input type="number" name="weight_g_m2" min="0" step="1"
                   value="{{ old('weight_g_m2') }}"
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
            let selectedSuppliers = [];

            const searchInput = document.getElementById('supplierSearch');
            const resultsDiv = document.getElementById('supplierResults');
            const selectedDiv = document.getElementById('selectedSuppliers');

            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();

                if (!query) {
                    resultsDiv.style.display = 'none';
                    return;
                }

                const filtered = suppliers.filter(s =>
                    s.name.toLowerCase().startsWith(query) && !selectedSuppliers.includes(s.id)
                );

                if (filtered.length === 0) {
                    resultsDiv.innerHTML = '<div style="padding:10px; color:#999;">Aucun résultat</div>';
                    resultsDiv.style.display = 'block';
                    return;
                }

                resultsDiv.innerHTML = filtered.map(s =>
                    `<div onclick="addSupplier(${s.id}, ${JSON.stringify(s.name)})"
                          style="padding:10px; cursor:pointer; border-bottom:1px solid #f0f0f0;">
                        ${s.name}
                     </div>`
                ).join('');

                resultsDiv.style.display = 'block';
            });

            function addSupplier(id, name) {
                if (selectedSuppliers.includes(id)) return;

                selectedSuppliers.push(id);

                const badge = document.createElement('div');
                badge.style.cssText = 'background:#667eea; color:white; padding:6px 12px; border-radius:20px; display:inline-flex; align-items:center; gap:8px;';
                badge.innerHTML = `
                    ${name}
                    <span onclick="removeSupplier(${id})" style="cursor:pointer; font-weight:bold;">×</span>
                    <input type="hidden" name="suppliers[]" value="${id}">
                `;

                selectedDiv.appendChild(badge);

                searchInput.value = '';
                resultsDiv.style.display = 'none';
            }

            function removeSupplier(id) {
                selectedSuppliers = selectedSuppliers.filter(s => s !== id);
                renderSelected();
            }

            function renderSelected() {
                selectedDiv.innerHTML = '';
                selectedSuppliers.forEach(id => {
                    const supplier = suppliers.find(s => s.id === id);
                    if (!supplier) return;

                    const badge = document.createElement('div');
                    badge.style.cssText = 'background:#667eea; color:white; padding:6px 12px; border-radius:20px; display:inline-flex; align-items:center; gap:8px;';
                    badge.innerHTML = `
                        ${supplier.name}
                        <span onclick="removeSupplier(${id})" style="cursor:pointer; font-weight:bold;">×</span>
                        <input type="hidden" name="suppliers[]" value="${id}">
                    `;
                    selectedDiv.appendChild(badge);
                });
            }

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
                    resultsDiv.style.display = 'none';
                }
            });
        </script>

        <button type="submit" class="btn btn-success">✅ Créer la Matière</button>
    </form>
</div>
@endsection
