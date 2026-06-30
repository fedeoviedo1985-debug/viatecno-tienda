{{-- Red de seguridad para el problema de "assets viejos": cuando un rebuild de Vite
     borra los hashes anteriores y el navegador tiene un HTML cacheado, los assets
     /build/* dan 404 → la página queda sin CSS/JS (inusable, cliente atrapado).
     Este script (inline, NO hasheado → siempre carga) detecta ese 404 y recarga UNA
     vez; como el HTML va con Cache-Control no-cache, la recarga trae los hashes
     nuevos. El guard en sessionStorage evita loops si el build está realmente roto.
     Va ANTES de @vite para escuchar el error de esos tags. --}}
<script>
(function () {
    var GUARD = 'tnc_asset_reload', failed = false;
    window.addEventListener('error', function (e) {
        var el = e.target;
        if (!el || (el.tagName !== 'LINK' && el.tagName !== 'SCRIPT')) return;
        var url = el.href || el.src || '';
        if (url.indexOf('/build/') === -1) return;   // solo assets de Vite
        failed = true;
        if (sessionStorage.getItem(GUARD)) return;    // ya recargamos: no loopear
        sessionStorage.setItem(GUARD, '1');
        location.reload();
    }, true);  // captura: los errores de carga de recursos no burbujean
    window.addEventListener('load', function () {
        if (!failed) sessionStorage.removeItem(GUARD); // cargó OK → habilita futura recuperación
    });
})();
</script>
