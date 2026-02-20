@extends('layouts.app')

@php
    $currentPageTitle = 'Button Package Showcase';
@endphp

@section('content')
    <x-common.page-breadcrumb :pageTitle="$currentPageTitle" />

    <div class="space-y-6 pb-12">

        {{-- Standard Variants --}}
        <x-common.component-card title="Standard Variants">
            <div class="flex flex-wrap items-center gap-4">
                <x-ui.button variant="primary">Primary</x-ui.button>
                <x-ui.button variant="secondary">Secondary</x-ui.button>
                <x-ui.button variant="outline">Outline</x-ui.button>
                <x-ui.button variant="success" faIcon="fa-check">Success</x-ui.button>
                <x-ui.button variant="danger" faIcon="fa-trash">Danger</x-ui.button>
                <x-ui.button variant="warning" faIcon="fa-triangle-exclamation">Warning</x-ui.button>
                <x-ui.button variant="info" faIcon="fa-info-circle">Info</x-ui.button>
                <x-ui.button variant="ghost">Ghost</x-ui.button>
                <x-ui.button variant="link">Link Style</x-ui.button>
            </div>
        </x-common.component-card>

        {{-- Gradients --}}
        <x-common.component-card title="Gradient Buttons (Premium)">
            <div class="flex flex-wrap items-center gap-4">
                <x-ui.button variant="grad-primary" faIcon="fa-star">Premium Primary</x-ui.button>
                <x-ui.button variant="grad-success" faIcon="fa-bolt">Quick Action</x-ui.button>
                <x-ui.button variant="grad-danger" faIcon="fa-fire">Critical Task</x-ui.button>
            </div>
        </x-common.component-card>

        {{-- Sizes --}}
        <x-common.component-card title="Button Sizes">
            <div class="flex flex-wrap items-end gap-5">
                <x-ui.button size="xs">Extra Small</x-ui.button>
                <x-ui.button size="sm">Small</x-ui.button>
                <x-ui.button size="md">Medium (Default)</x-ui.button>
                <x-ui.button size="lg">Large</x-ui.button>
                <x-ui.button size="xl">Extra Large</x-ui.button>
            </div>
        </x-common.component-card>

        {{-- Interactive States --}}
        <x-common.component-card title="States & Interaction">
            <div class="flex flex-wrap items-center gap-5">
                <x-ui.button loading>Loading State</x-ui.button>
                <x-ui.button disabled>Disabled Button</x-ui.button>
                <x-ui.button variant="success" loading>Saving...</x-ui.button>
                <x-ui.button variant="outline" fullWidth>Full Width Button</x-ui.button>
            </div>
        </x-common.component-card>

        {{-- Links & Icons --}}
        <x-common.component-card title="Links & FA Icons">
            <div class="flex flex-wrap items-center gap-5">
                <x-ui.button href="#" variant="primary" faIcon="fa-home">Link as Button</x-ui.button>
                <x-ui.button variant="secondary" faIcon="fa-paper-plane">With Left Icon</x-ui.button>
                <x-ui.button variant="outline" faIcon="fa-gear">Settings</x-ui.button>
            </div>
        </x-common.component-card>

    </div>
@endsection
