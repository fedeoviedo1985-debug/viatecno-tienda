# Exporta el catalogo del Tango de VIA TECNO a productos.json (fuente del ProductoSeeder).
#
# Fuente (base VIA_TECNO_SUC_SAN_MARTIN, login de SOLO lectura):
#   - STA11: maestro de articulos (codigo, descripcion en 2 campos, fecha de alta).
#   - GVA17 lista 1: precio de venta EN PESOS, IVA INCLUIDO (unica lista con precios).
#   - STA19 deposito 3 (SUC. SAN MARTIN): stock. Se EXCLUYE el 93 (roturas/devoluciones).
#   - CLASIFICACION_ARTICULO: arbol de rubros. Dos ramas: Todos/VIATECNO/RUBRO/... (retail)
#     y Todos/MOBOSHOP/... (fundas/vidrios por marca proveedora, que se omite del rubro).
#     Un mismo campo puede traer VARIOS paths separados por ";".
#
# Solo se exportan articulos con precio > 0 en lista 1 (sin precio no se puede vender).
#
# ESCALAS de Tango (USA_ESC): un articulo BASE ('B', codigo de 7 caracteres, ej. FUTESOP) es la
# plantilla; Tango genera los articulos reales ('S', ej. FUTESOPG75RS = base + modelo + color,
# ID_STA11_BASE apunta a la base). Muchos 'S' NO tienen precio propio: heredan el de la base.
#   - 'S' sin precio propio en lista 1 -> se usa el precio de su BASE (si tiene precio propio, gana).
#   - 'B' NO se exporta: es una plantilla sin stock, no un producto vendible.
# (Verificado 05/12/2026: 1.525 articulos 'S' solo tenian precio en la base y no llegaban a la web.)
# El flag de disponibilidad se deriva del stock (>0 = STOCK); Via Tecno no usa GENERADOR.
$ErrorActionPreference = "Stop"

. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)
$cs = "Server=$TangoServer;Database=VIA_TECNO_SUC_SAN_MARTIN;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
$conn = New-Object System.Data.SqlClient.SqlConnection $cs
$conn.Open()

function Tabla($sql) {
    $cmd = $conn.CreateCommand(); $cmd.CommandText = $sql; $cmd.CommandTimeout = 180
    $da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
    $ds = New-Object System.Data.DataSet; [void]$da.Fill($ds)
    return , $ds.Tables[0]   # la coma evita que PowerShell desenrolle la DataTable en filas
}

# Maestro + precio (lista 1, pesos IVA incluido). Fecha 1800 = "sin fecha" de Tango.
$arts = Tabla @"
SELECT s.ID_STA11 AS id,
       LTRIM(RTRIM(s.COD_ARTICU)) AS codigo,
       LTRIM(RTRIM(s.DESCRIPCIO)) AS desc1,
       LTRIM(RTRIM(ISNULL(s.DESC_ADIC, ''))) AS desc2,
       LTRIM(RTRIM(ISNULL(s.COD_BARRA, ''))) AS cod_barra,
       ISNULL(p.PRECIO, pb.PRECIO) AS precio,
       ISNULL(s.COD_IVA, 1) AS cod_iva,
       CASE WHEN s.FECHA_ALTA > '1900-01-01' THEN CONVERT(varchar(10), s.FECHA_ALTA, 23) END AS alta
FROM STA11 s
LEFT JOIN GVA17 p  ON p.ID_STA11  = s.ID_STA11      AND p.NRO_DE_LIS  = 1 AND p.PRECIO  > 0
LEFT JOIN GVA17 pb ON pb.ID_STA11 = s.ID_STA11_BASE AND pb.NRO_DE_LIS = 1 AND pb.PRECIO > 0
WHERE ISNULL(s.USA_ESC, 'N') <> 'B'
  AND (p.ID_STA11 IS NOT NULL OR pb.ID_STA11 IS NOT NULL)
"@

# Stock del deposito de la sucursal (3). El 93 (roturas/devoluciones) NO se publica.
$stockTb = Tabla "SELECT ID_STA11 AS id, SUM(CANT_STOCK) AS stock FROM STA19 WHERE LTRIM(RTRIM(COD_DEPOSI)) = '3' GROUP BY ID_STA11"
$stock = @{}
foreach ($row in $stockTb.Rows) { $stock[[int]$row["id"]] = [double]$row["stock"] }

# Clasificaciones (puede haber varias filas por articulo, y varios paths por fila).
$clasTb = Tabla "SELECT ID_STA11 AS id, CLASIFICACION AS c FROM CLASIFICACION_ARTICULO"
$clas = @{}
foreach ($row in $clasTb.Rows) {
    $id = [int]$row["id"]
    if (-not $clas.ContainsKey($id)) { $clas[$id] = New-Object System.Collections.Generic.List[string] }
    foreach ($p in ([string]$row["c"]).Split(';')) { $t = $p.Trim(); if ($t) { $clas[$id].Add($t) } }
}
$conn.Close()

$PRE_RUBRO  = "Todos/VIATECNO/RUBRO/"
$PRE_MARCA  = "Todos/VIATECNO/MARCAS/"
$PRE_MOBO   = "Todos/MOBOSHOP/"
# Marcas proveedoras del arbol MOBOSHOP: se quitan del rubro (no le dicen nada al cliente).
$provMobo = @("TECNOCEL", "CELUGADGETS", "CELL PHONE FREE", "SEND+", "RINGO", "MOBOSHOP")

function DerivarRubroYMarca($paths) {
    $rubro = ""; $marca = ""
    foreach ($p in $paths) {
        if (-not $rubro -and $p.StartsWith($PRE_RUBRO)) { $rubro = $p.Substring($PRE_RUBRO.Length).Trim() }
        if (-not $marca -and $p.StartsWith($PRE_MARCA)) { $marca = $p.Substring($PRE_MARCA.Length).Trim() }
    }
    if (-not $rubro) {
        foreach ($p in $paths) {
            if ($p.StartsWith($PRE_MOBO)) {
                $segs = $p.Substring($PRE_MOBO.Length).Split('/') | ForEach-Object { $_.Trim() } |
                    Where-Object { $_ -and ($provMobo -notcontains $_.ToUpper()) }
                $rubro = ($segs -join '/'); break
            }
        }
    }
    return @($rubro, $marca)
}

$excluidosWeb = @()   # lista negra de genericos a NO publicar (vacia; agregar codigos aca si hiciera falta)

# Merge (dedupe por codigo; ultima fila gana)
$porCod = [ordered]@{}
foreach ($row in $arts.Rows) {
    $cod = ([string]$row["codigo"]).Trim().ToUpper()
    if (-not $cod) { continue }
    if ($excluidosWeb -contains $cod) { continue }   # genericos excluidos de la web
    $id = [int]$row["id"]

    $st = 0.0; if ($stock.ContainsKey($id)) { $st = $stock[$id] }
    $st = [long][math]::Floor([math]::Max($st, 0))   # negativos de Tango (genericos POS) = 0; [long] evita overflow
    if ($st -gt 999999) { $st = 999999 }             # topes absurdos de genericos POS (ej. 9999934515) no rompen el export ni desbordan la BD

    $paths = @(); if ($clas.ContainsKey($id)) { $paths = $clas[$id] }
    $rm = DerivarRubroYMarca $paths

    $descripcion = (("{0} {1}" -f [string]$row["desc1"], [string]$row["desc2"]).Trim() -replace '\s+', ' ')

    $porCod[$cod] = [ordered]@{
        codigo       = $cod
        descripcion  = $descripcion
        rubro        = $rm[0]
        marca        = $rm[1]                        # marca del PRODUCTO (JBL, LOGITECH...)
        cod_barra    = [string]$row["cod_barra"]
        precio_pesos = [double]$row["precio"]        # PESOS, IVA INCLUIDO (lista 1)
        iva          = $(switch ([int]$row["cod_iva"]) { 2 { 10.5 } 3 { 0 } default { 21 } })   # alicuota Tango (GVA41): 1=21, 2=10.5, 3=0
        stock        = $st
        flag         = $(if ($st -gt 0) { "STOCK" } else { "N" })
        ingresado_at = $(if ($row["alta"] -isnot [System.DBNull]) { [string]$row["alta"] } else { $null })
    }
}

$salida = @($porCod.Values)
$out = Join-Path $PSScriptRoot "productos.json"
$salida | ConvertTo-Json -Depth 4 -Compress | Out-File -FilePath $out -Encoding utf8
$conStock = @($salida | Where-Object { $_.stock -gt 0 }).Count
$conRubro = @($salida | Where-Object { $_.rubro }).Count
Write-Output ("Generados {0} productos ({1} con stock, {2} con rubro) -> {3}" -f $salida.Count, $conStock, $conRubro, $out)
