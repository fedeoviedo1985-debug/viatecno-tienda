@extends('layouts.gestion')

@section('title', 'Vista previa Tango — Gestión Via Tecno')

@section('content')
    <livewire:preview-subida-tango :pedido="$pedido" />
@endsection
