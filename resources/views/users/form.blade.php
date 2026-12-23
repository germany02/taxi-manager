@extends('layouts.app')

@section('title', isset($user) ? 'Modifier un utilisateur' : 'Nouvel utilisateur')

@section('content')
    <livewire:users.form :user="$user ?? null" />
@endsection
