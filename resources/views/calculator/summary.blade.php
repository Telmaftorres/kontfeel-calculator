@extends('admin.layouts.app')

@section('title', 'Récapitulatif du devis')

@section('content')
<div class="page-header" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
    <div>
        <h2 style="margin:0;">🧾 Récapitulatif du devis</h2>
        <p style="margin:6px 0 0; opacity:.8;">Détail des postes + total HT (multi-produits).</p>

        {{-- ✅ Infos devis côté serveur (Laravel session) --}}
        @isset($quote)
            <p style="margin:10px 0 0; font-size:13px; color:#666;">
                Devis en cours : <strong>#{{ $quote->id }}</strong> —
                Statut : <strong>{{ $quote->status }}</strong>
            </p>
        @endisset
    </div>

    <a href="{{ route('calculator.finishing', ['product' => request('product'), 'i' => request('i')]) }}" class="btn" style="background:#6c757d;">
        ← Retour façonnage / conditionnement
    </a>
</div>

<div style="max-width: 1200px; margin: 0 auto; width:100%; padding: 0 12px;">
    <div style="display:grid; grid-template-columns: 1.2fr .8fr; gap:20px; margin-top:16px; align-items:start;">

        {{-- Colonne gauche : détails --}}
        <div class="card" style="padding:30px;">
            <h3 style="margin:0 0 14px;">📌 Détail des postes</h3>

            <div id="missingDataAlert" style="display:none; padding:14px; border-radius:10px; background:#fff3cd; color:#856404; border:1px solid #ffeeba; margin-bottom:16px;">
                ⚠️ Il manque des données (tu as peut-être sauté une étape). Retourne dans le parcours puis reviens ici.
            </div>

            <div style="display:grid; grid-template-columns: 1fr auto; gap:10px; font-size:14px;">
                <div>
                    <strong>Étude technique / Prépa & Prototype</strong><br>
                    <span style="color:#777;">PAO / bureau d’étude / proto si activé</span>
                </div>
                <div id="prepressCost" style="font-weight:800;">-</div>

                <div>
                    <strong>Plaques (infos)</strong><br>
                    <span style="color:#777;">somme des plaques sur tous les produits</span>
                </div>
                <div id="platesInfo" style="font-weight:800;">-</div>

                <div>
                    <strong>Matière (plaques)</strong><br>
                    <span style="color:#777;">nb plaques × prix/plaque (tous produits)</span>
                </div>
                <div id="sheetsCost" style="font-weight:800;">-</div>

                <div>
                    <strong>Accessoires</strong><br>
                    <span style="color:#777;">quantité / PLV × nb PLV (tous produits)</span>
                </div>
                <div id="accessoriesCost" style="font-weight:800;">-</div>

                <div>
                    <strong>Emballages / Étuis</strong><br>
                    <span style="color:#777;">références ajoutées dans Conditionnement (achat)</span>
                </div>
                <div id="packagingCost" style="font-weight:800;">-</div>

                <div>
                    <strong>Consommables</strong><br>
                    <span style="color:#777;">références ajoutées dans Façonnage (achat)</span>
                </div>
                <div id="consumablesCost" style="font-weight:800;">-</div>

                <div>
                    <strong>Impression</strong><br>
                    <span style="color:#777;">somme impression (tous produits)</span>
                </div>
                <div id="printCost" style="font-weight:800;">-</div>

                <div>
                    <strong>Découpe</strong><br>
                    <span style="color:#777;">somme découpe (tous produits)</span>
                </div>
                <div id="cutCost" style="font-weight:800;">-</div>

                <div>
                    <strong>Façonnage + Conditionnement</strong><br>
                    <span style="color:#777;">global devis (temps humain)</span>
                </div>
                <div id="laborCost" style="font-weight:800;">-</div>

                <hr style="grid-column:1/-1; width:100%; margin:10px 0;">

                <div style="font-size:16px;"><strong>Total HT</strong></div>
                <div id="totalHT" style="font-size:16px; font-weight:900;">-</div>
            </div>

            <div style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn" style="background:#6c757d;" onclick="resetQuote()">
                    Réinitialiser le devis
                </button>
                <button class="btn btn-success" onclick="window.print()">
                    🖨️ Imprimer / PDF
                </button>
            </div>

            {{-- ✅ Debug BDD (facultatif) : montre ce que Laravel a en base --}}
            @isset($parentItems)
                @if($parentItems->count())
                    <div style="margin-top:22px; padding-top:14px; border-top:1px solid rgba(0,0,0,.08);">
                        <h4 style="margin:0 0 10px;">🗂️ Produits enregistrés (BDD)</h4>
                        <div style="font-size:13px; color:#555; line-height:1.6;">
                            @foreach($parentItems as $pi)
                                <div style="margin-bottom:10px;">
                                    <strong>{{ $pi->label ?? 'Produit' }}</strong>
                                    <span style="color:#777;">(x{{ $pi->quantity }})</span>
                                    @if($pi->children && $pi->children->count())
                                        <div style="margin-left:12px; margin-top:6px; color:#666;">
                                            @foreach($pi->children as $child)
                                                • {{ $child->label ?? 'Composant' }} (x{{ $child->quantity }})
                                                <br>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div style="font-size:12px; color:#888;">
                            (Ce bloc est juste pour vérifier que le devis/kit est bien enregistré en base. Tes calculs, eux, restent dans sessionStorage pour l’instant.)
                        </div>
                    </div>
                @endif
            @endisset
        </div>

        {{-- Colonne droite : liste produits --}}
        <div class="card" style="padding:30px;">
            <h3 style="margin:0 0 14px;">📦 Produits du devis</h3>

            <div id="productsList" style="line-height:1.7; font-size:14px; color:#333;">
                -
            </div>

            <div style="margin-top:14px; color:#777; font-size:13px;">
                Astuce : si un coût affiche “-”, c’est qu’une étape n’a pas été calculée/stockée.
            </div>
        </div>
    </div>
</div>

<script>
/* =========================
   HELPERS
========================= */
function parseEuroToNumber(str) {
    if (str === null || str === undefined) return 0;
    if (typeof str === 'number') return str;
    const s = String(str).replace(',', '.').replace(/[^\d.-]/g, '');
    const n = parseFloat(s);
    return isNaN(n) ? 0 : n;
}
function formatEuro(n) {
    const x = Number(n || 0);
    return x.toFixed(2) + " €";
}
function safeNumber(n) {
    const x = Number(n);
    return Number.isFinite(x) ? x : 0;
}
function getJson(key) {
    const raw = sessionStorage.getItem(key);
    if (!raw) return null;
    try { return JSON.parse(raw); } catch(e) { return null; }
}

/**
 * Règle accessoires :
 * - item.accessories[].qty = quantité "par PLV"
 * - totalQty = qtyPLV * qtyPerPLV
 * - cost = totalQty * unit_price
 */
function computeAccessoriesForItem(item) {
    const qtyPlv = safeNumber(item?.quantity || item?.platesData?.quantity || 0);
    const acc = Array.isArray(item?.accessories) ? item.accessories : [];

    let totalCost = 0;
    const lines = [];

    acc.forEach(a => {
        const perPlv = safeNumber(a?.qty || 1);
        const unitPrice = safeNumber(a?.unit_price || 0);
        const totalQty = qtyPlv * perPlv;
        const lineCost = totalQty * unitPrice;

        totalCost += lineCost;

        lines.push({
            name: a?.name || "Accessoire",
            perPlv,
            unitPrice,
            totalQty,
            lineCost
        });
    });

    return { totalCost, lines };
}

/* =========================
   SUMMARY
========================= */
function computeSummary() {
    const draft = getJson("quoteDraft") || {};
    const items = Array.isArray(draft.items) ? draft.items : [];

    const prepress = getJson("prepressData");
    const labor = getJson("laborData");
    const packagingData = getJson("packagingData");
    const consumablesData = getJson("consumablesData");

    const prepressCost = prepress?.totalPrepress ? safeNumber(prepress.totalPrepress) : 0;
    const laborCost = labor?.totals?.laborCost ? safeNumber(labor.totals.laborCost) : 0;

    const packagingCost = packagingData?.totals?.cost ? safeNumber(packagingData.totals.cost) : 0;
    const consumablesCost = consumablesData?.totals?.cost ? safeNumber(consumablesData.totals.cost) : 0;

    let printTotal = 0;
    let cutTotal = 0;

    let totalSheets = 0;
    let sheetsTotalCost = 0;

    let accessoriesTotal = 0;

    const productLines = [];

    // ✅ Garder : parents de kits OU produits simples (pas les orphelins ni les enfants)
    const parents = items.filter(it => {
        // Parent de kit
        const isKitParent = it.parent_key || it.is_kit === true;
        
        // Produit simple valide (type='simple' ET pas un enfant)
        const isSimpleProduct = it.type === 'simple' && it.kind !== 'child';
        
        // Orphelin = ni parent de kit, ni produit simple, et pas de type défini
        const isOrphan = !isKitParent && !isSimpleProduct && !it.type;
        
        return !isOrphan; // Garder tout sauf les orphelins
    });
    
    parents.forEach((parent, idx) => {
        const isKit = parent.is_kit || parent.type === 'composed';
        const parentName = parent.name || parent.platesData?.product?.name || ("Produit #" + (idx+1));
        const parentQty = safeNumber(parent.quantity || parent.platesData?.quantity || 0);
        
        // Récupérer les dimensions du kit (premier composant avec custom_dimensions)
        let dimensionsText = '';
        if (isKit && Array.isArray(parent.children)) {
            const firstChild = parent.children.find(c => c.custom_dimensions);
            if (firstChild?.custom_dimensions) {
                const dims = firstChild.custom_dimensions;
                dimensionsText = ` (${dims.hauteur || 0}×${dims.largeur || 0}${dims.profondeur ? '×' + dims.profondeur : ''}mm)`;
            }
        }
        
        let kitHtml = `<div style="padding:12px 0; border-bottom:1px solid rgba(0,0,0,.1);">`;
        
        // ✅ Header du kit
        kitHtml += `
            <div style="display:flex; justify-content:space-between; gap:10px; margin-bottom:8px;">
                <strong style="color:#667eea;">${isKit ? '📦' : '🔹'} ${parentName}${dimensionsText}</strong>
                <span style="color:#555; font-weight:600;">${parentQty} exemplaire${parentQty > 1 ? 's' : ''}</span>
            </div>
        `;
        
        // ✅ Si c'est un kit, afficher les composants
        if (isKit && Array.isArray(parent.children) && parent.children.length > 0) {
            let kitTotalPrint = 0;
            let kitTotalCut = 0;
            let kitTotalSheets = 0;
            
            kitHtml += `<div style="margin-left:20px; padding:10px; background:#f8f9fa; border-radius:6px;">`;
            
            parent.children.forEach(child => {
                // ✅ Chercher par quantité (car product_id manque dans les orphelins)
                const childDataInItems = items.find(it => {
                    // Les orphelins ont platesData.quantity qui correspond
                    return it.platesData?.quantity === child.quantity &&
                           it.cuttingData !== undefined &&
                           !it.parent_key && // Pas un parent
                           !it.kind; // Pas un child marqué
                });
                
                const childPlates = childDataInItems?.platesData || {};
                const childPrint = childDataInItems?.printData || {};
                const childCut = childDataInItems?.cuttingData || {};
                
                const childSheets = safeNumber(childPlates?.sheets_needed || 0);
                const childPoses = safeNumber(childPlates?.poses_per_sheet || 0);
                const childPrintCost = parseEuroToNumber(childPrint?.totalCost ?? childPrint?.total_cost ?? 0);
                const childCutCost = safeNumber(childCut?.cutCost ?? childCut?.cut_cost ?? 0);
                
                kitTotalSheets += childSheets;
                kitTotalPrint += childPrintCost;
                kitTotalCut += childCutCost;
                
                kitHtml += `
                    <div style="padding:8px 0; border-bottom:1px dashed rgba(0,0,0,.08);">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                            <div>
                                <strong style="font-size:13px;">└─ ${child.name || 'Composant'}</strong>
                                <span style="color:#777; font-size:12px;"> (${child.quantity} ex)</span>
                            </div>
                        </div>
                        <div style="color:#666; font-size:12px; margin-top:4px; margin-left:18px;">
                            Plaques: ${childSheets || "-"} | Poses: ${childPoses || "-"}${childPrintCost > 0 ? ' | Impression: ' + formatEuro(childPrintCost) : ''} | Découpe: ${formatEuro(childCutCost)}
                        </div>
                    </div>
                `;
            });
            
            // Total du kit
            const kitTotal = kitTotalPrint + kitTotalCut;
            kitHtml += `
                <div style="margin-top:10px; padding-top:10px; border-top:1px solid rgba(0,0,0,.15); font-weight:bold; color:#667eea;">
                    Total kit: Plaques: ${kitTotalSheets} | ${kitTotalPrint > 0 ? 'Impression: ' + formatEuro(kitTotalPrint) + ' | ' : ''}Découpe: ${formatEuro(kitTotalCut)}
                </div>
            `;
            
            kitHtml += `</div>`;
            
            // Ajouter au total global
            printTotal += kitTotalPrint;
            cutTotal += kitTotalCut;
            totalSheets += kitTotalSheets;
            
            // Coût matière du kit
            const kitSheetsCost = parent.children.reduce((sum, child) => {
                const childData = items.find(it => it.product_id === child.product_id && it.kind === 'child');
                return sum + safeNumber(childData?.platesData?.sheets_cost || 0);
            }, 0);
            sheetsTotalCost += kitSheetsCost;
            
        } else {
            // ✅ Produit simple (pas un kit)
            const plates = parent.platesData || {};
            const print = parent.printData || {};
            const cut = parent.cuttingData || {};
            
            const sheets = safeNumber(plates?.sheets_needed || 0);
            const poses = safeNumber(plates?.poses_per_sheet || 0);
            const sheetsCost = safeNumber(plates?.sheets_cost || 0);
            const printCost = parseEuroToNumber(print?.totalCost ?? print?.total_cost ?? 0);
            const cutCost = safeNumber(cut?.cutCost ?? cut?.cut_cost ?? 0);
            
            printTotal += printCost;
            cutTotal += cutCost;
            totalSheets += sheets;
            sheetsTotalCost += sheetsCost;
            
            kitHtml += `
                <div style="color:#777; font-size:13px; margin-top:4px; margin-left:20px;">
                    Plaques: ${sheets || "-"} | Poses/plaque: ${poses || "-"}${printCost > 0 ? '<br>Impression: ' + formatEuro(printCost) : ''} | Découpe: ${formatEuro(cutCost)}
                </div>
            `;
        }
        
        // ✅ Accessoires (seulement si présents)
        const accResult = computeAccessoriesForItem(parent);
        accessoriesTotal += accResult.totalCost;
        
        if (accResult.lines.length > 0) {
            kitHtml += `
                <div style="margin-top:12px; margin-left:20px; padding:10px; background:#fff3cd; border-radius:6px;">
                    <div style="font-weight:800; margin-bottom:6px; color:#856404;">🧷 Accessoires</div>
                    ${accResult.lines.map(a => `
                        <div style="display:flex; justify-content:space-between; gap:10px; font-size:12px; color:#666;">
                            <span>• ${a.name} : ${a.perPlv} / PLV → <strong>${a.totalQty}</strong></span>
                            <strong>${formatEuro(a.lineCost)}</strong>
                        </div>
                    `).join("")}
                    <div style="margin-top:6px; font-weight:900; color:#856404;">
                        Total accessoires : ${formatEuro(accResult.totalCost)}
                    </div>
                </div>
            `;
        }
        
        kitHtml += `</div>`;
        productLines.push(kitHtml);
    });

    const totalHT =
        prepressCost +
        sheetsTotalCost +
        accessoriesTotal +
        packagingCost +
        consumablesCost +
        printTotal +
        cutTotal +
        laborCost;

    document.getElementById("prepressCost").textContent = prepress ? formatEuro(prepressCost) : "-";
    document.getElementById("printCost").textContent = items.length ? formatEuro(printTotal) : "-";
    document.getElementById("cutCost").textContent = items.length ? formatEuro(cutTotal) : "-";
    document.getElementById("laborCost").textContent = labor ? formatEuro(laborCost) : "-";

    document.getElementById("platesInfo").innerHTML =
        items.length
            ? `<div style="text-align:right;">${totalSheets} plaques<br>${items.length} produit(s)</div>`
            : "-";

    document.getElementById("sheetsCost").textContent = items.length ? formatEuro(sheetsTotalCost) : "-";

    document.getElementById("accessoriesCost").textContent = items.length ? formatEuro(accessoriesTotal) : "-";

    document.getElementById("packagingCost").textContent = packagingData ? formatEuro(packagingCost) : "-";
    document.getElementById("consumablesCost").textContent = consumablesData ? formatEuro(consumablesCost) : "-";

    document.getElementById("totalHT").textContent = formatEuro(totalHT);

    document.getElementById("productsList").innerHTML = productLines.length ? productLines.join("") : "— Aucun produit trouvé —";

    const missing = (
        items.length === 0 ||
        items.some(it => !it?.platesData || !it?.printData || !it?.cuttingData)
    );
    document.getElementById("missingDataAlert").style.display = missing ? "block" : "none";
}

async function resetQuote() {
    // 1) Appel serveur pour supprimer Quote + QuoteItems
    try {
        const res = await fetch("{{ route('calculator.reset') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({})
        });

        const data = await res.json();

        if (!res.ok || !data?.ok) {
            alert("❌ Erreur : impossible de réinitialiser le devis côté serveur.");
            return;
        }
    } catch (e) {
        console.error(e);
        alert("❌ Erreur réseau : impossible de contacter le serveur.");
        return;
    }

    // 2) Reset sessionStorage côté front
    [
        "quoteDraft",
        "prepressData",
        "laborData",
        "packagingData",
        "consumablesData"
    ].forEach(k => sessionStorage.removeItem(k));

    // 3) Recalcul affichage
    computeSummary();

    alert("Devis réinitialisé ✅");

    // 4) Optionnel : te renvoyer vers la création (recommandé)
    window.location.href = "/calculator/create";
}

computeSummary();
</script>
@endsection




