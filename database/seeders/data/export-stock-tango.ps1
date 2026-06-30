# Export RÁPIDO de SOLO el stock real de Tango (STA19, depósito 01) -> stock.json.
# Una sola query liviana, para el sync frecuente de stock (Fase 4). Misma fuente que
# export-productos.ps1, pero sin el merge con el GENERADOR ni las fechas de ingreso.
$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)

$cs = "Server=$TangoServer;Database=MARCAS_TECNOLOGIA_SRL;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
$conn = New-Object System.Data.SqlClient.SqlConnection $cs
$conn.Open()
$cmd = $conn.CreateCommand()
$cmd.CommandText = "SELECT LTRIM(RTRIM(COD_ARTICU)) AS C, CANT_STOCK AS S FROM STA19 WHERE LTRIM(RTRIM(COD_DEPOSI))='01'"
$cmd.CommandTimeout = 60
$da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
$ds = New-Object System.Data.DataSet; [void]$da.Fill($ds)
$conn.Close()

$rows = New-Object System.Collections.ArrayList
foreach ($row in $ds.Tables[0].Rows) {
    $k = ([string]$row["C"]).Trim().ToUpper()
    if (-not $k) { continue }
    [void]$rows.Add([ordered]@{ codigo = $k; stock = [int][math]::Floor([double]$row["S"]) })
}

$out = Join-Path $PSScriptRoot "stock.json"
# La coma fuerza array aunque haya 0/1 elementos (ConvertTo-Json no lo desenvuelve).
,@($rows) | ConvertTo-Json -Depth 3 | Out-File -FilePath $out -Encoding utf8
Write-Output ("Stock export: {0} articulos -> {1}" -f $rows.Count, $out)
