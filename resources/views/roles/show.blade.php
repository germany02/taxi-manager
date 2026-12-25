@extends('layouts.app')

@section('title', 'Rôle')

@section('content')
    <livewire:roles.show :role="$role" />
@endsection
