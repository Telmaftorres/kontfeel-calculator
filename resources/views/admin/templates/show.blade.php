@extends('admin.layouts.app')

@section('title', $template->name)

@section('content')

{{-- HEADER --}}
<div class="page-header" style="display:flex; justify-content:space-between; align-items:center; gap:20px;">
    <div>
        <h2 style="margin:0;">📦 {{ $template->name }}</h2>
        <p style="color:#666; margin-top:6px;">
            {{ $template->category?->name ?? '—' }}
            •
            @if($template->isSimple())
                <span style="color:#38a169; font-weight:600;">Produit simple</span>
            @else
                <span style="color:#667eea; font-weight:600;">Produit composé (kit)</span>
            @endif
        </p>
    </div>

    <div style="display:flex; gap:10px;">
        <a href="{{ route('admin.templates.edit', $template->id) }}" class="btn">✏️ Modifier</a>

        <form action="{{ route('admin.templates.destroy', $template->id) }}" method="POST"
              onsubmit="return confirm('Supprimer ce produit ?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-danger">🗑️ Supprimer</button>
        </form>

        <a href="{{ route('admin.templates.index') }}" class="btn" style="background:#6c757d;">← Retour</a>
    </div>
</div>

{{-- INFOS PRINCIPALES --}}
<div style="display:grid; grid-template-columns:2fr 1fr; gap:20px; margin-bottom:20px;">

    {{-- Bloc infos produit --}}
    <div class="card" style="padding:25px;">
        <h3 style="margin-bottom:15px;">🧱 Fiche produit</h3>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:18px;">
            <div>
                <strong style="color:#666;">Type</strong>
                <p style="margin-top:5px;">
                    @if($template->isSimple())
                        🔹 Simple
                    @else
                        📦 Kit
                    @endif
                </p>
            </div>

            <div>
                <strong style="color:#666;">Matière</strong>
                <p style="margin-top:5px;">
                    {{ $template->material?->name ?? '—' }}
                    @if($template->material?->sheet_width && $template->material?->sheet_height)
                        <br>
                        <small style="color:#999;">
                            Plaque : {{ (int)$template->material->sheet_width }} × {{ (int)$template->material->sheet_height }} mm
                        </small>
                    @endif
                </p>
            </div>

            <div>
                <strong style="color:#666;">Schéma dimensionnel</strong>
                <p style="margin-top:5px;">
                    {{ $template->dimension_schema ?? 'WH' }}
                </p>
            </div>

            <div>
                <strong style="color:#666;">Dimensions par défaut</strong>
                <p style="margin-top:5px;">
                    @php $dims = $template->default_dimensions ?? []; @endphp

                    @if($template->requires_custom_dimensions)
                        <span style="color:#f59e0b; font-weight:600;">
                            ⚠️ Dimensions personnalisées requises
                        </span>
                        <br>
                        <small style="color:#999;">
                            À saisir lors du devis
                        </small>
                    @elseif(!empty($dims))
                        {{ $dims['largeur'] ?? '-' }} × {{ $dims['hauteur'] ?? '-' }}
                        @if(isset($dims['profondeur']))
                            × {{ $dims['profondeur'] }}
                        @endif
                        mm
                    @else
                        —
                    @endif
                </p>
            </div>

            <div>
                <strong style="color:#666;">Prix de base</strong>
                <p style="margin-top:5px;">
                    {{ $template->base_price !== null ? number_format((float)$template->base_price, 2) . ' €' : '—' }}
                </p>
            </div>

            <div>
                <strong style="color:#666;">Composant uniquement</strong>
                <p style="margin-top:5px;">
                    @if($template->is_component_only)
                        <span style="color:#e53e3e; font-weight:600;">Oui</span>
                    @else
                        <span style="color:#38a169; font-weight:600;">Non</span>
                    @endif
                </p>
            </div>
            <div>
                <strong style="color:#666;">Impression requise</strong>
                <p style="margin-top:5px;">
                    @if($template->requires_printing)
                        <span style="color:#38a169; font-weight:600;">Oui</span>
                    @else
                        <span style="color:#999; font-weight:600;">Non</span>
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- Actions rapides --}}
    <div class="card" style="padding:25px;">
        <h3 style="margin-bottom:15px;">⚡ Actions rapides</h3>

        @if($template->isComposed())
            <button onclick="document.getElementById('addComponentForm').style.display='block'"
                    class="btn" style="width:100%; margin-bottom:10px;">
                ➕ Ajouter un composant
            </button>
        @endif

        <button onclick="document.getElementById('addOptionForm').style.display='block'"
                class="btn" style="width:100%; background:#805ad5; margin-bottom:10px;">
            ⚙️ Ajouter une option
        </button>

        <button onclick="document.getElementById('addAccessoryForm').style.display='block'"
                class="btn" style="width:100%; background:#38a169;">
            🔩 Ajouter un accessoire
        </button>
    </div>
</div>

{{-- COMPOSITION DU KIT --}}
@if($template->isComposed())
<div class="card" style="margin-bottom:20px;">
    <div style="padding:20px; border-bottom:1px solid #e0e0e0;">
        <h3>🧩 Structure du kit</h3>
        <p style="color:#666; margin-top:5px;">
            Chaque composant sera calculé indépendamment dans le devis.
        </p>
    </div>

    @if($template->components->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">🧩</div>
            <p>Aucun composant</p>
            <p style="margin-top: 10px;">
                <button onclick="document.getElementById('addComponentForm').style.display='block'" class="btn">
                    Ajouter le premier composant
                </button>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Composant</th>
                    <th>Type</th>
                    <th>Dimensions</th>
                    <th>Règle dimensionnelle</th>
                    <th>Qté</th>
                    <th>Prix unitaire</th>
                    <th>Total</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @php $totalKit = 0; @endphp

                @foreach($template->components as $composition)
                    @php
                        $component = $composition->component;

                        $qty = (int) ($composition->quantity ?? 1);
                        if ($qty < 1) $qty = 1;

                        $unitPrice = (float) ($composition->price_override ?? ($component?->base_price ?? 0));
                        $lineTotal = $unitPrice * $qty;
                        $totalKit += $lineTotal;

                        $componentDims = $component?->default_dimensions ?? [];

                        $mode = $composition->dimension_mode ?? 'inherit';
                        $shrink = $composition->shrink_mm;

                        if ($mode === 'shrink') {
                            $ruleLabel = 'Réduire chaque dimension';
                            $ruleDetail = $shrink !== null ? ('-' . (int)$shrink . ' mm') : '';
                        } elseif ($mode === 'same') {
                            $ruleLabel = 'Identique au parent';
                            $ruleDetail = '';
                        } else {
                            $ruleLabel = 'Hérite du parent';
                            $ruleDetail = '';
                        }
                    @endphp

                    <tr>
                        <td>
                            <strong>{{ $component?->name ?? '⚠️ Composant supprimé' }}</strong>
                        </td>

                        <td>
                            @if($component)
                                {{ $component->isSimple() ? 'Simple' : 'Kit' }}
                            @else
                                —
                            @endif
                        </td>

                        <td>
                            @if($component)
                                @if(!empty($componentDims))
                                    {{ $componentDims['largeur'] ?? '-' }} × {{ $componentDims['hauteur'] ?? '-' }}
                                    @if(isset($componentDims['profondeur']))
                                        × {{ $componentDims['profondeur'] }}
                                    @endif
                                    mm
                                @else
                                    —
                                @endif
                            @else
                                —
                            @endif
                        </td>

                        <td>
                            <span style="font-weight:600;">{{ $ruleLabel }}</span>
                            @if($ruleDetail)
                                <br><small style="color:#666;">{{ $ruleDetail }}</small>
                            @endif
                        </td>

                        <td>× {{ $qty }}</td>

                        <td>{{ number_format($unitPrice, 2) }} €</td>

                        <td><strong>{{ number_format($lineTotal, 2) }} €</strong></td>

                        <td style="text-align:right;">
                            <form action="{{ route('admin.templates.remove-component', [$template->id, $composition->id]) }}"
                                  method="POST" onsubmit="return confirm('Retirer ce composant ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-small">🗑️</button>
                            </form>
                        </td>
                    </tr>
                @endforeach

                <tr style="background:#f8f9fa; font-weight:bold;">
                    <td colspan="6" style="text-align:right;">TOTAL STRUCTURE :</td>
                    <td>{{ number_format($totalKit, 2) }} €</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif
</div>
@endif

{{-- ACCESSOIRES --}}
<div class="card" style="margin-bottom:20px;">
    <div style="padding:20px; border-bottom:1px solid #e0e0e0;">
        <h3>🔩 Accessoires</h3>
    </div>

    @if($template->accessories->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon">🔩</div>
            <p>Aucun accessoire</p>
            <p style="margin-top: 10px;">
                <button onclick="document.getElementById('addAccessoryForm').style.display='block'" class="btn">
                    Ajouter le premier accessoire
                </button>
            </p>
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Qté</th>
                    <th>Prix unitaire</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($template->accessories as $accessory)
                    @php
                        $aQty = (int) ($accessory->pivot->quantity ?? 1);
                        if ($aQty < 1) $aQty = 1;
                    @endphp
                    <tr>
                        <td><strong>{{ $accessory->name }}</strong></td>
                        <td>{{ $aQty }}</td>
                        <td>{{ $accessory->price !== null ? number_format((float)$accessory->price, 2).' €' : '—' }}</td>
                        <td style="text-align:right;">
                            <form action="{{ route('admin.templates.remove-accessory', [$template->id, $accessory->id]) }}"
                                  method="POST" style="display:inline;" onsubmit="return confirm('Retirer cet accessoire ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-small">🗑️</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- =========================
    MODALES
   ========================= --}}

{{-- MODALE : Ajouter un composant --}}
@if($template->isComposed())
<div id="addComponentForm" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; padding:50px; overflow-y:auto;">
    <div class="card" style="max-width:600px; margin:0 auto; padding:30px;">
        <h3 style="margin-bottom:20px;">➕ Ajouter un composant</h3>

        <form method="POST" action="{{ route('admin.templates.add-component', $template->id) }}">
            @csrf

            <div class="form-group">
                <label>Produit *</label>
                <select name="component_id" required>
                    <option value="">-- Choisir un produit --</option>
                    @foreach($simpleProducts ?? [] as $p)
                        <option value="{{ $p->id }}">
                            {{ $p->name }} ({{ $p->category?->name ?? '—' }})
                            @if($p->base_price !== null)
                                - {{ number_format((float)$p->base_price, 2) }} €
                            @endif
                        </option>
                    @endforeach
                </select>
                <small style="color:#666;">Astuce : seuls les produits simples devraient être proposés.</small>
            </div>

            <div class="form-group">
                <label>Quantité *</label>
                <input type="number" name="quantity" value="1" min="1" required>
            </div>

            <div class="form-group">
                <label>Règle dimensionnelle *</label>
                <select name="dimension_mode" id="addCompDimensionMode" required>
                    <option value="inherit">Hériter du parent</option>
                    <option value="same">Identique au parent</option>
                    <option value="shrink">Réduire chaque dimension</option>
                </select>
                <small style="color:#666;">
                    <strong>Hériter</strong> : copie les dimensions du parent<br>
                    <strong>Identique</strong> : exactement les mêmes dimensions<br>
                    <strong>Réduire</strong> : applique une réduction sur chaque bord
                </small>
            </div>

            <div class="form-group" id="addCompShrinkGroup" style="display:none;">
                <label>Réduction (mm) *</label>
                <input type="number" name="shrink_mm" id="addCompShrinkMm" min="0" value="10" placeholder="10">
                <small style="color:#666;">
                    Exemple : 10mm = enlève 10mm sur chaque bord (largeur - 20mm, hauteur - 20mm)
                </small>
            </div>

            <div class="form-group">
                <label>Prix personnalisé (optionnel)</label>
                <input type="number" step="0.01" name="price_override" placeholder="Laisser vide pour utiliser le prix de base">
            </div>

            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-success">✅ Ajouter</button>
                <button type="button" class="btn" style="background:#6c757d;" onclick="document.getElementById('addComponentForm').style.display='none'">Annuler</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODALE : Ajouter une option --}}
<div id="addOptionForm" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; padding:50px; overflow-y:auto;">
    <div class="card" style="max-width:600px; margin:0 auto; padding:30px;">
        <h3 style="margin-bottom:20px;">⚙️ Ajouter une option</h3>

        <form method="POST" action="{{ route('admin.templates.add-option', $template->id) }}">
            @csrf

            <div class="form-group">
                <label>Option *</label>
                <select name="product_option_id" required>
                    <option value="">-- Choisir une option --</option>
                    @foreach($availableOptions ?? [] as $opt)
                        <option value="{{ $opt->id }}">
                            {{ $opt->name }}
                            @if($opt->type === 'select' && $opt->values)
                                ({{ $opt->values }})
                            @endif
                        </option>
                    @endforeach
                </select>
                <small style="color:#666; display:block; margin-top:5px;">
                    <a href="{{ route('admin.options.index') }}" target="_blank">Gérer les options disponibles →</a>
                </small>
            </div>

            <div class="form-group">
                <label>Valeur par défaut (optionnel)</label>
                <input type="text" name="default_value" placeholder="Ex: 3mm, Blanc Mat...">
            </div>

            <div class="form-group">
                <label>Impact sur le prix (optionnel)</label>
                <input type="number" step="0.01" name="price_modifier" placeholder="0.00">
                <small style="color:#666;">Positif = augmente, négatif = réduit</small>
            </div>

            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-success">✅ Ajouter</button>
                <button type="button" class="btn" style="background:#6c757d;" onclick="document.getElementById('addOptionForm').style.display='none'">Annuler</button>
            </div>
        </form>
    </div>
</div>

{{-- MODALE : Ajouter un accessoire --}}
<div id="addAccessoryForm" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; padding:50px; overflow-y:auto;">
    <div class="card" style="max-width:600px; margin:0 auto; padding:30px;">
        <h3 style="margin-bottom:20px;">🔩 Ajouter un accessoire</h3>

        <form method="POST" action="{{ route('admin.templates.add-accessory', $template->id) }}">
            @csrf

            <div class="form-group">
                <label>Accessoire *</label>
                <select name="accessory_id" required>
                    <option value="">-- Choisir --</option>
                    @foreach($accessories ?? [] as $a)
                        <option value="{{ $a->id }}">
                            {{ $a->name }}
                            @if($a->price !== null)
                                ({{ number_format((float)$a->price, 2) }} €)
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Quantité *</label>
                <input type="number" name="quantity" value="1" min="1" required>
            </div>

            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-success">✅ Ajouter</button>
                <button type="button" class="btn" style="background:#6c757d;" onclick="document.getElementById('addAccessoryForm').style.display='none'">Annuler</button>
            </div>
        </form>
    </div>
</div>
<script>
// ✅ Gérer l'affichage du champ "Réduction" selon le mode dimensionnel
(function() {
    const dimModeSelect = document.getElementById('addCompDimensionMode');
    const shrinkGroup = document.getElementById('addCompShrinkGroup');
    const shrinkInput = document.getElementById('addCompShrinkMm');

    if (dimModeSelect && shrinkGroup && shrinkInput) {
        dimModeSelect.addEventListener('change', function() {
            if (this.value === 'shrink') {
                shrinkGroup.style.display = 'block';
                shrinkInput.required = true;
            } else {
                shrinkGroup.style.display = 'none';
                shrinkInput.required = false;
            }
        });

        // Init au chargement
        if (dimModeSelect.value === 'shrink') {
            shrinkGroup.style.display = 'block';
            shrinkInput.required = true;
        }
    }
})();
</script>

@endsection



