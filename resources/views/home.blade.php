@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
    @if (auth()->user()?->isAdmin())
        <livewire:admin-dashboard />
    @endif
    <livewire:dashboard />
@endsection
