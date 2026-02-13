@extends('admin.layouts.app')

@section('title', 'Nouvel Accessoire')

@section('content')
<div class="page-header">
    <h2>➕ Nouvel Accessoire</h2>
    <a href="{{ route('admin.accessories.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.accessories.store') }}" method="POST">
        @csrf
        
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" required placeholder="Ex: Twister 75mm, Roulettes D75mm, Pochette adhésive A5">
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3" placeholder="Description de l'accessoire"></textarea>
        </div>
        
        <div class="form-group">
            <label>Prix</label>
            <input type="number" step="0.01" name="price" placeholder="0.00">
        </div>
        
        <div class="form-group">
            <label>Fournisseur</label>
            <select name="supplier_id">
                <option value="">-- Aucun --</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">
                Poids unitaire (en grammes)
            </label>

            <input
                type="number"
                name="weight_g"
                value="{{ old('weight_g', $accessory->weight_g ?? '') }}"
                class="form-input w-full"
                min="0"
                step="1"
                placeholder="Ex : 155"
            >

            <p class="text-xs text-gray-500 mt-1">
                Poids réel d’une pièce
            </p>
        </div>

        
        <button type="submit" class="btn btn-success">✅ Créer l'Accessoire</button>
    </form>
</div>
@endsection