<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Tickets</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
        .header { background: linear-gradient(135deg, #0f4c81, #1e7bbc); color: white; padding: 18px 24px; display: flex; justify-content: space-between; align-items: center; }
        .header .title { font-size: 16px; font-weight: bold; }
        .header .subtitle { font-size: 9px; opacity: 0.8; margin-top: 3px; }
        .content { padding: 20px 24px; }
        .summary { display: flex; gap: 12px; margin-bottom: 18px; }
        .summary-card { flex: 1; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; text-align: center; }
        .summary-card .val { font-size: 20px; font-weight: bold; color: #0f4c81; }
        .summary-card .lbl { font-size: 8px; text-transform: uppercase; color: #6b7280; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: #f3f4f6; }
        th { padding: 8px 10px; text-align: left; font-size: 8px; font-weight: bold; text-transform: uppercase; color: #6b7280; border-bottom: 2px solid #e5e7eb; }
        td { padding: 8px 10px; font-size: 9px; border-bottom: 1px solid #f3f4f6; }
        tr:nth-child(even) td { background: #f9fafb; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 20px; font-size: 7.5px; font-weight: bold; text-transform: uppercase; }
        .priority-urgent { background:#fef2f2; color:#dc2626; }
        .priority-high { background:#fff7ed; color:#ea580c; }
        .priority-medium { background:#fefce8; color:#ca8a04; }
        .priority-low { background:#f9fafb; color:#6b7280; }
        .footer { margin-top: 18px; padding: 10px 24px; border-top: 1px solid #e5e7eb; display: flex; justify-content: space-between; font-size: 8px; color: #9ca3af; }
    </style>
</head>
<body>

<div class="header">
    <div>
        <div class="title">{{ $appName }}</div>
        <div class="subtitle">Reporte de Tickets — Del {{ \Carbon\Carbon::parse($request->from_date)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($request->to_date)->format('d/m/Y') }}</div>
        @if($request->status)
        <div class="subtitle">Estado filtrado: {{ \App\Models\Ticket::STATUSES[$request->status] ?? $request->status }}</div>
        @endif
    </div>
    <div style="text-align:right; font-size:8px; opacity:0.8;">
        Generado: {{ now()->format('d/m/Y H:i') }}<br>
        Total registros: {{ $tickets->count() }}
    </div>
</div>

<div class="content">
    {{-- Summary Cards --}}
    @php
    $byStatus = $tickets->groupBy('status');
    @endphp
    <div class="summary">
        <div class="summary-card"><div class="val">{{ $tickets->count() }}</div><div class="lbl">Total</div></div>
        <div class="summary-card"><div class="val">{{ $tickets->whereIn('status', ['open','reopened'])->count() }}</div><div class="lbl">Abiertos</div></div>
        <div class="summary-card"><div class="val">{{ $tickets->whereIn('status', ['in_progress','waiting_client','planned_review'])->count() }}</div><div class="lbl">En Proceso</div></div>
        <div class="summary-card"><div class="val">{{ $tickets->whereIn('status', ['resolved','closed'])->count() }}</div><div class="lbl">Resueltos</div></div>
        <div class="summary-card"><div class="val">{{ $tickets->where('priority','urgent')->count() }}</div><div class="lbl" style="color:#dc2626;">Urgentes</div></div>
    </div>

    {{-- Table --}}
    <table>
        <thead>
            <tr>
                <th>#ID</th>
                <th>Asunto</th>
                <th>Solicitante</th>
                <th>Técnico</th>
                <th>Placa</th>
                <th>Prioridad</th>
                <th>Estado</th>
                <th>Creado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tickets as $ticket)
            <tr>
                <td style="font-family:monospace; font-size:8px; color:#6b7280;">#{{ substr($ticket->uuid, 0, 8) }}</td>
                <td style="max-width:160px;">{{ \Illuminate\Support\Str::limit($ticket->subject, 50) }}</td>
                <td>{{ $ticket->user?->name ?? '—' }}</td>
                <td>{{ $ticket->assignedTo?->name ?? '—' }}</td>
                <td style="font-weight:bold;">{{ $ticket->vehicle_plate ?? $ticket->license_plate ?? '—' }}</td>
                <td>
                    <span class="badge priority-{{ $ticket->priority }}">
                        {{ \App\Models\Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority }}
                    </span>
                </td>
                <td>{{ \App\Models\Ticket::STATUSES[$ticket->status] ?? $ticket->status }}</td>
                <td>{{ $ticket->created_at->format('d/m/Y') }}</td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center; padding:20px; color:#9ca3af;">Sin tickets en el período seleccionado</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="footer">
    <span>{{ $appName }} — Sistema de Gestión de Inventario</span>
    <span>Documento generado automáticamente</span>
</div>

</body>
</html>
