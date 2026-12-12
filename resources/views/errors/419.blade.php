@extends('layouts.guest', ['title' => 'Page expired'])

@section('content')
    <span class="grid size-14 place-items-center rounded-xl bg-gold-100 text-gold-700">
        <x-icon name="info" class="size-7" />
    </span>
    <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-forest-900">Page expired</h1>
    <p class="mt-2 text-lg text-ink/75">This page was open for too long. Go back to the store and try again.</p>
    <a href="{{ url('/') }}" class="btn btn-primary mt-6 w-full text-xl">Go to the store</a>
@endsection
