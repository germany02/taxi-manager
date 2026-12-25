<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Accueil') — GERM</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#f4f7fb] font-sans text-slate-800 antialiased">
        <input id="sidebar" type="checkbox" class="peer sr-only">
        <label for="sidebar" class="pointer-events-none fixed inset-0 z-30 bg-slate-900/40 opacity-0 transition peer-checked:pointer-events-auto peer-checked:opacity-100 lg:hidden"></label>

        <x-sidebar />

        <div class="min-h-screen lg:pl-64">
            <x-topbar />

            <main class="px-4 py-6 sm:px-6">
                @yield('content')
            </main>

            <footer class="flex flex-col gap-2 border-t border-slate-200 px-4 py-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>© {{ now()->year }} GERM – Germany Group</p>
                <p class="text-[#2f6bff]">Travailler aujourd'hui, bâtir demain</p>
            </footer>
        </div>

        <x-action-feedback />
    </body>
</html>
