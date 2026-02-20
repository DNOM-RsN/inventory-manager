@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-[300px] group-data-[sidebar-size=lg]:ltr:ml-[300px] group-data-[sidebar-size=lg]:rtl:mr-[300px] group-data-[sidebar-size=sm]:xl:ml-[80px] group-data-[sidebar-size=sm]:ltr:ml-[80px] group-data-[sidebar-size=sm]:rtl:mr-[80px] group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <div class="mb-5 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-xl font-bold text-gray-800 dark:text-white">Edit User: {{ $user->name }}</h1>
                <a href="{{ route('users.index') }}"
                    class="btn btn-outline inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    Cancel
                </a>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <form action="{{ route('users.update', $user) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @if ($errors->any())
                        <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-gray-800 dark:text-red-400"
                            role="alert">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Name -->
                        <div>
                            <label for="name"
                                class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">Name</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}"
                                required
                                class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email"
                                class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                                required
                                class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                        </div>

                        <!-- Role -->
                        <div>
                            <label for="role_id"
                                class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">Role</label>
                            <select name="role_id" id="role_id" required
                                class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}"
                                        {{ old('role_id', $user->role_id) == $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="md:col-span-2">
                            <div x-data="{ switcherToggle: {{ old('is_active', $user->is_active) ? 'true' : 'false' }} }">
                                <label
                                    class="flex cursor-pointer select-none items-center gap-3 p-3 border border-gray-200 rounded-lg dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                    <div class="relative">
                                        <input type="checkbox" name="is_active" value="1" class="sr-only"
                                            @change="switcherToggle = !switcherToggle"
                                            {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                                            {{ $user->id === auth()->id() ? 'disabled' : '' }} />
                                        <div class="block h-6 w-11 rounded-full"
                                            :class="switcherToggle ? 'bg-brand-500 dark:bg-brand-500' :
                                                'bg-gray-200 dark:bg-white/10'">
                                        </div>
                                        <div :class="switcherToggle ? 'translate-x-full' : 'translate-x-0'"
                                            class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out">
                                        </div>
                                    </div>
                                    <div>
                                        <span class="block text-sm font-medium text-gray-900 dark:text-white">Active
                                            Account</span>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">User will be able to
                                            log in</span>
                                    </div>
                                </label>
                            </div>
                            @if ($user->id === auth()->id())
                                <p class="text-xs text-brand-500 mt-1 px-3">You cannot deactivate your own account.</p>
                            @endif
                        </div>

                        <!-- Password (Optional) -->
                        <div class="col-span-1 md:col-span-2">
                            <h3
                                class="text-md font-semibold text-gray-800 dark:text-white/90 mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">
                                Change Password (Optional)</h3>
                        </div>

                        <div>
                            <label for="password" class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">New
                                Password</label>
                            <input type="password" name="password" id="password"
                                class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                                placeholder="Leave blank to keep current">
                        </div>

                        <!-- Confirm Password -->
                        <div>
                            <label for="password_confirmation"
                                class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">Confirm New
                                Password</label>
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-medium text-white transition-colors hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                            Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
