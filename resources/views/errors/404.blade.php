@extends('layouts.guest', ['title' => 'Page not found'])

@section('content')
    <span class="grid size-14 place-items-center rounded-xl bg-gold-100 text-gold-700">
        <x-icon name="search" class="size-7" />
    </span>
    <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-forest-900">Page not found</h1>
    <p class="mt-2 text-lg text-ink/75">We could not find that page. Check the address, or go back to the store.</p>
    <a href="{{ url('/') }}" class="btn btn-primary mt-6 w-full text-xl">Go to the store</a>
@endsection
