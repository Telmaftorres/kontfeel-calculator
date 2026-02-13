@extends('admin.layouts.app')

@section('title', 'Modifier référence')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier référence</h2>
    <a href="{{ route('admin.consumables.index') }}" class="btn" style="background:#6c757d;">← Retour</a>
</div>

<div class="card" style="padding:30px;">
    <form action="{{ route('admin.consumables.update', $consumable->id) }}" method="POST" autocomplete="off">
        @csrf
        @method('PUT')

        {{-- TYPE --}}
        <div class="form-group">
            <label>Type *</label>
            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="radio" name="type" value="packaging" style="width:auto;"
                           {{ old('type', $consumable->type) === 'packaging' ? 'checked' : '' }} required>
                    📦 Emballage (étui / carton)
                </label>

                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="radio" name="type" value="consumable" style="width:auto;"
                           {{ old('type', $consumable->type) === 'consumable' ? 'checked' : '' }} required>
                    🧷 Consommable (scotch / notice / étiquette…)
                </label>
            </div>
            @error('type')
                <div style="color:#dc3545; font-size:13px; margin-top:6px;">{{ $message }}</div>
            @enderror
        </div>

        {{-- NOM --}}
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" required value="{{ old('name', $consumable->name) }}">
            @error('name')
                <div style="color:#dc3545; font-size:13px; margin-top:6px;">{{ $message }}</div>
            @enderror
        </div>

        {{-- FORMAT --}}
        <div class="form-group">
            <label>Format</label>
            <input type="text" name="format" value="{{ old('format', $consumable->format) }}"
                   placeholder="Ex: 1000×610×80 / A5 / 50m…">
            @error('format')
                <div style="color:#dc3545; font-size:13px; margin-top:6px;">{{ $message }}</div>
            @enderror
        </div>

        {{-- POIDS --}}
        <div class="form-group">
            <label>Poids unitaire (g)</label>
            <input type="number" name="weight_g" min="0" step="1"
                value="{{ old('weight_g') }}"
                placeholder="Ex : 120">
            @error('weight_g')
                <div style="color:#dc3545; font-size:13px; margin-top:6px;">{{ $message }}</div>
            @enderror
        </div>

        {{-- PRIX --}}
        <div class="form-group">
            <label>Prix unitaire (achat)</label>
            <input type="number" step="0.0001" name="unit_price" value="{{ old('unit_price', $consumable->unit_price) }}">
            @error('unit_price')
                <div style="color:#dc3545; font-size:13px; margin-top:6px;">{{ $message }}</div>
            @enderror
        </div>

        {{-- FOURNISSEUR --}}
        <div class="form-group">
            <label>Fournisseur</label>

            <input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id', $consumable->supplier_id) }}">

            <input type="text" id="supplierSearch"
                   placeholder="Tape le nom du fournisseur"
                   value="">

            <div id="supplierResults"
                 style="border:1px solid #ddd; border-radius:8px; max-height:220px; overflow-y:auto; display:none; background:#fff; margin-top:6px;">
            </div>

            @error('supplier_id')
                <div style="color:#dc3545; font-size:13px; margin-top:6px;">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-success">✅ Enregistrer</button>
    </form>
</div>

<script>
const suppliers = @json($suppliers->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values());

const supplierSearch = document.getElementById('supplierSearch');
const supplierResults = document.getElementById('supplierResults');
const supplierIdInput = document.getElementById('supplier_id');

(function prefillSupplierName() {
    const sid = supplierIdInput.value;
    if (!sid) { supplierSearch.value = ""; return; }
    const s = suppliers.find(x => String(x.id) === String(sid));
    supplierSearch.value = s ? s.name : "";
})();

function escapeHtml(str) {
    return String(str || "")
        .replaceAll("&","&amp;")
        .replaceAll("<","&lt;")
        .replaceAll(">","&gt;")
        .replaceAll('"',"&quot;")
        .replaceAll("'","&#039;");
}

supplierSearch.addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    supplierIdInput.value = "";

    if (!q.length) {
        supplierResults.style.display = "none";
        supplierResults.innerHTML = "";
        return;
    }

    const filtered = suppliers
        .filter(s => s.name.toLowerCase().includes(q))
        .slice(0, 20);

    if (!filtered.length) {
        supplierResults.innerHTML = `<div style="padding:10px; color:#999;">Aucun fournisseur trouvé</div>`;
        supplierResults.style.display = "block";
        return;
    }

    supplierResults.innerHTML = filtered.map(s => `
        <div style="padding:10px; cursor:pointer; border-bottom:1px solid #f2f2f2;"
             onclick="selectSupplier(${s.id}, '${escapeHtml(s.name)}')">
            ${escapeHtml(s.name)}
        </div>
    `).join("");

    supplierResults.style.display = "block";
});

window.selectSupplier = function(id, name) {
    supplierIdInput.value = id;
    supplierSearch.value = name;
    supplierResults.style.display = "none";
};

document.addEventListener('click', function(e) {
    if (!supplierSearch.contains(e.target) && !supplierResults.contains(e.target)) {
        supplierResults.style.display = "none";
    }
});
</script>
@endsection



