# Local-only media server. Keep the server keys out of command-line arguments.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
try {
    $health = Invoke-RestMethod http://127.0.0.1:7880 -TimeoutSec 2
    if ($health -eq 'OK') { Write-Output 'LiveKit is already running.'; return }
} catch {}
$settings = php "$PSScriptRoot/scripts/local-media-settings.php" | ConvertFrom-Json
if (!$settings.key -or !$settings.secret -or $settings.url -ne 'ws://127.0.0.1:7880') { throw 'Check local LiveKit configuration.' }
# Laravel's REDIS_HOST value is not a LiveKit Redis address. A local single-node
# development server needs no Redis, so don't pass the inherited Laravel setting.
Remove-Item Env:REDIS_HOST -ErrorAction SilentlyContinue
$env:LIVEKIT_KEYS = "$($settings.key): $($settings.secret)"
try {
    $server = Start-Process -FilePath "$PSScriptRoot\storage\app\livekit\livekit-server.exe" -ArgumentList '--dev --bind 127.0.0.1 --node-ip 127.0.0.1 --udp-port 7882' -WindowStyle Hidden -PassThru -RedirectStandardError "$PSScriptRoot\storage\logs\livekit.log" -RedirectStandardOutput "$PSScriptRoot\storage\logs\livekit-output.log"
    Start-Sleep -Seconds 2
    if ($server.HasExited) { throw 'LiveKit failed to start. Check storage/logs/livekit.log.' }
    Invoke-RestMethod http://127.0.0.1:7880 -TimeoutSec 5
} finally {
    Remove-Item Env:LIVEKIT_KEYS
}
