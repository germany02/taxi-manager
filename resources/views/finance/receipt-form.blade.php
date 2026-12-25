@extends('layouts.app')

@section('title', 'Modifier une recette')

@section('content')
    <livewire:finance.receipt-form :receipt="$receipt" />
@endsection
