@extends('layouts.app')

@section('title', isset($remittance) ? 'Modifier un versement' : 'Nouveau versement')

@section('content')
    <livewire:finance.remittance-form :remittance="$remittance ?? null" />
@endsection
