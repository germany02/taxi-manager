@extends('layouts.app')

@section('title', $vehicle->plate)

@section('content')
    <livewire:vehicles.show :vehicle="$vehicle" />
@endsection
