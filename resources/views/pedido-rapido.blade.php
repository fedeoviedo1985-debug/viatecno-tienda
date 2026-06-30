@extends('layouts.app')

@section('title', 'Pedido rápido — Via Tecno')

@section('content')
    <livewire:pedido-rapido :familia="$familia" />
@endsection
