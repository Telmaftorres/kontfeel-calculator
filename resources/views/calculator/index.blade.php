@extends('admin.layouts.app')
@section('title', 'Calculateur de Devis')
@section('content')
<div class="page-header">
    <h2>💰 Calculateur de Devis</h2>
    <a href="{{ route('admin.categories.index') }}" class="btn" style="background: #6c757d;">← Retour Base de données</a>
</div>

<div class="card" style="padding: 40px; text-align: center;">
    <div style="font-size: 48px; margin-bottom: 20px;">📋</div>
    <h3 style="margin-bottom: 30px;">Créer un nouveau devis</h3>
    <button onclick="createNewQuote()" class="btn btn-success" style="font-size: 18px; padding: 15px 40px;">
        ➕ Nouveau Devis
    </button>
</div>

<div style="margin-top: 20px;">
    <div class="card" style="padding: 30px;">
        <h3 style="margin-bottom: 20px;">📊 Devis récents (brouillons)</h3>
        <div id="draftsList">
            <p style="color: #999;">Chargement...</p>
        </div>
    </div>
</div>

<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
async function createNewQuote() {
    // 1) Reset côté serveur
    try {
        const res = await fetch("{{ route('calculator.reset') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            }
        });

        if (!res.ok) {
            alert("❌ Erreur lors du reset du devis.");
            return;
        }
    } catch (e) {
        console.error(e);
        alert("❌ Erreur réseau.");
        return;
    }

    // 2) Reset côté front (sessionStorage)
    [
        "quoteDraft",
        "prepressData",
        "laborData",
        "packagingData",
        "consumablesData"
    ].forEach(k => sessionStorage.removeItem(k));

    // 3) Redirection vers create
    window.location.href = "{{ route('calculator.create') }}";
}

async function loadDrafts() {
    try {
        const res = await fetch("/calculator/drafts");
        const drafts = await res.json();

        const container = document.getElementById('draftsList');

        if (!drafts || !drafts.length) {
            container.innerHTML = '<p style="color: #999;">Aucun devis enregistré pour le moment</p>';
            return;
        }

        container.innerHTML = drafts.map(d => `
            <div style="border: 1px solid rgba(0,0,0,.08); border-radius: 12px; padding: 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong>Devis #${d.id}</strong>
                    <div style="font-size: 13px; color: #666; margin-top: 4px;">
                        Créé le ${new Date(d.created_at).toLocaleDateString('fr-FR')} — ${d.items_count || 0} produit(s)
                        ${d.current_step ? `— Étape : <strong>${d.current_step}</strong>` : ''}
                    </div>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button onclick="resumeDraft(${d.id})" class="btn" style="background: #667eea; color: white;">
                        Reprendre
                    </button>
                    <button onclick="deleteDraft(${d.id})" class="btn" style="background: #dc3545; color: white;">
                        Supprimer
                    </button>
                </div>
            </div>
        `).join('');

    } catch (e) {
        console.error(e);
        document.getElementById('draftsList').innerHTML = '<p style="color: #dc3545;">Erreur lors du chargement des brouillons.</p>';
    }
}

async function resumeDraft(quoteId) {
    try {
        const res = await fetch(`/calculator/resume/${quoteId}`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            }
        });

        if (!res.ok) {
            alert("❌ Erreur lors de la reprise du devis.");
            return;
        }

        // Reset sessionStorage (on va recharger depuis BDD)
        sessionStorage.clear();

        // Redirection vers create (qui va détecter le quote_id en session)
        window.location.href = "{{ route('calculator.create') }}";

    } catch (e) {
        console.error(e);
        alert("❌ Erreur réseau.");
    }
}

async function deleteDraft(quoteId) {
    if (!confirm("Supprimer ce devis brouillon ?")) return;

    try {
        const res = await fetch(`/calculator/drafts/${quoteId}`, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            }
        });

        if (!res.ok) {
            alert("❌ Erreur lors de la suppression.");
            return;
        }

        alert("✅ Devis supprimé.");
        loadDrafts(); // Recharge la liste

    } catch (e) {
        console.error(e);
        alert("❌ Erreur réseau.");
    }
}

// Charger les brouillons au démarrage
loadDrafts();
</script>
@endsection
