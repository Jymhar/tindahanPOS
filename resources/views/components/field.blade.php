@props(['label', 'for', 'error' => null, 'hint' => null])

<div>
    <label for="{{ $for }}" class="mb-1.5 block text-lg font-semibold text-forest-900">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p class="mt-1.5 text-base text-ink/70">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="mt-1.5 flex items-center gap-1.5 text-base font-semibold text-brick-700">
            <x-icon name="triangle-alert" class="size-4" /> {{ $error }}
        </p>
    @endif
</div>
