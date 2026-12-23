@extends('layouts.app')

@section('title', isset($vehicle) ? 'Modifier un véhicule' : 'Nouveau véhicule')

@section('content')
    <livewire:vehicles.form :vehicle="$vehicle ?? null" />
@endsection
