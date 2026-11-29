<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Staff Login - APS Distribution</title>

        <!-- Browser Tab Favicon -->
        <link rel="icon" type="image/webp" href="{{ asset('images/APS-logo.webp') }}">

        <!-- Tailwind CSS CDN -->
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="font-sans text-gray-900 antialiased bg-slate-100">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
            <div class="mb-4 text-center">
                <a href="/" class="inline-flex flex-col items-center gap-2">
                    <img src="{{ asset('images/APS-logo.webp') }}" alt="APS Distribution Logo" class="h-16 w-auto mix-blend-multiply">
                    <span class="text-2xl font-extrabold text-slate-900 tracking-tight">APS Distribution</span>
                    <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Staff Portal</span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-2 px-6 py-6 bg-white shadow-md border border-gray-200 overflow-hidden sm:rounded-xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>