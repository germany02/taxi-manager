@extends('layouts.app')

@section('title', 'Recette du '.$receipt->received_on->locale('fr')->isoFormat('D MMM YYYY'))

@section('content')
    <livewire:finance.receipt-show :receipt="$receipt" />
@endsection
