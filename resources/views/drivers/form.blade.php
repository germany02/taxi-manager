@extends('layouts.app')

@section('title', isset($driver) ? 'Modifier un chauffeur' : 'Nouveau chauffeur')

@section('content')
    <livewire:drivers.form :driver="$driver ?? null" />
@endsection
