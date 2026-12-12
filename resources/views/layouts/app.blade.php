@php
    $user = auth()->user();
    $isOwner = (bool) $user?->isOwner();

    // label, route name, active pattern, icon, owner only?
    $links = [
        ['Dashboard', 'dashboard', 'dashboard', 'layout-dashboard', false],
        ['Point of Sale', 'pos', 'pos', 'shopping-cart', false],
        ['Products', 'products.index', 'products.*', 'package', true],
        ['Inventory', 'inventory', 'inventory', 'boxes', true],
        ['Categories', 'categories.index', 'categories.*', 'tags', true],
        ['Sales History', 'sales', 'sales', 'receipt', false],
        ['Reports', 'reports', 'reports', 'chart-column', true],
        ['Settings', 'settings', 'settings', 'settings', true],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'tindahanPOS' }} - tindahanPOS</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="bg-mist-100 text-ink antialiased">
    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="min-h-screen lg:flex">

        {{-- Phone top bar --}}
        <header class="sticky top-0 z-20 bg-forest-900 text-cream-50 lg:hidden">
            <div class="flex items-center gap-3 px-4 py-2.5">
                <button type="button" @click="open = true" class="btn btn-gold btn-sm" aria-label="Open the menu">
                    <x-icon name="menu" class="size-6" /> Menu
                </button>
                <span class="font-display text-xl font-bold">tindahanPOS</span>
            </div>
            <div class="awning-wrap"><div class="awning awning-sm"></div></div>
        </header>

        {{-- Dark overlay behind the phone menu --}}
        <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-forest-950/60 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside
            :data-open="open ? 'yes' : 'no'"
            class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col overflow-hidden bg-forest-900 text-cream-100 transition-transform duration-200 max-lg:-translate-x-full max-lg:data-[open=yes]:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:shrink-0">

            <div class="awning-wrap shrink-0"><div class="awning awning-sm"></div></div>

            {{-- Brand "signboard" --}}
            <a href="{{ route('dashboard') }}" wire:navigate
                class="mx-4 mt-3.5 mb-2 flex shrink-0 items-center gap-3 rounded-xl bg-cream-100 px-3 py-2.5 text-forest-900 ring-2 ring-gold-500 ring-offset-2 ring-offset-forest-900">
                <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-forest-700 text-gold-300">
                    <x-icon name="store" class="size-6" />
                </span>
                <span class="leading-tight">
                    <span class="block font-display text-xl font-bold">tindahanPOS</span>
                    <span class="block text-sm font-semibold text-forest-700">Sari-sari store</span>
                </span>
            </a>

            <nav class="min-h-0 flex-1 space-y-0.5 overflow-y-auto px-3 py-1.5" aria-label="Main menu">
                @foreach ($links as [$label, $routeName, $pattern, $icon, $ownerOnly])
                    @if (! $ownerOnly || $isOwner)
                        @php $active = request()->routeIs($pattern); @endphp
                        <a href="{{ route($routeName) }}" wire:navigate
                            @if ($active) aria-current="page" @endif
                            class="group flex items-center gap-3 rounded-xl px-2 py-1.5 text-xl font-semibold transition-colors {{ $active ? 'bg-cream-100 text-forest-900' : 'text-cream-100 hover:bg-forest-800' }}">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg transition-colors {{ $active ? 'bg-gold-400 text-forest-950' : 'bg-forest-800 text-gold-300 group-hover:bg-forest-700' }}">
                                <x-icon :name="$icon" class="size-5" />
                            </span>
                            {{ $label }}
                        </a>
                    @endif
                @endforeach

                <form method="POST" action="{{ route('logout') }}" class="pt-1">
                    @csrf
                    <button type="submit"
                        class="group flex w-full cursor-pointer items-center gap-3 rounded-xl px-2 py-1.5 text-left text-xl font-semibold text-cream-100 transition-colors hover:bg-forest-800">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-forest-800 text-cream-200 transition-colors group-hover:bg-forest-700">
                            <x-icon name="log-out" class="size-5" />
                        </span>
                        Logout
                    </button>
                </form>
            </nav>

            {{-- Who is logged in --}}
            <div class="m-3 mt-1 shrink-0 rounded-xl bg-forest-800 p-2.5">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-gold-400 font-bold text-forest-950">
                        {{ $user?->initials() }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-lg font-semibold leading-tight">{{ $user?->name }}</div>
                        <div class="flex items-center justify-between gap-2 text-base text-cream-200">
                            <span>{{ $user?->roleLabel() }}</span>
                            <a href="{{ route('password.change') }}" class="underline underline-offset-4 hover:text-white">Change password</a>
                        </div>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Page content --}}
        <main class="min-w-0 flex-1 px-4 py-6 sm:px-8 lg:px-10 lg:py-9">
            <div class="mx-auto max-w-6xl">
                {{ $slot ?? '' }}
                @yield('content')
            </div>
        </main>
    </div>

    @livewireScripts
</body>

</html>
