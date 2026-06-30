# Exporta los PDF reales de las facturas de Marcas (GVA12DE_PDF) al storage de la
# web. El ARCHIVO_BINARIO es un ZIP **con compresión LZMA** (método 14) que .NET
# no soporta → se usa 7-Zip para extraer el PDF y guardarlo como {N_COMP}.pdf.
# Job de LECTURA (solo facturas con PDF, desde mar-2026). Solo lectura de Tango.
# Uso:  powershell -File export-facturas-pdf-tango.ps1
$ErrorActionPreference = "Stop"

$sevenZip = "C:\Program Files\7-Zip\7z.exe"
if (-not (Test-Path $sevenZip)) { throw "No se encontró 7-Zip en $sevenZip" }

. (Join-Path $PSScriptRoot "tango-conexion.ps1")   # $TangoServer / $TangoUser / $TangoPass (gitignored)
$cs = "Server=$TangoServer;Database=MARCAS_TECNOLOGIA_SRL;User Id=$TangoUser;Password=$TangoPass;TrustServerCertificate=True;Encrypt=False;Connect Timeout=20"

$destino = Join-Path $PSScriptRoot "..\..\..\storage\app\facturas\marcas"
if (-not (Test-Path $destino)) { New-Item -ItemType Directory -Path $destino -Force | Out-Null }
$destino = (Resolve-Path $destino).Path

$work = Join-Path $env:TEMP ("tango_pdf_" + [guid]::NewGuid().ToString("N"))
New-Item -ItemType Directory -Path $work -Force | Out-Null

$conn = New-Object System.Data.SqlClient.SqlConnection $cs
$guardados = 0
try {
  $conn.Open()
  $cmd = $conn.CreateCommand()
  $cmd.CommandText = "SELECT LTRIM(RTRIM(N_COMP)) AS n_comp, ARCHIVO_BINARIO FROM GVA12DE_PDF WHERE ARCHIVO_BINARIO IS NOT NULL"
  $cmd.CommandTimeout = 180
  $reader = $cmd.ExecuteReader()
  while ($reader.Read()) {
    $ncomp = [string]$reader["n_comp"]
    if ([string]::IsNullOrWhiteSpace($ncomp)) { continue }
    $bytes = [byte[]]$reader["ARCHIVO_BINARIO"]

    $zipPath = Join-Path $work "blob.zip"
    [System.IO.File]::WriteAllBytes($zipPath, $bytes)
    $extractDir = Join-Path $work "out"
    if (Test-Path $extractDir) { Remove-Item $extractDir -Recurse -Force }
    New-Item -ItemType Directory -Path $extractDir -Force | Out-Null

    # 7-Zip extrae el/los PDF (plano) al directorio temporal.
    & $sevenZip e -y "-o$extractDir" $zipPath "*.pdf" > $null 2>&1

    $pdf = Get-ChildItem (Join-Path $extractDir "*.pdf") -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($pdf -and $pdf.Length -gt 0) {
      Copy-Item $pdf.FullName (Join-Path $destino ($ncomp + ".pdf")) -Force
      $guardados++
    } else {
      Write-Warning "Sin PDF extraíble para $ncomp"
    }
  }
  $reader.Close()
  Write-Output ("Guardados {0} PDF de factura en {1}" -f $guardados, $destino)
} finally {
  $conn.Close(); $conn.Dispose()
  Remove-Item $work -Recurse -Force -ErrorAction SilentlyContinue
}
