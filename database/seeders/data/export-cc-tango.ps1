# Exporta los MOVIMIENTOS DE CUENTA CORRIENTE de Tango (GVA12: FAC/REC/N/C/N/D) a
# JSON. Job de LECTURA. Lee de MARCAS y TECNOCEL; excluye anulados (ESTADO='ANU')
# y CONTADO (ESTADO='***', se paga en el acto y NO genera cuenta corriente).
# FAC/N/D = Debe (signo +1); REC/N/C = Haber (signo -1). Uso:
#   powershell -File export-cc-tango.ps1
$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)

$sql = @"
SELECT
  LTRIM(RTRIM(COD_CLIENT))              AS cod_client,
  LTRIM(RTRIM(ISNULL(COD_VENDED,'')))   AS cod_vended,
  CONVERT(varchar(10), FECHA_EMIS, 23)  AS fecha_emis,
  LTRIM(RTRIM(T_COMP))                  AS t_comp,
  LTRIM(RTRIM(ISNULL(N_COMP,'')))       AS n_comp,
  LTRIM(RTRIM(ISNULL(ESTADO,'')))       AS estado,
  LTRIM(RTRIM(ISNULL(LEYENDA_1,'')))    AS leyenda,
  IMPORTE                               AS importe,
  COTIZ                                 AS cotiz
FROM GVA12
WHERE T_COMP IN ('FAC','REC','N/C','N/D')
  AND FECHA_EMIS IS NOT NULL
  AND ISNULL(ESTADO,'') <> 'ANU'
  AND ISNULL(ESTADO,'') <> '***'
"@

function Get-CC($db, $empresa) {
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
      $tc = [string]$r.t_comp
      $rows += [ordered]@{
        empresa    = $empresa
        cod_client = [string]$r.cod_client
        cod_vended = [string]$r.cod_vended
        fecha_emis = [string]$r.fecha_emis
        t_comp     = $tc
        n_comp     = [string]$r.n_comp
        estado     = [string]$r.estado
        leyenda    = [string]$r.leyenda
        importe    = [double]$r.importe
        cotiz      = if ($r.cotiz -is [DBNull]) { 0.0 } else { [double]$r.cotiz }
        signo      = if ($tc -eq 'REC' -or $tc -eq 'N/C') { -1 } else { 1 }
      }
    }
  } finally { $conn.Close(); $conn.Dispose() }
  return ,$rows
}

$all = @()
$all += Get-CC "MARCAS_TECNOLOGIA_SRL" "marcas"
$all += Get-CC "TECNOCEL"              "tecnocel"

$out = Join-Path $PSScriptRoot "cc_movimientos.json"
$all | ConvertTo-Json -Depth 4 | Out-File -FilePath $out -Encoding utf8
Write-Output ("Exportados {0} movimientos de CC a {1}" -f $all.Count, $out)
