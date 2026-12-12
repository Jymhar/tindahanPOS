@extends('layouts.guest', ['title' => 'Not allowed'])

@section('content')
    @php
        $reason = $exception->getMessage();
        $reason = ($reason && $reason !== 'Forbidden') ? $reason : 'You are not allowed to open this page.';
    @endphp

    <span class="grid size-14 place-items-center rounded-xl bg-brick-100 text-brick-700">
        <x-icon name="ban" class="size-7" />
    </span>
    <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-forest-900">Not allowed</h1>
    <p class="mt-2 text-lg text-ink/75">{{ $reason }}</p>
    <a href="{{ url('/') }}" class="btn btn-primary mt-6 w-full text-xl">Go to the store</a>
@endsection
