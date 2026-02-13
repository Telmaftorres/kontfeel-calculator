@extends('admin.layouts.app')

@section('title', 'Modifier Fournisseur')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier Fournisseur</h2>
    <a href="{{ route('admin.suppliers.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.suppliers.update', $supplier->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-group">
            <label>Nom du fournisseur *</label>
            <input type="text" name="name" value="{{ $supplier->name }}" required>
        </div>
        
        <button type="submit" class="btn btn-success">✅ Enregistrer</button>
    </form>
</div>
@endsection