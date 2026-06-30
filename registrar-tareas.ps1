# Registra las TAREAS PROGRAMADAS de Windows del AGENTE Tecnocel (esta PC = LAN),
# para que la integración con Tango/VPS corra sola.
#
# ARQUITECTURA DE PRODUCCIÓN (web en el VPS, esta PC = agente):
#   - El agente EMPUJA los datos de Tango al VPS (agente-sync.ps1 -> https://tecnocel.com.ar).
#   - El agente SUBE los pedidos marcados del VPS a Tango (tango:subir-pendientes, lee AGENTE_WEB_URL del .env).
#   - El reajuste de precio (pedidos:reajustar-dolar) y el backup diario de la BD corren EN EL VPS (cron), NO acá.
#
# Registra 3 tareas:
#   1. Sync de lectura LIVIANO (stock/precios/clientes/ventas) -> VPS, cada 30 min
#   2. Sync de lectura COMPLETO (incluye renglones, pesado)    -> VPS, todos los días 03:00
#   3. Subir pedidos marcados a Tango                          -> cada 5 min
#
# REQUISITO: que esta PC resuelva tecnocel.com.ar al VPS (187.77.237.86). Si el DNS local
# todavía no propagó, agregar al hosts (como admin):
#   187.77.237.86 tecnocel.com.ar www.tecnocel.com.ar
#
# Uso (en una consola PowerShell COMO ADMINISTRADOR):
#   powershell -ExecutionPolicy Bypass -File registrar-tareas.ps1
#
# Para verlas/borrarlas: taskschd.msc, tareas "Tecnocel - ...".

$raiz = $PSScriptRoot
$php  = "C:\xampp\php\php.exe"
$ps   = "powershell.exe"

# Limpiar tareas obsoletas (ahora corren EN EL VPS o ya no aplican con la web en el VPS).
foreach ($obsoleta in @("Tecnocel - Backup BD", "Tecnocel - Backup fotos", "Tecnocel - Reajuste de precio por dolar")) {
  Unregister-ScheduledTask -TaskName $obsoleta -Confirm:$false -ErrorAction SilentlyContinue
}

function Registrar($nombre, $accion, $trigger) {
  Register-ScheduledTask -TaskName $nombre -Action $accion -Trigger $trigger `
    -Settings (New-ScheduledTaskSettingsSet -StartWhenAvailable -DontStopOnIdleEnd -ExecutionTimeLimit (New-TimeSpan -Hours 2)) `
    -Description "Integración Tecnocel <-> Tango (agente -> VPS)" -Force | Out-Null
  Write-Host "  registrada: $nombre"
}

# Repetición "cada N minutos, para siempre".
function CadaMinutos($min) {
  $t = New-ScheduledTaskTrigger -Once -At (Get-Date)
  $t.Repetition = (New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes $min) -RepetitionDuration (New-TimeSpan -Days 3650)).Repetition
  return $t
}

Write-Host "Registrando tareas del agente (raíz: $raiz)…"

# 1) Lectura liviana al VPS cada 30 min
Registrar "Tecnocel - Sync lectura (liviano)" `
  (New-ScheduledTaskAction -Execute $ps -Argument "-ExecutionPolicy Bypass -NonInteractive -File `"$raiz\agente-sync.ps1`" -Liviano" -WorkingDirectory $raiz) `
  (CadaMinutos 30)

# 2) Lectura completa al VPS, una vez al día a las 03:00 (incluye renglones, pesado)
Registrar "Tecnocel - Sync lectura (completo)" `
  (New-ScheduledTaskAction -Execute $ps -Argument "-ExecutionPolicy Bypass -NonInteractive -File `"$raiz\agente-sync.ps1`"" -WorkingDirectory $raiz) `
  (New-ScheduledTaskTrigger -Daily -At 3am)

# 3) Subir pedidos marcados a Tango cada 5 min (tango:subir-pendientes lee el VPS por AGENTE_WEB_URL del .env).
Registrar "Tecnocel - Subir pedidos a Tango" `
  (New-ScheduledTaskAction -Execute $php -Argument "artisan tango:subir-pendientes" -WorkingDirectory $raiz) `
  (CadaMinutos 5)

Write-Host ""
Write-Host "Listo. El agente corre solo mientras la PC esté encendida."
Write-Host "OJO: el reajuste de precio y el backup diario de la BD ahora corren EN EL VPS (cron)."
Write-Host "Logs: storage\logs\agente-sync.log . Para sacarlas: taskschd.msc ('Tecnocel - ...')."
