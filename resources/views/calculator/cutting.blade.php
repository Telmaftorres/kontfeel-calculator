@extends('admin.layouts.app')

@section('title', 'Découpe')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="page-header">
    <h2>✂️ Découpe</h2>
    <a href="{{ route('calculator.printing', ['i' => request('i'), 'product' => request('product')]) }}"
       class="btn" style="background: #6c757d;">
        ← Retour impression
    </a>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <!-- Colonne gauche : Configuration -->
    <div class="card" style="padding: 30px;">
        <h3 style="margin-bottom: 20px;">Configuration de la découpe</h3>

        <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
            <strong>Récapitulatif produit :</strong><br>
            <span id="productSummary">-</span><br>
            <span id="materialInfo" style="color: #667eea; font-weight: bold;">-</span><br>
            <span id="sheetsSummary">-</span><br>
            <span id="distributionSummary" style="color:#667eea; font-weight:bold;">-</span>

            <div id="templateCutInfo" style="margin-top:10px; display:none; padding-top:10px; border-top:1px dashed #ddd;">
                <strong>Infos prod (fiche produit) :</strong><br>
                <span id="templateCutTimeLine">-</span><br>
                <span id="templateCutNoteLine" style="color:#666;">-</span>
            </div>
        </div>

        <!-- ✅ V1 : on laisse uniquement le calage/paramétrage (temps fixe du job) -->
        <div id="setupBlock" class="form-group" style="padding: 15px; background: #f8f9fa; border-radius: 6px; margin-bottom: 15px;">
            <label style="font-weight:700;">🧑‍🏭 Calage / paramétrage (minutes)</label>
            <input
                type="number"
                id="setupMinutesPerProduct"
                min="0"
                step="0.1"
                value="{{ $product->cut_setup_minutes_per_sheet ?? 15 }}"
            >
            <small style="color:#666;">
                Temps fixe pour lancer le job (1 seule fois) : chargement, réglages, déchargement, décorticage…
            </small>
        </div>

        <!-- ✅ V2 (fallback) : uniquement visible si aucun temps machine/plaque n'est défini -->
        <div id="cutOptions" style="display:none; margin-top: 10px;">
            <div class="form-group">
                <label>Type de découpe *</label>
                <select id="cutType" onchange="updateCutSettings()">
                    <option value="">-- Choisir --</option>
                    <option value="coupant">Coupant uniquement (formes simples)</option>
                    <option value="coupant-rainant">Coupant + Rainant (avec pliages)</option>
                </select>
                <small style="color: #666;">
                    • Coupant : frontons, stop-rayons, joues simples<br>
                    • Coupant + Rainant : présentoirs, boîtes, éléments pliables
                </small>
            </div>

            <div id="cutOptionsInner" style="display:none;">
                <div class="form-group">
                    <label>Périmètre à découper (coupant)</label>
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px;">
                        <div>
                            <input type="number" id="cutPerimeter" placeholder="Auto" style="background: #f8f9fa;">
                            <small style="color: #666;">mm par pièce</small>
                        </div>
                        <button type="button" onclick="calculatePerimeter()" class="btn btn-sm" style="background: #667eea; color: white;">
                            📐 Auto
                        </button>
                    </div>
                </div>

                <div class="form-group" id="rainageSection" style="display:none; padding: 15px; background: #f0f4ff; border-radius: 6px;">
                    <label style="color: #667eea;">⚡ Métrage de rainant</label>
                    <input type="number" id="rainPerimeter" placeholder="0" value="0">
                    <small style="color: #666;">mm par pièce (lignes de pliage)</small>
                </div>

                <div class="form-group">
                    <label>Complexité de la forme</label>
                    <select id="complexity" onchange="updateSpeed()">
                        <option value="simple">Simple (rectangles, formes droites)</option>
                        <option value="moderate">Modérée (courbes simples)</option>
                        <option value="complex">Complexe (détails, petits ronds)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Paramètres de découpe (fallback)</label>
                    <div style="background: #e8f5e9; padding: 15px; border-radius: 6px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div>
                                <small style="color: #666;">Vitesse machine :</small>
                                <div style="font-size: 20px; font-weight: bold; color: #333;">
                                    <span id="machineSpeed">-</span> mm/s
                                </div>
                            </div>
                            <div>
                                <small style="color: #666;">Efficacité réelle :</small>
                                <div style="font-size: 20px; font-weight: bold; color: #667eea;">
                                    <span id="efficiency">-</span>%
                                </div>
                            </div>
                        </div>
                        <hr style="margin: 10px 0; border-color: #d4edda;">
                        <div style="text-align: center;">
                            <small style="color: #666;">Vitesse effective :</small>
                            <div style="font-size: 24px; font-weight: bold; color: #28a745;">
                                <span id="effectiveSpeed">-</span> mm/s
                            </div>
                        </div>
                        <small style="color: #666; display: block; margin-top: 10px;">
                            💡 Mode estimation (V2). En V1 on se base sur le temps/plaque.
                        </small>
                    </div>
                </div>

                <div class="form-group" id="complexDetails" style="display:none; padding: 15px; background: #fff3cd; border-radius: 6px;">
                    <label style="color: #856404;">⚠️ Détails complexes (fallback)</label>
                    <input type="number" id="complexPerimeter" placeholder="0" value="0">
                    <small style="color: #666;">mm par pièce de zones lentes — vitesse fixe 50mm/s</small>
                </div>
            </div>
        </div>

        <!-- ✅ Bouton toujours visible (V1 et V2) -->
        <button type="button" onclick="calculateCutting()" class="btn btn-success" style="width: 100%; margin-top: 20px;">
            🧮 Calculer le temps de découpe
        </button>
    </div>

    <!-- Colonne droite : Résultats -->
    <div class="card" style="padding: 30px;">
        <h3 style="margin-bottom: 20px;">💰 Temps et coûts de découpe</h3>

        <div id="results" style="display: none;">
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="margin-bottom: 10px; color: #333;">📊 Détail des métrages</h4>

                <div style="margin-bottom: 8px;">
                    <span style="color: #666;">Coupant :</span>
                    <span style="float: right; font-weight: bold;" id="resultCutLength">-</span>
                </div>

                <div id="rainResultRow" style="display: none; margin-bottom: 8px;">
                    <span style="color: #666;">Rainant :</span>
                    <span style="float: right; font-weight: bold;" id="resultRainLength">-</span>
                </div>

                <div id="complexResultRow" style="display: none; margin-bottom: 8px;">
                    <span style="color: #666;">Zones complexes :</span>
                    <span style="float: right; font-weight: bold;" id="resultComplexLength">-</span>
                </div>

                <hr style="margin: 10px 0;">
                <div>
                    <span style="font-weight: bold;">Total métrage :</span>
                    <span style="float: right; font-weight: bold; color: #667eea;" id="resultTotalLength">-</span>
                </div>
            </div>

            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="margin-bottom: 10px; color: #333;">⏱️ Temps de production</h4>

                <div style="margin-bottom: 8px;">
                    <span style="color: #666;">Temps machine :</span>
                    <span style="float: right;" id="resultMachineTime">-</span>
                </div>

                <div style="margin-bottom: 8px;">
                    <span style="color: #666;">Calage / paramétrage :</span>
                    <span style="float: right;" id="resultSetupTime">-</span>
                </div>

                <hr style="margin: 10px 0;">
                <div style="font-size: 18px;">
                    <span style="font-weight: bold;">Temps total :</span>
                    <span style="float: right; font-weight: bold; color: #667eea;" id="resultTotalTime">-</span>
                </div>

                <small style="color:#666; display:block; margin-top:10px;" id="resultExplain">-</small>
            </div>

            <div style="background: #d4edda; padding: 20px; border-radius: 8px; margin-bottom: 15px;">
                <div style="font-size: 14px; color: #666; margin-bottom: 5px;">Coût découpe (30€/h)</div>
                <div style="font-size: 28px; font-weight: bold; color: #28a745;" id="resultCost">-</div>
            </div>

            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <div style="font-size: 14px; margin-bottom: 5px;">Coût cumulé (Impression + Découpe)</div>
                <div style="font-size: 32px; font-weight: bold;" id="resultCumulativeCost">-</div>
            </div>

            <button type="button" onclick="goNextAfterCutting()" class="btn btn-success" style="width: 100%;">
                Continuer →
            </button>
        </div>

        <div id="noResults" style="text-align: center; padding: 40px; color: #999;">
            <div style="font-size: 48px; margin-bottom: 10px;">✂️</div>
            <p>Configurez la découpe et cliquez sur "Calculer"</p>
        </div>
    </div>
</div>

<script>
/* =========================
   1) Lecture sessionStorage + contexte
========================= */
const draft = JSON.parse(sessionStorage.getItem("quoteDraft") || "{}");
const i = Number(new URLSearchParams(window.location.search).get("i") || 0);
const productId = new URLSearchParams(window.location.search).get("product");

const platesData = draft.items[i].platesData || {};
const printData  = draft.items[i].printData || {};

const HOURLY_RATE = 30;

// ✅ Données découpe interne (venues du back)
const templateCutTimeSeconds = Number(@json($product->cut_time_per_sheet_seconds)) || 0;
const templateSetupMinutes   = Number(@json($product->cut_setup_minutes_per_sheet)) || 0;
const templateCutNote        = @json($product->cut_time_note);

// UI blocks
const cutOptionsBlock = document.getElementById('cutOptions');
const cutOptionsInner = document.getElementById('cutOptionsInner');
const templateCutInfo = document.getElementById('templateCutInfo');

function parseEuro(value) {
    if (value === null || value === undefined) return 0;
    if (typeof value === "number") return value;

    const cleaned = String(value)
        .replace(",", ".")
        .replace("€", "")
        .replace(/\s/g, "")
        .trim();

    const n = parseFloat(cleaned);
    return Number.isFinite(n) ? n : 0;
}

if (!platesData?.product || !platesData?.quantity) {
    alert("⚠️ Données manquantes. Reprends le calcul des plaques.");
    window.location.href = "/calculator/create";
}

const productData = {
    name: platesData.product.name,
    width: Number(platesData.product.width),
    height: Number(platesData.product.height),
    quantity: Number(platesData.quantity),
    sheets: Number(platesData.sheets_needed),
    posesPerSheet: Number(platesData.poses_per_sheet),
    material: platesData.product.material || ''
};

// Distribution (si dispo)
const distribution = platesData.distribution || null;
const hasDistribution = !!distribution?.poses_per_sheet;
const fullSheetsCount = hasDistribution ? Number(distribution.full_sheets_count) : 0;
const lastSheetPoses  = hasDistribution ? Number(distribution.last_sheet_poses) : productData.posesPerSheet;
const lastIsFull      = hasDistribution ? !!distribution.last_sheet_is_full : true;

// Matière -> type simple
const materialLower = productData.material.toLowerCase();
const materialType = materialLower.includes('carton') ? 'carton' : 'pvc';

// UI récap
document.getElementById('productSummary').textContent =
    `${productData.name} - ${productData.width}×${productData.height}mm - ${productData.quantity} exemplaires`;

document.getElementById('materialInfo').textContent =
    `Matière : ${productData.material} (${materialType.toUpperCase()})`;

document.getElementById('sheetsSummary').textContent =
    `${productData.sheets} plaques (capacité : ${productData.posesPerSheet} poses/plaque)`;

document.getElementById('distributionSummary').textContent =
    (hasDistribution && !lastIsFull)
        ? `Répartition : ${fullSheetsCount} plaques pleines + 1 dernière plaque (${lastSheetPoses} poses)`
        : `Répartition : plaques pleines (pas de plaque partielle)`;

// Infos fiche produit (temps/plaque + note)
if (templateCutTimeSeconds > 0 || (templateCutNote && String(templateCutNote).trim() !== "")) {
    templateCutInfo.style.display = 'block';

    document.getElementById('templateCutTimeLine').textContent =
        templateCutTimeSeconds > 0
            ? `Temps machine/plaque : ${templateCutTimeSeconds}s (${(templateCutTimeSeconds/60).toFixed(2)} min)`
            : `Temps machine/plaque : non renseigné`;

    document.getElementById('templateCutNoteLine').textContent =
        templateCutNote ? `Note : ${templateCutNote}` : '';
}

// ✅ MODE UI : V1 vs V2
if (templateCutTimeSeconds > 0) {
    // V1 : on cache tout le formulaire fallback
    cutOptionsBlock.style.display = 'none';
} else {
    // V2 : on affiche le formulaire
    cutOptionsBlock.style.display = 'block';
}

// Valeur par défaut du calage : fiche produit sinon 15
const setupInput = document.getElementById('setupMinutesPerProduct');
if (setupInput && (!setupInput.value || Number(setupInput.value) === 0)) {
    setupInput.value = templateSetupMinutes > 0 ? templateSetupMinutes : 15;
}

/* =========================
   2) Helpers UI (V2)
========================= */
function calculatePerimeter() {
    const perimeter = (productData.width + productData.height) * 2;
    const input = document.getElementById('cutPerimeter');
    input.value = perimeter;

    input.style.background = '#e8f5e9';
    setTimeout(() => input.style.background = '#f8f9fa', 500);
}

function updateCutSettings() {
    const cutType = document.getElementById('cutType').value;

    if (!cutType) {
        cutOptionsInner.style.display = 'none';
        return;
    }

    cutOptionsInner.style.display = 'block';
    calculatePerimeter();

    if (cutType === 'coupant-rainant') {
        document.getElementById('rainageSection').style.display = 'block';
        const estimatedRain = Math.round(((productData.width + productData.height) * 2) * 0.5);
        document.getElementById('rainPerimeter').value = estimatedRain;
    } else {
        document.getElementById('rainageSection').style.display = 'none';
        document.getElementById('rainPerimeter').value = 0;
    }

    updateSpeed();
}

function updateSpeed() {
    const complexity = document.getElementById('complexity').value;

    let machineSpeed = 250;
    let efficiency = 0.67;

    if (materialType === 'pvc') {
        if (complexity === 'simple')   { machineSpeed = 250; efficiency = 0.67; }
        if (complexity === 'moderate') { machineSpeed = 200; efficiency = 0.60; }
        if (complexity === 'complex')  { machineSpeed = 100; efficiency = 0.50; }
    } else {
        if (complexity === 'simple')   { machineSpeed = 180; efficiency = 0.75; }
        if (complexity === 'moderate') { machineSpeed = 150; efficiency = 0.65; }
        if (complexity === 'complex')  { machineSpeed = 100; efficiency = 0.50; }
    }

    const effectiveSpeed = Math.round(machineSpeed * efficiency);

    document.getElementById('machineSpeed').textContent = machineSpeed;
    document.getElementById('efficiency').textContent = Math.round(efficiency * 100);
    document.getElementById('effectiveSpeed').textContent = effectiveSpeed;

    document.getElementById('complexDetails').style.display = (complexity === 'complex') ? 'block' : 'none';
    if (complexity !== 'complex') {
        document.getElementById('complexPerimeter').value = 0;
    }
}

/* =========================
   3) Calcul principal (V1 + V2)
========================= */
function calculateCutting() {

    const setupMinutesPerProduct = parseFloat(document.getElementById('setupMinutesPerProduct')?.value) || 0;
    const setupTimeMinutes = setupMinutesPerProduct;

    // =========================
    // ✅ V1 : temps/plaque connu → pas de formulaire fallback
    // =========================
    if (templateCutTimeSeconds > 0) {

        const perSheetMin = templateCutTimeSeconds / 60;

        let lastCoverageRatio = 1;
        if (hasDistribution && !lastIsFull) {
            lastCoverageRatio = distribution?.last_coverage_ratio
                ? Number(distribution.last_coverage_ratio) || 1
                : Math.min(1, lastSheetPoses / productData.posesPerSheet);
        }

        let machineTimeMinutes = 0;
        if (hasDistribution && !lastIsFull) {
            machineTimeMinutes = (fullSheetsCount * perSheetMin) + (perSheetMin * lastCoverageRatio);
        } else {
            machineTimeMinutes = productData.sheets * perSheetMin;
        }

        const totalTimeMinutes = machineTimeMinutes + setupTimeMinutes;
        const totalTimeHours = totalTimeMinutes / 60;

        const cutCost = totalTimeHours * HOURLY_RATE;
        const printCost = parseEuro(printData.totalCost);
        const cumulativeCost = printCost + cutCost;

        // UI (métrages non calculés en V1)
        document.getElementById('resultCutLength').textContent = "-";
        document.getElementById('rainResultRow').style.display = 'none';
        document.getElementById('complexResultRow').style.display = 'none';
        document.getElementById('resultTotalLength').textContent = "-";

        document.getElementById('resultMachineTime').textContent =
            machineTimeMinutes < 60 ? `${machineTimeMinutes.toFixed(1)} min` : `${(machineTimeMinutes/60).toFixed(2)} h`;

        document.getElementById('resultSetupTime').textContent =
            setupTimeMinutes > 0 ? `${setupTimeMinutes.toFixed(1)} min (calage / paramétrage du job)` : `0 min`;

        document.getElementById('resultTotalTime').textContent =
            totalTimeMinutes < 60 ? `${totalTimeMinutes.toFixed(0)} minutes` : `${totalTimeHours.toFixed(2)} heures`;

        document.getElementById('resultExplain').textContent =
            `Mode précis (temps/plaque depuis la fiche produit)` +
            (templateCutNote ? ` — Note : ${templateCutNote}` : '') +
            ((hasDistribution && !lastIsFull)
                ? ` — Dernière plaque partielle (${lastSheetPoses} poses), temps plaque proratisé sur machine uniquement.`
                : '');

        document.getElementById('resultCost').textContent = cutCost.toFixed(2) + ' €';
        document.getElementById('resultCumulativeCost').textContent = cumulativeCost.toFixed(2) + ' €';

        // Stockage

        // ✅ Initialiser si nécessaire
        if (!draft.items) draft.items = [];
        if (!draft.items[i]) draft.items[i] = {};
        
        draft.items[i].cuttingData = {
            mode: "V1",
            setupMinutesPerProduct,
            machineTimeMinutes,
            setupTimeMinutes,
            totalTimeMinutes,
            templateCutTimeSeconds,
            templateCutNote,
            cutCost,
            cumulativeCost,
            sheets: productData.sheets,
            hasDistribution,
            fullSheetsCount,
            lastSheetPoses,
            lastIsFull
        };

        sessionStorage.setItem("quoteDraft", JSON.stringify(draft));

        // ✅ Sauvegarder en BDD
        saveCuttingDataToDB(i, draft.items[i].cuttingData);

        document.getElementById('results').style.display = 'block';
        document.getElementById('noResults').style.display = 'none';
        return;
    }

    // =========================
    // 🟠 V2 : fallback → formulaire requis
    // =========================
    const cutType = document.getElementById('cutType')?.value;
    if (!cutType) {
        alert('Veuillez sélectionner un type de découpe');
        return;
    }

    const cutPerimeter = parseFloat(document.getElementById('cutPerimeter')?.value) || 0;
    const rainPerimeter = parseFloat(document.getElementById('rainPerimeter')?.value) || 0;
    const complexPerimeter = parseFloat(document.getElementById('complexPerimeter')?.value) || 0;
    const complexity = document.getElementById('complexity')?.value || "simple";

    const totalCutLength = cutPerimeter * productData.quantity;
    const totalRainLength = (cutType === 'coupant-rainant') ? (rainPerimeter * productData.quantity) : 0;
    const totalComplexLength = (complexity === 'complex') ? (complexPerimeter * productData.quantity) : 0;

    let machineSpeed = 250;
    let efficiency = 0.67;

    if (materialType === 'pvc') {
        if (complexity === 'simple')   { machineSpeed = 250; efficiency = 0.67; }
        if (complexity === 'moderate') { machineSpeed = 200; efficiency = 0.60; }
        if (complexity === 'complex')  { machineSpeed = 100; efficiency = 0.50; }
    } else {
        if (complexity === 'simple')   { machineSpeed = 180; efficiency = 0.75; }
        if (complexity === 'moderate') { machineSpeed = 150; efficiency = 0.65; }
        if (complexity === 'complex')  { machineSpeed = 100; efficiency = 0.50; }
    }

    const effectiveSpeed = machineSpeed * efficiency;

    let seconds = 0;

    if (totalComplexLength > 0) {
        const simpleLengthMm = Math.max(0, totalCutLength - totalComplexLength);
        seconds += (simpleLengthMm / effectiveSpeed);
        seconds += (totalComplexLength / 50);
    } else {
        seconds += (totalCutLength / effectiveSpeed);
    }

    if (totalRainLength > 0) {
        const rainSpeed = (materialType === 'pvc') ? 200 : 180;
        seconds += (totalRainLength / rainSpeed);
    }

    const machineTimeMinutesV2 = seconds / 60;

    const totalTimeMinutes = machineTimeMinutesV2 + setupTimeMinutes;
    const totalTimeHours = totalTimeMinutes / 60;

    const cutCost = totalTimeHours * HOURLY_RATE;
    const printCost = parseEuro(printData.totalCost);
    const cumulativeCost = printCost + cutCost;

    // UI métrages
    document.getElementById('resultCutLength').textContent = (totalCutLength / 1000).toFixed(1) + ' m';

    if (totalRainLength > 0) {
        document.getElementById('rainResultRow').style.display = 'block';
        document.getElementById('resultRainLength').textContent = (totalRainLength / 1000).toFixed(1) + ' m';
    } else {
        document.getElementById('rainResultRow').style.display = 'none';
    }

    if (totalComplexLength > 0) {
        document.getElementById('complexResultRow').style.display = 'block';
        document.getElementById('resultComplexLength').textContent = (totalComplexLength / 1000).toFixed(1) + ' m';
    } else {
        document.getElementById('complexResultRow').style.display = 'none';
    }

    document.getElementById('resultTotalLength').textContent =
        ((totalCutLength + totalRainLength) / 1000).toFixed(1) + ' m';

    // UI temps
    document.getElementById('resultMachineTime').textContent =
        machineTimeMinutesV2 < 60 ? `${machineTimeMinutesV2.toFixed(1)} min` : `${(machineTimeMinutesV2/60).toFixed(2)} h`;

    document.getElementById('resultSetupTime').textContent =
        setupTimeMinutes > 0 ? `${setupTimeMinutes.toFixed(1)} min (calage / paramétrage du job)` : `0 min`;

    document.getElementById('resultTotalTime').textContent =
        totalTimeMinutes < 60 ? `${totalTimeMinutes.toFixed(0)} minutes` : `${totalTimeHours.toFixed(2)} heures`;

    document.getElementById('resultExplain').textContent =
        `Mode estimation (fallback vitesse/complexité)` +
        (templateCutNote ? ` — Note : ${templateCutNote}` : '');

    // UI coûts
    document.getElementById('resultCost').textContent = cutCost.toFixed(2) + ' €';
    document.getElementById('resultCumulativeCost').textContent = cumulativeCost.toFixed(2) + ' €';

    // Stockage
    draft.items[i].cuttingData = {
        mode: "V2",
        cutType,
        complexity,
        setupMinutesPerProduct,

        cutPerimeter,
        rainPerimeter,
        complexPerimeter,
        totalCutLengthMm: totalCutLength,
        totalRainLengthMm: totalRainLength,
        totalComplexLengthMm: totalComplexLength,

        machineTimeMinutes: machineTimeMinutesV2,
        setupTimeMinutes,
        totalTimeMinutes,

        cutCost,
        cumulativeCost,

        quantity: productData.quantity,
        sheets: productData.sheets,
        posesPerSheet: productData.posesPerSheet
    };

    sessionStorage.setItem("quoteDraft", JSON.stringify(draft));

    // ✅ Sauvegarder en BDD
    saveCuttingDataToDB(i, draft.items[i].cuttingData);

    document.getElementById('results').style.display = 'block';
    document.getElementById('noResults').style.display = 'none';
}

// ✅ Nouvelle fonction pour sauvegarder en BDD
async function saveCuttingDataToDB(itemIndex, cuttingData) {
    try {
        const res = await fetch("{{ route('calculator.save-step') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                step: 'cutting',
                item_index: itemIndex,
                data: cuttingData
            })
        });

        if (!res.ok) {
            console.error("❌ Erreur sauvegarde cutting");
        } else {
            console.log("✅ Cutting sauvegardé en BDD");
        }
    } catch (e) {
        console.error("❌ Erreur réseau cutting:", e);
    }
}

async function goNextAfterCutting() {
    const freshDraft = JSON.parse(sessionStorage.getItem("quoteDraft") || "{}");
    const item = freshDraft?.items?.[i];

    if (!item?.cuttingData) {
        alert("Fais d'abord un calcul avant de continuer 🙂");
        return;
    }

    // Demander au backend quelle est l'étape suivante
    try {
        const res = await fetch(`/calculator/next-step?current_type=cutting&current_item_index=${i}`);
        
        if (!res.ok) {
            console.error("Erreur récupération étape suivante");
            window.location.href = "/calculator/finishing";
            return;
        }

        const data = await res.json();
        
        console.log("✅ Étape suivante:", data);
        
        // Rediriger vers l'étape suivante
        window.location.href = data.url;

    } catch (e) {
        console.error("Erreur navigation:", e);
        window.location.href = "/calculator/finishing";
    }
}
</script>

@endsection


