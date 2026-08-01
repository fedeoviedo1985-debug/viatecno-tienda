# AGENTE LAN — sync de LECTURA hacia la web (Mitad A del puente Tango<->web).
# Corre los export-*.ps1 (leen Tango en la LAN) y EMPUJA cada dataset, gzipeado,
# a la web por la API autenticada (POST /api/agente/sync/{dataset}). Reemplaza al
# `tango:sync` local cuando la web vive en el VPS. Pensado para Task Scheduler.
#
# Config: pasar -WebUrl y -Token, o crear `agente-sync.config.ps1` (gitignored,
# ver .example) que defina $AgenteWebUrl y $AgenteToken.
#
# Uso:
#   powershell -ExecutionPolicy Bypass -File agente-sync.ps1                       # completo
#   powershell -ExecutionPolicy Bypass -File agente-sync.ps1 -Liviano              # sin renglones (rápido, diario)
#   powershell -ExecutionPolicy Bypass -File agente-sync.ps1 -SkipExport -Only productos   # solo pushear (test)
param(
  [string]$WebUrl,
  [string]$Token,
  [switch]$Liviano,
  [switch]$SkipExport,
  [string]$Only
)

$ErrorActionPreference = "Stop"

# Windows Server 2016 / .NET Framework viejo negocia TLS 1.0/1.1 por defecto y el nginx
# del VPS exige TLS 1.2+ -> sin esto, Invoke-RestMethod falla con "no se puede crear el
# canal seguro SSL/TLS". (En la PC del agente moderno es inocuo.)
try {
  [Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
} catch {}

$raiz = $PSScriptRoot
$data = Join-Path $raiz "database\seeders\data"
$log  = Join-Path $raiz "storage\logs\agente-sync.log"

# Config opcional desde archivo (gitignored).
$cfg = Join-Path $raiz "agente-sync.config.ps1"
if (Test-Path $cfg) { . $cfg }
if (-not $WebUrl -and $AgenteWebUrl) { $WebUrl = $AgenteWebUrl }
if (-not $Token  -and $AgenteToken)  { $Token  = $AgenteToken }
if (-not $WebUrl) { throw "Falta -WebUrl (o `$AgenteWebUrl en agente-sync.config.ps1)" }
if (-not $Token)  { throw "Falta -Token (o `$AgenteToken en agente-sync.config.ps1)" }
$WebUrl = $WebUrl.TrimEnd('/')

function Log($msg) {
  $linea = "[{0}] {1}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $msg
  Write-Output $linea
  Add-Content -Path $log -Value $linea -Encoding utf8
}

# dataset -> archivo. Via Tecno: SOLO productos. AISLAMIENTO DE EMPRESAS: el push
# recorre EXACTAMENTE esta lista, así que aunque en database/seeders/data/ queden
# archivos viejos de otros datasets (clientes/ventas/etc., que hoy son del Tango de
# Tecnocel), este agente NUNCA los empuja al VPS de Via Tecno. Se agregan acá recién
# cuando su export esté adaptado a las bases de Via Tecno.
$datasets = [ordered]@{
  "productos"    = "productos.json"
}

# export-*.ps1 a correr antes de pushear.
# Via Tecno: por ahora SOLO productos (precios/stock/catálogo). Los demás export
# (clientes/ventas/cc/costos/venta_lineas) siguen apuntando al Tango de Tecnocel;
# se re-habilitan acá cuando se adapten a las bases de Via Tecno.
$exports = @("export-productos.ps1")

function Gzip-File($src, $dst) {
  $in  = [System.IO.File]::OpenRead($src)
  $out = [System.IO.File]::Create($dst)
  $gz  = New-Object System.IO.Compression.GZipStream($out, [System.IO.Compression.CompressionMode]::Compress)
  try { $in.CopyTo($gz) } finally { $gz.Dispose(); $out.Dispose(); $in.Dispose() }
}

$sw = [System.Diagnostics.Stopwatch]::StartNew()
Log "=== Inicio agente-sync (liviano=$Liviano, web=$WebUrl) ==="

# 1) Exports (leen Tango). Se omiten con -SkipExport (para probar solo el push).
if (-not $SkipExport) {
  foreach ($e in $exports) {
    $ruta = Join-Path $data $e
    if (Test-Path $ruta) {
      Log "Export: $e"
      & powershell -ExecutionPolicy Bypass -File $ruta | Out-Null
      if ($LASTEXITCODE -ne 0) {
        Log "  ERROR: $e fallo (exit=$LASTEXITCODE). Se ABORTA el sync para NO pushear datos viejos."
        throw "Export $e fallo (exit=$LASTEXITCODE), sync abortado"
      }
    }
  }
}

# 2) Push de cada dataset, gzipeado, a la web.
foreach ($ds in $datasets.Keys) {
  if ($Only -and $ds -ne $Only) { continue }
  if ($Liviano -and $ds -eq "venta_lineas") { continue }

  $archivo = $datasets[$ds]
  $ruta = Join-Path $data $archivo
  if (-not (Test-Path $ruta)) { Log "  (omito ${ds}: no existe $archivo)"; continue }

  $gzPath = "$ruta.gz"
  try {
    Gzip-File $ruta $gzPath
    $mb = [math]::Round((Get-Item $gzPath).Length / 1MB, 2)
    Log "Push $ds ($mb MB gz)…"
    if ($AgenteResolveIp) {
      # La PC no resuelve el dominio al VPS (caché DNS) -> forzamos la IP con curl --resolve (HTTPS, cert OK).
      $u = [System.Uri]$WebUrl
      $puerto = if ($u.Port -ge 0) { $u.Port } elseif ($u.Scheme -eq 'https') { 443 } else { 80 }
      $cuerpo = & curl.exe -sS --resolve "$($u.Host):${puerto}:${AgenteResolveIp}" -X POST "$WebUrl/api/agente/sync/$ds" -H "Authorization: Bearer $Token" -H "X-Sync-Gzip: 1" -H "Content-Type: application/octet-stream" --data-binary "@$gzPath"
      $resp = $cuerpo | ConvertFrom-Json
    } else {
      $resp = Invoke-RestMethod -Uri "$WebUrl/api/agente/sync/$ds" -Method Post -InFile $gzPath `
        -ContentType "application/octet-stream" `
        -Headers @{ Authorization = "Bearer $Token"; "X-Sync-Gzip" = "1" }
    }
    Log "  OK $ds → filas=$($resp.filas) bytes=$($resp.bytes)"
  }
  catch {
    Log "  ERROR push $ds : $($_.Exception.Message)"
  }
  finally {
    if (Test-Path $gzPath) { Remove-Item $gzPath -Force }
  }
}

$sw.Stop()
Log "=== Fin agente-sync en $([int]$sw.Elapsed.TotalSeconds)s ==="
