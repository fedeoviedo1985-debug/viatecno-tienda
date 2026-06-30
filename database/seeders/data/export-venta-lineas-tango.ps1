# Exporta los RENGLONES de comprobantes (GVA53) de AMBAS bases a NDJSON (un objeto
# JSON por línea), para reconstruir la factura de Marcas y el remito de Tecnocel.
# Job de LECTURA. Streaming (SqlDataReader + StreamWriter) por el volumen de Marcas
# (~726k). Números en InvariantCulture (punto decimal). Uso:
#   powershell -File export-venta-lineas-tango.ps1
$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)

$inv = [System.Globalization.CultureInfo]::InvariantCulture

function Esc($s) {
  if ($null -eq $s) { return "" }
  return ($s -replace '\\', '\\' -replace '"', '\"' -replace "`r", '' -replace "`n", ' ' -replace "`t", ' ')
}
function Num($v) {
  if ($v -is [DBNull] -or $null -eq $v) { return "0" }
  return ([double]$v).ToString($inv)
}

$sql = @"
SELECT
  LTRIM(RTRIM(r.T_COMP))                                     AS t_comp,
  LTRIM(RTRIM(r.N_COMP))                                     AS n_comp,
  LTRIM(RTRIM(r.COD_ARTICU))                                 AS cod_articu,
  LTRIM(RTRIM(ISNULL(a.DESCRIPCIO, '')))                     AS descripcion,
  r.CANTIDAD                                                 AS cantidad,
  r.PRECIO_NET                                               AS precio,
  (ISNULL(r.IMPORTE_GRAVADO,0) + ISNULL(r.IMPORTE_EXENTO,0)) AS importe
FROM GVA53 r
LEFT JOIN STA11 a ON a.COD_ARTICU = r.COD_ARTICU
WHERE r.T_COMP IN ('FAC','N/C','N/D')
"@

$out = Join-Path $PSScriptRoot "venta_lineas.ndjson"
$writer = New-Object System.IO.StreamWriter($out, $false, [System.Text.Encoding]::UTF8)
$total = 0
try {
  foreach ($par in @(@('MARCAS_TECNOLOGIA_SRL', 'marcas'), @('TECNOCEL', 'tecnocel'))) {
    $db = $par[0]; $empresa = $par[1]
    $cs = "Server=$TangoServer;Database=$db;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
    $conn = New-Object System.Data.SqlClient.SqlConnection $cs
    $conn.Open()
    $cmd = $conn.CreateCommand(); $cmd.CommandText = $sql; $cmd.CommandTimeout = 600
    $reader = $cmd.ExecuteReader()
    while ($reader.Read()) {
      $line = '{"empresa":"' + $empresa + '","t_comp":"' + (Esc $reader["t_comp"]) +
        '","n_comp":"' + (Esc $reader["n_comp"]) + '","cod_articu":"' + (Esc $reader["cod_articu"]) +
        '","descripcion":"' + (Esc $reader["descripcion"]) + '","cantidad":' + (Num $reader["cantidad"]) +
        ',"precio":' + (Num $reader["precio"]) + ',"importe":' + (Num $reader["importe"]) + '}'
      $writer.WriteLine($line)
      $total++
    }
    $reader.Close(); $conn.Close(); $conn.Dispose()
  }
} finally {
  $writer.Flush(); $writer.Close()
}
Write-Output ("Exportados {0} renglones a {1}" -f $total, $out)
