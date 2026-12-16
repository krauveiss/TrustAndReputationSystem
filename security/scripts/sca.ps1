Set-StrictMode -Version Latest
$ErrorActionPreference = "Continue"

$root = Resolve-Path (Join-Path $PSScriptRoot "..\..")
$reports = Join-Path $root "security\reports"
New-Item -ItemType Directory -Force -Path $reports | Out-Null
Set-Location $root

$composerReport = "security\reports\composer-audit.json"
$composerLog = "security\reports\composer-audit.log"
$npmReport = "security\reports\npm-audit.json"
$npmLog = "security\reports\npm-audit.log"

composer audit --locked --format=json > $composerReport 2> $composerLog
$composerExit = $LASTEXITCODE

if ((-not (Test-Path $composerReport)) -or ((Get-Item $composerReport).Length -eq 0)) {
    $composerError = if (Test-Path $composerLog) { Get-Content -Raw $composerLog } else { "No Composer output" }
    @{
        status = "failed"
        tool = "composer audit"
        command = "composer audit --locked --format=json"
        exitCode = $composerExit
        error = $composerError
    } | ConvertTo-Json -Depth 4 | Out-File -Encoding utf8 $composerReport
}

if (Test-Path "package.json") {
    npm install
    npm audit --json > $npmReport 2> $npmLog
    $npmExit = $LASTEXITCODE

    if ((-not (Test-Path $npmReport)) -or ((Get-Item $npmReport).Length -eq 0)) {
        $npmError = if (Test-Path $npmLog) { Get-Content -Raw $npmLog } else { "No npm output" }
        @{
            status = "failed"
            tool = "npm audit"
            command = "npm audit --json"
            exitCode = $npmExit
            error = $npmError
        } | ConvertTo-Json -Depth 4 | Out-File -Encoding utf8 $npmReport
    }
} else {
    "{}" | Out-File -Encoding utf8 $npmReport
    $npmExit = 0
}

Write-Host "SCA reports generated:"
Write-Host "security/reports/composer-audit.json"
Write-Host "security/reports/npm-audit.json"
Write-Host "security/reports/composer-audit.log"
Write-Host "security/reports/npm-audit.log"

if ($composerExit -ne 0 -or $npmExit -ne 0) {
    Write-Host "Audit found vulnerabilities or warnings. Reports were still generated."
}
