<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'tindahanPOS' }} - tindahanPOS</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-forest-900 text-ink antialiased">
    {{-- The shop awning --}}
    <div class="awning-wrap"><div class="awning"></div></div>

    <div class="mx-auto flex max-w-md flex-col items-stretch px-4 pt-6 pb-12">
        {{-- Signboard --}}
        <div class="mx-auto mb-6 flex items-center gap-3 rounded-xl bg-cream-100 px-5 py-3 text-forest-900 ring-2 ring-gold-500 ring-offset-4 ring-offset-forest-900">
            <span class="grid size-12 place-items-center rounded-lg bg-forest-700 text-gold-300">
                <x-icon name="store" class="size-7" />
            </span>
            <div class="leading-tight">
                <div class="font-display text-2xl font-bold">tindahanPOS</div>
                <div class="text-base font-semibold text-forest-700">Sari-sari store</div>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-pop sm:p-8">
            @yield('content')
        </div>

        <p class="mt-5 text-center text-base text-cream-200">Your sales and stock are kept on this computer.</p>
    </div>
</body>

</html>
