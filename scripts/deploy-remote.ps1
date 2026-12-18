param(
    [switch]$Seed,
    [string]$Db = ""
)

$ErrorActionPreference = "Stop"
$key = Join-Path $env:USERPROFILE ".ssh\tcf_vps_ed25519"
$hostName = "root@66.29.135.120"
$remoteArgs = @()

if ($Db) {
    $dumpPath = (Resolve-Path -LiteralPath $Db).Path
    & scp -i $key -o BatchMode=yes $dumpPath "${hostName}:/opt/reussir-tcf-tef-canada/incoming/local.sql"
    if ($LASTEXITCODE -ne 0) { throw "Database dump upload failed." }
    $remoteArgs += "--db"
    $remoteArgs += "incoming/local.sql"
}
if ($Seed) { $remoteArgs += "--seed" }

$remote = "/opt/reussir-tcf-tef-canada/deploy.sh"
if ($remoteArgs.Count -gt 0) { $remote += " " + ($remoteArgs -join " ") }

& ssh -i $key -o BatchMode=yes $hostName $remote
exit $LASTEXITCODE
