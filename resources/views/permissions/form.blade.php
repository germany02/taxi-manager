@extends('layouts.app')

@section('title', isset($permission) ? 'Modifier une permission' : 'Nouvelle permission')

@section('content')
    <livewire:permissions.form :permission="$permission ?? null" />
@endsection
