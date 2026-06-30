@extends('layouts.gestion')

@section('title', 'Productos — Gestión Via Tecno')

@section('content')
    <div class="mx-auto max-w-6xl px-4 pt-8">
        <livewire:importar-productos />
    </div>
    <livewire:gestion-productos />
@endsection
