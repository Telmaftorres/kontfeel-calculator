@extends('admin.layouts.app')

@section('title', 'Nouveau Fournisseur')

@section('content')
<div class="page-header">
    <h2>➕ Nouveau Fournisseur</h2>
    <a href="{{ route('admin.suppliers.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.suppliers.store') }}" method="POST">
        @csrf
        
        <div class="form-group">
            <label>Nom du fournisseur *</label>
            <input type="text" name="name" required placeholder="Ex: Igepa, Antalis, Spiga...">
        </div>
        
        <button type="submit" class="btn btn-success">✅ Créer le Fournisseur</button>
    </form>
</div>
@endsection