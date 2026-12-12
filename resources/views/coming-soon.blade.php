@extends('layouts.app')

@section('content')
    <x-page-header :title="$title" />

    <div class="card max-w-xl border-2 border-dashed border-gold-400 p-8">
        <span class="grid size-14 place-items-center rounded-xl bg-gold-100 text-gold-700">
            <x-icon name="info" class="size-7" />
        </span>
        <p class="mt-4 font-display text-2xl font-bold text-forest-900">This page is not ready yet</p>
        <p class="mt-1 text-lg text-ink/70">It is being built and will be added soon.</p>
        <p class="mt-3 text-base text-ink/60">Planned: {{ $step }}</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary mt-6">Back to Dashboard</a>
    </div>
@endsection
