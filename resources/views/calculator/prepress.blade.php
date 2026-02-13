@extends('admin.layouts.app')

@section('title', 'Étude technique')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="page-header" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
    <div>
        <h2 style="margin:0;">🧠 Étude technique</h2>
        <p style="margin:6px 0 0; opacity:.8;">
            Coûts fixes avant production : PAO, gestion de projet, et prototype (si demandé).
        </p>
    </div>

    <a href="{{ route('calculator.create') }}" class="btn" style="background:#6c757d;">
        ← Retour produit
    </a>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-top:16px;">

    {{-- Gauche : configuration --}}
    <div class="card" style="padding:30px;">
        <h3 style="margin-top:0; margin-bottom:14px;">Postes</h3>

        <div style="display:flex; flex-direction:column; gap:14px;">

            {{-- 1) PAO --}}
            <div style="border:1px solid rgba(0,0,0,.08); border-radius:12px; padding:14px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <strong>🎨 PAO</strong>
                    <label style="display:flex; gap:8px; align-items:center; margin:0;">
                        <input type="checkbox" id="paoEnabled" checked>
                        <span>Facturer</span>
                    </label>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
                    <div style="font-size:13px; opacity:.8;">
                        Base : <strong id="paoBaseRateLabel">40</strong> €/h — Marge : <strong id="paoMarginLabel">1.75</strong>
                    </div>

                    <details style="border:1px solid rgba(0,0,0,.08); border-radius:10px; padding:8px 10px;">
                        <summary style="cursor:pointer; font-weight:700;">⚙️</summary>
                        <div style="margin-top:10px; display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                            <div>
                                <label style="display:block; font-size:13px; opacity:.8;">Temps (heures)</label>
                                <input type="number" id="paoHours" min="0" step="0.25" value="1" class="form-control">
                                <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
                                    <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('paoHours', 0.5)">30 min</button>
                                    <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('paoHours', 1)">1h</button>
                                    <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('paoHours', 2)">2h</button>
                                </div>
                            </div>
                            <div>
                                <label style="display:block; font-size:13px; opacity:.8;">Taux base (€/h)</label>
                                <input type="number" id="paoBaseRate" min="0" step="1" value="40" class="form-control">
                            </div>
                            <div>
                                <label style="display:block; font-size:13px; opacity:.8;">Marge</label>
                                <input type="number" id="paoMargin" min="1" step="0.01" value="1.75" class="form-control">
                            </div>
                        </div>
                    </details>
                </div>
            </div>

            {{-- 2) Gestion de projet --}}
            <div style="border:1px solid rgba(0,0,0,.08); border-radius:12px; padding:14px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <strong>🗂️ Gestion de projet</strong>
                    <label style="display:flex; gap:8px; align-items:center; margin:0;">
                        <input type="checkbox" id="projectEnabled" checked>
                        <span>Facturer</span>
                    </label>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
                    <div style="font-size:13px; opacity:.8;">
                        Base : <strong id="projectBaseRateLabel">30</strong> €/h — Marge : <strong id="projectMarginLabel">1.33</strong>
                    </div>

                    <details style="border:1px solid rgba(0,0,0,.08); border-radius:10px; padding:8px 10px;">
                        <summary style="cursor:pointer; font-weight:700;">⚙️</summary>
                        <div style="margin-top:10px; display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                            <div>
                                <label style="display:block; font-size:13px; opacity:.8;">Temps (heures)</label>
                                <input type="number" id="projectHours" min="0" step="0.25" value="1" class="form-control">
                                <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
                                    <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('projectHours', 0.5)">30 min</button>
                                    <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('projectHours', 1)">1h</button>
                                    <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('projectHours', 2)">2h</button>
                                </div>
                            </div>
                            <div>
                                <label style="display:block; font-size:13px; opacity:.8;">Taux base (€/h)</label>
                                <input type="number" id="projectBaseRate" min="0" step="1" value="30" class="form-control">
                            </div>
                            <div>
                                <label style="display:block; font-size:13px; opacity:.8;">Marge</label>
                                <input type="number" id="projectMargin" min="1" step="0.01" value="1.33" class="form-control">
                            </div>
                        </div>
                    </details>
                </div>
            </div>

            {{-- 3) Prototype --}}
            <div style="border:1px solid rgba(0,0,0,.08); border-radius:12px; padding:14px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <strong>🧪 Prototype</strong>
                    <label style="display:flex; gap:8px; align-items:center; margin:0;">
                        <input type="checkbox" id="protoEnabled">
                        <span>Prototype demandé</span>
                    </label>
                </div>

                <div id="protoBlock" style="display:none; margin-top:12px;">
                    <div style="font-size:13px; opacity:.8; margin-bottom:10px;">
                        Tous les postes prototype sont margés par défaut à <strong id="protoMarginLabel">1.33</strong>
                    </div>

                    <details style="border:1px solid rgba(0,0,0,.08); border-radius:10px; padding:8px 10px; margin-bottom:12px;">
                        <summary style="cursor:pointer; font-weight:700;">⚙️</summary>
                        <div style="margin-top:10px; display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                            <div>
                                <label style="display:block; font-size:13px; opacity:.8;">Marge</label>
                                <input type="number" id="protoMargin" min="1" step="0.01" value="1.33" class="form-control">
                            </div>
                        </div>
                    </details>

                    {{-- Bureau d'étude --}}
                    <div style="border:1px dashed rgba(0,0,0,.15); border-radius:10px; padding:12px; margin-bottom:10px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <strong>📐 Bureau d’étude</strong>
                            <span style="font-size:13px; opacity:.75;">Base : <strong>30 €/h</strong></span>
                        </div>

                        <details style="margin-top:10px;">
                            <summary style="cursor:pointer; font-weight:700;">⏱️</summary>
                            <div style="margin-top:10px; display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                                <div>
                                    <label style="display:block; font-size:13px; opacity:.8;">Temps (heures)</label>
                                    <input type="number" id="studyHours" min="0" step="0.25" value="1" class="form-control">
                                    <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
                                        <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('studyHours', 0.5)">30 min</button>
                                        <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('studyHours', 1)">1h</button>
                                        <button type="button" class="btn" style="background:#6c757d; padding:6px 10px;" onclick="setHours('studyHours', 2)">2h</button>
                                    </div>
                                </div>
                                <div>
                                    <label style="display:block; font-size:13px; opacity:.8;">Taux base (€/h)</label>
                                    <input type="number" id="studyBaseRate" min="0" step="1" value="30" class="form-control">
                                </div>
                            </div>
                        </details>
                    </div>

                    {{-- Matière proto + étui --}}
                    <div style="border:1px dashed rgba(0,0,0,.15); border-radius:10px; padding:12px; margin-bottom:10px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <strong>📦 Matière proto + étui</strong>
                            <span style="font-size:13px; opacity:.75;">Base : <strong>30 €</strong></span>
                        </div>

                        <details style="margin-top:10px;">
                            <summary style="cursor:pointer; font-weight:700;">⚙️</summary>
                            <div style="margin-top:10px;">
                                <label style="display:block; font-size:13px; opacity:.8;">Montant base (€)</label>
                                <input type="number" id="protoMaterialCost" min="0" step="0.01" value="30" class="form-control">
                            </div>
                        </details>
                    </div>

                    {{-- Envoi --}}
                    <div style="border:1px dashed rgba(0,0,0,.15); border-radius:10px; padding:12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <strong>🚚 Envoi</strong>
                            <span style="font-size:13px; opacity:.75;">Base : <strong>30 €</strong></span>
                        </div>

                        <details style="margin-top:10px;">
                            <summary style="cursor:pointer; font-weight:700;">⚙️</summary>
                            <div style="margin-top:10px;">
                                <label style="display:block; font-size:13px; opacity:.8;">Montant base (€)</label>
                                <input type="number" id="protoShippingCost" min="0" step="0.01" value="30" class="form-control">
                            </div>
                        </details>
                    </div>
                </div>
            </div>

        </div>

        <button class="btn btn-success" style="width:100%; margin-top:16px;" onclick="saveAndContinue()">
            Continuer vers Calcul des plaques →
        </button>
    </div>

    {{-- Droite : résumé --}}
    <div class="card" style="padding:30px;">
        <h3 style="margin-top:0;">Résumé</h3>

        <div style="border:1px solid rgba(0,0,0,.08); border-radius:12px; padding:16px;">
            <div style="display:grid; grid-template-columns: 1fr auto; gap:10px; font-size:14px;">
                <div>
                    PAO
                    <div id="paoLine" style="font-size:12px; opacity:.75; margin-top:4px;">-</div>
                </div>
                <div id="paoCost" style="font-weight:700;">0 €</div>

                <div>
                    Gestion de projet
                    <div id="projectLine" style="font-size:12px; opacity:.75; margin-top:4px;">-</div>
                </div>
                <div id="projectCost" style="font-weight:700;">0 €</div>

                <div>
                    Prototype
                    <div id="protoLines" style="font-size:12px; opacity:.75; margin-top:4px; line-height:1.5;">-</div>
                </div>
                <div id="protoCost" style="font-weight:700;">0 €</div>

                <hr style="grid-column:1/-1; width:100%; margin:8px 0;">

                <div style="font-size:16px; font-weight:800;">Total étude technique</div>
                <div id="totalPrepress" style="font-size:16px; font-weight:800;">0 €</div>
            </div>
        </div>

        <div style="margin-top:14px; color:#666; font-size:13px;">
            Ces données sont enregistrées et seront ajoutées au total final du devis.
        </div>
    </div>
</div>

<script>
function round2(n){ return Math.round((n + Number.EPSILON) * 100) / 100; }
function fmt(n){ return (Number(n)||0).toFixed(2) + " €"; }
function fmtH(n){ return (Number(n)||0).toFixed(2) + " h"; }
function fmtRate(n){ return (Number(n)||0).toFixed(0) + " €/h"; }
function fmtMul(n){ return (Number(n)||0).toFixed(2); }

function setHours(id, val){
    const el = document.getElementById(id);
    el.value = val;
    compute();
}

function getNumber(id){
    const v = parseFloat(document.getElementById(id).value);
    return isNaN(v) ? 0 : v;
}
function isChecked(id){
    return document.getElementById(id).checked;
}

function syncLabels(){
    document.getElementById("paoBaseRateLabel").textContent = getNumber("paoBaseRate");
    document.getElementById("paoMarginLabel").textContent = getNumber("paoMargin").toFixed(2);

    document.getElementById("projectBaseRateLabel").textContent = getNumber("projectBaseRate");
    document.getElementById("projectMarginLabel").textContent = getNumber("projectMargin").toFixed(2);

    document.getElementById("protoMarginLabel").textContent = getNumber("protoMargin").toFixed(2);
}

function compute() {
    syncLabels();

    // PAO
    const paoEnabled = isChecked("paoEnabled");
    const paoHours = paoEnabled ? getNumber("paoHours") : 0;
    const paoBaseRate = getNumber("paoBaseRate");
    const paoMargin = getNumber("paoMargin");
    const paoCost = round2(paoHours * paoBaseRate * paoMargin);

    // Gestion projet
    const projectEnabled = isChecked("projectEnabled");
    const projectHours = projectEnabled ? getNumber("projectHours") : 0;
    const projectBaseRate = getNumber("projectBaseRate");
    const projectMargin = getNumber("projectMargin");
    const projectCost = round2(projectHours * projectBaseRate * projectMargin);

    // Lignes affichées
    const paoLine = paoEnabled
        ? `${fmtH(paoHours)} × ${fmtRate(paoBaseRate)} × ${fmtMul(paoMargin)} = ${fmt(paoCost)}`
        : `Non facturé`;

    const projectLine = projectEnabled
        ? `${fmtH(projectHours)} × ${fmtRate(projectBaseRate)} × ${fmtMul(projectMargin)} = ${fmt(projectCost)}`
        : `Non facturé`;

    // Prototype
    const protoEnabled = isChecked("protoEnabled");
    const protoMargin = getNumber("protoMargin");

    let studyHours = 0, studyBaseRate = 30, studyCost = 0;
    let protoMaterialCost = 0, protoShippingCost = 0;
    let protoLines = [];

    if (!protoEnabled) {
        protoLines.push("Prototype non demandé");
    } else {
        studyHours = getNumber("studyHours");
        studyBaseRate = getNumber("studyBaseRate") || 30;
        studyCost = round2(studyHours * studyBaseRate * protoMargin);

        const baseMat = getNumber("protoMaterialCost");
        protoMaterialCost = round2(baseMat * protoMargin);

        const baseShip = getNumber("protoShippingCost");
        protoShippingCost = round2(baseShip * protoMargin);

        protoLines.push(`Bureau d’étude : ${fmtH(studyHours)} × ${fmtRate(studyBaseRate)} × ${fmtMul(protoMargin)} = ${fmt(studyCost)}`);
        protoLines.push(`Matière proto + étui : ${fmt(baseMat)} × ${fmtMul(protoMargin)} = ${fmt(protoMaterialCost)}`);
        protoLines.push(`Envoi : ${fmt(baseShip)} × ${fmtMul(protoMargin)} = ${fmt(protoShippingCost)}`);
    }

    const protoCost = round2(studyCost + protoMaterialCost + protoShippingCost);

    const totalPrepress = round2(paoCost + projectCost + protoCost);

    // UI
    document.getElementById("paoCost").textContent = fmt(paoCost);
    document.getElementById("projectCost").textContent = fmt(projectCost);
    document.getElementById("protoCost").textContent = fmt(protoCost);
    document.getElementById("totalPrepress").textContent = fmt(totalPrepress);

    document.getElementById("paoLine").textContent = paoLine;
    document.getElementById("projectLine").textContent = projectLine;
    document.getElementById("protoLines").innerHTML = protoLines.join("<br>");

    const debug = {
        pao: { enabled: paoEnabled, hours: paoHours, baseRate: paoBaseRate, margin: paoMargin, cost: paoCost, line: paoLine },
        project: { enabled: projectEnabled, hours: projectHours, baseRate: projectBaseRate, margin: projectMargin, cost: projectCost, line: projectLine },
        prototype: {
            enabled: protoEnabled,
            margin: protoMargin,
            study: { hours: studyHours, baseRate: studyBaseRate, cost: studyCost },
            material: { base: getNumber("protoMaterialCost"), marged: protoMaterialCost },
            shipping: { base: getNumber("protoShippingCost"), marged: protoShippingCost },
            lines: protoLines,
            cost: protoCost
        },
        totalPrepress
    };

    return debug;
}

function toggleProtoUI(){
    const on = isChecked("protoEnabled");
    document.getElementById("protoBlock").style.display = on ? "block" : "none";
    compute();
}

function bindAutoCompute() {
    const ids = [
        "paoEnabled","paoHours","paoBaseRate","paoMargin",
        "projectEnabled","projectHours","projectBaseRate","projectMargin",
        "protoEnabled","protoMargin","studyHours","studyBaseRate","protoMaterialCost","protoShippingCost"
    ];

    ids.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener("input", compute);
        el.addEventListener("change", compute);
    });

    document.getElementById("protoEnabled").addEventListener("change", toggleProtoUI);
}

async function saveAndContinue() {
    const draftRaw = sessionStorage.getItem("quoteDraft");
    if (!draftRaw) {
        alert("⚠️ Aucun devis en cours. Ajoute des produits d'abord.");
        window.location.href = "/calculator/create";
        return;
    }

    const draft = JSON.parse(draftRaw);
    if (!draft.items || !draft.items.length) {
        alert("⚠️ Aucun produit dans le devis.");
        window.location.href = "/calculator/create";
        return;
    }

    const data = compute();

    const prepressPayload = {
        ...data,
        updatedAt: new Date().toISOString()
    };

    sessionStorage.setItem("prepressData", JSON.stringify(prepressPayload));

    // ✅ Sauvegarder en BDD
    try {
        const res = await fetch("{{ route('calculator.save-step') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                step: 'prepress',
                data: prepressPayload
            })
        });

        if (!res.ok) {
            console.error("❌ Erreur sauvegarde prepress");
        } else {
            console.log("✅ Prepress sauvegardé en BDD");
        }
    } catch (e) {
        console.error("❌ Erreur réseau prepress:", e);
    }

    // Navigation
    window.location.href = "/calculator/calculate?i=0";

}

bindAutoCompute();
toggleProtoUI();

</script>
@endsection

