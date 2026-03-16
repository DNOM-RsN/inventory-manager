<?php

namespace App\Helpers;

class StatusBadge
{
    /**
     * Generate a Tailwind CSS colored badge for a specific status string
     *
     * @param string|null $status
     * @return string
     */
    public static function render(?string $status): string
    {
        if (empty($status)) {
            return '';
        }

        // Map status strings to color semantic groups
        $color = match (strtolower($status)) {
            // Success / Active (Green)
            'active', 'installed', 'distributed', 'delivered', 'resolved', 'closed', 'stock', 'checked', 'matched', 'reconciled' => 'emerald',

            // Pending / Info / Warning (Yellow/Amber)
            'partially_distributed', 'in_transit', 'in_progress', 'open', 'pending', 'pending_reception', 'pending_check', 'surplus' => 'amber',

            // Danger / Inactive (Red/Rose)
            'inactive', 'damaged', 'lost', 'cancelled', 'failed', 'missing' => 'rose',

            // Primary / New (Blue)
            'received', 'new' => 'blue',

            // Default (Gray)
            default => 'gray',
        };

        // Override 'stock' to blue as used in original code
        if (strtolower($status) === 'stock') {
             $color = 'blue';
        }

        // Generate Tailwind classes based on color
        $classes = match ($color) {
            'emerald' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/10 dark:bg-emerald-400/10 dark:text-emerald-400 dark:ring-emerald-400/20',
            'amber'   => 'bg-amber-50 text-amber-600 ring-1 ring-amber-600/10 dark:bg-amber-400/10 dark:text-amber-400 dark:ring-amber-400/20',
            'rose'    => 'bg-rose-50 text-rose-600 ring-1 ring-rose-600/10 dark:bg-rose-400/10 dark:text-rose-400 dark:ring-rose-400/20',
            'blue'    => 'bg-blue-50 text-blue-600 ring-1 ring-blue-600/10 dark:bg-blue-400/10 dark:text-blue-400 dark:ring-blue-400/20',
            default   => 'bg-gray-50 text-gray-600 ring-1 ring-gray-600/10 dark:bg-gray-400/10 dark:text-gray-400 dark:ring-gray-400/20',
        };

        $translations = [
            'stock'             => 'En Stock',
            'programmed'        => 'Programado',
            'checked'           => 'Revisado',
            'damaged'           => 'Dañado',
            'pending_check'     => 'Pendiente Revisión',
            'pending_reception' => 'Pendiente Recepción',
            'distributed'       => 'Distribuido',
            'installed'         => 'Instalado',
            'active'            => 'Activo',
            'inactive'          => 'Inactivo',
            'delivered'         => 'Entregado',
            'resolved'          => 'Resuelto',
            'closed'            => 'Cerrado',
            'open'              => 'Abierto',
            'pending'           => 'Pendiente',
            'in_progress'       => 'En Progreso',
            'in_transit'        => 'En Tránsito',
            'lost'              => 'Extraviado',
            'cancelled'         => 'Cancelado',
            'failed'            => 'Fallido',
            'received'          => 'Recibido',
            'new'               => 'Nuevo',
            // Audit item statuses
            'matched'           => 'Coincidencia',
            'missing'           => 'Faltante',
            'surplus'           => 'Sobrante',
            'reconciled'        => 'Conciliado',
        ];

        $displayText = $translations[strtolower($status)] ?? str_replace('_', ' ', $status);

        return '<div class="flex justify-center">
                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[10px] font-black uppercase tracking-tight ' . $classes . '">
                        ' . $displayText . '
                    </span>
                </div>';
    }
}
