<?php
/**
 * api/files.php — SFTP-based file manager
 *
 * GET  action=list   &server=X&path=/some/dir   → directory listing
 * GET  action=read   &server=X&path=/file.txt   → file contents
 * POST action=write  &server=X&path=/file.txt   body: content=...   → save file
 * POST action=delete &server=X&path=/file.txt
 * POST action=mkdir  &server=X&path=/new/dir
 * GET  action=download &server=X&path=/file.txt  → stream file
 */
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$action   = $_GET['action'] ?? $_POST['action'] ?? 'list';
$serverId = $_GET['server'] ?? $_POST['server'] ?? '';
$path     = $_GET['path']   ?? $_POST['path']   ?? '/';

$srv = get_server($serverId);
if (!$srv) { echo json_encode(['error' => 'Server not found']); exit; }

// ── SFTP connection ───────────────────────────────────────────────
function sftp_connect(array $srv) {
    if (!function_exists('ssh2_connect'))
        return ['error' => 'php-ssh2 not installed'];
    $conn = @ssh2_connect($srv['host'], $srv['ssh']['port']);
    if (!$conn) return ['error' => 'SSH connect failed'];
    $authed = @ssh2_auth_pubkey_file($conn, $srv['ssh']['user'],
        $srv['ssh']['key'] . '.pub', $srv['ssh']['key']);
    if (!$authed && isset($srv['ssh']['password']))
        $authed = @ssh2_auth_password($conn, $srv['ssh']['user'], $srv['ssh']['password']);
    if (!$authed) return ['error' => 'SSH auth failed'];
    $sftp = @ssh2_sftp($conn);
    if (!$sftp) return ['error' => 'SFTP init failed'];
    return ['conn' => $conn, 'sftp' => $sftp];
}

// ── List directory ────────────────────────────────────────────────
function files_list(array $srv, string $path): array {
    $r = sftp_connect($srv);
    if (isset($r['error'])) return $r;
    $sftp = $r['sftp'];
    $handle = @opendir("ssh2.sftp://{$sftp}{$path}");
    if (!$handle) return ['error' => "Cannot open $path"];
    $items = [];
    while (($entry = readdir($handle)) !== false) {
        if ($entry === '.' || $entry === '..') continue;
        $full = rtrim($path, '/') . '/' . $entry;
        $stat = @ssh2_sftp_stat($sftp, $full);
        $isDir = isset($stat['mode']) && ($stat['mode'] & 040000);
        $items[] = [
            'name'     => $entry,
            'path'     => $full,
            'type'     => $isDir ? 'dir' : 'file',
            'size'     => $stat['size'] ?? 0,
            'modified' => $stat['mtime'] ?? 0,
        ];
    }
    closedir($handle);
    usort($items, fn($a,$b) => ($a['type'] === $b['type']) ? strcmp($a['name'], $b['name'])
                                                            : ($a['type'] === 'dir' ? -1 : 1));
    return ['path' => $path, 'items' => $items];
}

// ── Read file ─────────────────────────────────────────────────────
function files_read(array $srv, string $path): array {
    $r = sftp_connect($srv);
    if (isset($r['error'])) return $r;
    $content = @file_get_contents("ssh2.sftp://{$r['sftp']}{$path}");
    if ($content === false) return ['error' => 'Cannot read file'];
    if (strlen($content) > 512 * 1024)
        return ['error' => 'File too large (>512KB) to edit in browser'];
    return ['path' => $path, 'content' => $content, 'size' => strlen($content)];
}

// ── Write file ────────────────────────────────────────────────────
function files_write(array $srv, string $path, string $content): array {
    $r = sftp_connect($srv);
    if (isset($r['error'])) return $r;
    $bytes = @file_put_contents("ssh2.sftp://{$r['sftp']}{$path}", $content);
    if ($bytes === false) return ['error' => 'Write failed'];
    return ['ok' => true, 'bytes' => $bytes];
}

// ── Delete ────────────────────────────────────────────────────────
function files_delete(array $srv, string $path): array {
    $r = sftp_connect($srv);
    if (isset($r['error'])) return $r;
    $ok = @ssh2_sftp_unlink($r['sftp'], $path);
    return $ok ? ['ok' => true] : ['error' => 'Delete failed (maybe a directory?)'];
}

// ── Mkdir ─────────────────────────────────────────────────────────
function files_mkdir(array $srv, string $path): array {
    $r = sftp_connect($srv);
    if (isset($r['error'])) return $r;
    $ok = @ssh2_sftp_mkdir($r['sftp'], $path, 0755, true);
    return $ok ? ['ok' => true] : ['error' => 'mkdir failed'];
}

// ── Router ────────────────────────────────────────────────────────
switch ($action) {
    case 'list':     echo json_encode(files_list($srv, $path)); break;
    case 'read':     echo json_encode(files_read($srv, $path)); break;
    case 'write':    echo json_encode(files_write($srv, $path, $_POST['content'] ?? '')); break;
    case 'delete':   echo json_encode(files_delete($srv, $path)); break;
    case 'mkdir':    echo json_encode(files_mkdir($srv, $path)); break;
    case 'download':
        $r = sftp_connect($srv);
        if (isset($r['error'])) { echo json_encode($r); break; }
        $content = @file_get_contents("ssh2.sftp://{$r['sftp']}{$path}");
        if ($content === false) { echo json_encode(['error' => 'Read failed']); break; }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        break;
    default: echo json_encode(['error' => 'Unknown action']);
}
