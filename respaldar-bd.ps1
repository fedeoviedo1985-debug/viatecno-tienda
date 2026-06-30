# Respalda la BASE DE DATOS MySQL de la web (mysqldump) + el .env, en un ZIP con
# fecha. La web es la MAESTRA de datos que Tango NO tiene: precios USD y costos
# editados a mano, nombres comerciales, bloqueos de clientes, pedidos, devoluciones,
# changelog, ajustes, banners, cupones, fotos_color. Si el disco de esta PC muere,
# esto es lo único que lo recupera (el sync de Tango NO regenera estos datos).
#
# Guarda en OneDrive (off-machine: si se rompe el disco, el backup está en la nube).
# Lee las credenciales del .env, no las hardcodea. Rota: deja los 14 más nuevos.
#
# Uso:
#   powershell -ExecutionPolicy Bypass -File respaldar-bd.ps1

$ErrorActionPreference = "Stop"
$raiz = $PSScriptRoot

$mysqldump = "C:\xampp\mysql\bin\mysqldump.exe"
if (-not (Test-Path $mysqldump)) { Write-Host "No encontré mysqldump en $mysqldump"; exit 1 }

# Credenciales desde el .env (no hardcodear).
$envFile = Join-Path $raiz ".env"
if (-not (Test-Path $envFile)) { Write-Host "No existe .env"; exit 1 }
$envText = Get-Content $envFile -Raw
function EnvVal($k) { if ($envText -match "(?m)^$k=(.*)$") { return $matches[1].Trim().Trim('"') } return "" }
$db   = EnvVal "DB_DATABASE"; if (-not $db)   { $db = "tecnocel" }
$user = EnvVal "DB_USERNAME"; if (-not $user) { $user = "root" }
$pass = EnvVal "DB_PASSWORD"

# Destino: OneDrive si está, si no el Escritorio.
$base = if ($env:OneDrive -and (Test-Path $env:OneDrive)) { $env:OneDrive } else { [Environment]::GetFolderPath("Desktop") }
$destino = Join-Path $base "Backups-Tecnocel\bd"
New-Item -ItemType Directory -Force -Path $destino | Out-Null

$fecha  = Get-Date -Format "yyyy-MM-dd_HHmm"
$sqlTmp = Join-Path $env:TEMP "tecnocel_$fecha.sql"

# Dump directo a archivo (--result-file evita problemas de encoding/BOM del pipe).
$args = @("-u", $user)
if ($pass) { $args += "-p$pass" }
$args += @("--single-transaction", "--routines", "--events", "--result-file=$sqlTmp", $db)
& $mysqldump @args
if ($LASTEXITCODE -ne 0 -or -not (Test-Path $sqlTmp)) { Write-Host "mysqldump falló (código $LASTEXITCODE)"; exit 1 }

# Empaquetar el dump + el .env (APP_KEY y tokens: sin ellos no se recupera del todo).
$staging = Join-Path $env:TEMP "tecnocel_bk_$fecha"
New-Item -ItemType Directory -Force -Path $staging | Out-Null
Copy-Item $sqlTmp (Join-Path $staging "tecnocel.sql")
Copy-Item $envFile (Join-Path $staging "env.txt")

$zip = Join-Path $destino "bd_$fecha.zip"
Compress-Archive -Path (Join-Path $staging "*") -DestinationPath $zip -Force
Remove-Item $sqlTmp -Force -ErrorAction SilentlyContinue
Remove-Item $staging -Recurse -Force -ErrorAction SilentlyContinue

$mb = [math]::Round((Get-Item $zip).Length / 1MB, 2)
Write-Host ""
Write-Host "Backup de BD creado: $zip ($mb MB)."
Write-Host "  (Está en OneDrive → se sincroniza a la nube solo. Incluye el .env.)"

# Rotación: deja los 14 backups más nuevos.
Get-ChildItem $destino -Filter "bd_*.zip" | Sort-Object LastWriteTime -Descending |
  Select-Object -Skip 14 | Remove-Item -Force -ErrorAction SilentlyContinue
