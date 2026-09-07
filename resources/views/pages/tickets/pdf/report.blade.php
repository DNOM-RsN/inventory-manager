<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @if ($logoPath)
        <link rel="icon" type="image/png" href="{{ asset($logoPath) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <title>Reporte de Tickets - {{ $appName }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            background: #f3f4f6;
            color: #1f2937;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            width: 279mm;
            /* Letter landscape */
            min-height: 216mm;
            padding: 15mm;
            margin: 10mm auto;
            background: white;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            position: relative;
            box-sizing: border-box;
        }

        @media print {
            body {
                background: white;
                margin: 0;
            }

            .page {
                margin: 0;
                box-shadow: none;
                width: 100%;
                min-height: 216mm;
                padding: 10mm;
                page-break-after: always;
            }

            .no-print {
                display: none !important;
            }

            @page {
                margin: 0;
                size: Letter landscape;
            }
        }

        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            text-align: left;
            padding: 8px 12px;
        }
    </style>
</head>

<body x-data="{ printed: false }" x-init="setTimeout(() => {
    window.print();
    printed = true;
}, 1000)">

    <!-- Floating Print Button -->
    <div class="no-print"
        style="position: fixed; top: 20px; right: 20px; z-index: 50; display: flex; flex-direction: column; gap: 10px;">
        <button onclick="window.print()"
            style="background-color: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); cursor: pointer; display: flex; align-items: center; gap: 8px; transition: background-color 0.2s;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Imprimir Informe
        </button>
    </div>

    @php
        $openCount = $tickets->whereIn('status', ['open', 'reopened'])->count();
        $inProgressCount = $tickets->whereIn('status', ['in_progress', 'waiting_client', 'planned_review'])->count();
        $resolvedCount = $tickets->whereIn('status', ['resolved', 'closed'])->count();
        $urgentCount = $tickets->where('priority', 'urgent')->count();
    @endphp

    <div class="page flex flex-col">
        <!-- Header -->
        <div class="absolute top-0 left-0 w-full h-4 bg-yellow-400"></div>

        <div class="flex justify-between items-start mb-6 pt-6 border-b-2 border-yellow-400 pb-4">
            <div class="flex items-center gap-4">
                @if ($logoPath)
                    <div class="w-16 h-16 flex items-center justify-center">
                        <img src="{{ asset($logoPath) }}" alt="Logo"
                            class="max-w-full max-h-full object-contain rounded-lg">
                    </div>
                @else
                    <div class="w-16 h-16 bg-black rounded-lg flex items-center justify-center text-yellow-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                @endif

                <div>
                    <h1 class="text-3xl font-black text-black tracking-tight uppercase" style="line-height: 1;">
                        {{ $appName }}
                    </h1>
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest mt-1">Reporte Ejecutivo de
                        Tickets</h2>
                </div>
            </div>
            <div class="text-right">
                <div class="inline-block bg-gray-50 border border-gray-200 rounded-lg p-3 text-right">
                    <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Período Reportado
                    </div>
                    <div class="text-xl font-black text-black">
                        {{ format_date($request->from_date, false) }} - {{ format_date($request->to_date, false) }}
                    </div>
                    <div class="text-[10px] text-gray-500 mt-1 font-medium">
                        Generado: {{ format_date(now()) }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-5 gap-4 mb-6">
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-center">
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Total Tickets</div>
                <div class="text-3xl font-black text-gray-800">{{ $stats['total'] }}</div>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-center">
                <div class="text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-1">Pendientes (Abiertos)
                </div>
                <div class="text-3xl font-black text-blue-800">{{ $openCount }}</div>
            </div>
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-center">
                <div class="text-[10px] font-bold text-amber-600 uppercase tracking-wider mb-1">En Proceso / Revisión
                </div>
                <div class="text-3xl font-black text-amber-800">{{ $inProgressCount }}</div>
            </div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-center">
                <div class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mb-1">Tickets Resueltos
                </div>
                <div class="text-3xl font-black text-emerald-800">{{ $resolvedCount }}</div>
            </div>
            <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-center">
                <div class="text-[10px] font-bold text-red-600 uppercase tracking-wider mb-1">Urgencias Atendidas</div>
                <div class="text-3xl font-black text-red-800">{{ $urgentCount }}</div>
            </div>
        </div>

        <!-- Charts Dashboard -->
        <div class="grid grid-cols-2 gap-6 mb-6">
            <!-- Pie Chart: Status -->
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-4 text-center">Distribución por
                    Estado</h3>
                <div class="chart-container flex justify-center">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>

            <!-- Pie Chart: Diagnostics -->
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-4 text-center">Causas de
                    Diagnóstico</h3>
                <div class="chart-container flex justify-center">
                    <canvas id="diagnosticsChart"></canvas>
                </div>
            </div>
        </div>

        <div class="mb-4">
            <!-- Bar Chart: Technicians -->
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-4 text-center">Carga por Técnico
                </h3>
                <div class="chart-container">
                    <canvas id="technicianChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Leaderboard: Most Resolved (Excel Style) -->
        <h3 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 border-b border-gray-200 pb-2">Top
            Resolutores (Tickets Resueltos/Cerrados)</h3>
        <div class="rounded-lg border border-gray-200 overflow-hidden bg-white mb-8">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 text-[10px] text-gray-500 uppercase font-bold border-b border-gray-200">
                    <tr>
                        <th class="py-1 px-3 w-16 text-center border-r border-gray-200 text-gray-400"># Posición</th>
                        <th class="py-1 px-3 border-r border-gray-200">Nombre del Técnico</th>
                        <th class="py-1 px-3 w-32 text-center text-emerald-600">Total Resueltos</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @if ($stats['ranking']->isEmpty())
                        <tr>
                            <td colspan="3"
                                class="py-2 px-3 text-center text-gray-400 font-medium uppercase text-[10px]">Sin
                                resoluciones en este período</td>
                        </tr>
                    @else
                        @php $rank = 1; @endphp
                        @foreach ($stats['ranking'] as $tech => $count)
                            <tr class="{{ $loop->even ? 'bg-gray-50' : 'bg-white' }} hover:bg-gray-100">
                                <td
                                    class="py-1 px-3 text-center border-r border-gray-200 font-bold {{ $rank === 1 ? 'text-amber-500' : ($rank === 2 ? 'text-gray-400' : ($rank === 3 ? 'text-orange-400' : 'text-gray-500')) }}">
                                    {{ $rank }}
                                </td>
                                <td class="py-1 px-3 border-r border-gray-200 font-semibold text-gray-800">
                                    {{ $tech }}
                                    @if ($rank === 1)
                                        <span class="ml-1 text-[10px]">🏆</span>
                                    @endif
                                </td>
                                <td class="py-1 px-3 text-center font-black text-emerald-600 bg-emerald-50/30">
                                    {{ $count }}
                                </td>
                            </tr>
                            @php $rank++; @endphp
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>

        <script>
            // Register DataLabels Plugin
            Chart.register(ChartDataLabels);

            // Data coming from PHP
            const statusData = @json($stats['status']);
            const priorityData = @json($stats['priority']);
            const techData = @json($stats['technicians']);

            const commonDatalabelsPie = {
                color: '#fff',
                font: {
                    weight: 'bold',
                    size: 11,
                    family: 'Inter'
                },
                formatter: (value) => {
                    return value > 0 ? value : '';
                }
            };

            // Maps for pretty labels
            const statusMap = {
                'open': 'Abierto',
                'reopened': 'Reabierto',
                'in_progress': 'En Proceso',
                'planned_review': 'Revisión Planificada',
                'waiting_client': 'Esperando Cliente',
                'resolved': 'Resuelto',
                'closed': 'Cerrado'
            };

            const statusColors = {
                'Abierto': '#3b82f6',
                'Reabierto': '#ef4444',
                'En Proceso': '#f59e0b',
                'Revisión Planificada': '#8b5cf6',
                'Esperando Cliente': '#64748b',
                'Resuelto': '#10b981',
                'Cerrado': '#064e3b'
            };

            // Prepare Status Chart Data
            const statusLabels = Object.keys(statusData).map(k => statusMap[k] || k);
            const statusValues = Object.values(statusData);
            const statusBgColors = statusLabels.map(l => statusColors[l] || '#94a3b8');

            new Chart(document.getElementById('statusChart'), {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusValues,
                        backgroundColor: statusBgColors,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: {
                                    size: 9,
                                    family: 'Inter'
                                }
                            }
                        },
                        datalabels: commonDatalabelsPie
                    },
                    animation: {
                        duration: 0
                    } // Disable animation for immediate print rendering
                }
            });

            // Prepare Diagnostics Chart Data
            const diagData = @json($stats['diagnostics']);
            const diagLabels = Object.keys(diagData);
            const diagValues = Object.values(diagData);
            const diagColors = [
                '#6366f1', '#14b8a6', '#f43f5e', '#8b5cf6', '#eab308',
                '#ec4899', '#0ea5e9', '#22c55e', '#f97316', '#a855f7'
            ];

            if (diagLabels.length > 0) {
                new Chart(document.getElementById('diagnosticsChart'), {
                    type: 'pie',
                    data: {
                        labels: diagLabels,
                        datasets: [{
                            data: diagValues,
                            backgroundColor: diagColors.slice(0, Math.max(diagLabels.length, diagColors
                                .length)),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    font: {
                                        size: 9,
                                        family: 'Inter'
                                    },
                                    padding: 8
                                }
                            },
                            datalabels: commonDatalabelsPie
                        },
                        animation: {
                            duration: 0
                        }
                    }
                });
            } else {
                const ctx = document.getElementById('diagnosticsChart').getContext('2d');
                ctx.font = 'bold 12px Inter';
                ctx.fillStyle = '#cbd5e1';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('Sin datos', 150, 125);
            }

            // Prepare Technician Chart Data
            // Sort technicians by count descending
            const sortedTechs = Object.entries(techData).sort((a, b) => b[1] - a[1]);
            const techLabels = sortedTechs.map(t => t[0]);
            const techValues = sortedTechs.map(t => t[1]);

            new Chart(document.getElementById('technicianChart'), {
                type: 'bar',
                data: {
                    labels: techLabels,
                    datasets: [{
                        label: 'Tickets Asignados',
                        data: techValues,
                        backgroundColor: '#eab308',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            color: '#ca8a04',
                            font: {
                                weight: '900',
                                size: 12,
                                family: 'Inter'
                            },
                            formatter: Math.round
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                font: {
                                    size: 10,
                                    family: 'Inter'
                                }
                            },
                            suggestedMax: Math.max(...techValues) + 1
                        },
                        x: {
                            ticks: {
                                font: {
                                    size: 9,
                                    family: 'Inter'
                                }
                            }
                        }
                    },
                    layout: {
                        padding: {
                            top: 20 // Make room for datalabels above bars
                        }
                    },
                    animation: {
                        duration: 0
                    }
                }
            });
        </script>

        @if ($tickets->count() > 0)
            <!-- Title for list -->
            <h3 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 border-b border-gray-200 pb-2"
                style="page-break-before: always;">Detalle de Tickets Reportados</h3>

            <div class="rounded-lg border border-gray-200 overflow-hidden bg-white">
                <table class="w-full text-xs">
                    <thead class="bg-gray-50 text-[10px] text-gray-500 uppercase font-bold border-b border-gray-200">
                        <tr>
                            <th class="py-1 px-1.5 w-[6%]">Ticket</th>
                            <th class="py-1 px-1.5 w-[12%]">Asunto</th>
                            <th class="py-1 px-1.5 w-[16%]">Detalles del Reporte</th>
                            <th class="py-1 px-1.5 w-[10%]">Técnico</th>
                            <th class="py-1 px-1.5 w-[8%]">Placa</th>
                            <th class="py-1 px-1.5 w-[12%]">Tipo Diagnóstico</th>
                            <th class="py-1 px-1.5 w-[18%]">Desc. del Problema</th>
                            <th class="py-1 px-1.5 w-[9%] text-center">Estado</th>
                            <th class="py-1 px-1.5 w-[9%] text-right">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($tickets as $t)
                            <tr class="text-[8px]">
                                <td class="py-1.5 px-1.5 font-mono text-gray-500 font-bold leading-tight">
                                    #{{ substr($t->uuid, 0, 8) }}</td>
                                <td class="py-1.5 px-1.5">
                                    <div class="font-medium text-gray-900 leading-tight">
                                        {{ \Illuminate\Support\Str::limit($t->subject, 30) }}</div>
                                </td>
                                <td class="py-1.5 px-1.5 leading-tight text-gray-700">
                                    {{ \Illuminate\Support\Str::limit($t->description, 65) }}
                                </td>
                                <td class="py-1.5 px-1.5 leading-tight">{{ $t->assignedTo?->name ?? '—' }}</td>
                                <td class="py-1.5 px-1.5 font-bold leading-tight">
                                    {{ $t->vehicle_plate ?? ($t->license_plate ?? '—') }}</td>
                                @php
                                    $tipoDiagnostico = '—';
                                    $descProblema = '—';

                                    if ($t->protocol && !empty($t->protocol->diagnostic['causes'])) {
                                        $tipoDiagnostico = implode(', ', (array) $t->protocol->diagnostic['causes']);
                                    } else {
                                        if (in_array($t->status, ['resolved', 'closed'])) {
                                            $tipoDiagnostico = 'Gestión Administrativa / Remota';
                                        } else {
                                            $tipoDiagnostico = 'Pendiente de Revisión';
                                        }
                                    }

                                    if ($t->protocol && !empty($t->protocol->diagnostic['comment'])) {
                                        $descProblema = \Illuminate\Support\Str::limit($t->protocol->diagnostic['comment'], 65);
                                    } else {
                                        if (in_array($t->status, ['resolved', 'closed'])) {
                                            $lastMsg = $t->messages->last();
                                            if ($lastMsg) {
                                                $descProblema = \Illuminate\Support\Str::limit(strip_tags($lastMsg->message), 65);
                                            } else {
                                                $descProblema = 'Resuelto sin revisión técnica.';
                                            }
                                        } else {
                                            $descProblema = 'Técnico no ha completado el protocolo.';
                                        }
                                    }
                                @endphp
                                <td class="py-1.5 px-1.5 leading-tight text-gray-600">
                                    {{ $tipoDiagnostico }}
                                </td>
                                <td class="py-1.5 px-1.5 leading-tight text-gray-600">
                                    {{ $descProblema }}
                                </td>
                                <td class="py-1.5 px-1.5 text-center">
                                    @php
                                        $sColor = match ($t->status) {
                                            'open', 'reopened' => 'text-blue-700 bg-blue-100',
                                            'resolved', 'closed' => 'text-emerald-700 bg-emerald-100',
                                            default => 'text-amber-700 bg-amber-100',
                                        };
                                    @endphp
                                    <span
                                        class="inline-block px-1 py-0.5 rounded text-[7px] font-bold uppercase {{ $sColor }}">
                                        {{ $statuses[$t->status] ?? $t->status }}
                                    </span>
                                </td>
                                <td
                                    class="py-1.5 px-1.5 text-right font-medium text-gray-500 whitespace-nowrap leading-tight">
                                    {{ format_date($t->created_at, false) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="mt-auto pt-6 text-center" style="page-break-inside: avoid;">
            <div class="text-[10px] text-gray-400 border-t border-gray-200 pt-3">
                {{ $appName }} &bull; Documento Generado Automáticamente por Módulo de Soporte Técnico
            </div>
        </div>
    </div>
</body>

</html>
