<?php
/**
 * api/status.php — Server status & RCON commands
 * Returns JSON. Requires ssh2 + sockets PHP extensions.
 */
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$action   = $_GET['action'] ?? 'all';
$serverId = $_GET['server'] ?? null;

// ── RCON mini-client ──────────────────────────────────────────────
class RCON {
    private $socket;
    private int $reqId = 1;

    public function connect(string $host, int $port, string $password, int $timeout = 3): bool {
        $this->socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if (!$this->socket) return false;
        stream_set_timeout($this->socket, $timeout);
        return $this->send(3, $password) !== false;
    }

    public function command(string $cmd): string {
        $resp = $this->send(2, $cmd);
        return $resp ?? '';
    }

    private function send(int $type, string $payload): ?string {
        $id  = $this->reqId++;
        $len = strlen($payload) + 10;
        $pkt = pack('VVV', $len, $id, $type) . $payload . "\x00\x00";
        fwrite($this->socket, $pkt);
        $header = fread($this->socket, 12);
        if (strlen($header) < 12) return null;
        [, , $respId, $respType] = array_values(unpack('V1len/V1id/V1type', $header));
        $body = fread($this->socket, $respId + 2);
        return rtrim($body, "\x00");
    }

    public function close(): void { if ($this->socket) fclose($this->socket); }
}

// ── SSH helpers ───────────────────────────────────────────────────
function ssh_exec(array $server, string $cmd): string {
    if (!function_exists('ssh2_connect')) return 'ssh2 extension not installed';
    $conn = @ssh2_connect($server['host'], $server['ssh']['port']);
    if (!$conn) return 'SSH connection failed';
    if (!@ssh2_auth_pubkey_file($conn, $server['ssh']['user'],
            $server['ssh']['key'] . '.pub', $server['ssh']['key'])) {
        return 'SSH auth failed';
    }
    $stream = ssh2_exec($conn, $cmd);
    stream_set_blocking($stream, true);
    return trim(stream_get_contents($stream));
}

function server_metrics(array $server): array {
    $cpu = ssh_exec($server, "top -bn1 | grep 'Cpu(s)' | awk '{print $2+$4}'");
    $mem = ssh_exec($server, "free -m | awk '/^Mem:/{printf \"%d/%d\", $3, $2}'");
    $disk = ssh_exec($server, "df -h " . escapeshellarg($server['dir']) . " | awk 'NR==2{print $5}'");
    return ['cpu' => (float)$cpu, 'mem' => $mem, 'disk' => $disk];
}

// ── Actions ───────────────────────────────────────────────────────
function status_all(): array {
    global $SERVERS;
    $result = [];
    foreach ($SERVERS as $id => $srv) {
        $rcon = new RCON();
        $online = $rcon->connect($srv['host'], $srv['rcon']['port'], $srv['rcon']['password']);
        $players = [];
        $tps = 0;
        if ($online) {
            $listRaw = $rcon->command('list');
            preg_match('/(\d+)\/(\d+)/', $listRaw, $m);
            $tpsRaw  = $rcon->command('tps');
            preg_match('/([\d.]+)/', $tpsRaw, $tm);
            $tps = isset($tm[1]) ? (float)$tm[1] : 20.0;
            $rcon->close();
        }
        $result[$id] = [
            'id'      => $id,
            'label'   => $srv['label'],
            'type'    => $srv['type'],
            'color'   => $srv['color'],
            'host'    => $srv['host'],
            'port'    => $srv['mc_port'],
            'online'  => $online,
            'players' => isset($m[1]) ? (int)$m[1] : 0,
            'max'     => isset($m[2]) ? (int)$m[2] : 0,
            'tps'     => $tps,
        ];
    }
    return $result;
}

function rcon_command(string $serverId, string $cmd): array {
    $srv = get_server($serverId);
    if (!$srv) return ['error' => 'Server not found'];
    $rcon = new RCON();
    if (!$rcon->connect($srv['host'], $srv['rcon']['port'], $srv['rcon']['password'])) {
        return ['error' => 'RCON connection failed'];
    }
    $out = $rcon->command($cmd);
    $rcon->close();
    return ['output' => $out];
}

switch ($action) {
    case 'all':
        echo json_encode(status_all());
        break;
    case 'rcon':
        $cmd = $_POST['cmd'] ?? ($_GET['cmd'] ?? '');
        echo json_encode(rcon_command($serverId, $cmd));
        break;
    case 'metrics':
        $srv = get_server($serverId);
        echo json_encode($srv ? server_metrics($srv) : ['error' => 'Not found']);
        break;
    case 'power':
        $op  = $_POST['op'] ?? 'status';
        $srv = get_server($serverId);
        if (!$srv) { echo json_encode(['error' => 'Not found']); break; }
        $cmds = ['start' => 'systemctl start mc-' . $serverId,
                 'stop'  => 'systemctl stop mc-' . $serverId,
                 'restart' => 'systemctl restart mc-' . $serverId];
        $out = isset($cmds[$op]) ? ssh_exec($srv, $cmds[$op]) : 'unknown op';
        echo json_encode(['result' => $out]);
        break;
    default:
        echo json_encode(['error' => 'Unknown action']);
}
