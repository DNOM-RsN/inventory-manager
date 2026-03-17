<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #{{ substr($ticket->uuid, 0, 8) }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; background: #fff; }
        .header { background: linear-gradient(135deg, #0f4c81, #1e7bbc); color: white; padding: 24px 32px; display: flex; justify-content: space-between; align-items: center; }
        .header .company { font-size: 18px; font-weight: bold; letter-spacing: 0.5px; }
        .header .ticket-id { font-size: 14px; opacity: 0.85; margin-top: 4px; }
        .header .date { font-size: 9px; opacity: 0.7; }
        .content { padding: 24px 32px; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .meta-cell { padding: 12px 14px; border-right: 1px solid #e5e7eb; }
        .meta-cell:last-child { border-right: none; }
        .meta-label { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #6b7280; letter-spacing: 0.5px; margin-bottom: 4px; }
        .meta-value { font-size: 11px; font-weight: bold; color: #111827; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 8px; font-weight: bold; text-transform: uppercase; }
        .badge-red { background: #fef2f2; color: #dc2626; }
        .badge-orange { background: #fff7ed; color: #ea580c; }
        .badge-yellow { background: #fefce8; color: #ca8a04; }
        .badge-gray { background: #f9fafb; color: #6b7280; }
        .badge-blue { background: #eff6ff; color: #2563eb; }
        .badge-emerald { background: #ecfdf5; color: #059669; }
        .badge-amber { background: #fffbeb; color: #d97706; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #374151; letter-spacing: 0.5px; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #e5e7eb; margin-top: 18px; }
        .description-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; font-size: 10px; color: #374151; line-height: 1.6; }
        .message-item { margin-bottom: 14px; padding: 12px 14px; border: 1px solid #e5e7eb; border-radius: 8px; }
        .message-author { font-weight: bold; font-size: 10px; color: #111827; }
        .message-date { font-size: 8px; color: #9ca3af; float: right; }
        .message-text { margin-top: 6px; font-size: 10px; color: #374151; line-height: 1.5; }
        .replacement-box { background: #ecfdf5; border: 1px solid #86efac; border-radius: 8px; padding: 14px; margin-top: 14px; }
        .replacement-box.pending { background: #fffbeb; border-color: #fcd34d; }
        .replacement-box.rejected { background: #fef2f2; border-color: #fca5a5; }
        .photo-label { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #6b7280; margin-bottom: 4px; }
        .photo-img { width: 120px; height: 90px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb; }
        .photos-row { display: flex; gap: 12px; margin-top: 10px; }
        .footer { margin-top: 24px; padding: 12px 32px; background: #f9fafb; border-top: 1px solid #e5e7eb; display: flex; justify-content: space-between; }
        .footer-text { font-size: 8px; color: #9ca3af; }
    </style>
</head>
<body>

<div class="header">
    <div>
        <div class="company">{{ $appName }}</div>
        <div class="ticket-id">Ticket #{{ substr($ticket->uuid, 0, 8) }}</div>
    </div>
    <div class="date" style="text-align:right">
        Generado: {{ now()->format('d/m/Y H:i') }}<br>
        Creado: {{ $ticket->created_at->format('d/m/Y H:i') }}
    </div>
</div>

<div class="content">
    {{-- Meta --}}
    <div class="meta-grid">
        <div class="meta-cell" style="grid-column: span 3; border-bottom: 1px solid #e5e7eb;">
            <div style="font-size:13px; font-weight:bold; color:#111827;">{{ $ticket->subject }}</div>
        </div>
        <div class="meta-cell">
            <div class="meta-label">Solicitante</div>
            <div class="meta-value">{{ $ticket->user?->name ?? '—' }}</div>
        </div>
        <div class="meta-cell">
            <div class="meta-label">Técnico Asignado</div>
            <div class="meta-value">{{ $ticket->assignedTo?->name ?? 'Sin Asignar' }}</div>
        </div>
        <div class="meta-cell">
            <div class="meta-label">Estado</div>
            <div class="meta-value">{{ \App\Models\Ticket::STATUSES[$ticket->status] ?? $ticket->status }}</div>
        </div>
        <div class="meta-cell">
            <div class="meta-label">Prioridad</div>
            <div class="meta-value">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority }}</div>
        </div>
        <div class="meta-cell">
            <div class="meta-label">Placa Vehículo</div>
            <div class="meta-value">{{ $ticket->vehicle_plate ?? $ticket->license_plate ?? '—' }}</div>
        </div>
        <div class="meta-cell">
            <div class="meta-label">IMEI GPS</div>
            <div class="meta-value" style="font-family:monospace;">{{ $ticket->imei ?? '—' }}</div>
        </div>
    </div>

    {{-- Description --}}
    <div class="section-title">Descripción del Problema</div>
    <div class="description-box">{{ $ticket->description }}</div>

    {{-- Messages --}}
    @if($ticket->messages->count() > 0)
    <div class="section-title">Historial de Actividad</div>
    @foreach($ticket->messages as $msg)
    @if(!$msg->is_internal)
    <div class="message-item">
        <span class="message-author">{{ $msg->user?->name ?? 'Sistema' }}</span>
        <span class="message-date">{{ $msg->created_at->format('d/m/Y H:i') }}</span>
        <div class="message-text">{{ $msg->message }}</div>
    </div>
    @endif
    @endforeach
    @endif

    {{-- GPS Replacement --}}
    @if($ticket->replacement)
    @php $r = $ticket->replacement; @endphp
    <div class="section-title">Solicitud de Reemplazo de GPS</div>
    <div class="replacement-box {{ $r->status }}">
        <table style="width:100%; font-size:10px;">
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:12px;">
                    <div style="font-weight:bold; margin-bottom:6px; color:#374151;">Equipo Original</div>
                    <div><strong>IMEI:</strong> {{ $r->old_imei }}</div>
                    <div><strong>ICCID:</strong> {{ $r->old_iccid ?? '—' }}</div>
                    <div style="margin-top:6px;"><strong>Motivo:</strong> {{ $r->reason }}</div>
                    <div style="margin-top:4px;"><strong>Solicitado por:</strong> {{ $r->requestedBy?->name }} ({{ $r->created_at?->format('d/m/Y') }})</div>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div style="font-weight:bold; margin-bottom:6px; color:#374151;">Estado de la Solicitud</div>
                    <div><strong>Estado:</strong> {{ ucfirst($r->status) }}</div>
                    @if($r->status === 'approved')
                    <div><strong>Aprobado por:</strong> {{ $r->approvedBy?->name }}</div>
                    <div><strong>Fecha:</strong> {{ $r->approved_at?->format('d/m/Y H:i') }}</div>
                    <div><strong>IMEI Nuevo:</strong> {{ $r->new_imei ?? 'N/A' }}</div>
                    <div><strong>ICCID Nuevo:</strong> {{ $r->new_iccid ?? 'N/A' }}</div>
                    @elseif($r->status === 'rejected')
                    <div><strong>Rechazado por:</strong> {{ $r->approvedBy?->name }}</div>
                    <div><strong>Motivo:</strong> {{ $r->rejection_reason }}</div>
                    @else
                    <div style="color:#d97706;">⏳ Pendiente de aprobación del monitoreador</div>
                    @endif
                </td>
            </tr>
        </table>
        @if($r->imei_photo_path || $r->iccid_photo_path)
        <div class="photos-row">
            @if($r->imei_photo_path)
            <div>
                <div class="photo-label">Foto IMEI Original</div>
                <img src="{{ storage_path('app/public/' . $r->imei_photo_path) }}" class="photo-img">
            </div>
            @endif
            @if($r->iccid_photo_path)
            <div>
                <div class="photo-label">Foto ICCID / SIM</div>
                <img src="{{ storage_path('app/public/' . $r->iccid_photo_path) }}" class="photo-img">
            </div>
            @endif
        </div>
        @endif
    </div>
    @endif
</div>

<div class="footer">
    <span class="footer-text">{{ $appName }} — Sistema de Gestión de Inventario</span>
    <span class="footer-text">Documento generado automáticamente</span>
</div>

</body>
</html>
