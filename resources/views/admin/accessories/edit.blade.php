@extends('admin.layouts.app')

@section('title', 'Modifier Accessoire')

@section('content')
<div class="page-header">
    <h2>✏️ Modifier Accessoire</h2>
    <a href="{{ route('admin.accessories.index') }}" class="btn" style="background: #6c757d;">← Retour</a>
</div>

<div class="card" style="padding: 30px;">
    <form action="{{ route('admin.accessories.update', $accessory->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="name" value="{{ $accessory->name }}" required>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3">{{ $accessory->description }}</textarea>
        </div>
        
        <div class="form-group">
            <label>Prix</label>
            <input type="number" step="0.01" name="price" value="{{ $accessory->price }}">
        </div>
        
        <div class="form-group">
            <label>Fournisseur</label>
            <select name="supplier_id">
                <option value="">-- Aucun --</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" {{ $accessory->supplier_id == $supplier->id ? 'selected' : '' }}>
                        {{ $supplier->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-4" style="padding:20px">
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
        </div>

        
        <button type="submit" class="btn btn-success">✅ Enregistrer</button>
    </form>
</div>
@endsection