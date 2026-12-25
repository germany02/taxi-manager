@extends('layouts.app')

@section('title', isset($role) ? 'Modifier un rôle' : 'Nouveau rôle')

@section('content')
    <livewire:roles.form :role="$role ?? null" />
@endsection
