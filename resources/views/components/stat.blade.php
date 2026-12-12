@props(['icon', 'label', 'value', 'tone' => 'neutral', 'tag' => 'div', 'active' => false])

@php
    $tones = [
        'neutral' => ['tile' => 'bg-forest-100 text-forest-800', 'num' => 'text-forest-900', 'ring' => 'ring-forest-600'],
        'low' => ['tile' => 'bg-gold-100 text-gold-700', 'num' => 'text-gold-700', 'ring' => 'ring-gold-500'],
        'out' => ['tile' => 'bg-brick-100 text-brick-700', 'num' => 'text-brick-700', 'ring' => 'ring-brick-600'],
    ];
    $t = $tones[$tone] ?? $tones['neutral'];
@endphp

<{{ $tag }} {{ $attributes->class(['card flex flex-col items-start gap-2 p-3 text-left sm:flex-row sm:items-center sm:gap-4 sm:p-4', 'ring-4 '.$t['ring'] => $active]) }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-xl sm:size-14 {{ $t['tile'] }}">
        <x-icon :name="$icon" class="size-6 sm:size-7" />
    </span>
    <span class="min-w-0">
        <span class="block min-h-[2.4em] text-sm font-semibold leading-tight text-ink/70 sm:min-h-0 sm:text-base">{{ $label }}</span>
        <span class="mt-0.5 block font-display text-3xl font-bold leading-none tabular-nums sm:text-4xl {{ $t['num'] }}">{{ $value }}</span>
    </span>
</{{ $tag }}>
