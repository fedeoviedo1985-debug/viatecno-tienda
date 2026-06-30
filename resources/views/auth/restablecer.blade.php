@extends('layouts.app')

@section('title', 'Crear contraseña — Via Tecno')

@section('content')
<div class="min-h-[calc(100vh-12rem)] flex items-center justify-center bg-gradient-to-b from-marca-50 to-white px-4 py-16">
    <livewire:auth.restablecer-clave :token="request('token', '')" :cod="request('cod', '')" />
</div>
@endsection
