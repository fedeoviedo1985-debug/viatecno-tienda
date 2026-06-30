# Mantiene la web de Tecnocel SIEMPRE arriba en 8080 (acceso por DuckDNS hasta el VPS).
# Corre el server y, si se cae por cualquier motivo, lo vuelve a levantar solo.
# Lo dispara la tarea programada "Tecnocel - Servidor web" al iniciar sesión Windows
# (así no depende de ninguna ventana abierta ni de nadie). Para registrarla, ver
# registrar-servidor.ps1. Logs en storage\logs\servidor-web.log y serve.log.

Set-Location $PSScriptRoot
$php  = "C:\xampp\php\php.exe"
$log  = Join-Path $PSScriptRoot "storage\logs\servidor-web.log"
$slog = Join-Path $PSScriptRoot "storage\logs\serve.log"

while ($true) {
    ("[{0}] (re)iniciando server en 0.0.0.0:8080" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss")) | Add-Content -Path $log -Encoding utf8
    & $php artisan serve --host=0.0.0.0 --port=8080 2>&1 | Out-File -Append -FilePath $slog -Encoding utf8
    Start-Sleep -Seconds 3   # si se cayó (crash, puerto ocupado, etc.), reintenta
}
