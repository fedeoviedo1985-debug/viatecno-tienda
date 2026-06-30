# Exporta el padron de clientes de Tango (GVA14) a JSON para el seeder de Laravel.
# Solo lectura. Corre en esta PC (LAN con Tango). Uso:
#   powershell -File export-clientes-tango.ps1
$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)
$cs = "Server=$TangoServer;Database=MARCAS_TECNOLOGIA_SRL;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
$sql = @"
SELECT
  LTRIM(RTRIM(COD_CLIENT))                AS cod_client,
  LTRIM(RTRIM(ISNULL(RAZON_SOCI,'')))     AS razon_social,
  LTRIM(RTRIM(ISNULL(LOCALIDAD,'')))      AS localidad,
  REPLACE(REPLACE(LTRIM(RTRIM(ISNULL(CUIT,''))),'-',''),' ','') AS cuit,
  NRO_LISTA                               AS nro_lista,
  LTRIM(RTRIM(ISNULL(COD_VENDED,'')))     AS cod_vended,
  LTRIM(RTRIM(ISNULL(E_MAIL,'')))         AS email,
  LTRIM(RTRIM(ISNULL(TELEFONO_1,'')))     AS telefono,
  CAST(HABILITADO AS int)                 AS habilitado
FROM GVA14
WHERE HABILITADO = 1
  AND CUIT IS NOT NULL
  AND LEN(LTRIM(RTRIM(CUIT))) > 0
ORDER BY COD_CLIENT
"@
$conn = New-Object System.Data.SqlClient.SqlConnection $cs
try {
  $conn.Open()
  $cmd = $conn.CreateCommand()
  $cmd.CommandText = $sql
  $cmd.CommandTimeout = 120
  $da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
  $ds = New-Object System.Data.DataSet
  [void]$da.Fill($ds)
  $rows = @()
  foreach ($r in $ds.Tables[0].Rows) {
    $rows += [ordered]@{
      cod_client   = [string]$r.cod_client
      razon_social = [string]$r.razon_social
      localidad    = [string]$r.localidad
      cuit         = [string]$r.cuit
      nro_lista    = if ($r.nro_lista -is [DBNull]) { $null } else { [int]$r.nro_lista }
      cod_vended   = [string]$r.cod_vended
      email        = [string]$r.email
      telefono     = [string]$r.telefono
    }
  }
  $out = Join-Path $PSScriptRoot "clientes.json"
  $rows | ConvertTo-Json -Depth 4 | Out-File -FilePath $out -Encoding utf8
  Write-Output ("Exportados {0} clientes a {1}" -f $rows.Count, $out)
} finally {
  $conn.Close(); $conn.Dispose()
}
