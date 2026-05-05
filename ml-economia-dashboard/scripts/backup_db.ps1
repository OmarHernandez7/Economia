param(
  [string]$OutputDir = "storage/backups"
)

$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $projectRoot ".env"

if (-not (Test-Path $envFile)) {
  throw "No se encontro el archivo .env"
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

$backupDir = Join-Path $projectRoot $OutputDir
if (-not (Test-Path $backupDir)) {
  New-Item -ItemType Directory -Path $backupDir | Out-Null
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$backupFile = Join-Path $backupDir "${dbName}_${timestamp}.sql"

$arguments = @(
  "--host=$dbHost",
  "--port=$dbPort",
  "--user=$dbUser",
  "--result-file=$backupFile",
  "--single-transaction",
  "--routines",
  "--triggers",
  $dbName
)

if (-not [string]::IsNullOrWhiteSpace($dbPass)) {
  $arguments = @("--password=$dbPass") + $arguments
}

& mysqldump @arguments
if ($LASTEXITCODE -ne 0) {
  throw "Fallo la exportacion de la base de datos."
}

Write-Host "Backup creado: $backupFile"
