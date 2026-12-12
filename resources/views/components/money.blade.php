@props(['amount'])

@php [$whole, $cents] = explode('.', number_format((float) $amount, 2)); @endphp
<span {{ $attributes->class(['whitespace-nowrap tabular-nums']) }}><span class="mr-0.5 text-[0.8em] font-semibold opacity-70">₱</span>{{ $whole }}<span class="text-[0.75em] opacity-70">.{{ $cents }}</span></span>
