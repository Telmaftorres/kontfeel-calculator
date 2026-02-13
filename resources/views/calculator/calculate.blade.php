@extends('admin.layouts.app')

@section('title', 'Calcul des Plaques')

@section('content')

<div class="page-header">
    <h2>📐 Calcul des Plaques</h2>
    <a href="{{ route('calculator.create') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div style="max-width: 1200px; margin: 0 auto; width: 100%; padding: 0 12px;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; width: 100%;">

        <!-- Colonne gauche : Informations produit -->
        <div class="card" style="padding: 30px; box-sizing: border-box;">
            <h3 style="margin-bottom: 20px;">📦 Produit</h3>

            <div style="margin-bottom: 20px;">
                <strong>Nom :</strong> <span id="productName">-</span><br>
                <strong>Dimensions produit :</strong> <span id="productDimensions">-</span>
                @php
                    $calculator = new \App\Services\FlatDimensionsCalculator();
                    $isFlatCalculation = $calculator->requiresFlatCalculation($product->name ?? '');
                @endphp
                @if($isFlatCalculation)
                    <span style="display: inline-block; margin-left: 10px; padding: 3px 8px; background: #fff3cd; color: #856404; border-radius: 4px; font-size: 11px; font-weight: bold;">
                        📐 DIMENSIONS À PLAT
                    </span>
                @endif
                <br>
                <strong>Matière :</strong> <span id="productMaterial">-</span><br>
                <strong>Dimensions feuille :</strong> <span id="sheetDimensions">-</span><br>
                <strong>Prix plaque matière :</strong> <span id="sheetPriceLabel">-</span><br>
                <strong>Quantité nécessaire :</strong> <span id="productQuantity" style="color: #667eea; font-weight: bold;">-</span>
            </div>

            <hr style="margin: 20px 0;">

            <div class="form-group">
                <label>Mode de découpe</label>
                <div style="display: flex; gap: 20px;">
                    <label style="display: flex; align-items: center; cursor: pointer;">
                        <input type="radio" name="cutting_mode" value="margin" checked style="width: auto; margin-right: 8px;">
                        Avec marges (10mm)
                    </label>
                    <label style="display: flex; align-items: center; cursor: pointer;">
                        <input type="radio" name="cutting_mode" value="edge" style="width: auto; margin-right: 8px;">
                        Bord à bord
                    </label>
                </div>
            </div>

            <button type="button" onclick="calculatePlates()" class="btn btn-success" style="width: 100%;">
                🧮 Calculer
            </button>
        </div>

        <!-- Colonne droite : Résultats -->
        <div class="card" style="padding: 30px; box-sizing: border-box;">
            <h3 style="margin-bottom: 20px;">📊 Résultats</h3>

            <div id="results" style="display: none;">

                <!-- OPTIMAL -->
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="font-size: 14px; margin-bottom: 5px;">✨ Configuration optimale</div>
                    <div style="font-size: 32px; font-weight: bold;" id="bestPoses">-</div>
                    <div style="font-size: 14px; margin-top: 5px;" id="bestLayout">-</div>
                    <div style="margin-top: 15px; background: rgba(255,255,255,0.2); padding: 15px; border-radius: 6px;">
                        <canvas id="bestCanvas" width="300" height="200"></canvas>
                    </div>

                    <button type="button"
                            class="btn btn-light"
                            style="width:100%; margin-top:12px;"
                            onclick="selectConfig('best')"
                            id="btnSelectBest">
                        ✅ Sélectionner cette configuration
                    </button>
                </div>

                <!-- ALTERNATIVE -->
                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="font-size: 14px; color: #666; margin-bottom: 5px;">Configuration alternative</div>
                    <div style="font-size: 24px; font-weight: bold; color: #667eea;" id="altPoses">-</div>
                    <div style="font-size: 14px; color: #666; margin-top: 5px;" id="altLayout">-</div>
                    <div style="margin-top: 15px; background: white; padding: 15px; border-radius: 6px; border: 1px solid #e0e0e0;">
                        <canvas id="altCanvas" width="300" height="200"></canvas>
                    </div>

                    <button type="button"
                            class="btn btn-light"
                            style="width:100%; margin-top:12px;"
                            onclick="selectConfig('alt')"
                            id="btnSelectAlt">
                        Sélectionner cette configuration
                    </button>
                </div>

                <!-- Feuilles -->
                <div style="background: #48bb78; color: white; padding: 20px; border-radius: 8px; margin-bottom: 12px;">
                    <div style="font-size: 14px; margin-bottom: 5px;">Feuilles nécessaires</div>
                    <div style="font-size: 32px; font-weight: bold;" id="sheetsNeeded">-</div>
                    <div style="font-size: 14px; margin-top: 5px;">pour <span id="totalQuantity">-</span> exemplaires</div>
                </div>

                <!-- Coût matière -->
                <div style="background:#fff3cd; padding:14px; border-radius:8px; margin-bottom: 20px;">
                    <div style="font-weight:700; margin-bottom:6px;">💶 Coût matière (plaques)</div>
                    <div style="display:flex; justify-content:space-between;">
                        <span>Prix / plaque</span>
                        <strong id="sheetPriceResult">-</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-top:6px;">
                        <span>Total plaques</span>
                        <strong id="sheetCountResult">-</strong>
                    </div>
                    <hr style="margin:10px 0;">
                    <div style="display:flex; justify-content:space-between; font-size:18px;">
                        <span>Total matière</span>
                        <strong id="sheetsCostResult">-</strong>
                    </div>
                </div>

                <button type="button" onclick="goToNextStep()" class="btn btn-success" style="width: 100%;">
                    Continuer vers Impression →
                </button>
            </div>

            <div id="noResults" style="text-align: center; padding: 40px; color: #999;">
                <div style="font-size: 48px; margin-bottom: 10px;">📐</div>
                <p>Renseignez la quantité et cliquez sur "Calculer"</p>
            </div>
        </div>

    </div>
</div>

<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
/**
 * 0) Lecture devis + index item
 */
const draft = JSON.parse(sessionStorage.getItem("quoteDraft") || "{}");
 const params = new URLSearchParams(window.location.search);
const itemIndex = Number(params.get("i") || @json($i ?? 0));
const productIdFromUrl = params.get("product") || null;

// ✅ NOUVEAU : Ne plus vérifier draft.items[itemIndex] ici
// Le backend PHP a déjà chargé les bonnes données depuis la BDD

/**
 * 1) Données produit (source PHP fiable)
 */
const productData = {
    id: Number(productIdFromUrl || 0),
    name: @json($product->name),

    width: Number(@json((int) ($productWidth ?? 0))),
    height: Number(@json((int) ($productHeight ?? 0))),
    depth: Number(@json((int) ($productDepth ?? 0))),

    material: @json(optional($product->material)->name ?? "-"),
    sheetWidth: Number(@json((int) ($sheetWidth ?? 0))),
    sheetHeight: Number(@json((int) ($sheetHeight ?? 0))),

    sheetPrice: Number(@json((float) (optional($product->material)->sheet_price ?? 0)))
};

// UI produit
document.getElementById('productName').textContent = productData.name;

// ✅ Afficher selon le schéma dimensionnel
const schema = @json($product->dimension_schema ?? 'WH');
let dimensionsText = '';

if (schema === 'HWD') {
    dimensionsText = productData.height + ' × ' + productData.width + ' × ' + (productData.depth || 0) + ' mm (H×L×P)';
} else {
    dimensionsText = productData.width + ' × ' + productData.height + ' mm (L×H)';
}

document.getElementById('productDimensions').textContent = dimensionsText;
document.getElementById('productMaterial').textContent = productData.material;
document.getElementById('sheetDimensions').textContent = productData.sheetWidth + ' × ' + productData.sheetHeight + ' mm';
document.getElementById('sheetPriceLabel').textContent = (productData.sheetPrice || 0).toFixed(2) + " €";
document.getElementById('productQuantity').textContent = @json($currentItem->quantity ?? 1);

/**
 * Etat
 */
let lastPlatesCandidates = null; // { best, alt, quantity, sheetPrice }
let selectedConfigKey = "best";

/**
 * Helpers - grille simple
 */
function gridCount(sheetW, sheetH, itemW, itemH, gapW, gapH) {
    const cols = Math.floor((sheetW + gapW) / (itemW + gapW));
    const rows = Math.floor((sheetH + gapH) / (itemH + gapH));
    return {
        cols: Math.max(0, cols),
        rows: Math.max(0, rows),
        poses: Math.max(0, cols) * Math.max(0, rows)
    };
}

function usedSize(cols, rows, itemW, itemH, gapW, gapH) {
    if (cols <= 0 || rows <= 0) return { usedW: 0, usedH: 0 };
    return {
        usedW: (cols * itemW) + ((cols - 1) * gapW),
        usedH: (rows * itemH) + ((rows - 1) * gapH)
    };
}

/**
 * MIX MULTI-BANDES :
 * - grille principale en (w,h)
 * - + bande du bas en rotation (h,w) sur TOUTE la largeur usable
 * - + bande de droite en rotation (h,w) sur la HAUTEUR de la grille principale (pour éviter chevauchement)
 */
function mixedCountMulti(sheetW, sheetH, w, h, gapW, gapH) {
    const main = gridCount(sheetW, sheetH, w, h, gapW, gapH);
    const mainUsed = usedSize(main.cols, main.rows, w, h, gapW, gapH);

    // reste à droite / en bas (en mm, dans la zone usable)
    const remRightW  = sheetW - mainUsed.usedW - (main.cols > 0 ? gapW : 0);
    const remBottomH = sheetH - mainUsed.usedH - (main.rows > 0 ? gapH : 0);

    // bande du bas : sur toute la largeur sheetW, hauteur remBottomH
    const bottom = (remBottomH > 0) ? gridCount(sheetW, remBottomH, h, w, gapW, gapH) : { cols:0, rows:0, poses:0 };

    // bande de droite : largeur remRightW, hauteur = hauteur utilisée par la grille principale (pas toute la plaque)
    const rightHeight = mainUsed.usedH; // pas de chevauchement avec le bas
    const right = (remRightW > 0 && rightHeight > 0)
        ? gridCount(remRightW, rightHeight, h, w, gapW, gapH)
        : { cols:0, rows:0, poses:0 };

    return {
        type: "mix",
        poses: main.poses + bottom.poses + right.poses,
        main,
        bottom,
        right
    };
}

/**
 * Label MIX clair : principal + bas + droite
 */
function mixLabel(cfg) {
    const m = cfg.mix;
    const main = m.main;
    const bottom = m.bottom;
    const right = m.right;

    const parts = [];
    parts.push(`principal ${main.poses} (${main.cols}×${main.rows})`);
    if (bottom.poses > 0) parts.push(`bas ${bottom.poses} (${bottom.cols}×${bottom.rows})`);
    if (right.poses > 0) parts.push(`droite ${right.poses} (${right.cols}×${right.rows})`);

    return `MIX : ${parts.join(" + ")} = ${cfg.poses}`;
}

/**
 * 3) Calcul plaques
 */
function calculatePlates() {
    const quantity = @json($currentItem->quantity ?? 1);
    const cuttingMode = document.querySelector('input[name="cutting_mode"]:checked')?.value || "margin";

    if (!quantity || quantity < 1) {
        alert('Veuillez entrer une quantité valide');
        return;
    }

    if (!productData.width || !productData.height || !productData.sheetWidth || !productData.sheetHeight) {
        alert("⚠️ Dimensions manquantes (produit ou plaque). Vérifie le template + matière.");
        return;
    }

    // paramètres espaces + zone usable
    const gap = (cuttingMode === 'margin') ? 5 : 0;
    const usableW = (cuttingMode === 'margin') ? (productData.sheetWidth - 20) : productData.sheetWidth;
    const usableH = (cuttingMode === 'margin') ? (productData.sheetHeight - 20) : productData.sheetHeight;

    // 1) layouts "purs"
    const pure1 = gridCount(usableW, usableH, productData.width, productData.height, gap, gap);
    const pure2 = gridCount(usableW, usableH, productData.height, productData.width, gap, gap);

    // 2) layouts "mix multi-bandes"
    const mix1 = mixedCountMulti(usableW, usableH, productData.width, productData.height, gap, gap);
    const mix2 = mixedCountMulti(usableW, usableH, productData.height, productData.width, gap, gap);

    // candidats
    const candidates = [
        {
            type: "pure",
            poses: pure1.poses,
            cols: pure1.cols,
            rows: pure1.rows,
            orientation: "horizontal",
            width: productData.width,
            height: productData.height
        },
        {
            type: "pure",
            poses: pure2.poses,
            cols: pure2.cols,
            rows: pure2.rows,
            orientation: "vertical",
            width: productData.height,
            height: productData.width
        },
        {
            type: "mix",
            poses: mix1.poses,
            mix: { main: mix1.main, bottom: mix1.bottom, right: mix1.right },
            // pour compat canvas: cols/rows = main
            cols: mix1.main.cols,
            rows: mix1.main.rows,
            orientation: "mix",
            width: productData.width,
            height: productData.height
        },
        {
            type: "mix",
            poses: mix2.poses,
            mix: { main: mix2.main, bottom: mix2.bottom, right: mix2.right },
            cols: mix2.main.cols,
            rows: mix2.main.rows,
            orientation: "mix",
            width: productData.height,
            height: productData.width
        }
    ].filter(c => Number(c.poses) > 0);

    if (!candidates.length) {
        alert("⚠️ Aucun placement possible (produit trop grand pour la plaque).");
        return;
    }

    // Trier par poses desc
    candidates.sort((a, b) => b.poses - a.poses);
    const best = candidates[0];
    const alt  = candidates[1] || candidates[0];

    // UI poses + textes
    document.getElementById('bestPoses').textContent = best.poses + ' poses';
    document.getElementById('bestLayout').textContent =
        (best.type === "mix") ? mixLabel(best) : `${best.cols} × ${best.rows} (${best.orientation})`;

    document.getElementById('altPoses').textContent = alt.poses + ' poses';
    document.getElementById('altLayout').textContent =
        (alt.type === "mix") ? mixLabel(alt) : `${alt.cols} × ${alt.rows} (${alt.orientation})`;

    // Canvas
    drawLayout('bestCanvas', best, true);
    drawLayout('altCanvas', alt, false);

    // Affichage résultats
    document.getElementById('results').style.display = 'block';
    document.getElementById('noResults').style.display = 'none';

    // Stockage du choix possible
    const sheetPrice = Number(productData.sheetPrice || 0);
    lastPlatesCandidates = { best, alt, quantity, sheetPrice };

    // charge selection précédente si existante
    selectedConfigKey = (draft.items[itemIndex]?.platesData?.selected_config) || "best";
    if (selectedConfigKey !== "alt") selectedConfigKey = "best";

    // applique selection => feuilles + coût + save
    applySelectedConfig();
}

/**
 * Sélection de la config best/alt -> devient vérité pour la suite
 */
function selectConfig(key) {
    if (!lastPlatesCandidates) return;
    selectedConfigKey = (key === "alt") ? "alt" : "best";
    applySelectedConfig();
}

function applySelectedConfig() {
    const { best, alt, quantity, sheetPrice } = lastPlatesCandidates || {};
    if (!best || !quantity) return;

    // ✅ NOUVEAU : Initialiser draft.items[itemIndex] s'il n'existe pas
    if (!draft.items) {
        draft.items = [];
    }
    
    if (!draft.items[itemIndex]) {
        draft.items[itemIndex] = {
            platesData: null,
            printData: null,
            cuttingData: null
        };
    }

    const chosen = (selectedConfigKey === "alt") ? alt : best;

    const posesPerSheet = Number(chosen.poses || 0);
    const sheetsNeeded = Math.ceil(quantity / posesPerSheet);

    const fullSheetsCount = Math.floor(quantity / posesPerSheet);
    const lastSheetPoses = quantity - (fullSheetsCount * posesPerSheet);

    // Si quantity tombe pile : lastSheetPoses = 0, donc dernière plaque = pleine
    const effectiveLastSheetPoses = (lastSheetPoses === 0) ? posesPerSheet : lastSheetPoses;

    // Nombre de plaques “pleines” au sens remplissage
    const filledSheetsCount = (lastSheetPoses === 0) ? sheetsNeeded : fullSheetsCount;

    const lastSheetCoverageRatio = posesPerSheet > 0
        ? (effectiveLastSheetPoses / posesPerSheet)
        : 0;

    const sheetsCost = sheetsNeeded * (Number(sheetPrice || 0));


    // UI feuilles + coût matière
    document.getElementById('sheetsNeeded').textContent = sheetsNeeded;
    document.getElementById('totalQuantity').textContent = quantity;

    document.getElementById('sheetPriceResult').textContent = (Number(sheetPrice || 0)).toFixed(2) + " €";
    document.getElementById('sheetCountResult').textContent = sheetsNeeded;
    document.getElementById('sheetsCostResult').textContent = sheetsCost.toFixed(2) + " €";

    // Boutons sélection
    const btnBest = document.getElementById("btnSelectBest");
    const btnAlt = document.getElementById("btnSelectAlt");

    if (btnBest && btnAlt) {
        if (selectedConfigKey === "best") {
            btnBest.textContent = "✅ Configuration sélectionnée";
            btnAlt.textContent = "Sélectionner cette configuration";
        } else {
            btnAlt.textContent = "✅ Configuration sélectionnée";
            btnBest.textContent = "Sélectionner cette configuration";
        }
    }

    // SAVE
    const platesData = {
        quantity: quantity,
        cutting_mode: document.querySelector('input[name="cutting_mode"]:checked')?.value || "margin",

        selected_config: selectedConfigKey,

        // on met la valeur numérique fiable
        poses_per_sheet: posesPerSheet,
        sheets_needed: sheetsNeeded,

        sheet_price: Number(sheetPrice || 0),
        sheets_cost: sheetsCost,

        best: best,
        alt: alt,

        product: {
            id: productData.id,
            name: productData.name,
            width: productData.width,
            height: productData.height,
            sheetWidth: productData.sheetWidth,
            sheetHeight: productData.sheetHeight,
            material: productData.material
        }, // ✅ VIRGULE ICI (sinon bug)

        distribution: {
            poses_per_sheet: posesPerSheet,
            sheets_needed: sheetsNeeded,

            full_sheets_count: fullSheetsCount,                  // plaques 100% remplies
            filled_sheets_count: filledSheetsCount,              // utile si tu veux distinguer
            last_sheet_poses: effectiveLastSheetPoses,           // poses sur la dernière plaque
            last_sheet_is_full: (lastSheetPoses === 0),
            last_sheet_coverage_ratio: lastSheetCoverageRatio,   // ex 0.16

            total_poses_capacity: sheetsNeeded * posesPerSheet,  // capacité totale
            wasted_capacity: (sheetsNeeded * posesPerSheet) - quantity
        }
    };

    draft.items[itemIndex].platesData = platesData;
    draft.items[itemIndex].quantity = quantity;

    sessionStorage.setItem("quoteDraft", JSON.stringify(draft));
    console.log("✅ platesData enregistré (choix:", selectedConfigKey, ")", platesData);

    // ✅ Sauvegarder en BDD
    savePlatesDataToDB(itemIndex, platesData);
}

// ✅ Nouvelle fonction pour sauvegarder en BDD
async function savePlatesDataToDB(itemIndex, platesData) {
    try {
        const res = await fetch("{{ route('calculator.save-step') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                step: 'plates',
                item_index: itemIndex,
                data: platesData
            })
        });

        if (!res.ok) {
            console.error("❌ Erreur sauvegarde plates");
        } else {
            console.log("✅ Plates sauvegardé en BDD");
        }
    } catch (e) {
        console.error("❌ Erreur réseau plates:", e);
    }
}

/**
 * 4) Canvas - gère PURE + MIX MULTI-BANDES
 * - plaque totale
 * - zone usable pointillée (si marges)
 * - dessin des poses dans la zone usable
 */
function drawLayout(canvasId, config, isOptimal) {
    const canvas = document.getElementById(canvasId);
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Scale basé sur la plaque totale
    const scaleX = 280 / productData.sheetWidth;
    const scaleY = 180 / productData.sheetHeight;
    const scale = Math.min(scaleX, scaleY);

    const sheetW = productData.sheetWidth * scale;
    const sheetH = productData.sheetHeight * scale;
    const offsetX = (canvas.width - sheetW) / 2;
    const offsetY = (canvas.height - sheetH) / 2;

    // fond plaque + contour
    ctx.fillStyle = isOptimal ? 'rgba(255, 255, 255, 0.3)' : '#fff';
    ctx.fillRect(offsetX, offsetY, sheetW, sheetH);
    ctx.strokeStyle = isOptimal ? '#fff' : '#667eea';
    ctx.lineWidth = 2;
    ctx.strokeRect(offsetX, offsetY, sheetW, sheetH);

    const cuttingMode = document.querySelector('input[name="cutting_mode"]:checked')?.value || "margin";
    const hasMargins = cuttingMode === 'margin';

    const edgeMarginPx = hasMargins ? 10 * scale : 0;
    const gapPx = hasMargins ? 5 * scale : 0;

    // zone usable
    const usableX = offsetX + edgeMarginPx;
    const usableY = offsetY + edgeMarginPx;
    const usableW = sheetW - (2 * edgeMarginPx);
    const usableH = sheetH - (2 * edgeMarginPx);

    // zone usable pointillée
    if (hasMargins) {
        ctx.strokeStyle = isOptimal ? 'rgba(255, 255, 255, 0.5)' : 'rgba(102, 126, 234, 0.3)';
        ctx.lineWidth = 1;
        ctx.setLineDash([5, 5]);
        ctx.strokeRect(usableX, usableY, usableW, usableH);
        ctx.setLineDash([]);
    }

    ctx.fillStyle = isOptimal ? 'rgba(102, 126, 234, 0.8)' : 'rgba(102, 126, 234, 0.6)';
    ctx.strokeStyle = isOptimal ? '#fff' : '#667eea';
    ctx.lineWidth = 1;

    const drawRect = (x, y, w, h) => {
        ctx.fillRect(x, y, w, h);
        ctx.strokeRect(x, y, w, h);
    };

    // PURE
    if (config.type !== "mix") {
        const cols = Number(config.cols || 0);
        const rows = Number(config.rows || 0);
        const productW = Number(config.width || 0) * scale;
        const productH = Number(config.height || 0) * scale;

        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                const x = usableX + (c * (productW + gapPx));
                const y = usableY + (r * (productH + gapPx));
                drawRect(x, y, productW, productH);
            }
        }

        ctx.fillStyle = isOptimal ? '#fff' : '#333';
        ctx.font = '12px -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(`${cols} × ${rows} = ${config.poses} poses`, canvas.width / 2, canvas.height - 5);
        return;
    }

    // MIX multi-bandes
    const mix = config.mix;
    const main = mix.main;
    const bottom = mix.bottom;
    const right = mix.right;

    // taille item principal
    const mainW = Number(config.width || 0) * scale;
    const mainH = Number(config.height || 0) * scale;

    // taille item rotation
    const rotW = Number(config.height || 0) * scale;
    const rotH = Number(config.width || 0) * scale;

    // 1) grille principale (top-left)
    for (let r = 0; r < main.rows; r++) {
        for (let c = 0; c < main.cols; c++) {
            const x = usableX + (c * (mainW + gapPx));
            const y = usableY + (r * (mainH + gapPx));
            drawRect(x, y, mainW, mainH);
        }
    }

    const mainUsedW = (main.cols * mainW) + ((main.cols - 1) * gapPx);
    const mainUsedH = (main.rows * mainH) + ((main.rows - 1) * gapPx);

    // 2) bande du bas (rotation) - sous la grille principale
    if (bottom && bottom.poses > 0) {
        const startX = usableX;
        const startY = usableY + mainUsedH + (main.rows > 0 ? gapPx : 0);

        for (let r = 0; r < bottom.rows; r++) {
            for (let c = 0; c < bottom.cols; c++) {
                const x = startX + (c * (rotW + gapPx));
                const y = startY + (r * (rotH + gapPx));
                drawRect(x, y, rotW, rotH);
            }
        }
    }

    // 3) bande droite (rotation) - à droite de la grille principale
    // hauteur limitée à la hauteur de la grille principale (pas dans le bas)
    if (right && right.poses > 0) {
        const startX = usableX + mainUsedW + (main.cols > 0 ? gapPx : 0);
        const startY = usableY;

        for (let r = 0; r < right.rows; r++) {
            for (let c = 0; c < right.cols; c++) {
                const x = startX + (c * (rotW + gapPx));
                const y = startY + (r * (rotH + gapPx));
                drawRect(x, y, rotW, rotH);
            }
        }
    }

    ctx.fillStyle = isOptimal ? '#fff' : '#333';
    ctx.font = '12px -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif';
    ctx.textAlign = 'center';

    const mP = main?.poses || 0;
    const bP = bottom?.poses || 0;
    const rP = right?.poses || 0;
    ctx.fillText(`MIX: ${mP} + ${bP} + ${rP} = ${config.poses} poses`, canvas.width / 2, canvas.height - 5);
}

/**
 * 5) Navigation
 */
async function goToNextStep() {
    const freshDraft = JSON.parse(sessionStorage.getItem("quoteDraft") || "{}");
    const item = freshDraft?.items?.[itemIndex];

    if (!item?.platesData) {
        alert("Fais d'abord un calcul avant de continuer 🙂");
        return;
    }

    // ✅ NOUVEAU : Demander au backend quelle est l'étape suivante
    try {
        const res = await fetch(`/calculator/next-step?current_type=calculate&current_item_index=${itemIndex}`);
        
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
        // Fallback : aller au façonnage
        window.location.href = "/calculator/finishing";
    }
}

</script>

@endsection
