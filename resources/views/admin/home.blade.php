@extends('layout')

@section('title', 'Administrator | Haleshi Mart')

@section('content')
    <h1 class="text-3xl font-semibold text-brand">Haleshi Mart administrator</h1>
    <form class="mt-6" method="post" action="{{ route('admin.logout', absolute: false) }}">
        @csrf
        <button class="rounded-control bg-brand px-4 py-2 font-semibold text-paper hover:bg-brand-hover">
            Sign out
        </button>
    </form>
@endsection
