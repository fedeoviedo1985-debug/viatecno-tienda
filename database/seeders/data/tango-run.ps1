# Puente de lectura/escritura a Tango para la web (Fase F · Pieza 5).
# Lo invoca App\Support\Tango\TangoBridge. Credenciales desde tango-conexion.ps1
# (gitignored, dot-source). El SQL llega por archivo (-SqlFile) para evitar problemas
# de escaping. Devuelve SIEMPRE JSON por stdout.
#   -Mode read : corre el SELECT y devuelve {ok:true, rows:[...]}
#   -Mode exec : corre el batch dentro de UNA transacción y devuelve {ok:true, affected:N}
#                (si algo falla, ROLLBACK y {ok:false, error:"..."}).
param(
  [Parameter(Mandatory = $true)][string]$Database,
  [Parameter(Mandatory = $true)][string]$SqlFile,
  [ValidateSet('read', 'exec')][string]$Mode = 'read'
)
$ErrorActionPreference = "Stop"
try {
  . (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass
  $cs = "Server=$TangoServer;Database=$Database;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"
  $sql = Get-Content -Path $SqlFile -Raw -Encoding UTF8

  $conn = New-Object System.Data.SqlClient.SqlConnection $cs
  $conn.Open()

  if ($Mode -eq 'read') {
    $cmd = $conn.CreateCommand(); $cmd.CommandText = $sql; $cmd.CommandTimeout = 60
    $da = New-Object System.Data.SqlClient.SqlDataAdapter $cmd
    $ds = New-Object System.Data.DataSet
    [void]$da.Fill($ds)
    $rows = @()
    if ($ds.Tables.Count -gt 0) {
      foreach ($row in $ds.Tables[0].Rows) {
        $o = [ordered]@{}
        foreach ($col in $ds.Tables[0].Columns) {
          $v = $row[$col.ColumnName]
          $o[$col.ColumnName] = if ($v -is [System.DBNull]) { $null } else { $v }
        }
        $rows += $o
      }
    }
    (@{ ok = $true; rows = $rows } | ConvertTo-Json -Depth 6 -Compress)
  }
  else {
    $tx = $conn.BeginTransaction()
    try {
      $cmd = $conn.CreateCommand(); $cmd.Transaction = $tx; $cmd.CommandText = $sql; $cmd.CommandTimeout = 60
      $affected = $cmd.ExecuteNonQuery()
      $tx.Commit()
      (@{ ok = $true; affected = $affected } | ConvertTo-Json -Compress)
    }
    catch {
      try { $tx.Rollback() } catch {}
      (@{ ok = $false; error = ("EXEC: " + $_.Exception.Message) } | ConvertTo-Json -Compress)
    }
  }
}
catch {
  (@{ ok = $false; error = $_.Exception.Message } | ConvertTo-Json -Compress)
}
finally {
  if ($conn) { $conn.Close(); $conn.Dispose() }
}
