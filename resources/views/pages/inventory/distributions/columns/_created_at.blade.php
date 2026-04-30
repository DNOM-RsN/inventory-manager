<div class="flex items-center justify-center gap-2 sm:gap-3">
    <div class="hidden sm:flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400">
        <span class="material-symbols-outlined text-lg">calendar_month</span>
    </div>
    <span class="text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300">
        {{ format_date($distribution->created_at) }}
    </span>
</div>
