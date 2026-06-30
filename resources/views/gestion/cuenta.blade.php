@extends('layouts.gestion')

@section('title', 'Cuenta corriente — Gestión Via Tecno')

@section('content')
    <livewire:vista-cuenta-corriente :cod="$cod" />
@endsection
