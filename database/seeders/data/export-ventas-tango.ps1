# Exporta las VENTAS de Tango (GVA12) a JSON para el seeder de Laravel.
# Job de LECTURA (Tango -> web). Solo lectura. Corre en esta PC (LAN con Tango).
# Lee de las DOS bases: MARCAS_TECNOLOGIA_SRL (con factura, con IVA) y TECNOCEL
# (sin factura). Solo comprobantes de venta (FAC/N/C/N/D); excluye recibos (REC)
# y anulados (FECHA_ANU). Uso:
#   powershell -File export-ventas-tango.ps1
$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)

$sql = @"
SELECT
  LTRIM(RTRIM(COD_CLIENT))              AS cod_client,
  LTRIM(RTRIM(ISNULL(COD_VENDED,'')))   AS cod_vended,
  CONVERT(varchar(10), FECHA_EMIS, 23)  AS fecha_emis,
  LTRIM(RTRIM(T_COMP))                  AS t_comp,
  LTRIM(RTRIM(ISNULL(N_COMP,'')))       AS n_comp,
  IMPORTE                               AS importe,
  ISNULL(IMPORTE_IV, 0)                 AS importe_iva,
  LTRIM(RTRIM(ISNULL(CAICAE, '')))      AS cae,
  CONVERT(varchar(10), CAICAE_VTO, 23)  AS cae_vto,
  LTRIM(RTRIM(ISNULL(PTO_VTA, '')))     AS pto_vta
FROM GVA12
WHERE T_COMP IN ('FAC','N/C','N/D')
  AND FECHA_EMIS IS NOT NULL
"@

function Get-Ventas($db, $empresa) {
  $cs = "Server=$TangoServer;Database=$db;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
  $conn = New-Object System.Data.SqlClient.SqlConnection $cs
  $rows = @()
  try {
    $conn.Open()
    $cmd = $conn.CreateCommand(); $cmd.CommandText = $sql; $cmd.CommandTimeout = 180
    $da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
    $ds = New-Object System.Data.DataSet
    [void]$da.Fill($ds)
    foreach ($r in $ds.Tables[0].Rows) {
      $imp = [decimal]$r.importe
      $iva = [decimal]$r.importe_iva
      $tc  = [string]$r.t_comp
      $rows += [ordered]@{
        empresa      = $empresa
        cod_client   = [string]$r.cod_client
        cod_vended   = [string]$r.cod_vended
        fecha_emis   = [string]$r.fecha_emis
        t_comp       = $tc
        n_comp       = [string]$r.n_comp
        importe      = [double]$imp
        importe_iva  = [double]$iva
        importe_neto = [double]($imp - $iva)
        signo        = if ($tc -eq 'N/C') { -1 } else { 1 }
        cae          = [string]$r.cae
        cae_vto      = if ($r.cae_vto -is [DBNull]) { $null } else { [string]$r.cae_vto }
        pto_vta      = [string]$r.pto_vta
      }
    }
  } finally { $conn.Close(); $conn.Dispose() }
  return ,$rows
}

$all = @()
$all += Get-Ventas "MARCAS_TECNOLOGIA_SRL" "marcas"
$all += Get-Ventas "TECNOCEL"              "tecnocel"

$out = Join-Path $PSScriptRoot "ventas.json"
$all | ConvertTo-Json -Depth 4 | Out-File -FilePath $out -Encoding utf8
Write-Output ("Exportadas {0} ventas a {1}" -f $all.Count, $out)
