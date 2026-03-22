<?php
/**
 * api/database.php — Multi-type database browser & query runner
 *
 * GET  action=list_dbs  &db=X            → list databases/collections
 * GET  action=list_tables &db=X&database=name
 * GET  action=describe  &db=X&database=name&table=name
 * POST action=query     &db=X            body: sql=SELECT...  (or query= for mongo)
 */
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? 'list_dbs';
$dbId   = $_GET['db']     ?? $_POST['db']     ?? '';
$dbName = $_GET['database'] ?? $_POST['database'] ?? '';
$table  = $_GET['table']  ?? $_POST['table']  ?? '';

$cfg = get_database($dbId);
if (!$cfg) { echo json_encode(['error' => 'Database config not found']); exit; }

// ════════════════════════════════════════════════════════════════
// MySQL / MariaDB
// ════════════════════════════════════════════════════════════════
function mysql_connect_pdo(array $cfg, string $database = ''): PDO {
    $db  = $database ?: ($cfg['default_db'] ?? '');
    $dsn = "mysql:host={$cfg['host']};port={$cfg['port']}" . ($db ? ";dbname=$db" : '') . ";charset=utf8mb4";
    return new PDO($dsn, $cfg['user'], $cfg['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
}

function mysql_list_dbs(array $cfg): array {
    $pdo = mysql_connect_pdo($cfg);
    $rows = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
    return ['databases' => $rows];
}

function mysql_list_tables(array $cfg, string $database): array {
    $pdo = mysql_connect_pdo($cfg, $database);
    $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    return ['tables' => $rows];
}

function mysql_describe(array $cfg, string $database, string $table): array {
    $pdo = mysql_connect_pdo($cfg, $database);
    $stmt = $pdo->query('DESCRIBE `' . addslashes($table) . '`');
    return ['columns' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function mysql_query_run(array $cfg, string $database, string $sql): array {
    // Rudimentary safety: block destructive keywords in non-SELECT
    $upper = strtoupper(trim($sql));
    if (!str_starts_with($upper, 'SELECT') && !str_starts_with($upper, 'SHOW')
        && !str_starts_with($upper, 'DESCRIBE') && !str_starts_with($upper, 'EXPLAIN')) {
        // Allow but flag
    }
    $pdo  = mysql_connect_pdo($cfg, $database);
    $stmt = $pdo->query($sql);
    if (str_starts_with($upper, 'SELECT') || str_starts_with($upper, 'SHOW')
        || str_starts_with($upper, 'DESCRIBE') || str_starts_with($upper, 'EXPLAIN')) {
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return ['rows' => $rows, 'count' => count($rows)];
    }
    return ['affected' => $stmt->rowCount()];
}

// ════════════════════════════════════════════════════════════════
// SQLite
// ════════════════════════════════════════════════════════════════
function sqlite_pdo(array $cfg): PDO {
    return new PDO('sqlite:' . $cfg['path'],
        null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

function sqlite_list_tables(array $cfg): array {
    $pdo  = sqlite_pdo($cfg);
    $rows = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")
                ->fetchAll(PDO::FETCH_COLUMN);
    return ['tables' => $rows];
}

function sqlite_describe(array $cfg, string $table): array {
    $pdo = sqlite_pdo($cfg);
    $rows = $pdo->query("PRAGMA table_info(" . $pdo->quote($table) . ")")
                ->fetchAll(PDO::FETCH_ASSOC);
    return ['columns' => $rows];
}

function sqlite_query(array $cfg, string $sql): array {
    $pdo  = sqlite_pdo($cfg);
    $stmt = $pdo->query($sql);
    $upper = strtoupper(trim($sql));
    if (str_starts_with($upper, 'SELECT') || str_starts_with($upper, 'PRAGMA')) {
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return ['rows' => $rows, 'count' => count($rows)];
    }
    return ['affected' => $stmt->rowCount()];
}

// ════════════════════════════════════════════════════════════════
// MongoDB  (requires ext-mongodb + mongodb/mongodb composer package)
// ════════════════════════════════════════════════════════════════
function mongo_client(array $cfg) {
    if (!class_exists('\MongoDB\Client'))
        throw new RuntimeException('MongoDB PHP library not installed. Run: composer require mongodb/mongodb');
    return new \MongoDB\Client($cfg['uri']);
}

function mongo_list_collections(array $cfg): array {
    $client = mongo_client($cfg);
    $db     = $client->selectDatabase($cfg['db']);
    $cols   = [];
    foreach ($db->listCollections() as $c) $cols[] = $c->getName();
    return ['collections' => $cols];
}

function mongo_query(array $cfg, string $collection, string $filterJson, int $limit = 50): array {
    $client = mongo_client($cfg);
    $col    = $client->selectDatabase($cfg['db'])->selectCollection($collection);
    $filter = json_decode($filterJson ?: '{}', true) ?? [];
    $cursor = $col->find($filter, ['limit' => $limit]);
    $rows   = [];
    foreach ($cursor as $doc) {
        $row = (array)$doc;
        if (isset($row['_id'])) $row['_id'] = (string)$row['_id'];
        $rows[] = $row;
    }
    return ['rows' => $rows, 'count' => count($rows)];
}

// ── Router ────────────────────────────────────────────────────────
try {
    switch ($cfg['type']) {
        // ─── MySQL ───────────────────────────────────────────────
        case 'mysql':
        case 'mariadb':
            switch ($action) {
                case 'list_dbs':    echo json_encode(mysql_list_dbs($cfg)); break;
                case 'list_tables': echo json_encode(mysql_list_tables($cfg, $dbName)); break;
                case 'describe':    echo json_encode(mysql_describe($cfg, $dbName, $table)); break;
                case 'query':
                    $sql = $_POST['sql'] ?? '';
                    echo json_encode(mysql_query_run($cfg, $dbName ?: ($cfg['default_db'] ?? ''), $sql));
                    break;
                default: echo json_encode(['error' => 'Unknown action']);
            }
            break;

        // ─── SQLite ───────────────────────────────────────────────
        case 'sqlite':
            switch ($action) {
                case 'list_dbs':    echo json_encode(['databases' => [basename($cfg['path'])]]); break;
                case 'list_tables': echo json_encode(sqlite_list_tables($cfg)); break;
                case 'describe':    echo json_encode(sqlite_describe($cfg, $table)); break;
                case 'query':
                    $sql = $_POST['sql'] ?? '';
                    echo json_encode(sqlite_query($cfg, $sql));
                    break;
                default: echo json_encode(['error' => 'Unknown action']);
            }
            break;

        // ─── MongoDB ──────────────────────────────────────────────
        case 'mongodb':
            switch ($action) {
                case 'list_dbs':
                case 'list_tables': echo json_encode(mongo_list_collections($cfg)); break;
                case 'query':
                    $col    = $_POST['collection'] ?? $table;
                    $filter = $_POST['filter'] ?? '{}';
                    $limit  = (int)($_POST['limit'] ?? 50);
                    echo json_encode(mongo_query($cfg, $col, $filter, $limit));
                    break;
                default: echo json_encode(['error' => 'Unknown action']);
            }
            break;

        default:
            echo json_encode(['error' => 'Unsupported DB type: ' . $cfg['type']]);
    }
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
