# Extrae el catalogo del GENERADOR DE PEDIDOS (Excel) a JSON para el seeder.
# Columnas (fila 7 = encabezados): A=flag stock, B=Rubro, C=Art(codigo), D=Cant,
#   E=Descripcion, F=$ (pesos), G=U$D, H=U$D (las dos USD viejas: contado/cheque).
# Toma filas con codigo en col C y un USD valido. Solo lectura.
$ErrorActionPreference = "Stop"
$src = "C:\Users\Tecno\Desktop\Tango\PEDIDOS TECNOCEL.xlsx"
$out = Join-Path $PSScriptRoot "generador.json"

$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false; $excel.DisplayAlerts = $false
try {
    $wb = $excel.Workbooks.Open($src, 0, $true)
    $ws = $wb.Worksheets.Item(1)
    $ur = $ws.UsedRange
    $rows = $ur.Rows.Count
    $vals = $ur.Value2   # array 2D [1..rows, 1..cols]

    $items = New-Object System.Collections.ArrayList
    for ($r = 8; $r -le $rows; $r++) {
        $cod = $vals[$r, 3]
        if ($null -eq $cod) { continue }
        $cod = ("$cod").Trim()
        if ($cod -eq "" -or $cod -eq "Art") { continue }

        # Value2 ya devuelve los numeros como [double] reales (sin formato regional).
        # Castear directo evita el bug de cultura (1,32 -> 132). Solo numeros validos.
        $usd = $vals[$r, 7]; if ($null -eq $usd) { $usd = $vals[$r, 8] }
        if ($usd -isnot [double] -and $usd -isnot [int]) { continue }
        $usdNum = [double]$usd
        if ($usdNum -le 0) { continue }

        $flag = "$($vals[$r,1])".Trim()
        $rubro = "$($vals[$r,2])".Trim()
        $desc = "$($vals[$r,5])".Trim()
        $pesos = $vals[$r, 6]
        $pesosNum = if ($pesos -is [double] -or $pesos -is [int]) { [double]$pesos } else { 0.0 }

        [void]$items.Add([ordered]@{
            flag      = $flag
            rubro     = $rubro
            codigo    = $cod
            descripcion = $desc
            usd       = [math]::Round($usdNum, 4)
            pesos_excel = [math]::Round($pesosNum, 2)
            fila      = $r
        })
    }
    $wb.Close($false)

    $items | ConvertTo-Json -Depth 4 | Out-File -FilePath $out -Encoding utf8
    Write-Output ("Extraidos {0} productos a {1}" -f $items.Count, $out)
    Write-Output ("Rubros distintos: {0}" -f (($items | ForEach-Object { $_.rubro } | Sort-Object -Unique).Count))
    Write-Output ("Codigos distintos: {0}" -f (($items | ForEach-Object { $_.codigo } | Sort-Object -Unique).Count))
} finally {
    $excel.Quit()
    [System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
}
