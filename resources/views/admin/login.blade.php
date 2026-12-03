@extends('layout')

@section('title', 'Administrator sign in | Haleshi Liquors')

@section('content')
    <p class="mb-2 font-semibold text-brand">Haleshi Liquors</p>
    <h1 class="text-3xl font-semibold text-brand">Administrator sign in</h1>

    @if ($errors->any())
        <ul role="alert" class="mt-4 list-inside list-disc text-brand">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form class="mt-6 grid max-w-sm gap-4" method="post" action="{{ route('admin.login.store', absolute: false) }}">
        @csrf
        <label class="grid gap-1">
            Email address
            <input name="email" type="email" value="{{ old('email') }}" required autocomplete="username"
                   class="rounded-control border border-muted px-3 py-2">
        </label>
        <label class="grid gap-1">
            Password
            <input name="password" type="password" required autocomplete="current-password"
                   class="rounded-control border border-muted px-3 py-2">
        </label>
        <button class="justify-self-start rounded-control bg-brand px-4 py-2 font-semibold text-paper hover:bg-brand-hover">
            Sign in
        </button>
    </form>
@endsection
