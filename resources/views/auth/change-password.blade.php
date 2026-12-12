@extends('layouts.guest', ['title' => 'Change password'])

@section('content')
    <h1 class="font-display text-3xl font-bold tracking-tight text-forest-900">
        {{ $forced ? 'Choose your own password' : 'Change my password' }}
    </h1>

    @if ($forced)
        <p class="mt-2 text-lg text-ink/75">
            For your safety, please choose a new password before you start. Pick one you can remember (at least 6 characters).
        </p>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-brick-200 border-l-8 border-l-brick-600 bg-brick-50 px-4 py-3 text-lg font-semibold text-brick-800">
                <div class="flex items-start gap-3">
                    <x-icon name="triangle-alert" class="mt-0.5 size-6 shrink-0" />
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div>
            <label for="current_password" class="mb-1.5 block text-lg font-semibold text-forest-900">Current password</label>
            <input id="current_password" name="current_password" type="password" required autofocus
                autocomplete="current-password" class="input">
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-lg font-semibold text-forest-900">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-lg font-semibold text-forest-900">Type the new password again</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                autocomplete="new-password" class="input">
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-lg">
            <input type="checkbox" class="size-5 accent-forest-700"
                onchange="['current_password','password','password_confirmation'].forEach(id => document.getElementById(id).type = this.checked ? 'text' : 'password')">
            Show what I type
        </label>

        <button type="submit" class="btn btn-primary w-full text-xl">Save new password</button>
    </form>

    <div class="mt-6 flex items-center justify-between gap-4 border-t border-mist-200 pt-5 text-lg">
        @unless ($forced)
            <a href="{{ route('dashboard') }}" class="font-semibold text-forest-700 underline underline-offset-4">Back to the store</a>
        @endunless

        <form method="POST" action="{{ route('logout') }}" class="{{ $forced ? '' : 'ml-auto' }}">
            @csrf
            <button type="submit" class="cursor-pointer font-semibold text-forest-700 underline underline-offset-4">Log out</button>
        </form>
    </div>
@endsection
