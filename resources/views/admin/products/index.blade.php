<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Gestion Produits - Kontfeel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .header { background: #333; color: white; padding: 15px 30px; }
        .header h1 { font-size: 20px; }
        .nav { background: #444; padding: 10px 30px; }
        .nav a { color: white; text-decoration: none; margin-right: 20px; padding: 8px 15px; border-radius: 4px; }
        .nav a:hover { background: #555; }
        .nav a.active { background: #007bff; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 30px; }
        .toolbar { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-small { padding: 6px 12px; font-size: 12px; }
        table { width: 100%; background: white; border-radius: 8px; overflow: hidden; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #333; color: white; }
        tr:hover { background: #f8f9fa; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏢 Administration Kontfeel</h1>
    </div>
    
    <div class="nav">
        <a href="{{ route('admin.products.index') }}" class="active">📦 Produits</a>
        <a href="#">🏭 Fournisseurs</a>
        <a href="#">🎨 Matériaux</a>
        <a href="#">🔩 Accessoires</a>
        <a href="#">📋 Catégories</a>
        <a href="{{ route('calculator.index') }}">💰 Calculateur</a>
        <a href="{{ route('commands.index') }}">📋 Commandes</a>
    </div>
    
    <div class="container">
        @if(session('success'))
            <div class="success">✅ {{ session('success') }}</div>
        @endif
        
        <div class="toolbar">
            <h2>📦 Gestion des Produits ({{ $products->total() }})</h2>
            <a href="{{ route('admin.products.create') }}" class="btn">➕ Nouveau Produit</a>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom Produit</th>
                    <th>Commande</th>
                    <th>Client</th>
                    <th>Quantité</th>
                    <th>PU HT</th>
                    <th>Total HT</th>
                    <th>Catégorie</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                <tr>
                    <td>{{ $product->id }}</td>
                    <td><strong>{{ $product->product_name }}</strong></td>
                    <td>{{ $product->command?->command_number ?? '-' }}</td>
                    <td>{{ $product->command?->client->name ?? '-' }}</td>
                    <td>{{ $product->quantity }}</td>
                    <td>{{ number_format($product->unit_price, 2) }}€</td>
                    <td>{{ number_format($product->total_price, 2) }}€</td>
                    <td>{{ $product->category?->name ?? '-' }}</td>
                    <td>
                        <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-small">✏️ Modifier</a>
                        <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('Supprimer ce produit ?')">🗑️</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div style="margin-top: 20px;">
            {{ $products->links() }}
        </div>
    </div>
</body>
</html>
```

**Sauvegarde**

---

## **📍 TESTE L'INTERFACE ADMIN**

**Dans ton navigateur, va sur :**
```
http://127.0.0.1:8000/admin/products