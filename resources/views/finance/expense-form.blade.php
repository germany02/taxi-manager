@extends('layouts.app')

@section('title', isset($expense) ? 'Modifier une dépense' : 'Nouvelle dépense')

@section('content')
    <livewire:finance.expense-form :expense="$expense ?? null" />
@endsection
