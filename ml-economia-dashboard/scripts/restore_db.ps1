param(
  [Parameter(Mandatory = $true)]
  [string]$BackupFile
)

$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $projectRoot ".env"

if (-not (Test-Path $envFile)) {
  throw "No se encontro el archivo .env"
}
if (-not (Test-Path $BackupFile)) {
  throw "No se encontro el archivo de backup: $BackupFile"
}

$envMap = @{}
Get-Content $envFile | ForEach-Object {
  $line = $_.Trim()
  if ($line -eq "" -or $line.StartsWith("#")) { return }
  $idx = $line.IndexOf("=")
  if ($idx -lt 1) { return }
  $key = $line.Substring(0, $idx).Trim()
  $value = $line.Substring($idx + 1).Trim()
  $envMap[$key] = $value
}

$dbHost = $envMap["DB_HOST"]
$dbPort = $envMap["DB_PORT"]
$dbName = $envMap["DB_DATABASE"]
$dbUser = $envMap["DB_USERNAME"]
$dbPass = $envMap["DB_PASSWORD"]

if ([string]::IsNullOrWhiteSpace($dbHost) -or [string]::IsNullOrWhiteSpace($dbName) -or [string]::IsNullOrWhiteSpace($dbUser)) {
  throw "Faltan variables DB_HOST, DB_DATABASE o DB_USERNAME en .env"
}

Write-Host "Restaurando base de datos '$dbName' desde: $BackupFile"
Write-Host "Esto reemplazara datos existentes."

$arguments = @(
  "--host=$dbHost",
  "--port=$dbPort",
  "--user=$dbUser",
  $dbName
)

if (-not [string]::IsNullOrWhiteSpace($dbPass)) {
  $arguments = @("--password=$dbPass") + $arguments
}

$resolvedBackup = Resolve-Path $BackupFile
Get-Content -Raw $resolvedBackup | & mysql @arguments
if ($LASTEXITCODE -ne 0) {
  throw "Fallo la restauracion de la base de datos."
}

Write-Host "Restauracion completada."
