@extends('layouts.guest', ['title' => 'Log in'])

@section('content')
    <h1 class="font-display text-3xl font-bold tracking-tight text-forest-900">Welcome back</h1>
    <p class="mt-1 text-lg text-ink/70">Type your username and password.</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-5">
        @csrf

        @if ($errors->any())
            <div role="alert" class="flex items-start gap-3 rounded-xl border border-brick-200 border-l-8 border-l-brick-600 bg-brick-50 px-4 py-3 text-lg font-semibold text-brick-800">
                <x-icon name="triangle-alert" class="mt-0.5 size-6 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div>
            <label for="username" class="mb-1.5 block text-lg font-semibold text-forest-900">Username</label>
            <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                autocomplete="username" autocapitalize="none" spellcheck="false" class="input">
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-lg font-semibold text-forest-900">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            <label class="mt-2.5 flex cursor-pointer items-center gap-2.5 text-lg">
                <input type="checkbox" class="size-5 accent-forest-700"
                    onchange="document.getElementById('password').type = this.checked ? 'text' : 'password'">
                Show my password
            </label>
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-lg">
            <input type="checkbox" name="remember" value="1" class="size-5 accent-forest-700">
            Keep me logged in on this computer
        </label>

        <button type="submit" class="btn btn-primary w-full text-xl">Log in</button>
    </form>
@endsection
