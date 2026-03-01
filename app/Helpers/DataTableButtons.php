<?php

namespace App\Helpers;

class DataTableButtons
{
    /**
     * Generate HTML for a "View Details" button
     */
    public static function view(string $url): string
    {
        return '<a href="' . $url . '"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 transition-colors hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-400 dark:hover:bg-blue-500/20"
                    title="Ver Detalles">
                    <span class="material-symbols-outlined text-[18px]">visibility</span>
                </a>';
    }

    /**
     * Generate HTML for an "Edit" button
     */
    public static function edit(string $url): string
    {
        return '<a href="' . $url . '"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 transition-colors hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:hover:bg-amber-500/20"
                    title="Editar">
                    <span class="material-symbols-outlined text-[18px]">edit</span>
                </a>';
    }

    /**
     * Generate HTML for a group of buttons (aligned right)
     */
    public static function group(array $buttons): string
    {
        return '<div class="flex items-center justify-end gap-2">' . implode('', $buttons) . '</div>';
    }
}
