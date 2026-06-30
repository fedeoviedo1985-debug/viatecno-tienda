# Exporta el COSTO en USD de cada artículo (lista 2 "PRECIO COSTO USD" de Tango,
# GVA17) a JSON, para los informes de rentabilidad. Job de LECTURA, solo lectura.
# Uso:  powershell -File export-costos-tango.ps1
$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)
$cs = "Server=$TangoServer;Database=MARCAS_TECNOLOGIA_SRL;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"

$sql = @"
SELECT LTRIM(RTRIM(COD_ARTICU)) AS codigo, PRECIO AS costo
FROM GVA17
WHERE NRO_DE_LIS = 2 AND PRECIO > 0
"@

$conn = New-Object System.Data.SqlClient.SqlConnection $cs
try {
  $conn.Open()
  $cmd = $conn.CreateCommand(); $cmd.CommandText = $sql; $cmd.CommandTimeout = 120
  $da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
  $ds = New-Object System.Data.DataSet
  [void]$da.Fill($ds)
  $rows = @()
  foreach ($r in $ds.Tables[0].Rows) {
    $rows += [ordered]@{ codigo = [string]$r.codigo; costo = [double]$r.costo }
  }
  $out = Join-Path $PSScriptRoot "costos.json"
  $rows | ConvertTo-Json -Depth 3 | Out-File -FilePath $out -Encoding utf8
  Write-Output ("Exportados {0} costos a {1}" -f $rows.Count, $out)
} finally {
  $conn.Close(); $conn.Dispose()
}
