@extends('layouts.app')

@section('title', $title)

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-500">
            Ce module sera mis en place à l'étape suivante.
        </p>
    </section>
@endsection
