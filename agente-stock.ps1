# AGENTE LAN — sync RÁPIDO de SOLO stock (Fase 4). Lee STA19 de Tango (export-stock-tango.ps1)
# y empuja stock.json gzipeado al VPS (POST /api/agente/sync/stock). Liviano: una query + un
# push. Pensado para Task Scheduler cada pocos minutos; achica la ventana de desactualización
# del número de stock con Tango (ventas por mostrador/otros canales). El sync COMPLETO
# (agente-sync.ps1) sigue corriendo en su cadencia para disponibilidad/precios/barrido.
param([string]$WebUrl, [string]$Token)
$ErrorActionPreference = "Stop"

# TLS 1.2 (Server 2016 negocia viejo y el VPS exige 1.2+).
try { [Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12 } catch {}

$raiz = $PSScriptRoot
$data = Join-Path $raiz "database\seeders\data"
$log  = Join-Path $raiz "storage\logs\agente-stock.log"

$cfg = Join-Path $raiz "agente-sync.config.ps1"
if (Test-Path $cfg) { . $cfg }
if (-not $WebUrl -and $AgenteWebUrl) { $WebUrl = $AgenteWebUrl }
if (-not $Token  -and $AgenteToken)  { $Token  = $AgenteToken }
if (-not $WebUrl -or -not $Token) { throw "Falta WebUrl/Token (-WebUrl/-Token o agente-sync.config.ps1)" }
$WebUrl = $WebUrl.TrimEnd('/')

function Log($m) {
  $l = "[{0}] {1}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $m
  Write-Output $l
  Add-Content -Path $log -Value $l -Encoding utf8
}

# 1) Export liviano de stock desde Tango.
try { & powershell -ExecutionPolicy Bypass -File (Join-Path $data "export-stock-tango.ps1") | ForEach-Object { Log $_ } }
catch { Log "ERROR export-stock: $($_.Exception.Message)"; exit 1 }

$ruta = Join-Path $data "stock.json"
if (-not (Test-Path $ruta)) { Log "ERROR: no se generó stock.json"; exit 1 }

# 2) Gzip + push al VPS (mismo endpoint genérico que el sync completo).
$gz = "$ruta.gz"
$in = [System.IO.File]::OpenRead($ruta); $out = [System.IO.File]::Create($gz)
$g = New-Object System.IO.Compression.GZipStream($out, [System.IO.Compression.CompressionMode]::Compress)
try { $in.CopyTo($g) } finally { $g.Dispose(); $out.Dispose(); $in.Dispose() }

try {
  if ($AgenteResolveIp) {
    $u = [System.Uri]$WebUrl
    $p = if ($u.Port -ge 0) { $u.Port } elseif ($u.Scheme -eq 'https') { 443 } else { 80 }
    $r = & curl.exe -sS --resolve "$($u.Host):${p}:${AgenteResolveIp}" -X POST "$WebUrl/api/agente/sync/stock" -H "Authorization: Bearer $Token" -H "X-Sync-Gzip: 1" -H "Content-Type: application/octet-stream" --data-binary "@$gz" | ConvertFrom-Json
  } else {
    $r = Invoke-RestMethod -Uri "$WebUrl/api/agente/sync/stock" -Method Post -InFile $gz -ContentType "application/octet-stream" -Headers @{ Authorization = "Bearer $Token"; "X-Sync-Gzip" = "1" }
  }
  Log "OK stock push: filas=$($r.filas) bytes=$($r.bytes)"
}
catch { Log "ERROR push stock: $($_.Exception.Message)" }
finally { if (Test-Path $gz) { Remove-Item $gz -Force } }
