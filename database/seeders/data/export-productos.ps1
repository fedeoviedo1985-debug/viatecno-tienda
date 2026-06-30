# Combina el catalogo del GENERADOR (generador.json) con el stock real de Tango
# y genera productos.json (fuente del ProductoSeeder).
# Precio: se guarda el USD de venta; el precio en pesos lo calcula la web (USD x dolar BNA).
$ErrorActionPreference = "Stop"
$gen = Get-Content (Join-Path $PSScriptRoot "generador.json") -Raw -Encoding UTF8
$gen = $gen -replace '^\xEF\xBB\xBF', ''
$items = $gen | ConvertFrom-Json

# Stock real desde Tango (dep 01)
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)
$cs = "Server=$TangoServer;Database=MARCAS_TECNOLOGIA_SRL;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
$conn = New-Object System.Data.SqlClient.SqlConnection $cs
$conn.Open()
$cmd = $conn.CreateCommand()
$cmd.CommandText = "SELECT LTRIM(RTRIM(COD_ARTICU)) AS C, CANT_STOCK AS S FROM STA19 WHERE LTRIM(RTRIM(COD_DEPOSI))='01'"
$cmd.CommandTimeout = 120
$da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
$ds = New-Object System.Data.DataSet; [void]$da.Fill($ds)
$stock = @{}
foreach ($row in $ds.Tables[0].Rows) { $k = ([string]$row["C"]).Trim().ToUpper(); if ($k) { $stock[$k] = [double]$row["S"] } }

# Fecha de ingreso real = fecha de la partida MÁS RECIENTE (dep 01). Alimenta el
# carrusel "Nuevos ingresos" automático.
$cmd2 = $conn.CreateCommand()
$cmd2.CommandText = "SELECT LTRIM(RTRIM(COD_ARTICU)) AS C, CONVERT(varchar(10), MAX(FECHA), 23) AS F FROM STA10 WHERE LTRIM(RTRIM(COD_DEPOSI))='01' GROUP BY COD_ARTICU"
$cmd2.CommandTimeout = 120
$da2 = New-Object System.Data.SqlClient.SqlDataAdapter $cmd2
$ds2 = New-Object System.Data.DataSet; [void]$da2.Fill($ds2)
$ingreso = @{}
foreach ($row in $ds2.Tables[0].Rows) { $k = ([string]$row["C"]).Trim().ToUpper(); if ($k) { $ingreso[$k] = [string]$row["F"] } }
$conn.Close()

# Merge (dedupe por codigo; ultima fila gana)
$porCod = [ordered]@{}
foreach ($it in $items) {
    $cod = ([string]$it.codigo).Trim().ToUpper()
    if (-not $cod) { continue }
    $st = 0.0; if ($stock.ContainsKey($cod)) { $st = $stock[$cod] }
    $porCod[$cod] = [ordered]@{
        codigo      = $cod
        descripcion = ([string]$it.descripcion).Trim()
        rubro       = ([string]$it.rubro).Trim()
        precio_usd  = [double]$it.usd
        stock       = [int][math]::Floor($st)   # snapshot Tango (referencia/metricas)
        flag        = ([string]$it.flag).Trim()  # col A del GENERADOR: disponibilidad real
        ingresado_at = $(if ($ingreso.ContainsKey($cod)) { $ingreso[$cod] } else { $null })
    }
}
$salida = @($porCod.Values)
$out = Join-Path $PSScriptRoot "productos.json"
$salida | ConvertTo-Json -Depth 4 | Out-File -FilePath $out -Encoding utf8
$conStock = @($salida | Where-Object { $_.stock -gt 0 }).Count
Write-Output ("Generados {0} productos ({1} con stock) -> {2}" -f $salida.Count, $conStock, $out)
