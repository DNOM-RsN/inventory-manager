@extends('layouts.fullscreen-layout')

@section('title', '401 Unauthorized')

@section('content')
    <div
        class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-white dark:bg-gray-900 dark:text-white">
        <div class="w-full max-w-[500px] px-6 text-center">
            <h1 class="text-9xl font-bold text-gray-200 dark:text-gray-800">401</h1>

            <div class="relative z-10 -mt-16">
                <h2 class="mb-5 text-2xl font-bold text-gray-800 dark:text-white md:text-4xl">Unauthorized</h2>
                <p class="mb-8 text-gray-500 dark:text-gray-400">Your session has expired or you are not logged in. Please
                    log in to continue.</p>

                <a href="{{ route('login') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-6 py-3 text-base font-medium text-white transition-colors hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                    Go to Login
                </a>
            </div>
        </div>
    </div>
@endsection
