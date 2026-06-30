# Respalda las FOTOS subidas a la web (storage/app/public: productos, fotos por
# color, banners, etc.) en un ZIP con fecha. Esas fotos viven solo en el disco de
# esta PC y NO están en git → conviene respaldarlas cada tanto y antes del deploy.
#
# Por defecto guarda el respaldo en OneDrive (queda off-machine: si se rompe el disco,
# las fotos están a salvo). Si no hay OneDrive, usa el Escritorio.
#
# Uso:
#   powershell -ExecutionPolicy Bypass -File respaldar-fotos.ps1

$ErrorActionPreference = "Stop"
$raiz   = $PSScriptRoot
$origen = Join-Path $raiz "storage\app\public"

if (-not (Test-Path $origen)) { Write-Host "No existe $origen (no hay fotos que respaldar)."; exit 1 }

# Destino: OneDrive si está, si no el Escritorio.
$base = if ($env:OneDrive -and (Test-Path $env:OneDrive)) { $env:OneDrive } else { [Environment]::GetFolderPath("Desktop") }
$destino = Join-Path $base "Backups-Tecnocel\fotos"
New-Item -ItemType Directory -Force -Path $destino | Out-Null

$fecha = Get-Date -Format "yyyy-MM-dd_HHmm"
$zip   = Join-Path $destino "fotos_$fecha.zip"

Compress-Archive -Path (Join-Path $origen "*") -DestinationPath $zip -Force

$mb = [math]::Round((Get-Item $zip).Length / 1MB, 2)
$n  = (Get-ChildItem $origen -Recurse -File | Measure-Object).Count
Write-Host ""
Write-Host "Respaldo creado: $zip"
Write-Host "  $n archivos, $mb MB."
Write-Host "  (Está en OneDrive, así que se sincroniza a la nube solo.)"

# Limpieza: deja los 10 respaldos más nuevos, borra los más viejos.
Get-ChildItem $destino -Filter "fotos_*.zip" | Sort-Object LastWriteTime -Descending |
  Select-Object -Skip 10 | Remove-Item -Force -ErrorAction SilentlyContinue
