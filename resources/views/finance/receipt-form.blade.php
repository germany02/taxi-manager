@extends('layouts.app')

@section('title', isset($receipt) ? 'Modifier une recette' : 'Nouvelle recette')

@section('content')
    <livewire:finance.receipt-form :receipt="$receipt ?? null" />
@endsection
