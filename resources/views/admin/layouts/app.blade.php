<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - Kontfeel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif; background: #f5f5f5; }
        
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header h1 { font-size: 24px; font-weight: 600; }
        
        .nav { background: white; padding: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.05); border-bottom: 1px solid #e0e0e0; }
        .nav-inner { max-width: 1400px; margin: 0 auto; display: flex; }
        .nav a { color: #555; text-decoration: none; padding: 15px 20px; display: inline-block; border-bottom: 3px solid transparent; transition: all 0.2s; }
        .nav a:hover { background: #f8f9fa; color: #333; }
        .nav a.active { color: #667eea; border-bottom-color: #667eea; font-weight: 600; }
        
        .container { max-width: 1400px; margin: 30px auto; padding: 0 30px; }
        
        .page-header { background: white; padding: 25px 30px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .page-header h2 { font-size: 22px; color: #333; }
        
        .btn { padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 6px; border: none; cursor: pointer; font-size: 14px; display: inline-block; transition: all 0.2s; }
        .btn:hover { background: #5568d3; transform: translateY(-1px); box-shadow: 0 2px 8px rgba(102,126,234,0.3); }
        .btn-success { background: #48bb78; }
        .btn-success:hover { background: #38a169; }
        .btn-danger { background: #f56565; }
        .btn-danger:hover { background: #e53e3e; }
        .btn-small { padding: 6px 14px; font-size: 13px; }
        
        .card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; }
        
        table { width: 100%; }
        th, td { padding: 14px 16px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; color: #555; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
        tbody tr:hover { background: #f8f9fa; }
        
        .alert { padding: 15px 20px; border-radius: 6px; margin-bottom: 20px; }
        .alert-success { background: #c6f6d5; color: #22543d; border-left: 4px solid #48bb78; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state-icon { font-size: 48px; margin-bottom: 15px; }
    </style>
    @stack('styles')
</head>
<body>
    <div class="header">
        <h1>🏢 Kontfeel - Administration</h1>
    </div>
    
    <div class="nav">
        <div class="nav-inner">
            <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">📋 Catégories</a>
            <a href="{{ route('admin.suppliers.index') }}" class="{{ request()->routeIs('admin.suppliers.*') ? 'active' : '' }}">🏭 Fournisseurs</a>
            <a href="{{ route('admin.materials.index') }}" class="{{ request()->routeIs('admin.materials.*') ? 'active' : '' }}">🎨 Matières</a>
            <a href="{{ route('admin.accessories.index') }}" class="{{ request()->routeIs('admin.accessories.*') ? 'active' : '' }}">🔩 Accessoires</a>
            <a href="{{ route('admin.print-types.index') }}" class="{{ request()->routeIs('admin.print-types.*') ? 'active' : '' }}">🖨️ Impressions</a>
            <a href="{{ route('admin.consumables.index') }}" class="{{ request()->routeIs('admin.consumables.*') ? 'active' : '' }}">📦 Conditionnement</a>
            <a href="{{ route('admin.transport_rates.index') }}" class="{{ request()->routeIs('admin.transport_rates.*') ? 'active' : '' }}">🚚 Transport</a>
            <a href="{{ route('admin.templates.index') }}" class="{{ request()->routeIs('admin.templates.*') ? 'active' : '' }}">📦 Produits</a>
            <a href="{{ route('admin.options.index') }}" class="{{ request()->routeIs('admin.options.*') ? 'active' : '' }}">⚙️ Caractéristiques</a>
            <a href="{{ route('commands.index') }}" style="margin-left: auto;">📋 Commandes</a>
            <a href="{{ route('calculator.index') }}">💰 Calculateur</a>
        </div>
    </div>
    
    <div class="container">
        @if(session('success'))
            <div class="alert alert-success">✅ {{ session('success') }}</div>
        @endif
        
        @yield('content')
    </div>
    
    @stack('scripts')
</body>
</html>