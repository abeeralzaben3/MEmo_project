# Local-only media server. Keep the server keys out of command-line arguments.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$settings = php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo json_encode(config("memo.livekit"));' | ConvertFrom-Json
if (!$settings.key -or !$settings.secret -or $settings.url -ne 'ws://127.0.0.1:7880') { throw 'Check local LiveKit configuration.' }
$env:LIVEKIT_KEYS = "$($settings.key): $($settings.secret)"
try {
    $server = Start-Process -FilePath "$PSScriptRoot\storage\app\livekit\livekit-server.exe" -ArgumentList '--bind 127.0.0.1 --node-ip 127.0.0.1 --udp-port 7882' -WindowStyle Hidden -PassThru -RedirectStandardError "$PSScriptRoot\storage\logs\livekit.log"
    Start-Sleep -Seconds 2
    if ($server.HasExited) { throw 'LiveKit failed to start. Check storage/logs/livekit.log.' }
    Invoke-RestMethod http://127.0.0.1:7880 -TimeoutSec 5
} finally {
    Remove-Item Env:LIVEKIT_KEYS
}
