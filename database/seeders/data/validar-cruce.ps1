# Valida el cruce GENERADOR(Excel) <-> Tango(STA11/STA19) antes de construir.
$ErrorActionPreference = "Stop"
$json = Get-Content (Join-Path $PSScriptRoot "generador.json") -Raw -Encoding UTF8
$json = $json -replace '^\xEF\xBB\xBF', ''
$items = $json | ConvertFrom-Json

# Codigos del generador (normalizados a mayuscula/trim)
$codsGen = @{}
foreach ($it in $items) { $c = ("$($it.codigo)").Trim().ToUpper(); if ($c) { $codsGen[$c] = $true } }

# Conectar a Tango
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)
$cs = "Server=$TangoServer;Database=MARCAS_TECNOLOGIA_SRL;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
$conn = New-Object System.Data.SqlClient.SqlConnection $cs
$conn.Open()
function Q($sql) {
    $cmd = $conn.CreateCommand(); $cmd.CommandText = $sql; $cmd.CommandTimeout = 120
    $da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
    $ds = New-Object System.Data.DataSet; [void]$da.Fill($ds); return ,$ds.Tables[0]
}
# STA11 codigos
$sta11 = @{}
$tSta11 = Q "SELECT LTRIM(RTRIM(COD_ARTICU)) AS C FROM STA11"
foreach ($row in $tSta11.Rows) { $k = ([string]$row["C"]).Trim().ToUpper(); if ($k) { $sta11[$k] = $true } }
# Stock dep 01
$stock = @{}
$tStock = Q "SELECT LTRIM(RTRIM(COD_ARTICU)) AS C, CANT_STOCK AS S FROM STA19 WHERE LTRIM(RTRIM(COD_DEPOSI))='01'"
foreach ($row in $tStock.Rows) { $k = ([string]$row["C"]).Trim().ToUpper(); if ($k) { $stock[$k] = [double]$row["S"] } }
$conn.Close()
Write-Output ("(diag) STA11 cargados={0}  STA19 dep01={1}" -f $sta11.Count, $stock.Count)

# Comparar
$enTango = 0; $sinTango = 0; $conStock = 0; $faltantes = New-Object System.Collections.ArrayList
foreach ($c in $codsGen.Keys) {
    if ($sta11.ContainsKey($c)) {
        $enTango++
        if ($stock.ContainsKey($c) -and $stock[$c] -gt 0) { $conStock++ }
    } else {
        $sinTango++
        if ($faltantes.Count -lt 20) { [void]$faltantes.Add($c) }
    }
}

Write-Output "===== CRUCE GENERADOR <-> TANGO ====="
Write-Output ("Codigos en generador (distintos): {0}" -f $codsGen.Count)
Write-Output ("  -> existen en STA11 (Tango):     {0}" -f $enTango)
Write-Output ("  -> NO existen en Tango:          {0}" -f $sinTango)
Write-Output ("  -> con stock>0 en dep 01:        {0}" -f $conStock)
if ($faltantes.Count -gt 0) { Write-Output ("Ejemplos de codigos sin match en Tango: " + ($faltantes -join ", ")) }

Write-Output ""
Write-Output "===== RUBROS DEL GENERADOR ====="
$items | Group-Object rubro | Sort-Object Count -Descending | ForEach-Object { Write-Output ("{0,5}  {1}" -f $_.Count, $_.Name) }

Write-Output ""
Write-Output "===== CODIGOS DUPLICADOS ====="
$items | Group-Object { ("$($_.codigo)").Trim().ToUpper() } | Where-Object { $_.Count -gt 1 } | ForEach-Object {
    Write-Output ("{0} x{1} (filas: {2})" -f $_.Name, $_.Count, (($_.Group | ForEach-Object { $_.fila }) -join ','))
}
