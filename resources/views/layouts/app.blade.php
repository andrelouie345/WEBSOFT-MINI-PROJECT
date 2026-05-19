<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 dark:bg-slate-950">
        <div class="flex min-h-screen">
            <livewire:layout.sidebar />

            <div class="flex-1 ml-64 flex flex-col min-w-0">
                <!-- Top Header -->
                <header class="h-16 flex items-center justify-between px-8 bg-white/70 dark:bg-slate-900/70 backdrop-blur-md sticky top-0 z-40 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center">
                        <h2 class="text-xl font-bold font-outfit text-slate-800 dark:text-white">
                            {{ $header ?? 'Dashboard' }}
                        </h2>
                    </div>

                    <div class="flex items-center space-x-4">
                        <!-- Notifications Bell -->
                        @auth
                            <livewire:notification-bell />
                        @endauth
                    </div>
                </header>

                <!-- Page Content -->
                <main class="flex-1 p-8 overflow-x-hidden animate-fade-in">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <livewire:layout.toast />
        @stack('scripts')
    </body>
</html>
