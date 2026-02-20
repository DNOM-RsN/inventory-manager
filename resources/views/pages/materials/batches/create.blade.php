@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Receive New Batch" />
        </div>

        <div
            class="rounded-3xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800 lg:p-10">
            <form action="{{ route('material-batches.store') }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">

                    <!-- Batch Name -->
                    <div class="col-span-1 sm:col-span-2">
                        <label for="name" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Batch Reference / Invoice #
                        </label>
                        <input type="text" name="name" id="name" required value="{{ old('name') }}"
                            placeholder="e.g., INV-2024-001 or Batch A"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <!-- Material -->
                    <div class="col-span-1">
                        <label for="material_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Material</label>
                        <div class="relative">
                            <select name="material_id" id="material_id" required
                                class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                                <option value="" disabled selected>Select a Material</option>
                                @foreach ($materials as $material)
                                    <option value="{{ $material->id }}"
                                        {{ old('material_id') == $material->id ? 'selected' : '' }}>
                                        {{ $material->name }} (Current: {{ $material->quantity }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400">
                                <span class="material-symbols-outlined text-xl">arrow_drop_down</span>
                            </span>
                        </div>
                    </div>

                    <!-- Date -->
                    <div class="col-span-1">
                        <label for="received_at"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Date Received</label>
                        <input type="date" name="received_at" id="received_at" required
                            value="{{ old('received_at', date('Y-m-d')) }}"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <!-- Quantity -->
                    <div class="col-span-1">
                        <label for="quantity"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Quantity
                            Received</label>
                        <input type="number" name="quantity" id="quantity" required min="1"
                            value="{{ old('quantity') }}"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <!-- Cost -->
                    <div class="col-span-1">
                        <label for="cost"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Total Cost
                            (Optional)</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">$</span>
                            <input type="number" name="cost" id="cost" min="0" step="0.01"
                                value="{{ old('cost') }}"
                                class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-9 pr-4 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="col-span-1 flex items-center justify-end w-full gap-3 mt-4 sm:col-span-2">
                        <a href="{{ route('material-batches.index') }}"
                            class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 sm:w-auto">
                            Cancel
                        </a>
                        <button type="submit"
                            class="flex justify-center w-full px-4 py-3 text-sm font-medium text-white rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600 sm:w-auto">
                            Receive Batch
                        </button>
                    </div>
                </div>
            </form>
        </div>

        @if ($errors->any())
            <div x-data="{ show: true }" x-show="show"
                class="fixed bottom-4 right-4 z-50 p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400"
                role="alert">
                <span class="font-medium">Error!</span>
                <ul class="mt-1 list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button @click="show = false"
                    class="absolute top-2 right-2 text-red-600 hover:text-red-900">&times;</button>
            </div>
        @endif
    </div>
@endsection
