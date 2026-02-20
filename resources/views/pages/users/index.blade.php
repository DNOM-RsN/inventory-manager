@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-[300px] group-data-[sidebar-size=lg]:ltr:ml-[300px] group-data-[sidebar-size=lg]:rtl:mr-[300px] group-data-[sidebar-size=sm]:xl:ml-[80px] group-data-[sidebar-size=sm]:ltr:ml-[80px] group-data-[sidebar-size=sm]:rtl:mr-[80px] group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between mb-5">
                <div>
                    <h1 class="text-xl font-bold text-gray-800 dark:text-white">Users</h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Manage user access and roles</p>
                </div>
                <a href="{{ route('users.create') }}"
                    class="btn btn-primary inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    New User
                </a>
            </div>

            @if (session('success'))
                <div x-data="{ show: true }" x-show="show" x-transition
                    class="mb-4 flex items-center justify-between rounded-lg bg-green-50 p-4 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-400"
                    role="alert">
                    <div class="flex items-center gap-2">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false"
                        class="text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-200">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div x-data="{ show: true }" x-show="show" x-transition
                    class="mb-4 flex items-center justify-between rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-red-900/30 dark:text-red-400"
                    role="alert">
                    <div class="flex items-center gap-2">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false"
                        class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-200">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endif

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-900 dark:bg-gray-800 dark:text-gray-200">
                        <tr>
                            <th scope="col" class="px-6 py-4 font-semibold tracking-wider">User</th>
                            <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Role</th>
                            <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Joined</th>
                            <th scope="col" class="px-6 py-4 text-right font-semibold tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($users as $user)
                            <tr class="group hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 flex-shrink-0">
                                            <div
                                                class="flex h-full w-full items-center justify-center rounded-full bg-brand-100 text-brand-600 dark:bg-brand-900/30 dark:text-brand-400 font-bold text-lg">
                                                {{ substr($user->name, 0, 1) }}
                                            </div>
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-900 dark:text-white">{{ $user->name }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($user->role && $user->role->name === 'Admin')
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800 dark:bg-purple-900/30 dark:text-purple-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-purple-500"></span>
                                            {{ $user->role->name }}
                                        </span>
                                    @elseif($user->role)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                            {{ $user->role->name }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800 dark:bg-gray-800 dark:text-gray-300">
                                            No Role
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <form action="{{ route('users.toggle', $user) }}" method="POST"
                                        id="toggle-form-{{ $user->id }}">
                                        @csrf
                                        @method('PATCH')
                                        <div x-data="{ switcherToggle: {{ $user->is_active ? 'true' : 'false' }} }">
                                            <label for="toggle-{{ $user->id }}"
                                                class="flex cursor-pointer select-none items-center">
                                                <div class="relative">
                                                    <input type="checkbox" id="toggle-{{ $user->id }}" class="sr-only"
                                                        @change="switcherToggle = !switcherToggle; document.getElementById('toggle-form-{{ $user->id }}').submit();"
                                                        {{ $user->id === auth()->id() ? 'disabled' : '' }} />
                                                    <div class="block h-6 w-11 rounded-full"
                                                        :class="switcherToggle ? 'bg-brand-500 dark:bg-brand-500' :
                                                            'bg-gray-200 dark:bg-white/10'">
                                                    </div>
                                                    <div :class="switcherToggle ? 'translate-x-full' : 'translate-x-0'"
                                                        class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out">
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </form>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $user->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('users.edit', $user) }}"
                                            class="text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400"
                                            title="Edit">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                        <form action="{{ route('users.destroy', $user) }}" method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this user?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400"
                                                title="Delete">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="1.5"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $users->links() }}
            </div>
        </div>
    </div>
@endsection
