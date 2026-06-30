@extends('layouts.app')

@section('title', $titulo . ' — Via Tecno')

@section('content')
    <livewire:coleccion-lista :clave="$clave" />
@endsection
