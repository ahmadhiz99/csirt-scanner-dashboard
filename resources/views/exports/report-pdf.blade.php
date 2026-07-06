<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h1 { font-size: 18px; text-align: center; color: #1e40af; margin-bottom: 5px; }
        .info { text-align: center; font-size: 11px; color: #666; margin-bottom: 20px; }
        h2 { font-size: 14px; margin-top: 20px; border-bottom: 2px solid #1e40af; padding-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #1e40af; color: white; padding: 8px; text-align: left; font-size: 11px; }
        td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; font-size: 10px; }
        tr:nth-child(even) { background-color: #f9fafb; }
        .stats-grid { display: flex; flex-wrap: wrap; gap: 10px; margin: 15px 0; }
        .stat-box { border: 1px solid #e5e7eb; padding: 10px 15px; border-radius: 5px; flex: 1; min-width: 100px; text-align: center; }
        .stat-value { font-size: 20px; font-weight: bold; color: #1e293b; }
        .stat-label { font-size: 10px; color: #64748b; }
        .badge { padding: 2px 6px; border-radius: 3px; font-size: 9px; font-weight: bold; }
        .badge-high { background-color: #fef2f2; color: #dc2626; }
        .badge-medium { background-color: #fefce8; color: #ca8a04; }
        .badge-low { background-color: #eff6ff; color: #2563eb; }
        .footer { text-align: center; margin-top: 30px; font-size: 9px; color: #94a3b8; border-top: 1px solid #e5e7eb; padding-top: 10px; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="info">
        Periode: {{ $dateFrom }} s/d {{ $dateTo }} | Dibuat: {{ $generatedAt }}
    </div>

    @if(isset($stats))
    <h2>Ringkasan Statistik</h2>
    <div class="stats-grid">
        @foreach($stats as $label => $value)
        <div class="stat-box">
            <div class="stat-value">{{ $value }}</div>
            <div class="stat-label">{{ $label }}</div>
        </div>
        @endforeach
    </div>
    @endif

    @if(isset($alerts))
    <h2>Detail Temuan ({{ $alerts->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th>Domain</th>
                <th>Severity</th>
                <th>Alert</th>
                <th>CWE</th>
                <th>Tanggal</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($alerts as $alert)
            <tr>
                <td>{{ $alert->target->name ?? '-' }}</td>
                <td>
                    <span class="badge badge-{{ strtolower($alert->risk_level) }}">{{ $alert->risk_level }}</span>
                </td>
                <td>{{ $alert->alert_name }}</td>
                <td>{{ $alert->cwe_id ?? '-' }}</td>
                <td>{{ $alert->created_at->format('d M Y') }}</td>
                <td>{{ $alert->status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(isset($targets))
    <h2>Detail Uptime per Domain</h2>
    <table>
        <thead>
            <tr>
                <th>Domain</th>
                <th>Total Check</th>
                <th>Error</th>
                <th>Uptime %</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($targets as $item)
            <tr>
                <td>{{ $item['domain'] }}</td>
                <td>{{ $item['total_checks'] }}</td>
                <td>{{ $item['errors'] }}</td>
                <td>{{ $item['uptime_percent'] }}%</td>
                <td>
                    @if($item['uptime_percent'] >= 99) ✅ Baik
                    @elseif($item['uptime_percent'] >= 95) ⚠️ Cukup
                    @else ❌ Buruk @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(isset($domain))
    <h2>Informasi Domain</h2>
    <table>
        <tr><td width="150"><strong>Nama</strong></td><td>{{ $domain->name }}</td></tr>
        <tr><td><strong>URL</strong></td><td>{{ $domain->url }}</td></tr>
        <tr><td><strong>OPD</strong></td><td>{{ $domain->opd_pemilik ?? 'Tidak diketahui' }}</td></tr>
        <tr><td><strong>Server</strong></td><td>{{ $domain->server_host ?? 'Tidak diketahui' }}</td></tr>
        <tr><td><strong>Akses Server</strong></td><td>{{ $domain->has_server_access ? 'Ada' : 'Tidak' }}</td></tr>
    </table>

    @if(isset($recentAlerts) && $recentAlerts->count() > 0)
    <h2>Temuan Terbaru</h2>
    <table>
        <thead>
            <tr>
                <th>Severity</th>
                <th>Alert</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($recentAlerts as $alert)
            <tr>
                <td><span class="badge badge-{{ strtolower($alert->risk_level) }}">{{ $alert->risk_level }}</span></td>
                <td>{{ $alert->alert_name }}</td>
                <td>{{ $alert->created_at->format('d M Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
    @endif

    <div class="footer">
        CSIRT-BATARA Security Scanner | {{ config('app.url') }} | Dicetak: {{ now()->format('d M Y H:i:s') }}
    </div>
</body>
</html>