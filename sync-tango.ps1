# Orquestador del SYNC DE LECTURA Tango -> web. Corre los export-*.ps1 (leen Tango)
# y luego `php artisan tango:sync` (refresca la BD de la web). Pensado para Task
# Scheduler. Solo lectura de Tango. Necesita acceso LAN a Tango y tango-conexion.ps1.
#
# Uso:
#   powershell -ExecutionPolicy Bypass -File sync-tango.ps1            # completo
#   powershell -ExecutionPolicy Bypass -File sync-tango.ps1 -Liviano   # sin renglones ni PDFs (rápido, diario)
param([switch]$Liviano)

$ErrorActionPreference = "Stop"
$raiz = $PSScriptRoot
$data = Join-Path $raiz "database\seeders\data"
$php  = "C:\xampp\php\php.exe"
$log  = Join-Path $raiz "storage\logs\sync-tango.log"

function Log($msg) {
  $linea = "[{0}] {1}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $msg
  Write-Output $linea
  Add-Content -Path $log -Value $linea -Encoding utf8
}

$sw = [System.Diagnostics.Stopwatch]::StartNew()
Log "=== Inicio sync (liviano=$Liviano) ==="

# Exports livianos (rápidos, refrescan los datos vivos).
$exports = @("export-clientes-tango.ps1", "export-productos.ps1", "export-ventas-tango.ps1", "export-cc-tango.ps1", "export-costos-tango.ps1")
# Pesados (renglones ~746k + PDFs): solo en el sync completo.
if (-not $Liviano) {
  $exports += @("export-venta-lineas-tango.ps1", "export-facturas-pdf-tango.ps1")
}

foreach ($e in $exports) {
  $ruta = Join-Path $data $e
  if (Test-Path $ruta) {
    Log "Export: $e"
    try { & powershell -ExecutionPolicy Bypass -File $ruta | Out-Null }
    catch { Log "  ERROR en $e : $($_.Exception.Message)" }
  }
}

# Seeders (PHP) que cargan los JSON/NDJSON a la BD de la web.
Log "artisan tango:sync"
$args = if ($Liviano) { @("artisan", "tango:sync", "--liviano") } else { @("artisan", "tango:sync") }
& $php @args 2>&1 | ForEach-Object { Log "  $_" }

$sw.Stop()
Log "=== Fin sync en $([int]$sw.Elapsed.TotalSeconds)s ==="
