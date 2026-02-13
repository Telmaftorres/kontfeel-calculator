@extends('admin.layouts.app')

@section('title', 'Impression')

@section('content')
<div class="page-header">
    <h2>🖨️ Impression</h2>
    <a href="javascript:history.back()" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <!-- Colonne gauche : Configuration -->
    <div class="card" style="padding: 30px;">
        <h3 style="margin-bottom: 20px;">Configuration</h3>

        <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
            <strong>Récapitulatif produit :</strong><br>
            <span id="productSummary">-</span><br>
            <span id="sheetsSummary">-</span><br>
            <span id="coverageSummary" style="color: #667eea; font-weight: bold;">-</span>
        </div>

        <div class="form-group">
            <label>Type d'impression *</label>
            <select id="printType" onchange="loadPrintTypeDetails()">
                <option value="">-- Choisir --</option>
                @foreach($printTypes as $type)
                    <option value="{{ $type->id }}"
                        data-recto="{{ $type->recto ? '1' : '0' }}"
                        data-verso="{{ $type->verso ? '1' : '0' }}"
                        data-type="{{ $type->recto_verso_type ?? '' }}"
                        data-price="{{ (float)$type->price_per_m2 }}">
                        {{ $type->name }}
                        @if($type->specification)
                            ({{ $type->specification }})
                        @endif
                    </option>
                @endforeach
            </select>
        </div>

        <div id="printOptions" style="display: none;">
            <div class="form-group">
                <label>Configuration impression</label>
                <div id="printSides"></div>
            </div>

            <div class="form-group" style="margin-top: 10px;">
                <label style="display:flex; align-items:center; gap:10px;">
                    <input type="checkbox" id="applat" style="width:auto;">
                    <span><strong>Applat</strong> (1 couleur) — majoration +{{ config('kontfeel.printing.applat_markup_percent', 5) }}%</span>
                </label>
                <small style="color:#666;">
                    Appliqué sur le total impression (temps machine + encre).
                </small>
            </div>

            <div class="form-group" id="versoOptions" style="display: none; margin-left: 20px; padding: 10px; background: #f0f4ff; border-radius: 6px;">
                <label>Le verso est :</label>
                <label style="display: flex; align-items: center; margin-bottom: 8px;">
                    <input type="radio" name="versoType" value="identical" checked style="width: auto; margin-right: 8px;">
                    Identique au recto
                </label>
                <label style="display: flex; align-items: center;">
                    <input type="radio" name="versoType" value="different" style="width: auto; margin-right: 8px;">
                    Différent du recto
                </label>
            </div>

            <div class="form-group">
                <label>Intensité des couleurs</label>
                <select id="colorIntensity" onchange="updateInkConsumption()">
                    <option value="light">Clair (5-10ml/plaque)</option>
                    <option value="medium" selected>Moyen (15-25ml/plaque)</option>
                    <option value="dark">Foncé (30-40ml/plaque)</option>
                    <option value="custom">Personnalisé</option>
                </select>
                <input type="number" id="customInk" placeholder="ml/plaque" style="display: none; margin-top: 10px;">
            </div>

            <div class="form-group">
                <label>Consommation d'encre estimée</label>
                <input type="number" id="inkPerSheet" value="20" style="background: #f8f9fa;">
                <small style="color: #666;">ml par plaque (si plaque pleine)</small>
            </div>
        </div>

        <button onclick="calculate()" class="btn btn-success" style="width: 100%; margin-top: 20px;">
            🧮 Calculer les coûts d'impression
        </button>
    </div>

    <!-- Colonne droite : Résultats -->
    <div class="card" style="padding: 30px;">
        <h3 style="margin-bottom: 20px;">💰 Détail des coûts d'impression</h3>

        <div id="results" style="display: none;">
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="margin-bottom: 10px; color: #333;">📊 Métriques</h4>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <div style="font-size: 12px; color: #666;">Surface/plaque</div>
                        <div style="font-weight: bold;" id="resultSheetArea">-</div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: #666;">Taux couverture</div>
                        <div style="font-weight: bold;" id="resultCoverage">-</div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: #666;">Nb de plaques</div>
                        <div style="font-weight: bold;" id="resultSheets">-</div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: #666;">Faces imprimées</div>
                        <div style="font-weight: bold;" id="resultSides">-</div>
                    </div>
                </div>
            </div>

            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="margin-bottom: 10px; color: #333;">⏱️ Temps d'impression</h4>
                <div style="font-size: 20px; font-weight: bold; color: #667eea;" id="resultTime">-</div>
                <div style="font-size: 14px; color: #666;" id="resultTimeDetail">-</div>
            </div>

            <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="margin-bottom: 10px; color: #333;">💧 Consommation d'encre</h4>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <div style="font-size: 12px; color: #666;">Total encre</div>
                        <div style="font-weight: bold;" id="resultInkTotal">-</div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: #666;">Coût encre</div>
                        <div style="font-weight: bold; color: #dc3545;" id="resultInkCost">-</div>
                    </div>
                </div>
            </div>

            <div style="background: #d4edda; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="margin-bottom: 10px; color: #333;">💰 Coûts détaillés</h4>
                <div style="margin-bottom: 8px;">
                    <span style="color: #666;">Coût temps machine :</span>
                    <span style="float: right; font-weight: bold;" id="resultTimeCost">-</span>
                </div>
                <div style="margin-bottom: 8px;">
                    <span style="color: #666;">Coût encre :</span>
                    <span style="float: right; font-weight: bold;" id="resultInkCostLine">-</span>
                </div>
                <div id="applatLine" style="margin-bottom: 8px; display:none;">
                    <span style="color: #666;">Majoration Applat :</span>
                    <span style="float: right; font-weight: bold;" id="resultApplatMarkup">-</span>
                </div>
                <hr style="margin: 10px 0;">
                <div style="font-size: 18px;">
                    <span>TOTAL :</span>
                    <span style="float: right; font-weight: bold; color: #28a745;" id="resultTotalCost">-</span>
                </div>
            </div>

            <button onclick="goToNextStep()" class="btn btn-success" style="width: 100%;">
                Continuer vers Découpe →
            </button>
        </div>

        <div id="noResults" style="text-align: center; padding: 40px; color: #999;">
            <div style="font-size: 48px; margin-bottom: 10px;">🖨️</div>
            <p>Configurez l'impression et cliquez sur "Calculer"</p>
        </div>
    </div>
</div>

<script>
/* =========================
   1) Récupération du bon item (multi-produit)
========================= */

const MACHINE_PRINT = { width: 2000, height: 2500 }; // mm - machine unique
const MATERIAL_DOUBLE_PRINTING = {{ ($product->material->double_printing ?? false) ? 'true' : 'false' }};

// ✅ IMPORTANT : point-virgule + fallback safe
const APPLAT_MARKUP_PERCENT = Number({{ (int) config('kontfeel.printing.applat_markup_percent', 5) }}) || 0;

const draft = JSON.parse(sessionStorage.getItem("quoteDraft") || "{}");
const params = new URLSearchParams(window.location.search);
const itemIndex = Number(params.get("i") || 0);
const productIdFromUrl = params.get("product") || null;

// ✅ Les données viennent du backend PHP, pas besoin de vérifier sessionStorage

// ✅ Initialiser si nécessaire
if (!draft.items) draft.items = [];
if (!draft.items[itemIndex]) draft.items[itemIndex] = {};

const item = draft.items[itemIndex];
const plates = item.platesData;

console.log("DEBUG MATERIAL (server product)", {
  productIdFromUrl: productId,
  materialFromServer: {
    id: {{ (int)($product->material->id ?? 0) }},
    name: @json($product->material->name ?? null),
    sheet_width: {{ (int)($product->material->sheet_width ?? 0) }},
    sheet_height: {{ (int)($product->material->sheet_height ?? 0) }},
    double_printing: {{ ($product->material->double_printing ?? false) ? 'true' : 'false' }},
  }
});

if (!plates?.product || !plates?.quantity || !plates?.sheets_needed || !plates?.poses_per_sheet) {
    alert("⚠️ Données plaques manquantes pour ce produit. Reprends l’étape plaques.");
    window.location.href = "/calculator/calculate?i=" + itemIndex + "&product=" + productId;
}

/* =========================
   2) Constantes + produit
========================= */
const PRINT_SPEED_REFERENCE = {
    width: 1770,   // mm
    height: 1200,  // mm
    time: 3.5      // minutes
};

const HOURLY_RATE = 30;          // €/heure
const INK_PRICE_PER_LITER = 95;  // €/L

const productData = {
    name: plates.product.name,
    width: Number(plates.product.width),
    height: Number(plates.product.height),
    material: plates.product.material || '',
    sheetWidth: Number(plates.product.sheetWidth),
    sheetHeight: Number(plates.product.sheetHeight),

    quantity: Number(plates.quantity),
    sheets: Number(plates.sheets_needed),
    posesPerSheet: Number(plates.poses_per_sheet),
};

// Distribution (plaques pleines + dernière partielle)
const distribution = plates.distribution || null;
const hasDistribution = !!distribution?.poses_per_sheet;

const fullSheetsCount = hasDistribution ? Number(distribution.full_sheets_count) : 0;
const lastSheetPoses = hasDistribution ? Number(distribution.last_sheet_poses) : productData.posesPerSheet;
const lastIsFull = hasDistribution ? !!distribution.last_sheet_is_full : true;
const lastCoverageRatio = hasDistribution ? Number(distribution.last_sheet_coverage_ratio) : 1;


/* =========================
   2bis) Couverture - pleine vs dernière
========================= */
function calculateCoverageForPoses(posesCount) {
    const sheetArea = productData.sheetWidth * productData.sheetHeight; // mm²
    const productsArea = (productData.width * productData.height) * Number(posesCount || 0); // mm²
    if (!sheetArea || !productsArea) return 0;
    return Math.round((productsArea / sheetArea) * 100);
}

const coverageFullPercent = calculateCoverageForPoses(productData.posesPerSheet);
const coverageLastPercent = hasDistribution ? calculateCoverageForPoses(lastSheetPoses) : coverageFullPercent;

// Récap UI
document.getElementById('productSummary').textContent =
    `${productData.name} - ${productData.width}×${productData.height}mm - ${productData.quantity} exemplaires`;

document.getElementById('sheetsSummary').textContent =
    (hasDistribution && !lastIsFull)
        ? `${productData.sheets} plaques : ${fullSheetsCount} pleines × ${productData.posesPerSheet} poses + 1 dernière × ${lastSheetPoses} poses`
        : `${productData.sheets} plaques × ${productData.posesPerSheet} poses`;

document.getElementById('coverageSummary').textContent =
    (hasDistribution && !lastIsFull)
        ? `Couverture pleine : ${coverageFullPercent}% — Dernière plaque : ${lastSheetPoses} poses (${coverageLastPercent}%)`
        : `Taux de couverture : ${coverageFullPercent}%`;

/* =========================
   3) UI PrintType
========================= */
function loadPrintTypeDetails() {
    const select = document.getElementById('printType');
    const option = select.options[select.selectedIndex];

    if (!option.value) {
        document.getElementById('printOptions').style.display = 'none';
        return;
    }

    const hasRecto = option.dataset.recto === '1';
    const hasVerso = option.dataset.verso === '1';

    let sidesHtml = '';

    if (hasRecto && hasVerso) {
        sidesHtml = `
            <label style="display: flex; align-items: center; margin-bottom: 8px;">
                <input type="checkbox" id="printRecto" checked style="width: auto; margin-right: 8px;">
                Recto
            </label>
            <label style="display: flex; align-items: center;">
                <input type="checkbox" id="printVerso" onchange="toggleVersoOptions()" style="width: auto; margin-right: 8px;">
                Verso
            </label>
        `;
    } else if (hasRecto) {
        sidesHtml = '<p style="color: #666;">✓ Recto uniquement</p>';
    } else if (hasVerso) {
        sidesHtml = '<p style="color: #666;">✓ Verso uniquement</p>';
    }

    document.getElementById('printSides').innerHTML = sidesHtml;
    document.getElementById('printOptions').style.display = 'block';
    document.getElementById('versoOptions').style.display = 'none';
}

function toggleVersoOptions() {
    const versoChecked = document.getElementById('printVerso')?.checked || false;
    document.getElementById('versoOptions').style.display = versoChecked ? 'block' : 'none';
}

function updateInkConsumption() {
    const intensity = document.getElementById('colorIntensity').value;
    const customInkInput = document.getElementById('customInk');
    const inkPerSheetInput = document.getElementById('inkPerSheet');

    if (intensity === 'custom') {
        customInkInput.style.display = 'block';
        customInkInput.focus();
        customInkInput.oninput = function() {
            inkPerSheetInput.value = this.value;
        };
    } else {
        customInkInput.style.display = 'none';
        customInkInput.oninput = null;

        const inkValues = { light: 7.5, medium: 20, dark: 35 };
        inkPerSheetInput.value = inkValues[intensity] ?? 20;
    }
}

function canDoublePrint(sheetW, sheetH) {
    const MW = MACHINE_PRINT.width;
    const MH = MACHINE_PRINT.height;

    if (!sheetW || !sheetH || !MW || !MH) return false;

    const fitsNormal = (2 * sheetW <= MW) && (sheetH <= MH);
    const fitsRotated = (2 * sheetH <= MW) && (sheetW <= MH);

    return fitsNormal || fitsRotated;
}

/* =========================
   4) Calcul impression
========================= */
function calculate() {
    const select = document.getElementById('printType');
    const option = select.options[select.selectedIndex];

    if (!option.value) {
        alert("Veuillez sélectionner un type d'impression");
        return;
    }

    const hasRecto = option.dataset.recto === '1';
    const hasVerso = option.dataset.verso === '1';
    let sidesCount = 0;
    let sidesText = '';

    if (hasRecto && hasVerso) {
        const printRecto = document.getElementById('printRecto')?.checked || false;
        const printVerso = document.getElementById('printVerso')?.checked || false;

        if (printRecto && printVerso) {
            const versoType = document.querySelector('input[name="versoType"]:checked')?.value || 'identical';
            sidesCount = 2;

            sidesText = versoType === 'identical'
                ? 'Recto + Verso (identique)'
                : 'Recto + Verso (différent)';
        }
        else if (printRecto) {
            sidesCount = 1;
            sidesText = 'Recto seul';
        } else if (printVerso) {
            sidesCount = 1;
            sidesText = 'Verso seul';
        }
    } else {
        sidesCount = 1;
        sidesText = hasRecto ? 'Recto seul' : 'Verso seul';
    }

    if (sidesCount === 0) {
        alert('Veuillez sélectionner au moins une face à imprimer');
        return;
    }

    const sheetArea = (productData.sheetWidth * productData.sheetHeight) / 1_000_000;
    const referenceArea = (PRINT_SPEED_REFERENCE.width * PRINT_SPEED_REFERENCE.height) / 1_000_000;

    if (!sheetArea || !referenceArea) {
        alert("Impossible de calculer : dimensions plaque manquantes.");
        return;
    }

    const minutesPerSheet = (sheetArea / referenceArea) * PRINT_SPEED_REFERENCE.time;

    const doublePhysicallyPossible = canDoublePrint(productData.sheetWidth, productData.sheetHeight);
    const nUp = (MATERIAL_DOUBLE_PRINTING && doublePhysicallyPossible) ? 2 : 1;

    let totalPrintTime = 0;

    if (hasDistribution && !lastIsFull) {
        const fullPasses = Math.ceil(fullSheetsCount / nUp);
        const lastPasses = 1;

        const fullTime = fullPasses * minutesPerSheet;
        const lastTime = lastPasses * (minutesPerSheet * lastCoverageRatio);

        totalPrintTime = (fullTime + lastTime) * sidesCount;
    } else {
        const passes = Math.ceil(productData.sheets / nUp);
        totalPrintTime = minutesPerSheet * passes * sidesCount;
    }

    const hoursTime = totalPrintTime / 60;

    const inkPerSheet = Number(document.getElementById('inkPerSheet').value || 0);

    let totalInk = inkPerSheet * productData.sheets * sidesCount;

    if (hasDistribution && !lastIsFull) {
        const fullSheets = fullSheetsCount;
        const lastSheetInk = inkPerSheet * lastCoverageRatio;
        totalInk = ((fullSheets * inkPerSheet) + lastSheetInk) * sidesCount;
    }

    const inkCost = (totalInk / 1000) * INK_PRICE_PER_LITER;

    const timeCost = hoursTime * HOURLY_RATE;
    const totalCostBase = timeCost + inkCost;

    // ✅ Applat = +X%
    const applatChecked = document.getElementById('applat')?.checked || false;
    const applatFactor = applatChecked ? (1 + (APPLAT_MARKUP_PERCENT / 100)) : 1;

    const totalCost = totalCostBase * applatFactor;
    const applatMarkupAmount = totalCost - totalCostBase;

    // affichage
    document.getElementById('resultSheetArea').textContent = sheetArea.toFixed(2) + ' m²';
    document.getElementById('resultCoverage').textContent =
        (hasDistribution && !lastIsFull)
            ? `${coverageFullPercent}% (pleine) / ${coverageLastPercent}% (dernière)`
            : `${coverageFullPercent}%`;

    document.getElementById('resultSheets').textContent = productData.sheets;
    document.getElementById('resultSides').textContent = sidesText;

    document.getElementById('resultTime').textContent =
        totalPrintTime < 60
            ? Math.round(totalPrintTime) + ' minutes'
            : hoursTime.toFixed(1) + ' heures';

    let timeDetail = '';

    if (hasDistribution && !lastIsFull) {
        const fullPasses = Math.ceil(fullSheetsCount / nUp);
        timeDetail =
            `${minutesPerSheet.toFixed(1)} min/passage × ${fullPasses} passage(s)` +
            (nUp === 2 ? ` (2 plaques/passage)` : ``) +
            ` + (${(minutesPerSheet * lastCoverageRatio).toFixed(1)} min dernière) × ${sidesCount} face(s)`;
    } else {
        const passes = Math.ceil(productData.sheets / nUp);
        timeDetail =
            `${minutesPerSheet.toFixed(1)} min/passage × ${passes} passage(s)` +
            (nUp === 2 ? ` (2 plaques/passage)` : ``) +
            ` × ${sidesCount} face(s)`;
    }

    document.getElementById('resultTimeDetail').textContent = timeDetail;

    document.getElementById('resultInkTotal').textContent =
        totalInk < 1000 ? totalInk.toFixed(0) + ' ml' : (totalInk / 1000).toFixed(2) + ' L';

    document.getElementById('resultInkCost').textContent = inkCost.toFixed(2) + ' €';
    document.getElementById('resultTimeCost').textContent = timeCost.toFixed(2) + ' €';
    document.getElementById('resultInkCostLine').textContent = inkCost.toFixed(2) + ' €';
    document.getElementById('resultTotalCost').textContent = totalCost.toFixed(2) + ' €';

    // ✅ Afficher / cacher la ligne applat
    if (applatChecked) {
        document.getElementById('applatLine').style.display = 'block';
        document.getElementById('resultApplatMarkup').textContent = applatMarkupAmount.toFixed(2) + ' €';
    } else {
        document.getElementById('applatLine').style.display = 'none';
        document.getElementById('resultApplatMarkup').textContent = '-';
    }

    document.getElementById('results').style.display = 'block';
    document.getElementById('noResults').style.display = 'none';

    // SAUVEGARDE DANS L'ITEM COURANT
    item.printData = {
        printTypeId: Number(option.value),
        printTypeLabel: option.textContent.trim(),
        sidesCount,
        sidesText,

        // double print
        nUp,
        doublePhysicallyPossible,
        materialDoublePrinting: MATERIAL_DOUBLE_PRINTING,
        machine: MACHINE_PRINT,

        // applat
        applat: applatChecked,
        applatMarkupPercent: APPLAT_MARKUP_PERCENT,
        totalCostBase,
        applatMarkupAmount,

        // encre
        inkPerSheet,
        totalInk,
        inkCost,

        // temps
        minutesPerSheet,
        totalPrintTimeMinutes: totalPrintTime,
        timeCost,

        // total final (avec applat si coché)
        totalCost,

        // métriques
        sheetArea,
        coverageFullPercent,
        coverageLastPercent,

        // infos plaques
        sheets: productData.sheets,
        posesPerSheet: productData.posesPerSheet,
        quantity: productData.quantity,

        // distribution
        hasDistribution,
        fullSheetsCount,
        lastSheetPoses,
        lastIsFull,
        lastCoverageRatio
    };

    draft.items[itemIndex] = item;
    sessionStorage.setItem("quoteDraft", JSON.stringify(draft));
    console.log("✅ printData enregistré pour item", itemIndex, item.printData);

    // ✅ Sauvegarder en BDD
    savePrintDataToDB(itemIndex, item.printData);
}

// ✅ Nouvelle fonction pour sauvegarder en BDD
async function savePrintDataToDB(itemIndex, printData) {
    try {
        const res = await fetch("{{ route('calculator.save-step') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                step: 'printing',
                item_index: itemIndex,
                data: printData
            })
        });

        if (!res.ok) {
            console.error("❌ Erreur sauvegarde printing");
        } else {
            console.log("✅ Printing sauvegardé en BDD");
        }
    } catch (e) {
        console.error("❌ Erreur réseau printing:", e);
    }
}

/* =========================
   5) Navigation
========================= */
async function goToNextStep() {
    const freshDraft = JSON.parse(sessionStorage.getItem("quoteDraft") || "{}");
    const item = freshDraft?.items?.[itemIndex];

    if (!item?.printData) {
        alert("Fais d'abord un calcul avant de continuer 🙂");
        return;
    }

    // ✅ NOUVEAU : Demander au backend quelle est l'étape suivante
    try {
        const res = await fetch(`/calculator/next-step?current_type=printing&current_item_index=${itemIndex}`);
        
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


