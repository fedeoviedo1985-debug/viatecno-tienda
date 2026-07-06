@extends('layouts.app')

@section('title', $titulo . ' — Via Tecno')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="font-display text-2xl font-bold text-tinta">{{ $titulo }}</h1>
    <div class="mt-5 rounded-2xl bg-white ring-1 ring-gray-100 p-6 text-sm text-gray-700 leading-relaxed whitespace-pre-line">{{ $texto !== '' ? $texto : 'Contenido en preparación.' }}</div>
    <p class="mt-4 text-xs text-gray-400">Última actualización: {{ $actualizado?->format('d/m/Y') ?? '—' }}</p>
</div>
@endsection
