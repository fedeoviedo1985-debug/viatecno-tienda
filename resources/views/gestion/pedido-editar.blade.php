@extends('layouts.gestion')

@section('title', 'Editar pedido — Gestión Via Tecno')

@section('content')
    <livewire:gestion-pedido-editar :pedido="$pedido" />
@endsection
