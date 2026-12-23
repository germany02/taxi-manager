@extends('layouts.app')

@section('title', isset($assignment) ? 'Modifier une affectation' : 'Nouvelle affectation')

@section('content')
    <livewire:assignments.form
        :assignment="$assignment ?? null"
        :driver-id="isset($assignment) ? null : (request()->integer('chauffeur') ?: null)"
        :vehicle-id="isset($assignment) ? null : (request()->integer('vehicule') ?: null)"
    />
@endsection
