<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Commandes Kontfeel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; }
        h1 { color: #333; margin-bottom: 30px; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #f8f9fa; padding: 20px; border-radius: 5px; text-align: center; }
        .stat-value { font-size: 32px; font-weight: bold; color: #007bff; }
        .stat-label { color: #666; margin-top: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #333; color: white; }
        tr:hover { background: #f8f9fa; }
        .btn { display: inline-block; padding: 8px 16px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Commandes Kontfeel</h1>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-value">{{ $stats['total'] }}</div>
                <div class="stat-label">Commandes</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $stats['total_products'] }}</div>
                <div class="stat-label">Produits</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($stats['total_value'], 0, ',', ' ') }}€</div>
                <div class="stat-label">Total HT</div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>N° Commande</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Produits</th>
                    <th>Total HT</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($commands as $cmd)
                <tr>
                    <td><strong>{{ $cmd->command_number }}</strong></td>
                    <td>{{ $cmd->document_type }}</td>
                    <td>{{ $cmd->command_date?->format('d/m/Y') }}</td>
                    <td>{{ $cmd->client->name }}</td>
                    <td>{{ $cmd->products->count() }}</td>
                    <td>{{ number_format($cmd->total_ht, 2) }}€</td>
                    <td>
                        <a href="{{ route('commands.show', $cmd->id) }}" class="btn">Voir</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div style="margin-top: 20px;">
            {{ $commands->links() }}
        </div>
    </div>
</body>
</html>