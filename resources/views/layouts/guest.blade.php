<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' | ' : '' }}{{ config('app.name') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-malaka.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased">
        <div class="flex min-h-dvh flex-col items-center justify-center px-4 py-10">
            <div class="flex flex-col items-center gap-3 text-center">
                <x-application-logo class="size-20" />
                <div>
                    <p class="text-lg font-semibold text-slate-900">Absensi MALAKA</p>
                    <p class="text-sm text-slate-600">{{ \App\Models\Setting::organizationName() }}</p>
                </div>
            </div>

            <div class="mt-8 w-full max-w-sm rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
