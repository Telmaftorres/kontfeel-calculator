@extends('admin.layouts.app')

@section('title', 'Nouveau Devis')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="page-header">
    <h2>📋 Nouveau Devis</h2>
    <a href="{{ route('calculator.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-top:16px;">

    {{-- COLONNE GAUCHE : AJOUT PRODUIT --}}
    <div class="card" style="padding:30px;">
        <h3 style="margin-top:0;">1️⃣ Ajouter des produits</h3>

        <div class="form-group">
            <label>Type de produit</label>
            <input type="text" id="categorySearch" placeholder="Tapez pour rechercher une catégorie (ex: Fronton, Joue...)" autocomplete="off">
            <div id="categoryResults" style="border: 1px solid #ddd; border-radius: 6px; max-height: 200px; overflow-y: auto; display: none; background: white; margin-top: 5px;"></div>
        </div>

        <div id="productSelection" style="display:none;">
            <div class="form-group">
                <label>Produit</label>
                <select id="productSelect" style="width:100%;" onchange="onProductChange()">
                    <option value="">-- Choisir un produit --</option>
                </select>
            </div>

            <div class="form-group">
                <label>Quantité</label>
                <input type="number" id="productQty" min="1" step="1" value="1">
            </div>

            {{-- ACCESSOIRES PREVIEW / EDIT --}}
            <div id="accessoriesBlock" style="display:none; margin-top:16px; padding:14px; border:1px solid rgba(0,0,0,.08); border-radius:12px; background:#fafafa;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <div style="font-weight:900;">🧷 Accessoires</div>
                </div>

                <div id="prefillHint" style="margin-top:6px; font-size:12px; color:#666; display:none;">
                    Accessoires pré-remplis depuis la base pour ce produit.
                </div>

                <div id="accessoriesList" style="margin-top:10px;"></div>

                {{-- Ajout accessoire (autocomplete) --}}
                <div style="margin-top:12px; display:grid; grid-template-columns: 2fr 1fr; gap:10px; align-items:center;">
                    <div class="form-group" style="margin:0; position:relative;">
                        <label>Ajouter un accessoire</label>
                        <input
                            type="text"
                            id="accessorySearch"
                            placeholder="Tape pour rechercher un accessoire (ex: Broche, Velcro...)"
                            autocomplete="off"
                            style="height:42px;"
                        >
                        <div id="accessoryResults"
                            style="position:absolute; left:0; right:0; top:72px; z-index:50;
                                    border: 1px solid #ddd; border-radius: 6px; max-height: 220px;
                                    overflow-y: auto; display: none; background: white;">
                        </div>
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label>Quantité</label>
                        <input type="number" id="accessoryQty" min="1" step="1" value="1" style="height:42px;">
                    </div>
                </div>

                <button type="button"
                        class="btn btn-sm"
                        style="background:#667eea; color:#fff; width:100%; margin-top:10px; height:42px;"
                        onclick="addSelectedAccessoryToCurrent()">
                    ➕ Ajouter l’accessoire
                </button>
            </div>

            <button type="button" class="btn btn-success" style="width:100%; margin-top:16px;" onclick="addItemToQuote()">
                ➕ Ajouter au devis
            </button>

            <div style="margin-top:10px; font-size:12px; color:#777;">
                Exemple : 504 frontons + 1008 joues + 800 joues (autre modèle).
            </div>
        </div>
    </div>

    {{-- COLONNE DROITE : LISTE PRODUITS --}}
    <div class="card" style="padding:30px;">
        <h3 style="margin-top:0;">2️⃣ Produits du devis</h3>

        <div id="emptyState" style="text-align:center; padding:30px; color:#999;">
            <div style="font-size:42px; margin-bottom:10px;">📦</div>
            <p>Ajoute au moins un produit pour commencer.</p>
        </div>

        <div id="itemsList" style="display:none;"></div>

        <hr style="margin:18px 0;">

        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
            <div style="line-height:1.4;">
                <div style="font-size:13px; color:#666;">Total PLV (somme des quantités)</div>
                <div style="font-size:22px; font-weight:900;" id="totalPlv">0</div>
            </div>

            <button class="btn btn-success" onclick="continueToPrepress()">
                Continuer vers étude technique →
            </button>
        </div>
    </div>
</div>

{{-- ✅ POPUP DIMENSIONS PERSONNALISÉES --}}
<div id="customDimensionsModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 9999; align-items: center; justify-content: center; padding: 20px; overflow-y: auto;">
    <div style="background: white; border-radius: 12px; max-width: 700px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        
        {{-- Header --}}
        <div style="padding: 25px; border-bottom: 2px solid #667eea; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px 12px 0 0;">
            <h3 style="margin: 0; font-size: 20px;" id="modalProductTitle">Configuration des dimensions</h3>
        </div>

        {{-- Body --}}
        <div style="padding: 25px;" id="modalDimensionsBody">
            <!-- Contenu dynamique généré par JS -->
        </div>

        {{-- Footer --}}
        <div style="padding: 20px 25px; border-top: 1px solid #e0e0e0; display: flex; gap: 10px; justify-content: flex-end; background: #f8f9fa; border-radius: 0 0 12px 12px;">
            <button type="button" onclick="closeCustomDimensionsModal()" class="btn" style="background: #6c757d;">
                Annuler
            </button>
            <button type="button" onclick="validateAndAddCustomDimensions()" class="btn btn-success">
                ✅ Ajouter au devis
            </button>
        </div>

    </div>
</div>
<script>
// ✅ CRITIQUE : TOUJOURS vider sessionStorage en arrivant sur create
// Sinon on peut avoir des données d'anciens devis qui traînent
const quoteId = @json(session('quote_id'));

// Si on n'a PAS de quote_id OU si c'est une nouvelle visite de la page
if (!quoteId || !sessionStorage.getItem('last_quote_id') || sessionStorage.getItem('last_quote_id') !== String(quoteId)) {
    console.log('🗑️ Nettoyage sessionStorage (nouveau devis ou changement de devis)');
    sessionStorage.clear();
    
    if (quoteId) {
        sessionStorage.setItem('last_quote_id', String(quoteId));
    }
}

/* =========================
   DATA SERVEUR
========================= */
const categories = @json($categories);
const allAccessories = @json($allAccessories ?? []); // [{id,name,price},...]
console.log("allAccessories:", allAccessories);
console.log("count:", Array.isArray(allAccessories) ? allAccessories.length : "NOT ARRAY");


/* =========================
   STATE
========================= */
let selectedCategory = null;
let products = []; // produits chargés via API (avec accessories potentiels)
// ✅ On ne charge PLUS automatiquement depuis sessionStorage
// On va attendre de charger depuis la BDD si un quote_id existe en session Laravel
let quoteDraft = { items: [], createdAt: new Date().toISOString() };

// Accessoires en cours de configuration (avant ajout au devis)
let currentAccessories = []; // [{id,name,unit_price,qty}]

// autocomplete accessoires
let selectedAccessory = null; // {id,name,unit_price}

/* =========================
   DOM
========================= */
const searchInput = document.getElementById('categorySearch');
const resultsDiv = document.getElementById('categoryResults');
const productSelectionDiv = document.getElementById('productSelection');
const productSelect = document.getElementById('productSelect');
const qtyInput = document.getElementById('productQty');

const accessoriesBlock = document.getElementById('accessoriesBlock');
const accessoriesList = document.getElementById('accessoriesList');
const prefillHint = document.getElementById('prefillHint');

const accessorySearch = document.getElementById('accessorySearch');
const accessoryResults = document.getElementById('accessoryResults');
const accessoryQty = document.getElementById('accessoryQty');

/* =========================
   UTILS
========================= */
function saveDraft() {
    sessionStorage.setItem("quoteDraft", JSON.stringify(quoteDraft));
}
function loadDraft() {
    const raw = sessionStorage.getItem("quoteDraft");
    if (!raw) return null;
    try { return JSON.parse(raw); } catch(e) { return null; }
}
function calcTotalPlv() {
    return quoteDraft.items.reduce((sum, it) => sum + Number(it.quantity || 0), 0);
}
function escapeHtml(str) {
    return String(str || "")
        .replaceAll("&","&amp;")
        .replaceAll("<","&lt;")
        .replaceAll(">","&gt;")
        .replaceAll('"',"&quot;")
        .replaceAll("'","&#039;");
}
function formatEuro(n) {
    const x = Number(n || 0);
    return x.toFixed(2) + " €";
}

/* =========================
   ACCESSOIRES - PREFILL + RENDER
========================= */
function setCurrentAccessoriesFromProduct(product) {
    currentAccessories = [];

    const src = product?.accessories || product?.potential_accessories || [];
    if (Array.isArray(src) && src.length) {
        src.forEach(a => {
            currentAccessories.push({
                id: Number(a.id),
                name: a.name,
                unit_price: Number(a.unit_price ?? a.price ?? 0),
                qty: Number(a.qty ?? 1)
            });
        });
        prefillHint.style.display = 'block';
    } else {
        prefillHint.style.display = 'none';
    }

    accessoriesBlock.style.display = 'block';
    renderCurrentAccessories();
}

function renderCurrentAccessories() {
    if (!currentAccessories.length) {
        accessoriesList.innerHTML = `
            <div style="padding:10px; border:1px dashed rgba(0,0,0,.15); border-radius:10px; color:#777; font-size:13px;">
                Aucun accessoire sélectionné pour l’instant.
            </div>
        `;
        return;
    }

    accessoriesList.innerHTML = currentAccessories.map((a, idx) => `
        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px; background:#fff; border:1px solid rgba(0,0,0,.08); border-radius:10px; margin-bottom:8px;">
            <div style="min-width:0;">
                <div style="font-weight:800; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(a.name)}</div>
                <div style="font-size:12px; color:#666;">
                    ${formatEuro(a.unit_price)} / unité
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:8px;">
                <input type="number"
                       min="1"
                       step="1"
                       value="${Number(a.qty || 1)}"
                       oninput="updateAccessoryQty(${idx}, this.value)"
                       style="width:110px; padding:8px; border-radius:8px; border:1px solid rgba(0,0,0,.15);">
                <button type="button" class="btn btn-sm" style="background:#dc3545; color:#fff;" onclick="removeAccessoryFromCurrent(${idx})">✕</button>
            </div>
        </div>
    `).join('');
}

function updateAccessoryQty(index, value) {
    const q = parseInt(value, 10);
    currentAccessories[index].qty = (!q || q < 1) ? 1 : q;
}

function removeAccessoryFromCurrent(index) {
    currentAccessories.splice(index, 1);
    renderCurrentAccessories();
}

/* =========================
   ACCESSOIRES - AUTOCOMPLETE
========================= */
function showAccessoryResults(list) {
    if (!list.length) {
        accessoryResults.innerHTML = '<div style="padding:10px; color:#999;">Aucun résultat</div>';
        accessoryResults.style.display = 'block';
        return;
    }

    accessoryResults.innerHTML = list.map(a => {
        const price = Number(a.price ?? a.unit_price ?? 0);
        const safeName = String(a.name).replaceAll("'", "\\'");
        return `
            <div
                onclick="selectAccessory(${a.id}, '${safeName}', ${price})"
                style="padding:10px; cursor:pointer; border-bottom:1px solid #f0f0f0;">
                ${escapeHtml(a.name)} <span style="color:#666;">(${formatEuro(price)})</span>
            </div>
        `;
    }).join('');

    accessoryResults.style.display = 'block';
}

function selectAccessory(id, name, price) {
    selectedAccessory = { id: Number(id), name, unit_price: Number(price || 0) };
    accessorySearch.value = name;
    accessoryResults.style.display = 'none';
}

accessorySearch.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    selectedAccessory = null;

    if (!q.length) {
        accessoryResults.style.display = 'none';
        return;
    }

    const filtered = (allAccessories || [])
        .filter(a => String(a.name || '').toLowerCase().includes(q))
        .slice(0, 30);

    showAccessoryResults(filtered);
});

function addSelectedAccessoryToCurrent() {
    if (!selectedAccessory?.id) {
        alert("Choisis un accessoire dans la liste de suggestions.");
        return;
    }

    const q = parseInt(accessoryQty.value, 10);
    if (!q || q < 1) {
        alert("Quantité accessoire invalide.");
        return;
    }

    const existing = currentAccessories.find(x => String(x.id) === String(selectedAccessory.id));
    if (existing) {
        existing.qty += q;
    } else {
        currentAccessories.push({
            id: selectedAccessory.id,
            name: selectedAccessory.name,
            unit_price: Number(selectedAccessory.unit_price || 0),
            qty: q
        });
    }

    // reset UI
    accessoryQty.value = 1;
    accessorySearch.value = "";
    selectedAccessory = null;
    accessoryResults.style.display = 'none';

    renderCurrentAccessories();
}

/* =========================
   RENDER ITEMS (droite)
========================= */
function renderItems() {
    const list = document.getElementById("itemsList");
    const empty = document.getElementById("emptyState");

    const total = calcTotalPlv();
    document.getElementById("totalPlv").textContent = total;

    if (!quoteDraft.items.length) {
        list.style.display = "none";
        empty.style.display = "block";
        return;
    }

    empty.style.display = "none";
    list.style.display = "block";

    const parents = quoteDraft.items.filter(it => it.kind === "parent");
    list.innerHTML = parents.map((it, idx) => {

    const acc = Array.isArray(it.accessories) ? it.accessories : [];

    const accHtml = acc.length
        ? `<div style="margin-top:8px; font-size:12px; color:#555;">
                <div style="font-weight:800; margin-bottom:4px;">Accessoires :</div>
                ${acc.map(a => `• ${escapeHtml(a.name)} × ${Number(a.qty||1)} (${formatEuro(a.unit_price)})`).join('<br>')}
           </div>`
        : `<div style="margin-top:8px; font-size:12px; color:#999;">Aucun accessoire</div>`;

    const children = Array.isArray(it.children) ? it.children : [];
    const childrenHtml = children.length
        ? `<div style="margin-top:10px; padding:10px; border-left:3px solid rgba(0,0,0,.08); background:#fafafa; border-radius:10px;">
                <div style="font-weight:900; font-size:12px; margin-bottom:6px;">🧩 Composants inclus</div>
                ${children.map(c =>
                    `• ${escapeHtml(c.name)} × <strong>${Number(c.quantity||1)}</strong>`
                ).join('<br>')}
           </div>`
        : '';

    return `
        <div style="border:1px solid rgba(0,0,0,.08); border-radius:12px; padding:12px; margin-bottom:10px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
                <div style="min-width:0;">
                    <div style="font-weight:800;">${escapeHtml(it.name)}</div>
                    <div style="font-size:13px; color:#666;">Quantité : <strong>${it.quantity}</strong></div>
                    ${accHtml}
                    ${childrenHtml}
                </div>
                <button class="btn" style="background:#dc3545;" onclick="removeItem(${idx})">Supprimer</button>
            </div>
        </div>
    `;
}).join("");

}

/* =========================
   CATEGORIES SEARCH
========================= */
searchInput.addEventListener('input', function() {
    const query = this.value.toLowerCase();

    if (!query.length) {
        resultsDiv.style.display = 'none';
        return;
    }

    const filtered = categories.filter(c => c.name.toLowerCase().includes(query));

    if (!filtered.length) {
        resultsDiv.innerHTML = '<div style="padding:10px; color:#999;">Aucun résultat</div>';
        resultsDiv.style.display = 'block';
        return;
    }

    resultsDiv.innerHTML = filtered.map(c => `
    <div onclick="selectCategory(${c.id})"
        style="padding:10px; cursor:pointer; border-bottom:1px solid #f0f0f0;">
        ${escapeHtml(c.name)}
    </div>
    `).join('');

    resultsDiv.style.display = 'block';
});

function selectCategory(id) {
    const cat = categories.find(x => Number(x.id) === Number(id));
    if (!cat) return;

    selectedCategory = id;
    searchInput.value = cat.name;
    resultsDiv.style.display = 'none';

    fetch(`/calculator/products/${id}`)
      .then(res => res.json())
      .then(data => {
          products = data || [];
          productSelect.innerHTML =
              '<option value="">-- Choisir un produit --</option>' +
              products.map(p => `<option value="${p.id}">${escapeHtml(p.name)}</option>`).join('');
          productSelectionDiv.style.display = 'block';

          accessoriesBlock.style.display = 'none';
          currentAccessories = [];
          renderCurrentAccessories();

          accessorySearch.value = "";
          accessoryQty.value = 1;
          selectedAccessory = null;
          accessoryResults.style.display = 'none';
      })
      .catch(err => {
          console.error(err);
          alert("Erreur chargement produits (voir console).");
      });
}


/* =========================
   PRODUIT -> PREFILL ACCESSOIRES
========================= */
function onProductChange() {
    const productId = productSelect.value;
    if (!productId) {
        accessoriesBlock.style.display = 'none';
        currentAccessories = [];
        renderCurrentAccessories();
        return;
    }

    const p = products.find(x => String(x.id) === String(productId));
    if (!p) return;

    setCurrentAccessoriesFromProduct(p);
}

async function addItemToQuote() {
    const productId = productSelect.value;
    const qty = parseInt(qtyInput.value, 10);

    if (!productId) return alert("Sélectionne un produit.");
    if (!qty || qty < 1) return alert("Quantité invalide.");

    const p = products.find(x => String(x.id) === String(productId));
    if (!p) return alert("Produit introuvable.");

    const isKit = (p.type === "composed");

    // ✅ DEBUG : Voir la structure du produit
    console.log("=== DEBUG PRODUIT ===");
    console.log("Produit:", p);
    console.log("Type:", p.type);
    console.log("isKit:", isKit);
    console.log("requires_custom_dimensions:", p.requires_custom_dimensions);
    console.log("components:", p.components);
    console.log("=====================");

    // Vérifier les dimensions personnalisées pour TOUS les produits (simples ET kits)
    if (isKit && p.components && p.components.length > 0) {
        // Pour les KITS : vérifier si au moins 1 composant nécessite des dimensions
        const needsCustomDimensions = p.components.some(comp => comp.requires_custom_dimensions);
        
        if (needsCustomDimensions) {
            showCustomDimensionsModal(p, qty);
            return;
        }
    } else if (!isKit && p.requires_custom_dimensions) {
        // ✅ NOUVEAU : Pour les PRODUITS SIMPLES avec requires_custom_dimensions
        showCustomDimensionsModal(p, qty);
        return;
    }

    // Sinon, continuer normalement (pas de dimensions personnalisées)
    await addItemToQuoteWithDimensions(p, qty, null, null);
    }

/**
 * Afficher la popup de dimensions personnalisées
 */
function showCustomDimensionsModal(product, quantity) {
    const modal = document.getElementById('customDimensionsModal');
    const modalTitle = document.getElementById('modalProductTitle');
    const modalBody = document.getElementById('modalDimensionsBody');

    modalTitle.textContent = `${product.name} - ${quantity} exemplaire(s)`;

    // ✅ NOUVEAU : Gérer produit simple vs kit
    const isKit = product.type === 'composed' && product.components && product.components.length > 0;

    let html = '<div style="margin-bottom: 20px; padding: 15px; background: #f0f4ff; border-radius: 6px;">';
    html += '<p style="color: #667eea; font-weight: bold; margin-bottom: 10px;">📐 Dimensions du produit</p>';
    html += '<p style="color: #666; font-size: 14px;">Saisissez les dimensions personnalisées pour ce produit.</p>';
    html += '</div>';

    if (!isKit) {
        // ✅ PRODUIT SIMPLE : formulaire direct
        const schema = product.dimension_schema || 'WH';
        const isHWD = schema === 'HWD';

        html += `<div style="padding: 15px; border: 1px solid #e0e0e0; border-radius: 6px; background: white;">`;
        html += `<h4 style="margin-bottom: 15px; color: #333;">${product.name}</h4>`;
        html += `<div style="display: grid; grid-template-columns: 1fr 1fr${isHWD ? ' 1fr' : ''}; gap: 10px;">`;
        
        html += `<div>
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Hauteur (mm) *</label>
            <input type="number" id="product_hauteur" min="1" required placeholder="Ex: 320" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
        </div>`;
        
        html += `<div>
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Largeur (mm) *</label>
            <input type="number" id="product_largeur" min="1" required placeholder="Ex: 580" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
        </div>`;
        
        if (isHWD) {
            html += `<div>
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Profondeur (mm) *</label>
                <input type="number" id="product_profondeur" min="1" required placeholder="Ex: 100" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
            </div>`;
        }
        
        html += `</div>`;

        // Checkbox impression pour produit simple
        html += `<div style="margin-top: 15px; padding: 10px; background: #f0f4ff; border-radius: 6px;">`;
        html += `<label style="display: flex; align-items: center; cursor: pointer;">`;
        html += `<input type="checkbox" id="product_printing" checked style="width: auto; margin-right: 8px;">`;
        html += `<span style="font-weight: 600;">🎨 Impression requise</span>`;
        html += `</label>`;
        html += `<small style="color: #666; display: block; margin-top: 5px;">Décochez si ce produit ne nécessite pas d'impression pour ce devis.</small>`;
        html += `</div>`;

        html += `</div>`;

    } else {
        // ✅ KIT : formulaire pour chaque composant (code existant)
        product.components.forEach((comp, index) => {
            const needsCustom = comp.requires_custom_dimensions;
            const dimensionMode = comp.dimension_mode || 'inherit';
            const shrinkMm = comp.shrink_mm || 0;
            const requiresPrinting = comp.requires_printing ?? true;

            html += `<div style="margin-bottom: 20px; padding: 15px; border: 1px solid #e0e0e0; border-radius: 6px; background: white;">`;
            html += `<h4 style="margin-bottom: 10px; color: #333;">${comp.name} (×${comp.quantity})</h4>`;

            if (needsCustom) {
                html += `<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">`;
                html += `<div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Hauteur (mm) *</label>
                    <input type="number" id="comp_${comp.id}_hauteur" min="1" required placeholder="Ex: 320" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                </div>`;
                html += `<div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Largeur (mm) *</label>
                    <input type="number" id="comp_${comp.id}_largeur" min="1" required placeholder="Ex: 580" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                </div>`;
                
                if (comp.dimension_schema === 'HWD') {
                    html += `<div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Profondeur (mm) *</label>
                        <input type="number" id="comp_${comp.id}_profondeur" min="1" required placeholder="Ex: 100" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    </div>`;
                }
                html += `</div>`;

                if (requiresPrinting) {
                    html += `<div style="margin-top: 15px; padding: 10px; background: #f0f4ff; border-radius: 6px;">`;
                    html += `<label style="display: flex; align-items: center; cursor: pointer;">`;
                    html += `<input type="checkbox" id="comp_${comp.id}_printing" checked style="width: auto; margin-right: 8px;">`;
                    html += `<span style="font-weight: 600;">🎨 Impression requise</span>`;
                    html += `</label>`;
                    html += `<small style="color: #666; display: block; margin-top: 5px;">Décochez si ce composant ne nécessite pas d'impression pour ce devis.</small>`;
                    html += `</div>`;
                }

            } else if (dimensionMode === 'shrink') {
                html += `<div style="background: #f8f9fa; padding: 10px; border-radius: 4px;">`;
                html += `<p style="color: #666; margin-bottom: 5px;">🔄 <strong>Dimensions calculées automatiquement</strong></p>`;
                html += `<p style="color: #999; font-size: 13px;">Basées sur le composant parent avec réduction de ${shrinkMm}mm sur chaque bord.</p>`;
                html += `<div id="comp_${comp.id}_preview" data-schema="${comp.dimension_schema || 'WH'}" style="margin-top: 10px; color: #667eea; font-weight: bold;"></div>`;
                html += `</div>`;

                if (requiresPrinting) {
                    html += `<div style="margin-top: 15px; padding: 10px; background: #f0f4ff; border-radius: 6px;">`;
                    html += `<label style="display: flex; align-items: center; cursor: pointer;">`;
                    html += `<input type="checkbox" id="comp_${comp.id}_printing" checked style="width: auto; margin-right: 8px;">`;
                    html += `<span style="font-weight: 600;">🎨 Impression requise</span>`;
                    html += `</label>`;
                    html += `<small style="color: #666; display: block; margin-top: 5px;">Décochez si ce composant ne nécessite pas d'impression pour ce devis.</small>`;
                    html += `</div>`;
                }

            } else {
                html += `<p style="color: #999; font-size: 14px;">Hérite des dimensions du parent</p>`;
                
                if (requiresPrinting) {
                    html += `<div style="margin-top: 15px; padding: 10px; background: #f0f4ff; border-radius: 6px;">`;
                    html += `<label style="display: flex; align-items: center; cursor: pointer;">`;
                    html += `<input type="checkbox" id="comp_${comp.id}_printing" checked style="width: auto; margin-right: 8px;">`;
                    html += `<span style="font-weight: 600;">🎨 Impression requise</span>`;
                    html += `</label>`;
                    html += `<small style="color: #666; display: block; margin-top: 5px;">Décochez si ce composant ne nécessite pas d'impression pour ce devis.</small>`;
                    html += `</div>`;
                }
            }

            html += `</div>`;
        });

        // Écouter les changements pour calculer les shrink (code existant)
        setTimeout(() => {
            product.components.forEach(comp => {
                if (comp.requires_custom_dimensions) {
                    const largeurInput = document.getElementById(`comp_${comp.id}_largeur`);
                    const hauteurInput = document.getElementById(`comp_${comp.id}_hauteur`);
                    const profondeurInput = document.getElementById(`comp_${comp.id}_profondeur`);

                    const updateShrinkPreviews = () => {
                        product.components.forEach(c => {
                            if (c.dimension_mode === 'shrink') {
                                const preview = document.getElementById(`comp_${c.id}_preview`);
                                if (preview && largeurInput && hauteurInput) {
                                    const l = parseInt(largeurInput.value) || 0;
                                    const h = parseInt(hauteurInput.value) || 0;
                                    const p = profondeurInput ? (parseInt(profondeurInput.value) || 0) : 0;
                                    const shrink = c.shrink_mm || 0;
                                    
                                    const schema = preview.getAttribute('data-schema') || 'WH';
                                    const isHWD = schema === 'HWD';
                                    
                                    if (l > shrink * 2 && h > shrink * 2 && (!isHWD || p > shrink * 2)) {
                                        const newL = l - (shrink * 2);
                                        const newH = h - (shrink * 2);
                                        
                                        if (isHWD && p > 0) {
                                            const newP = p - (shrink * 2);
                                            preview.textContent = `→ ${newH} × ${newL} × ${newP} mm`;
                                        } else {
                                            preview.textContent = `→ ${newH} × ${newL} mm`;
                                        }
                                    } else {
                                        preview.textContent = '⚠️ Dimensions trop petites pour la réduction';
                                    }
                                }
                            }
                        });
                    };

                    if (largeurInput) largeurInput.addEventListener('input', updateShrinkPreviews);
                    if (hauteurInput) hauteurInput.addEventListener('input', updateShrinkPreviews);
                    if (profondeurInput) profondeurInput.addEventListener('input', updateShrinkPreviews);
                }
            });
        }, 100);
    }

    modalBody.innerHTML = html;
    modal.style.display = 'flex';
}

/**
 * ✅ NOUVELLE FONCTION : Valider et ajouter avec dimensions
 */
async function validateAndAddCustomDimensions() {
    const productId = productSelect.value;
    const qty = parseInt(qtyInput.value, 10);
    const p = products.find(x => String(x.id) === String(productId));

    if (!p) return;

    // Collecter les dimensions + impression requise
    const customDimensions = {};
    const printingRequirements = {};

    for (const comp of p.components) {
        // ✅ NOUVEAU : Collecter l'état de la checkbox impression
        const printingCheckbox = document.getElementById(`comp_${comp.id}_printing`);
        if (printingCheckbox) {
            printingRequirements[comp.id] = printingCheckbox.checked;
        } else {
            // Si pas de checkbox (composant sans requires_printing), on met false par défaut
            printingRequirements[comp.id] = false;
        }

        if (comp.requires_custom_dimensions) {
            const largeur = parseInt(document.getElementById(`comp_${comp.id}_largeur`)?.value);
            const hauteur = parseInt(document.getElementById(`comp_${comp.id}_hauteur`)?.value);
            const profondeur = document.getElementById(`comp_${comp.id}_profondeur`) 
                ? parseInt(document.getElementById(`comp_${comp.id}_profondeur`).value) 
                : null;

            if (!largeur || !hauteur) {
                alert(`⚠️ Veuillez saisir les dimensions complètes pour ${comp.name}`);
                return;
            }

            if (largeur < 1 || hauteur < 1) {
                alert(`⚠️ Les dimensions doivent être supérieures à 0 pour ${comp.name}`);
                return;
            }

            customDimensions[comp.id] = {
                largeur,
                hauteur,
                profondeur
            };

            // Valider les shrink
            for (const c of p.components) {
                if (c.dimension_mode === 'shrink') {
                    const shrink = c.shrink_mm || 0;
                    if (largeur <= shrink * 2 || hauteur <= shrink * 2) {
                        alert(`⚠️ Les dimensions de ${comp.name} sont trop petites pour appliquer la réduction de ${shrink}mm sur ${c.name}`);
                        return;
                    }
                }
            }
        }
    }


    // Fermer la popup
    closeCustomDimensionsModal();

    // Ajouter le produit avec les dimensions + impression
    await addItemToQuoteWithDimensions(p, qty, customDimensions, printingRequirements);
}

/**
 * Ajouter avec ou sans dimensions personnalisées
 */
async function addItemToQuoteWithDimensions(p, qty, customDimensions, printingRequirements) {
    const productId = p.id;
    const isKit = (p.type === "composed");
    
    // Créer une clé unique basée sur les dimensions personnalisées
    let parentKey = isKit ? `kit:${Number(productId)}` : `prod:${Number(productId)}`;
    
    if (customDimensions && Object.keys(customDimensions).length > 0) {
        // Créer un hash des dimensions pour différencier les variantes
        const dimensionsHash = Object.entries(customDimensions)
            .sort((a, b) => a[0] - b[0]) // Trier par ID composant
            .map(([id, dims]) => `${id}:${dims.hauteur}x${dims.largeur}x${dims.profondeur || 0}`)
            .join('_');
        
        parentKey = `kit:${Number(productId)}_${dimensionsHash}`;
    }

    function buildNestedChildren(totalParentQty) {
        const comps = (Array.isArray(p.components) ? p.components : []);
        return comps.map(c => ({
            kind: "child",
            product_id: Number(c.id),
            name: c.name,
            quantity: Number(c.quantity || 1) * Number(totalParentQty || 0),
            dimension_mode: c.dimension_mode || "inherit",
            shrink_mm: c.shrink_mm ?? null,
            is_technical_component: true,
            custom_dimensions: customDimensions ? customDimensions[c.id] : null
        }));
    }

    const parentPayload = {
        kind: "parent",
        product_id: Number(productId),
        parent_key: parentKey,
        is_kit: !!isKit,
        type: p.type,
        name: p.name,
        quantity: qty,
        accessories: currentAccessories.map(a => ({ ...a })),
        children: isKit ? buildNestedChildren(qty) : []
    };

    const existingParentIndex = quoteDraft.items.findIndex(it =>
        it.kind === "parent" && it.parent_key === parentKey
    );

    if (existingParentIndex !== -1) {
        const existing = quoteDraft.items[existingParentIndex];
        existing.quantity = Number(existing.quantity || 0) + qty;

        if (!Array.isArray(existing.accessories)) existing.accessories = [];
        currentAccessories.forEach(a => {
            const exA = existing.accessories.find(x => String(x.id) === String(a.id));
            if (exA) exA.qty += Number(a.qty || 1);
            else existing.accessories.push({ ...a });
        });

        if (isKit) {
            existing.children = buildNestedChildren(existing.quantity);
        }
    } else {
        quoteDraft.items.push(parentPayload);
    }

    // ✅ Envoyer au serveur
    try {
        const payload = {
            product_template_id: Number(productId),
            quantity: qty,
            accessories: currentAccessories.map(a => ({
                id: Number(a.id),
                name: a.name,
                unit_price: Number(a.unit_price || 0),
                qty: Number(a.qty || 1)
            }))
        };

        // Ajouter les dimensions personnalisées si présentes
        if (customDimensions) {
            payload.custom_dimensions = customDimensions;
        }

        // Ajouter les besoins d'impression par composant
        if (printingRequirements) {
            payload.printing_requirements = printingRequirements;
        }

        const res = await fetch("{{ route('calculator.items.add') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(payload)
        });

        if (!res.ok) {
            const errorText = await res.text();
            console.error("Erreur serveur (texte brut):", errorText);
            alert("❌ Erreur serveur : voir console (F12)");
            return;
        }

        const resultText = await res.text();
        console.log("Réponse serveur (texte brut):", resultText);

        let result;
        try {
            result = JSON.parse(resultText);
        } catch (e) {
            console.error("Impossible de parser JSON:", e);
            console.error("Contenu reçu:", resultText);
            alert("❌ Le serveur n'a pas renvoyé du JSON valide. Vérifie la console (F12).");
            return;
        }

        console.log("✅ Produit ajouté en BDD:", result);

    } catch (e) {
        console.error("Erreur réseau complète:", e);
        alert("❌ Erreur réseau lors de l'ajout du produit. Voir console (F12).");
        return;
    }

    saveDraft();
    renderItems();

    // reset UI
    qtyInput.value = 1;
    currentAccessories = [];
    accessoriesBlock.style.display = "none";
    renderCurrentAccessories();
    accessoryQty.value = 1;
    accessorySearch.value = "";
    selectedAccessory = null;
    accessoryResults.style.display = "none";
}

function closeCustomDimensionsModal() {
    document.getElementById('customDimensionsModal').style.display = 'none';
}

function removeItem(parentIndexInFilteredList) {
    // On supprime uniquement dans la liste des parents
    const parents = quoteDraft.items
        .map((it, realIndex) => ({ it, realIndex }))
        .filter(x => x.it.kind === "parent");

    const target = parents[parentIndexInFilteredList];
    if (!target) return;

    quoteDraft.items.splice(target.realIndex, 1);

    saveDraft();
    renderItems();
}

function continueToPrepress() {
    if (!quoteDraft.items.length) {
        alert("Ajoute au moins un produit.");
        return;
    }
    saveDraft();
    window.location.href = "/calculator/prepress";
}

/* =========================
   CLICK OUTSIDE
========================= */
document.addEventListener('click', function(e) {
    // catégories
    if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
        resultsDiv.style.display = 'none';
    }
    // accessoires
    if (!accessorySearch.contains(e.target) && !accessoryResults.contains(e.target)) {
        accessoryResults.style.display = 'none';
    }
});

/* =========================
   INIT - Chargement depuis BDD si quote_id en session
========================= */
async function initFromDatabase() {
    const quoteId = @json(session('quote_id'));
    
    if (!quoteId) {
        // Pas de devis en cours → on reste vierge
        renderItems();
        renderCurrentAccessories();
        return;
    }

    // ✅ On a un quote_id → charger depuis BDD
    try {
        const res = await fetch(`/calculator/quote/${quoteId}`);
        
        if (!res.ok) {
            console.warn('Quote not found in DB, starting fresh');
            renderItems();
            renderCurrentAccessories();
            return;
        }

        const quoteData = await res.json();
        
        // Reconstruit quoteDraft depuis les quote_items
        quoteDraft = {
            items: quoteData.items.map(item => ({
                kind: item.parent_item_id ? 'child' : 'parent',
                product_id: item.product_template_id,
                parent_key: item.parent_item_id ? null : `${item.product_template_id}`,
                is_kit: item.children && item.children.length > 0,
                type: item.template?.type || 'simple',
                name: item.label,
                quantity: item.quantity,
                accessories: item.accessories || [],
                children: (item.children || []).map(child => ({
                    kind: 'child',
                    product_id: child.product_template_id,
                    name: child.label,
                    quantity: child.quantity,
                    dimension_mode: 'inherit',
                    shrink_mm: null,
                    is_technical_component: true
                })),
                platesData: item.plates_data,
                printData: item.print_data,
                cuttingData: item.cutting_data,
            })),
            createdAt: quoteData.created_at
        };

        // Sauvegarde dans sessionStorage
        saveDraft();

        console.log('✅ Devis chargé depuis BDD:', quoteDraft);
        
    } catch (e) {
        console.error('Erreur chargement devis:', e);
    }

    renderItems();
    renderCurrentAccessories();
}

// Lance l'init
initFromDatabase();
</script>
@endsection




