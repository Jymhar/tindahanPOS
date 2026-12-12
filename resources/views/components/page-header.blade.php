@props(['title', 'subtitle' => null])

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="font-display text-3xl font-bold tracking-tight text-forest-900 sm:text-4xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-lg text-ink/70">{{ $subtitle }}</p>
        @endif
    </div>
    @if (isset($actions) && $actions->isNotEmpty())
        <div class="flex flex-wrap gap-3">{{ $actions }}</div>
    @endif
</div>
