{{-- Popup/aviso editable desde /gestion/contenido (grupo "popup"). Se muestra UNA
     vez por visita; si el admin cambia el contenido, el "id" cambia y se vuelve a
     mostrar. Sin dependencias: Alpine + sessionStorage. --}}
@php
    $popupActivo = \App\Support\Ajustes::bool('popup_activo');
    $popupTitulo = \App\Support\Ajustes::get('popup_titulo', '');
    $popupMensaje = \App\Support\Ajustes::get('popup_mensaje', '');
    $popupBtnTexto = \App\Support\Ajustes::get('popup_boton_texto', '');
    $popupBtnLink = \App\Support\Ajustes::get('popup_boton_link', '');
    $popupImagen = \App\Support\Ajustes::get('popup_imagen', '');
    $popupImagenUrl = $popupImagen ? \Illuminate\Support\Facades\Storage::disk('public')->url($popupImagen) : '';
    // Id de versión: cambia si cambia el contenido → se vuelve a mostrar tras editar.
    $popupId = substr(md5($popupTitulo . '|' . $popupMensaje . '|' . $popupBtnTexto . '|' . $popupBtnLink . '|' . $popupImagen), 0, 8);
@endphp

@if ($popupActivo && (trim($popupTitulo) !== '' || trim($popupMensaje) !== ''))
    <div x-data="{
            show: false,
            id: '{{ $popupId }}',
            init() {
                if (sessionStorage.getItem('tnc_popup') !== this.id) {
                    this.$nextTick(() => { this.show = true });
                }
            },
            cerrar() { this.show = false; sessionStorage.setItem('tnc_popup', this.id); }
         }"
         x-show="show" x-cloak
         class="fixed inset-0 z-[70] flex items-center justify-center p-4"
         x-transition.opacity>
        <div @click="cerrar()" class="absolute inset-0 bg-tinta/50"></div>
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-6 opacity-0 scale-95"
             x-transition:enter-end="translate-y-0 opacity-100 scale-100">
            <button @click="cerrar()" class="absolute top-3 right-3 z-10 h-8 w-8 grid place-items-center rounded-full bg-white/80 hover:bg-gray-100 text-gray-500" aria-label="Cerrar">✕</button>
            @if ($popupImagenUrl)
                <img src="{{ $popupImagenUrl }}" alt="{{ $popupTitulo }}" class="w-full max-h-56 object-cover">
            @else
                <div class="h-2 bg-gradient-to-r from-marca-600 to-lima-500"></div>
            @endif
            <div class="p-6 text-center">
                @if (trim($popupTitulo) !== '')
                    <h2 class="font-display text-xl font-bold text-tinta">{{ $popupTitulo }}</h2>
                @endif
                @if (trim($popupMensaje) !== '')
                    <p class="mt-2 text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ $popupMensaje }}</p>
                @endif
                @if (trim($popupBtnTexto) !== '' && trim($popupBtnLink) !== '')
                    <a href="{{ $popupBtnLink }}" wire:navigate @click="cerrar()"
                       class="mt-5 inline-flex items-center justify-center rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-6 py-3 text-sm shadow-md shadow-lima-500/30 transition">
                        {{ $popupBtnTexto }}
                    </a>
                @endif
            </div>
        </div>
    </div>
@endif
