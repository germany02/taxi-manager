@extends('layouts.app')

@section('title', $driver->fullName())

@section('content')
    <livewire:drivers.show :driver="$driver" />
@endsection
