# Registra la tarea de Windows que mantiene la web SIEMPRE arriba (corre servidor-web.ps1
# al iniciar sesión, oculto, y se reinicia sola). Así la web no depende de ninguna ventana
# abierta. Correr UNA vez. Para sacarla: Unregister-ScheduledTask -TaskName "Tecnocel - Servidor web" -Confirm:$false

$raiz = $PSScriptRoot
$accion = New-ScheduledTaskAction -Execute "powershell.exe" `
    -Argument "-WindowStyle Hidden -ExecutionPolicy Bypass -NonInteractive -File `"$raiz\servidor-web.ps1`"" `
    -WorkingDirectory $raiz
$trigger = New-ScheduledTaskTrigger -AtLogOn
$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries `
    -ExecutionTimeLimit (New-TimeSpan -Seconds 0) -RestartCount 99 -RestartInterval (New-TimeSpan -Minutes 1) `
    -MultipleInstances IgnoreNew

Register-ScheduledTask -TaskName "Tecnocel - Servidor web" -Action $accion -Trigger $trigger -Settings $settings `
    -Description "Mantiene la web Tecnocel arriba en 8080 (DuckDNS) hasta el deploy al VPS." -Force | Out-Null

Write-Host "Tarea 'Tecnocel - Servidor web' registrada (arranca al iniciar sesion, se reinicia sola)."
