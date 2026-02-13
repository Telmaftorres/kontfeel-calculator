@extends('admin.layouts.app')

@section('title', 'Façonnage & Conditionnement')

@section('content')
<div class="page-header">
    <h2>🧰 Façonnage & 📦 Conditionnement</h2>
    <a href="{{ route('calculator.cutting', ['i' => request('i'), 'product' => request('product')]) }}"
       class="btn" style="background: #6c757d;">
            ← Retour découpe
    </a>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top:16px;">

    {{-- COLONNE GAUCHE : SAISIE --}}
    <div class="card" style="padding:30px;">
        <h3 style="margin-top:0;">Paramétrage (global devis)</h3>

        {{-- Récap auto --}}
        <div style="background:#f8f9fa; padding:15px; border-radius:10px; margin-bottom:18px;">
            <div style="font-size:13px; color:#666; margin-bottom:6px;">Récap automatique</div>
            <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                <span>Total PLV dans le devis</span>
                <strong id="totalPlv">-</strong>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span>Main d’œuvre</span>
                <strong>30 €/h</strong>
            </div>
            <div style="margin-top:10px; font-size:12px; color:#777;">
                (Le total PLV est calculé automatiquement depuis les produits du devis.)
            </div>
        </div>

        {{-- CONDITIONNEMENT --}}
        <div style="border:1px solid rgba(0,0,0,.08); border-radius:12px; padding:14px; margin-bottom:14px;">
            <h4 style="margin:0 0 10px;">📦 Conditionnement</h4>

            <div class="form-group">
                <label>Mode de conditionnement</label>
                <select id="packagingMode" class="form-control" onchange="syncPackagingUI(); computeLabor();">
                    <option value="kit">Kit unitaire — 1 min / kit</option>
                    <option value="palette">À plat sur palette — 30 sec / PLV</option>
                    <option value="etui">Étui unitaire — 30 sec / PLV</option>
                </select>
            </div>

            {{-- Nombre de kits (uniquement en mode kit) --}}
            <div id="kitsBlock" style="display:none;">
                <div class="form-group" style="margin-top:10px;">
                    <label>Nombre de kits</label>
                    <input type="number" id="kitsCount" min="1" step="1" value="1" class="form-control" oninput="computeLabor(); computePackagingCost();">
                    <small style="color:#666;">
                        Un kit = un carton pouvant contenir plusieurs PLV (références mélangées + accessoires).
                    </small>
                </div>
            </div>

            <div style="margin-top:10px; font-size:13px; color:#666;">
                Temps conditionnement appliqué automatiquement selon le mode (V1).
            </div>

            {{-- EMBALLAGES / ETUIS (type=packaging) --}}
            <div style="margin-top:14px; padding-top:14px; border-top:1px solid rgba(0,0,0,.08);">
                <div style="font-weight:900; margin-bottom:8px;">🧾 Références d’emballage (étuis / cartons)</div>

                <div style="display:grid; grid-template-columns: 1fr 140px; gap:10px; align-items:end;">
                    <div class="form-group" style="margin-bottom:0; position:relative;">
                        <label>Rechercher un emballage</label>
                        <input type="text" id="packSearch" placeholder="Ex: Étui croix 1000×610×80…" autocomplete="off" class="form-control" oninput="searchConsumables('packaging')">
                        <div id="packResults" style="border: 1px solid #ddd; border-radius: 8px; max-height: 220px; overflow-y: auto; display: none; background: white; margin-top: 5px;"></div>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Qté / PLV</label>
                        <input type="number" id="packQty" min="1" step="1" value="1" class="form-control">
                    </div>
                </div>

                <button type="button" class="btn btn-sm" style="background:#667eea; color:#fff; width:100%; margin-top:10px;" onclick="addSelectedConsumable('packaging')">
                    ➕ Ajouter l’emballage
                </button>

                <div id="packList" style="margin-top:10px;"></div>

                <div style="margin-top:10px; display:flex; justify-content:space-between; font-size:13px;">
                    <span style="color:#666;">Coût emballages (achat)</span>
                    <strong id="packCost">-</strong>
                </div>
            </div>
        </div>

        {{-- FAÇONNAGE --}}
        <div style="border:1px solid rgba(0,0,0,.08); border-radius:12px; padding:14px; margin-bottom:18px;">
            <h4 style="margin:0 0 10px;">🧰 Façonnage (temps humain)</h4>

            <div class="form-group">
                <label>Comment tu saisis le façonnage ?</label>
                <select id="finishingInputMode" class="form-control" onchange="syncFinishingUI(); computeLabor();">
                    <option value="per_plv">Minutes / PLV</option>
                    <option value="total">Minutes totales</option>
                </select>
            </div>

            <div id="finishingPerPlvBlock">
                <div class="form-group">
                    <label>Temps façonnage (min / PLV)</label>
                    <input type="number" id="finishingMinPerPlv" min="0" step="0.1" value="0" class="form-control" oninput="computeLabor();">
                    <small style="color:#666;">
                        Exemple : 0.5 = 30 secondes par PLV.
                    </small>
                </div>
            </div>

            <div id="finishingTotalBlock" style="display:none;">
                <div class="form-group">
                    <label>Temps façonnage total (minutes)</label>
                    <input type="number" id="finishingTotalMin" min="0" step="1" value="0" class="form-control" oninput="computeLabor();">
                </div>
            </div>

            {{-- CONSOMMABLES (type=consumable) --}}
            <div style="margin-top:14px; padding-top:14px; border-top:1px solid rgba(0,0,0,.08);">
                <div style="font-weight:900; margin-bottom:8px;">🧷 Consommables (scotch, notice, étiquette…)</div>

                <div style="display:grid; grid-template-columns: 1fr 140px; gap:10px; align-items:end;">
                    <div class="form-group" style="margin-bottom:0; position:relative;">
                        <label>Rechercher un consommable</label>
                        <input type="text" id="consSearch" placeholder="Ex: Scotch double face…" autocomplete="off" class="form-control" oninput="searchConsumables('consumable')">
                        <div id="consResults" style="border: 1px solid #ddd; border-radius: 8px; max-height: 220px; overflow-y: auto; display: none; background: white; margin-top: 5px;"></div>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Qté / PLV</label>
                        <input type="number" id="consQty" min="1" step="1" value="1" class="form-control">
                    </div>
                </div>

                <button type="button" class="btn btn-sm" style="background:#667eea; color:#fff; width:100%; margin-top:10px;" onclick="addSelectedConsumable('consumable')">
                    ➕ Ajouter le consommable
                </button>

                <div id="consList" style="margin-top:10px;"></div>

                <div style="margin-top:10px; display:flex; justify-content:space-between; font-size:13px;">
                    <span style="color:#666;">Coût consommables (achat)</span>
                    <strong id="consCost">-</strong>
                </div>
            </div>
        </div>

        <button class="btn btn-success" style="width:100%;" onclick="computeLabor(true)">
            🧮 Calculer Façonnage + Conditionnement
        </button>

        <button class="btn" style="width:100%; margin-top:10px; background:#805ad5;" onclick="goToSummary()">
            Terminer → Récap devis
        </button>

    </div>

    {{-- COLONNE DROITE : RÉSULTATS --}}
    <div class="card" style="padding:30px;">
        <h3 style="margin-top:0;">💰 Résultat (global devis)</h3>

        <div id="noResults" style="text-align:center; padding:40px; color:#999;">
            <div style="font-size:48px; margin-bottom:10px;">🧰📦</div>
            <p>Choisis le mode de conditionnement et renseigne le façonnage, puis clique sur “Calculer”.</p>
        </div>

        <div id="results" style="display:none;">
            <div style="background:#f8f9fa; padding:15px; border-radius:10px; margin-bottom:12px;">
                <h4 style="margin:0 0 10px;">⏱️ Temps</h4>

                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <span style="color:#666;">Conditionnement</span>
                    <strong id="resPackagingTime">-</strong>
                </div>

                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <span style="color:#666;">Façonnage</span>
                    <strong id="resFinishingTime">-</strong>
                </div>

                <hr style="margin:10px 0;">

                <div style="display:flex; justify-content:space-between; font-size:18px;">
                    <span style="font-weight:800;">Total</span>
                    <span style="font-weight:900; color:#667eea;" id="resTotalTime">-</span>
                </div>

                <div style="margin-top:10px; font-size:12px; color:#777;" id="resTimeDetail">-</div>
            </div>

            <div style="background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:white; padding:18px; border-radius:10px;">
                <div style="font-size:14px; opacity:.9;">Coût humain (30 €/h)</div>
                <div style="font-size:36px; font-weight:900;" id="resLaborCost">-</div>
                <div style="font-size:13px; opacity:.9;" id="resLaborDetail">-</div>
            </div>

            <div style="margin-top:12px; background:#f8f9fa; padding:15px; border-radius:10px;">
                <h4 style="margin:0 0 10px;">🧾 Coûts achats (consommables + emballages)</h4>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <span style="color:#666;">Emballages</span>
                    <strong id="resPackCost">-</strong>
                </div>
                <div style="display:flex; justify-content:space-between;">
                    <span style="color:#666;">Consommables</span>
                    <strong id="resConsCost">-</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
/**
 * Helpers
 */
function round2(n){ return Math.round((Number(n) + Number.EPSILON) * 100) / 100; }
function formatMinutes(min) {
    const m = Number(min) || 0;
    if (m < 60) return round2(m).toFixed(1) + " min";
    return round2(m/60).toFixed(2) + " h";
}
function formatEuro(n) { return round2(n).toFixed(2) + " €"; }
function getJson(key) {
    const raw = sessionStorage.getItem(key);
    if (!raw) return null;
    try { return JSON.parse(raw); } catch(e) { return null; }
}
function escapeHtml(str) {
    return String(str || "")
        .replaceAll("&","&amp;")
        .replaceAll("<","&lt;")
        .replaceAll(">","&gt;")
        .replaceAll('"',"&quot;")
        .replaceAll("'","&#039;");
}

/**
 * Total PLV auto
 */
function getTotalPlv() {
    const draft = getJson("quoteDraft");
    if (draft?.items?.length) {
        return draft.items.reduce((sum, it) => sum + (Number(it?.quantity || it?.platesData?.quantity || 0)), 0);
    }
    const plates = getJson("platesData");
    return Number(plates?.quantity || 0);
}

const HOURLY_RATE = 30;

/**
 * STATE consommables/packaging (global devis)
 */
let selectedPack = null; // objet sélectionné via dropdown
let selectedCons = null;

let packagingRefs = [];  // [{id,name,format,unit_price,qty_per_plv}]
let consumableRefs = []; // idem

/**
 * UI sync
 */
function syncPackagingUI() {
    const mode = document.getElementById("packagingMode").value;
    const kitsBlock = document.getElementById("kitsBlock");
    kitsBlock.style.display = (mode === "kit") ? "block" : "none";

    if (mode === "kit") {
        const totalPlv = getTotalPlv();
        const kitsInput = document.getElementById("kitsCount");
        if (!kitsInput.value || Number(kitsInput.value) < 1) kitsInput.value = 1;
        if (Number(kitsInput.value) === 1 && totalPlv > 1) kitsInput.value = totalPlv;
    }
}

function syncFinishingUI() {
    const mode = document.getElementById("finishingInputMode").value;
    document.getElementById("finishingPerPlvBlock").style.display = (mode === "per_plv") ? "block" : "none";
    document.getElementById("finishingTotalBlock").style.display = (mode === "total") ? "block" : "none";
}

/**
 * AUTOCOMPLETE consumables
 * type = packaging | consumable
 */
let searchTimeout = null;

function searchConsumables(type) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        const totalPlv = getTotalPlv();
        document.getElementById("totalPlv").textContent = totalPlv ? totalPlv : "-";

        const input = (type === 'packaging') ? document.getElementById('packSearch') : document.getElementById('consSearch');
        const results = (type === 'packaging') ? document.getElementById('packResults') : document.getElementById('consResults');
        const q = (input.value || '').trim();

        if (q.length < 1) {
            results.style.display = 'none';
            results.innerHTML = '';
            return;
        }

        fetch(`/calculator/consumables?q=${encodeURIComponent(q)}&type=${encodeURIComponent(type)}`)
            .then(r => r.json())
            .then(data => {
                const items = Array.isArray(data) ? data : [];
                if (!items.length) {
                    results.innerHTML = `<div style="padding:10px; color:#999;">Aucun résultat</div>`;
                    results.style.display = 'block';
                    return;
                }

                results.innerHTML = items.map(c => {
                    const label = `${escapeHtml(c.name)}${c.format ? ' — ' + escapeHtml(c.format) : ''}`;
                    const price = Number(c.unit_price || 0);
                    return `
                        <div
                            style="padding:10px; cursor:pointer; border-bottom:1px solid #f0f0f0;"
                            onclick="selectConsumable('${type}', ${c.id}, '${escapeHtml(c.name)}', '${escapeHtml(c.format || '')}', ${price})">
                            ${label}
                            <div style="font-size:12px; color:#667eea; font-weight:800; margin-top:4px;">
                                ${formatEuro(price)}
                            </div>
                        </div>
                    `;
                }).join('');

                results.style.display = 'block';
            })
            .catch(() => {
                results.innerHTML = `<div style="padding:10px; color:#dc3545;">Erreur chargement</div>`;
                results.style.display = 'block';
            });
    }, 120);
}

function selectConsumable(type, id, name, format, unit_price) {
    const obj = { id: Number(id), name: name, format: format || '', unit_price: Number(unit_price || 0) };

    if (type === 'packaging') {
        selectedPack = obj;
        document.getElementById('packSearch').value = obj.name + (obj.format ? ` — ${obj.format}` : '');
        document.getElementById('packResults').style.display = 'none';
    } else {
        selectedCons = obj;
        document.getElementById('consSearch').value = obj.name + (obj.format ? ` — ${obj.format}` : '');
        document.getElementById('consResults').style.display = 'none';
    }
}

/**
 * ADD / REMOVE
 */
function addSelectedConsumable(type) {
    const totalPlv = getTotalPlv();
    if (!totalPlv) {
        alert("⚠️ Ajoute au moins un produit avant.");
        return;
    }

    if (type === 'packaging') {
        if (!selectedPack) { alert("Choisis un emballage dans la liste."); return; }
        const qty = Number(document.getElementById('packQty').value || 0);
        if (!qty || qty < 1) { alert("Quantité / PLV invalide."); return; }

        const existing = packagingRefs.find(x => String(x.id) === String(selectedPack.id));
        if (existing) existing.qty_per_plv += qty;
        else packagingRefs.push({ ...selectedPack, qty_per_plv: qty });

        // reset
        selectedPack = null;
        document.getElementById('packSearch').value = '';
        document.getElementById('packQty').value = 1;

        renderPackaging();
        computePackagingCost(true);
        savePackagingData();
        return;
    }

    // consumable
    if (!selectedCons) { alert("Choisis un consommable dans la liste."); return; }
    const qty = Number(document.getElementById('consQty').value || 0);
    if (!qty || qty < 1) { alert("Quantité / PLV invalide."); return; }

    const existing = consumableRefs.find(x => String(x.id) === String(selectedCons.id));
    if (existing) existing.qty_per_plv += qty;
    else consumableRefs.push({ ...selectedCons, qty_per_plv: qty });

    // reset
    selectedCons = null;
    document.getElementById('consSearch').value = '';
    document.getElementById('consQty').value = 1;

    renderConsumables();
    computeConsumablesCost(true);
    saveConsumablesData();
}

function removeRow(type, idx) {
    if (type === 'packaging') {
        packagingRefs.splice(idx, 1);
        renderPackaging();
        computePackagingCost(true);
        savePackagingData();
        return;
    }
    consumableRefs.splice(idx, 1);
    renderConsumables();
    computeConsumablesCost(true);
    saveConsumablesData();
}

function updateQty(type, idx, val) {
    const q = Math.max(1, Number(val || 1));
    if (type === 'packaging') packagingRefs[idx].qty_per_plv = q;
    else consumableRefs[idx].qty_per_plv = q;

    if (type === 'packaging') {
        computePackagingCost(true);
        savePackagingData();
    } else {
        computeConsumablesCost(true);
        saveConsumablesData();
    }
}

/**
 * RENDER
 */
function renderPackaging() {
    const wrap = document.getElementById('packList');
    if (!packagingRefs.length) {
        wrap.innerHTML = `<div style="padding:10px; border:1px dashed rgba(0,0,0,.15); border-radius:10px; color:#777; font-size:13px;">Aucun emballage ajouté.</div>`;
        return;
    }

    wrap.innerHTML = packagingRefs.map((x, idx) => `
        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px; background:#fff; border:1px solid rgba(0,0,0,.08); border-radius:10px; margin-bottom:8px;">
            <div style="min-width:0;">
                <div style="font-weight:800; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    ${escapeHtml(x.name)}${x.format ? ' — ' + escapeHtml(x.format) : ''}
                </div>
                <div style="font-size:12px; color:#666;">${formatEuro(x.unit_price)} / unité</div>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <input type="number" min="1" step="1" value="${Number(x.qty_per_plv||1)}"
                    oninput="updateQty('packaging', ${idx}, this.value)"
                    style="width:120px; padding:8px; border-radius:8px; border:1px solid rgba(0,0,0,.15);">
                <button type="button" class="btn btn-sm" style="background:#dc3545; color:#fff;" onclick="removeRow('packaging', ${idx})">✕</button>
            </div>
        </div>
    `).join('');
}

function renderConsumables() {
    const wrap = document.getElementById('consList');
    if (!consumableRefs.length) {
        wrap.innerHTML = `<div style="padding:10px; border:1px dashed rgba(0,0,0,.15); border-radius:10px; color:#777; font-size:13px;">Aucun consommable ajouté.</div>`;
        return;
    }

    wrap.innerHTML = consumableRefs.map((x, idx) => `
        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px; background:#fff; border:1px solid rgba(0,0,0,.08); border-radius:10px; margin-bottom:8px;">
            <div style="min-width:0;">
                <div style="font-weight:800; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    ${escapeHtml(x.name)}${x.format ? ' — ' + escapeHtml(x.format) : ''}
                </div>
                <div style="font-size:12px; color:#666;">${formatEuro(x.unit_price)} / unité</div>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <input type="number" min="1" step="1" value="${Number(x.qty_per_plv||1)}"
                    oninput="updateQty('consumable', ${idx}, this.value)"
                    style="width:120px; padding:8px; border-radius:8px; border:1px solid rgba(0,0,0,.15);">
                <button type="button" class="btn btn-sm" style="background:#dc3545; color:#fff;" onclick="removeRow('consumable', ${idx})">✕</button>
            </div>
        </div>
    `).join('');
}

/**
 * COST compute (global devis)
 * Règle V1 : total = unit_price * qty_per_plv * totalPlv
 */
function computePackagingCost(updateRight=false) {
    const totalPlv = getTotalPlv();
    const total = packagingRefs.reduce((sum, x) => sum + (Number(x.unit_price||0) * Number(x.qty_per_plv||0) * totalPlv), 0);
    document.getElementById('packCost').textContent = formatEuro(total);

    if (updateRight) {
        document.getElementById('resPackCost').textContent = formatEuro(total);
    }
    return total;
}
function computeConsumablesCost(updateRight=false) {
    const totalPlv = getTotalPlv();
    const total = consumableRefs.reduce((sum, x) => sum + (Number(x.unit_price||0) * Number(x.qty_per_plv||0) * totalPlv), 0);
    document.getElementById('consCost').textContent = formatEuro(total);

    if (updateRight) {
        document.getElementById('resConsCost').textContent = formatEuro(total);
    }
    return total;
}

function savePackagingData() {
    const payload = {
        totalPlv: getTotalPlv(),
        items: packagingRefs.map(x => ({
            id: x.id,
            name: x.name,
            format: x.format,
            unit_price: Number(x.unit_price||0),
            qty_per_plv: Number(x.qty_per_plv||0),
        })),
        totals: {
            cost: round2(computePackagingCost(false)),
        },
        updatedAt: new Date().toISOString(),
    };
    sessionStorage.setItem('packagingData', JSON.stringify(payload));
}
function saveConsumablesData() {
    const payload = {
        totalPlv: getTotalPlv(),
        items: consumableRefs.map(x => ({
            id: x.id,
            name: x.name,
            format: x.format,
            unit_price: Number(x.unit_price||0),
            qty_per_plv: Number(x.qty_per_plv||0),
        })),
        totals: {
            cost: round2(computeConsumablesCost(false)),
        },
        updatedAt: new Date().toISOString(),
    };
    sessionStorage.setItem('consumablesData', JSON.stringify(payload));
}

/**
 * Calcul temps humain (inchangé + on met à jour affichage coûts achats à droite)
 */
function computeLabor(showToast=false) {
    const totalPlv = getTotalPlv();
    document.getElementById("totalPlv").textContent = totalPlv ? totalPlv : "-";

    if (!totalPlv || totalPlv <= 0) {
        alert("⚠️ Je ne trouve pas le total PLV (il faut au moins un produit avec une quantité).");
        return;
    }

    const packagingMode = document.getElementById("packagingMode").value;

    // Conditionnement minutes
    let packagingMinutes = 0;
    let packagingDetail = "";

    if (packagingMode === "kit") {
        const kits = Number(document.getElementById("kitsCount").value || 0);
        if (!kits || kits < 1) {
            alert("⚠️ Indique le nombre de kits.");
            return;
        }
        packagingMinutes = kits * 1;
        packagingDetail = `${kits} kits × 1 min = ${round2(packagingMinutes)} min`;
    } else if (packagingMode === "palette") {
        packagingMinutes = totalPlv * 0.5;
        packagingDetail = `${totalPlv} PLV × 30 sec = ${round2(packagingMinutes)} min`;
    } else if (packagingMode === "etui") {
        packagingMinutes = totalPlv * 0.5;
        packagingDetail = `${totalPlv} étuis × 30 sec = ${round2(packagingMinutes)} min`;
    }

    // Façonnage minutes
    const finishingMode = document.getElementById("finishingInputMode").value;
    let finishingMinutes = 0;
    let finishingDetail = "";

    if (finishingMode === "per_plv") {
        const minPerPlv = Number(document.getElementById("finishingMinPerPlv").value || 0);
        finishingMinutes = totalPlv * minPerPlv;
        finishingDetail = `${totalPlv} PLV × ${round2(minPerPlv)} min = ${round2(finishingMinutes)} min`;
    } else {
        const totalMin = Number(document.getElementById("finishingTotalMin").value || 0);
        finishingMinutes = totalMin;
        finishingDetail = `Temps total saisi = ${round2(finishingMinutes)} min`;
    }

    // Total
    const totalMinutes = packagingMinutes + finishingMinutes;
    const totalHours = totalMinutes / 60;
    const laborCost = totalHours * HOURLY_RATE;

    // UI temps
    document.getElementById("resPackagingTime").textContent = formatMinutes(packagingMinutes);
    document.getElementById("resFinishingTime").textContent = formatMinutes(finishingMinutes);
    document.getElementById("resTotalTime").textContent = formatMinutes(totalMinutes);

    document.getElementById("resTimeDetail").textContent =
        `Conditionnement: ${packagingDetail} | Façonnage: ${finishingDetail}`;

    // UI coût humain
    document.getElementById("resLaborCost").textContent = formatEuro(laborCost);
    document.getElementById("resLaborDetail").textContent =
        `${round2(totalHours).toFixed(2)} h × 30 €/h = ${formatEuro(laborCost)}`;

    // UI coûts achats
    const packCost = computePackagingCost(true);
    const consCost = computeConsumablesCost(true);
    document.getElementById('resPackCost').textContent = formatEuro(packCost);
    document.getElementById('resConsCost').textContent = formatEuro(consCost);

    document.getElementById("results").style.display = "block";
    document.getElementById("noResults").style.display = "none";

    // Save labor
    const laborData = {
        totalPlv,
        hourlyRate: HOURLY_RATE,

        packaging: {
            mode: packagingMode,
            kitsCount: (packagingMode === "kit") ? Number(document.getElementById("kitsCount").value || 0) : null,
            minutes: round2(packagingMinutes),
            detail: packagingDetail,
        },

        finishing: {
            inputMode: finishingMode,
            minutesPerPlv: (finishingMode === "per_plv") ? Number(document.getElementById("finishingMinPerPlv").value || 0) : null,
            totalMinutesInput: (finishingMode === "total") ? Number(document.getElementById("finishingTotalMin").value || 0) : null,
            minutes: round2(finishingMinutes),
            detail: finishingDetail,
        },

        totals: {
            totalMinutes: round2(totalMinutes),
            totalHours: round2(totalHours),
            laborCost: round2(laborCost),
        },

        updatedAt: new Date().toISOString(),
    };

    sessionStorage.setItem("laborData", JSON.stringify(laborData));

    // Save achats
    savePackagingData();
    saveConsumablesData();

    // ✅ Sauvegarder en BDD
    saveFinishingDataToDB(laborData);

    if (showToast) {
        alert("✅ Temps, coût humain + achats enregistrés.");
    }
}

// ✅ Nouvelle fonction pour sauvegarder en BDD
async function saveFinishingDataToDB(laborData) {
    const packData = getJson('packagingData');
    const consData = getJson('consumablesData');

    try {
        const res = await fetch("{{ route('calculator.save-step') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                step: 'finishing',
                data: {
                    labor: laborData,
                    packaging: packData,
                    consumables: consData
                }
            })
        });

        if (!res.ok) {
            console.error("❌ Erreur sauvegarde finishing");
        } else {
            console.log("✅ Finishing sauvegardé en BDD");
        }
    } catch (e) {
        console.error("❌ Erreur réseau finishing:", e);
    }
}

function goToSummary() {
    window.location.href = "{{ route('calculator.summary') }}";
}

// hide dropdown on outside click
document.addEventListener('click', function(e) {
    const packInput = document.getElementById('packSearch');
    const packRes = document.getElementById('packResults');
    const consInput = document.getElementById('consSearch');
    const consRes = document.getElementById('consResults');

    if (packRes && packInput && !packInput.contains(e.target) && !packRes.contains(e.target)) {
        packRes.style.display = 'none';
    }
    if (consRes && consInput && !consInput.contains(e.target) && !consRes.contains(e.target)) {
        consRes.style.display = 'none';
    }
});

// init
document.addEventListener("DOMContentLoaded", () => {
    syncPackagingUI();
    syncFinishingUI();

    const total = getTotalPlv();
    document.getElementById("totalPlv").textContent = total ? total : "-";

    // restore saved data if exists
    const savedPack = getJson('packagingData');
    if (savedPack?.items?.length) {
        packagingRefs = savedPack.items.map(x => ({...x}));
        renderPackaging();
        computePackagingCost(true);
    } else {
        renderPackaging();
        document.getElementById('packCost').textContent = formatEuro(0);
    }

    const savedCons = getJson('consumablesData');
    if (savedCons?.items?.length) {
        consumableRefs = savedCons.items.map(x => ({...x}));
        renderConsumables();
        computeConsumablesCost(true);
    } else {
        renderConsumables();
        document.getElementById('consCost').textContent = formatEuro(0);
    }
});
</script>

@endsection



