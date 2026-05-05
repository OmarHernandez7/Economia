param(
  [string]$HostAddress = "127.0.0.1",
  [int]$Port = 8000
)

Write-Host "Servidor persistente iniciado en http://$HostAddress`:$Port"
Write-Host "Presiona Ctrl + C para detenerlo manualmente."

while ($true) {
  php -S "$HostAddress`:$Port" -t public public/router.php

  Write-Host ""
  Write-Host "El servidor se detuvo o fallo. Reiniciando en 2 segundos..."
  Start-Sleep -Seconds 2
}
