<?php
/**
 * api/terminal.php — Persistent SSH terminal via session-based polling.
 *
 * How it works:
 *   POST action=connect  → opens SSH shell, stores session handle ID
 *   POST action=input    → sends keystrokes to the shell
 *   GET  action=output   → returns buffered output (poll every ~200ms)
 *   POST action=disconnect
 *
 * Requires: php-ssh2 extension  (pecl install ssh2)
 */
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
session_start();

$action   = $_POST['action'] ?? $_GET['action'] ?? '';
$serverId = $_POST['server'] ?? $_GET['server'] ?? '';

// ── Session key ───────────────────────────────────────────────────
function sess_key(string $sid): string { return 'terminal_' . $sid; }

// ── Connect ───────────────────────────────────────────────────────
function terminal_connect(string $serverId): array {
    $srv = get_server($serverId);
    if (!$srv) return ['error' => 'Server not found'];
    if (!function_exists('ssh2_connect')) return ['error' => 'php-ssh2 not installed. Run: pecl install ssh2'];

    $conn = @ssh2_connect($srv['host'], $srv['ssh']['port']);
    if (!$conn) return ['error' => "Cannot reach {$srv['host']}:{$srv['ssh']['port']}"];

    $authed = @ssh2_auth_pubkey_file(
        $conn,
        $srv['ssh']['user'],
        $srv['ssh']['key'] . '.pub',
        $srv['ssh']['key']
    );
    // Fallback: password auth if key fails (add password to config if needed)
    if (!$authed && isset($srv['ssh']['password'])) {
        $authed = @ssh2_auth_password($conn, $srv['ssh']['user'], $srv['ssh']['password']);
    }
    if (!$authed) return ['error' => 'SSH authentication failed'];

    $shell = ssh2_shell($conn, 'xterm', [], 220, 50, SSH2_TERM_UNIT_CHARS);
    if (!$shell) return ['error' => 'Could not open shell'];

    stream_set_blocking($shell, false);

    // Store in a temp file keyed to this session (resources can't be serialised)
    $token = bin2hex(random_bytes(8));
    $tmpDir = sys_get_temp_dir() . '/mc_panel';
    @mkdir($tmpDir, 0700, true);
    $pidFile = "$tmpDir/{$token}.pid";

    // We can't store the SSH resource across requests; instead we use a persistent
    // background process approach: open an ssh subprocess and use named pipes.
    $keyPath = $srv['ssh']['key'];
    $user    = $srv['ssh']['user'];
    $host    = $srv['host'];
    $port    = $srv['ssh']['port'];
    $dir     = $srv['dir'];

    $inPipe  = "$tmpDir/{$token}.in";
    $outPipe = "$tmpDir/{$token}.out";
    posix_mkfifo($inPipe, 0600);

    $sshCmd = "ssh -i " . escapeshellarg($keyPath)
            . " -p $port"
            . " -o StrictHostKeyChecking=no"
            . " -o BatchMode=yes"
            . " {$user}@{$host}"
            . " 'cd " . escapeshellarg($dir) . " && exec bash --login'"
            . " < " . escapeshellarg($inPipe)
            . " > " . escapeshellarg($outPipe)
            . " 2>&1 & echo $!";

    $pid = trim(shell_exec($sshCmd));
    file_put_contents($pidFile, $pid);

    $_SESSION[sess_key($serverId)] = [
        'token'   => $token,
        'pid'     => (int)$pid,
        'inPipe'  => $inPipe,
        'outPipe' => $outPipe,
        'offset'  => 0,
    ];

    return ['ok' => true, 'token' => $token];
}

// ── Send input ────────────────────────────────────────────────────
function terminal_input(string $serverId, string $input): array {
    $key  = sess_key($serverId);
    $sess = $_SESSION[$key] ?? null;
    if (!$sess) return ['error' => 'No active terminal for this server'];

    file_put_contents($sess['inPipe'], $input);
    return ['ok' => true];
}

// ── Read output ───────────────────────────────────────────────────
function terminal_output(string $serverId): array {
    $key  = sess_key($serverId);
    $sess = $_SESSION[$key] ?? null;
    if (!$sess) return ['output' => '', 'connected' => false];

    $outPipe = $sess['outPipe'];
    if (!file_exists($outPipe)) return ['output' => '', 'connected' => false];

    $content = @file_get_contents($outPipe);
    $new = substr($content, $sess['offset']);
    $_SESSION[$key]['offset'] = strlen($content);

    return ['output' => $new, 'connected' => true];
}

// ── Disconnect ────────────────────────────────────────────────────
function terminal_disconnect(string $serverId): array {
    $key  = sess_key($serverId);
    $sess = $_SESSION[$key] ?? null;
    if ($sess) {
        @posix_kill($sess['pid'], SIGTERM);
        @unlink($sess['inPipe']);
        @unlink($sess['outPipe']);
        unset($_SESSION[$key]);
    }
    return ['ok' => true];
}

// ── Router ────────────────────────────────────────────────────────
switch ($action) {
    case 'connect':    echo json_encode(terminal_connect($serverId)); break;
    case 'input':      echo json_encode(terminal_input($serverId, $_POST['data'] ?? '')); break;
    case 'output':     echo json_encode(terminal_output($serverId)); break;
    case 'disconnect': echo json_encode(terminal_disconnect($serverId)); break;
    default:           echo json_encode(['error' => 'Unknown action']);
}
