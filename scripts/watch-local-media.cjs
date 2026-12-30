const http = require('node:http');
const { spawn } = require('node:child_process');
const path = require('node:path');
const fs = require('node:fs');
const root = path.resolve(__dirname, '..');
const owner = Number(process.argv[2]);
let starting = false;
function ownerAlive() {
    try { process.kill(owner, 0); return true; } catch { return false; }
}
function check() {
    if (!ownerAlive()) { lock.close(); process.exit(0); }
    const req = http.get('http://127.0.0.1:7880', { timeout: 2000 }, res => {
        res.resume();
        if (res.statusCode !== 200) start();
    });
    req.on('timeout', () => req.destroy());
    req.on('error', start);
}
function start() {
    if (starting) return;
    starting = true;
    const log = fs.openSync(path.join(root, 'storage/logs/media-watch.log'), 'a');
    const child = spawn('powershell.exe', ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', path.join(root, 'start-livekit.ps1')],
        { cwd: root, windowsHide: true, stdio: ['ignore', log, log] });
    fs.closeSync(log);
    child.on('error', () => { starting = false; });
    child.on('exit', () => { starting = false; });
}
// A single watcher per machine prevents duplicate media processes.
const lock = http.createServer((_, response) => { response.writeHead(200); response.end('watching'); });
lock.on('error', () => process.exit(0));
lock.listen(17880, '127.0.0.1', () => {
    check();
    setInterval(check, 10000);
});
