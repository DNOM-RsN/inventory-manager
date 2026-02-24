@extends('layouts.app')

@section('content')
    <div x-data="{
        search: '',
        showForm: {{ $errors->any() || request('create') ? 'true' : 'false' }},
        editMode: {{ old('_method') === 'PUT' ? 'true' : 'false' }},
        deleteModalOpen: false,
        ticketForm: {
            id: {{ Js::from(old('id')) }},
            subject: {{ Js::from(old('subject', '')) }},
            description: {{ Js::from(old('description', '')) }},
            priority: {{ Js::from(old('priority', 'medium')) }},
            status: {{ Js::from(old('status', 'open')) }},
            assigned_to: {{ Js::from(old('assigned_to', '')) }},
            license_plate: {{ Js::from(old('license_plate', '')) }},
            imei: {{ Js::from(old('imei', '')) }},
            vehicle_info: {{ Js::from(old('vehicle_info', '')) }},
            cut_type: {{ Js::from(old('cut_type', '')) }},
            image_path: null
        },
        deleteUrl: '',
    
        openCreateForm() {
            this.resetForm();
            this.editMode = false;
            this.showForm = true;
        },
    
        openEditForm(ticket) {
            this.ticketForm.id = ticket.id;
            this.ticketForm.subject = ticket.subject;
            this.ticketForm.description = ticket.description;
            this.ticketForm.priority = ticket.priority;
            this.ticketForm.status = ticket.status;
            this.ticketForm.assigned_to = ticket.assigned_to;
            this.ticketForm.license_plate = ticket.license_plate;
            this.ticketForm.imei = ticket.imei;
            this.ticketForm.vehicle_info = ticket.vehicle_info;
            this.ticketForm.cut_type = ticket.cut_type;
            this.editMode = true;
            this.showForm = true;
        },
    
        closeForm() {
            this.showForm = false;
            this.resetForm();
        },
    
        resetForm() {
            this.ticketForm = {
                id: null,
                subject: '',
                description: '',
                priority: 'medium',
                status: 'open',
                assigned_to: '',
                license_plate: '',
                imei: '',
                vehicle_info: '',
                cut_type: '',
                image_path: null
            };
        },
    
        openDeleteModal(url) {
            this.deleteUrl = url;
            this.deleteModalOpen = true;
        }
    }">
        <x-common.page-breadcrumb pageTitle="Support Tickets" />

        <div class="space-y-6" x-show="!showForm">
            <!-- Widgets Section -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 md:gap-6">
                <!-- Total Tickets -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-500 dark:bg-blue-500/10">
                            <svg class="fill-current" width="22" height="22" viewBox="0 0 22 22" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M15.5 1H6.5C3.46243 1 1 3.46243 1 6.5V15.5C1 18.5376 3.46243 21 6.5 21H15.5C18.5376 21 21 18.5376 21 15.5V6.5C21 3.46243 18.5376 1 15.5 1ZM19 15.5C19 17.4301 17.4301 19 15.5 19H6.5C4.56995 19 3 17.4301 3 15.5V6.5C3 4.56995 4.56995 3 6.5 3H15.5C17.4301 3 19 4.56995 19 6.5V15.5Z"
                                    fill="" />
                                <path
                                    d="M15.5 6H6.5C6.22386 6 6 6.22386 6 6.5C6 6.77614 6.22386 7 6.5 7H15.5C15.7761 7 16 6.77614 16 6.5C16 6.22386 15.7761 6 15.5 6Z"
                                    fill="" />
                                <path
                                    d="M15.5 10H6.5C6.22386 10 6 10.2239 6 10.5C6 10.7761 6.22386 11 6.5 11H15.5C15.7761 11 16 10.7761 16 10.5C16 10.2239 15.7761 10 15.5 10Z"
                                    fill="" />
                                <path
                                    d="M13.5 14H6.5C6.22386 14 6 14.2239 6 14.5C6 14.7761 6.22386 15 6.5 15H13.5C13.7761 15 14 14.7761 14 14.5C14 14.2239 13.7761 14 13.5 14Z"
                                    fill="" />
                            </svg>
                        </div>
                        <div>
                            <span
                                class="block text-2xl font-bold text-gray-800 dark:text-white/90">{{ $totalTickets }}</span>
                            <span class="block text-theme-xs text-gray-500 dark:text-gray-400">Total tickets</span>
                        </div>
                    </div>
                </div>

                <!-- Pending Tickets -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50 text-orange-500 dark:bg-orange-500/10">
                            <svg class="fill-current" width="22" height="22" viewBox="0 0 22 22" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M11 21C16.5228 21 21 16.5228 21 11C21 5.47715 16.5228 1 11 1C5.47715 1 1 5.47715 1 11C1 16.5228 5.47715 21 11 21ZM11 19C6.58172 19 3 15.4183 3 11C3 6.58172 6.58172 3 11 3C15.4183 3 19 6.58172 19 11C19 15.4183 15.4183 19 11 19Z"
                                    fill="" />
                                <path
                                    d="M11 5C10.7239 5 10.5 5.22386 10.5 5.5V11C10.5 11.2761 10.7239 11.5 11 11.5H15.5C15.7761 11.5 16 11.2761 16 11C16 10.7239 15.7761 10.5 15.5 10.5H11.5V5.5C11.5 5.22386 11.2761 5 11 5Z"
                                    fill="" />
                            </svg>
                        </div>
                        <div>
                            <span
                                class="block text-2xl font-bold text-gray-800 dark:text-white/90">{{ $pendingTickets }}</span>
                            <span class="block text-theme-xs text-gray-500 dark:text-gray-400">Pending tickets</span>
                        </div>
                    </div>
                </div>

                <!-- Solved Tickets -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-50 text-green-500 dark:bg-green-500/10">
                            <svg class="fill-current" width="22" height="22" viewBox="0 0 22 22" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M11 1C5.47715 1 1 5.47715 1 11C1 16.5228 5.47715 21 11 21C16.5228 21 21 16.5228 21 11C21 5.47715 16.5228 1 11 1ZM11 19C6.58172 19 3 15.4183 3 11C3 6.58172 6.58172 3 11 3C15.4183 3 19 6.58172 19 11C19 15.4183 15.4183 19 11 19Z"
                                    fill="" />
                                <path
                                    d="M15.2071 7.29289C15.5976 6.90237 16.2308 6.90237 16.6213 7.29289C17.0118 7.68342 17.0118 8.31658 16.6213 8.70711L10.6213 14.7071C10.4338 14.8946 10.1795 15 9.91421 15C9.64893 15 9.39462 14.8946 9.20711 14.7071L6.20711 11.7071C5.81658 11.3166 5.81658 10.6834 6.20711 10.2929C6.59763 9.90237 7.2308 9.90237 7.62132 10.2929L9.91421 12.5858L15.2071 7.29289Z"
                                    fill="" />
                            </svg>
                        </div>
                        <div>
                            <span
                                class="block text-2xl font-bold text-gray-800 dark:text-white/90">{{ $solvedTickets }}</span>
                            <span class="block text-theme-xs text-gray-500 dark:text-gray-400">Solved tickets</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- List Section -->
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <!-- Header with Tabs and Actions -->
                <div
                    class="flex flex-col gap-4 border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="mb-1 text-lg font-semibold text-gray-800 dark:text-white/90">Support Tickets</h3>
                        <p class="text-theme-xs text-gray-500 dark:text-gray-400">Your most recent support tickets list</p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex rounded-lg bg-gray-100 p-1 dark:bg-gray-800">
                            <button
                                class="rounded-md bg-white px-3 py-1.5 text-theme-xs font-medium text-gray-800 shadow dark:bg-gray-700 dark:text-white">All</button>
                            <button
                                class="rounded-md px-3 py-1.5 text-theme-xs font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white">Solved</button>
                            <button
                                class="rounded-md px-3 py-1.5 text-theme-xs font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white">Pending</button>
                        </div>

                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                                <svg class="fill-current" width="16" height="16" viewBox="0 0 20 20" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M3.04199 9.27097C3.04199 5.83063 5.83063 3.04199 9.27097 3.04199C12.7113 3.04199 15.5 5.83063 15.5 9.27097C15.5 12.7113 12.7113 15.5 9.27097 15.5C5.83063 15.5 3.04199 12.7113 3.04199 9.27097ZM9.27097 1.54199C5.00397 1.54199 1.54199 5.00397 1.54199 9.27097C1.54199 13.538 5.00397 17 9.27097 17C10.9912 17 12.5796 16.4363 13.8687 15.4839L16.2995 17.9147C16.5924 18.2076 17.0673 18.2076 17.3602 17.9147C17.6531 17.6218 17.6531 17.1469 17.3602 16.854L14.9295 14.4232C16.3243 12.9554 17.1667 11.006 17.1667 8.8543C17.1667 4.58731 13.538 1.54199 9.27097 1.54199Z"
                                        fill="" />
                                </svg>
                            </span>
                            <input type="text" x-model="search" placeholder="Search..."
                                class="w-full rounded-lg border border-gray-200 bg-transparent py-2 pl-9 pr-4 text-theme-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring focus:ring-brand-500/10 dark:border-gray-800 dark:text-white/90 dark:focus:border-brand-800" />
                        </div>

                        <!-- Create Ticket Button -->
                        <button @click="openCreateForm()"
                            class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-theme-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-300 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800">
                            <svg class="fill-current" width="16" height="16" viewBox="0 0 16 16" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path d="M8 3.33331V12.6666" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M3.33333 8H12.6667" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            New Ticket
                        </button>
                    </div>
                </div>

                <!-- Table -->
                <div class="max-w-full overflow-x-auto custom-scrollbar">
                    <table class="w-full min-w-[1102px]">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <th class="px-5 py-4 text-left sm:px-6">
                                    <input type="checkbox"
                                        class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800">
                                </th>
                                <th class="px-5 py-4 text-left sm:px-6">
                                    <span class="block text-theme-xs font-medium text-gray-500 dark:text-gray-400">Ticket
                                        ID</span>
                                </th>
                                <th class="px-5 py-4 text-left sm:px-6">
                                    <span class="block text-theme-xs font-medium text-gray-500 dark:text-gray-400">Requested
                                        By</span>
                                </th>
                                <th class="px-5 py-4 text-left sm:px-6">
                                    <span
                                        class="block text-theme-xs font-medium text-gray-500 dark:text-gray-400">Subject</span>
                                </th>
                                <th class="px-5 py-4 text-left sm:px-6">
                                    <span class="block text-theme-xs font-medium text-gray-500 dark:text-gray-400">Create
                                        Date</span>
                                </th>
                                <th class="px-5 py-4 text-left sm:px-6">
                                    <span
                                        class="block text-theme-xs font-medium text-gray-500 dark:text-gray-400">Status</span>
                                </th>
                                <th class="px-5 py-4 text-left sm:px-6">
                                    <span
                                        class="block text-theme-xs font-medium text-gray-500 dark:text-gray-400">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tickets as $ticket)
                                <tr
                                    class="border-b border-gray-100 last:border-0 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-5 py-4 sm:px-6">
                                        <input type="checkbox"
                                            class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800">
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <span
                                            class="text-theme-sm font-medium text-gray-500 dark:text-gray-400">#{{ substr($ticket->uuid, 0, 6) }}</span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex flex-col">
                                            <span class="text-theme-sm font-medium text-gray-800 dark:text-white/90">
                                                {{ $ticket->user->name ?? 'Unknown' }}
                                            </span>
                                            <span class="text-theme-xs text-gray-500 dark:text-gray-400">
                                                {{ $ticket->user->email ?? '' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <span class="text-theme-sm font-medium text-gray-800 dark:text-white/90">
                                            {{ Str::limit($ticket->subject, 50) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <span class="text-theme-sm text-gray-500 dark:text-gray-400">
                                            {{ $ticket->created_at->format('d M, Y') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        @php
                                            $statusConfig = match ($ticket->status) {
                                                'open' => [
                                                    'bg' => 'bg-blue-50 dark:bg-blue-500/15',
                                                    'text' => 'text-blue-500',
                                                ],
                                                'in_progress' => [
                                                    'bg' => 'bg-orange-50 dark:bg-orange-500/15',
                                                    'text' => 'text-orange-500',
                                                ],
                                                'resolved' => [
                                                    'bg' => 'bg-green-50 dark:bg-green-500/15',
                                                    'text' => 'text-green-500',
                                                ],
                                                'closed' => [
                                                    'bg' => 'bg-gray-50 dark:bg-gray-500/15',
                                                    'text' => 'text-gray-500',
                                                ],
                                                default => [
                                                    'bg' => 'bg-gray-50 dark:bg-gray-500/15',
                                                    'text' => 'text-gray-500',
                                                ],
                                            };
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-theme-xs font-medium {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }}">
                                            {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-2">
                                            <button @click="openEditForm({{ $ticket }})"
                                                class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white">
                                                <svg class="fill-current" width="18" height="18"
                                                    viewBox="0 0 18 18" fill="none"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <path
                                                        d="M8.99981 8.82135C9.49686 8.82135 9.89981 8.4184 9.89981 7.92135C9.89981 7.4243 9.49686 7.02135 8.99981 7.02135C8.50276 7.02135 8.09981 7.4243 8.09981 7.92135C8.09981 8.4184 8.50276 8.82135 8.99981 8.82135Z"
                                                        stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                    <path
                                                        d="M12.5998 8.82135C13.0969 8.82135 13.4998 8.4184 13.4998 7.92135C13.4998 7.4243 13.0969 7.02135 12.5998 7.02135C12.1028 7.02135 11.6998 7.4243 11.6998 7.92135C11.6998 8.4184 12.1028 8.82135 12.5998 8.82135Z"
                                                        stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                    <path
                                                        d="M5.3998 8.82135C5.89686 8.82135 6.2998 8.4184 6.2998 7.92135C6.2998 7.4243 5.89686 7.02135 5.3998 7.02135C4.90275 7.02135 4.4998 7.4243 4.4998 7.92135C4.4998 8.4184 4.90275 8.82135 5.3998 8.82135Z"
                                                        stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                            <button @click="openDeleteModal('{{ route('tickets.destroy', $ticket) }}')"
                                                class="text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-500">
                                                <svg class="fill-current" width="18" height="18"
                                                    viewBox="0 0 18 18" fill="none"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M13.75 3.75H4.25" stroke="currentColor" stroke-width="1.5"
                                                        stroke-linecap="round" stroke-linejoin="round" />
                                                    <path d="M6.5 6.75V11.25" stroke="currentColor" stroke-width="1.5"
                                                        stroke-linecap="round" stroke-linejoin="round" />
                                                    <path d="M11.5 6.75V11.25" stroke="currentColor" stroke-width="1.5"
                                                        stroke-linecap="round" stroke-linejoin="round" />
                                                    <path
                                                        d="M12.25 14.75H5.75C5.19772 14.75 4.75 14.3023 4.75 13.75V4.75H13.25V13.75C13.25 14.3023 12.8023 14.75 12.25 14.75Z"
                                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                    <path d="M9 1.75V3.75" stroke="currentColor" stroke-width="1.5"
                                                        stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div>
                {{ $tickets->links() }}
            </div>
        </div>

        <!-- Create/Edit Form (Content Area) -->
        <div x-show="showForm" style="display: none;" x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
            class="rounded-3xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800 lg:p-10">

            <!-- Form Header -->
            <div class="mb-8 flex items-center justify-between">
                <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90"
                    x-text="editMode ? 'Edit Ticket' : 'Create Ticket'"></h4>

                <button @click="closeForm()"
                    class="flex items-center gap-2 text-sm font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to List
                </button>
            </div>

            <!-- Form Body -->
            <form :action="editMode ? '/tickets/' + ticketForm.id : '{{ route('tickets.store') }}'" method="POST"
                id="ticketForm" enctype="multipart/form-data">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="id" x-model="ticketForm.id">

                <div class="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                    <!-- Subject -->
                    <div class="col-span-1 sm:col-span-2">
                        <label for="subject"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Subject</label>
                        <input type="text" name="subject" x-model="ticketForm.subject" id="subject"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                            required>
                    </div>

                    <!-- Description -->
                    <div class="col-span-1 sm:col-span-2">
                        <label for="description"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Description</label>
                        <textarea name="description" x-model="ticketForm.description" id="description" rows="6"
                            class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                            required></textarea>
                    </div>

                    <!-- Priority -->
                    <div class="col-span-1">
                        <label for="priority"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Priority</label>
                        <div class="relative">
                            <select name="priority" x-model="ticketForm.priority" id="priority"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                            <span
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400 pointer-events-none">
                                <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M3.6921 7.09327C3.91666 6.83119 4.31107 6.80084 4.57315 7.0254L9.99976 11.6768L15.4264 7.0254C15.6885 6.80084 16.0829 6.83119 16.3074 7.09327C16.532 7.35535 16.5017 7.74976 16.2396 7.97432L10.4064 12.9743C10.1726 13.1746 9.82688 13.1746 9.59311 12.9743L3.76307 7.97432C3.50158 7.74976 3.47175 7.35535 3.6921 7.09327Z"
                                        fill="" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="col-span-1">
                        <label for="status"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status</label>
                        <div class="relative">
                            <select name="status" x-model="ticketForm.status" id="status"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                <option value="open">Open</option>
                                <option value="in_process">In Process</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                            <span
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400 pointer-events-none">
                                <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M3.6921 7.09327C3.91666 6.83119 4.31107 6.80084 4.57315 7.0254L9.99976 11.6768L15.4264 7.0254C15.6885 6.80084 16.0829 6.83119 16.3074 7.09327C16.532 7.35535 16.5017 7.74976 16.2396 7.97432L10.4064 12.9743C10.1726 13.1746 9.82688 13.1746 9.59311 12.9743L3.76307 7.97432C3.50158 7.74976 3.47175 7.35535 3.6921 7.09327Z"
                                        fill="" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Technician (Assigned To) -->
                    <div class="col-span-1">
                        <label for="assigned_to"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Technician</label>
                        <div class="relative">
                            <select name="assigned_to" x-model="ticketForm.assigned_to" id="assigned_to"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                <option value="">Select Technician</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                            <span
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400 pointer-events-none">
                                <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M3.6921 7.09327C3.91666 6.83119 4.31107 6.80084 4.57315 7.0254L9.99976 11.6768L15.4264 7.0254C15.6885 6.80084 16.0829 6.83119 16.3074 7.09327C16.532 7.35535 16.5017 7.74976 16.2396 7.97432L10.4064 12.9743C10.1726 13.1746 9.82688 13.1746 9.59311 12.9743L3.76307 7.97432C3.50158 7.74976 3.47175 7.35535 3.6921 7.09327Z"
                                        fill="" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Cut Type -->
                    <div class="col-span-1">
                        <label for="cut_type"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Cut Type</label>
                        <div class="relative">
                            <select name="cut_type" x-model="ticketForm.cut_type" id="cut_type"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                <option value="">Select Cut Type</option>
                                <option value="bomba">Bomba</option>
                                <option value="ignicion">Ignicion</option>
                                <option value="star">Star</option>
                                <option value="pedal">Pedal</option>
                                <option value="modulo">Modulo</option>
                                <option value="pulso_negativo">Pulso Negativo</option>
                            </select>
                            <span
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400 pointer-events-none">
                                <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M3.6921 7.09327C3.91666 6.83119 4.31107 6.80084 4.57315 7.0254L9.99976 11.6768L15.4264 7.0254C15.6885 6.80084 16.0829 6.83119 16.3074 7.09327C16.532 7.35535 16.5017 7.74976 16.2396 7.97432L10.4064 12.9743C10.1726 13.1746 9.82688 13.1746 9.59311 12.9743L3.76307 7.97432C3.50158 7.74976 3.47175 7.35535 3.6921 7.09327Z"
                                        fill="" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- License Plate -->
                    <div class="col-span-1">
                        <label for="license_plate"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">License Plate</label>
                        <input type="text" name="license_plate" x-model="ticketForm.license_plate" id="license_plate"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <!-- IMEI -->
                    <div class="col-span-1">
                        <label for="imei"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">IMEI</label>
                        <input type="text" name="imei" x-model="ticketForm.imei" id="imei"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <!-- Vehicle Info -->
                    <div class="col-span-1 sm:col-span-2">
                        <label for="vehicle_info"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Vehicle Info</label>
                        <input type="text" name="vehicle_info" x-model="ticketForm.vehicle_info" id="vehicle_info"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <!-- Image Upload -->
                    <div class="col-span-1 sm:col-span-2">
                        <label for="image_path"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Attach Image
                            (Evidence)</label>
                        <input type="file" name="image_path" id="image_path" accept="image/*"
                            class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Max 2MB. Supports: JPG, PNG, GIF.</p>
                    </div>

                    <!-- Buttons -->
                    <div class="col-span-1 flex items-center justify-end w-full gap-3 mt-4 sm:col-span-2">
                        <button @click="closeForm()" type="button"
                            class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 sm:w-auto">
                            Cancel
                        </button>
                        <button type="submit"
                            class="flex justify-center w-full px-4 py-3 text-sm font-medium text-white rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600 sm:w-auto">
                            <span x-text="editMode ? 'Update Ticket' : 'Create Ticket'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Delete Modal -->
        <div x-show="deleteModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-x-hidden overflow-y-auto bg-gray-900 bg-opacity-50 transition-opacity"
            x-cloak>
            <div class="relative w-full max-w-md bg-white rounded-lg shadow-xl dark:bg-gray-800"
                @click.away="deleteModalOpen = false">
                <div class="p-6 text-center">
                    <svg class="mx-auto mb-4 text-gray-400 w-12 h-12 dark:text-gray-200" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <h3 class="mb-5 text-lg font-normal text-gray-500 dark:text-gray-400">Are you sure you want to delete
                        this ticket?</h3>
                    <form :action="deleteUrl" method="POST" class="inline-block">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="text-white bg-red-600 hover:bg-red-800 focus:ring-4 focus:outline-none focus:ring-red-300 dark:focus:ring-red-800 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center mr-2">
                            Yes, I'm sure
                        </button>
                    </form>
                    <button @click="deleteModalOpen = false" type="button"
                        class="text-gray-500 bg-white hover:bg-gray-100 focus:ring-4 focus:outline-none focus:ring-gray-200 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900 focus:z-10 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-500 dark:hover:text-white dark:hover:bg-gray-600 dark:focus:ring-gray-600">No,
                        cancel</button>
                </div>
            </div>
        </div>

        @if (session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                class="fixed bottom-4 right-4 z-50 p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50 dark:bg-gray-800 dark:text-green-400"
                role="alert">
                <span class="font-medium">Success!</span> {{ session('success') }}
            </div>
        @endif
    </div>
@endsection
