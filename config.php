<?php
// ============================================================
//  CREEPER PANEL — Server Configuration
//  Edit this file to add/remove/configure your servers
// ============================================================

define('DASHBOARD_PASSWORD', 'changeme123');   // Dashboard login password
define('SESSION_SECRET',     'replace_with_random_secret_string');

// ------------------------------------------------------------------
// SERVERS — Add as many as you need
// Each entry needs SSH credentials so the panel can connect.
// ------------------------------------------------------------------
$SERVERS = [
    'hub' => [
        'label'   => 'Hub / BungeeCord',
        'type'    => 'bungeecord',          // bungeecord | paper | fabric
        'color'   => '#F59E0B',
        'host'    => '192.168.1.10',
        'ssh'     => ['port' => 22, 'user' => 'minecraft', 'key' => '/root/.ssh/id_rsa'],
        'rcon'    => ['port' => 25575, 'password' => 'rcon_pass'],
        'mc_port' => 25577,
        'dir'     => '/opt/minecraft/hub',
    ],
    'survival' => [
        'label'   => 'Survival (Paper)',
        'type'    => 'paper',
        'color'   => '#22C55E',
        'host'    => '192.168.1.11',
        'ssh'     => ['port' => 22, 'user' => 'minecraft', 'key' => '/root/.ssh/id_rsa'],
        'rcon'    => ['port' => 25575, 'password' => 'rcon_pass'],
        'mc_port' => 25565,
        'dir'     => '/opt/minecraft/survival',
    ],
    'modded' => [
        'label'   => 'Modded (Fabric)',
        'type'    => 'fabric',
        'color'   => '#818CF8',
        'host'    => '192.168.1.12',
        'ssh'     => ['port' => 22, 'user' => 'minecraft', 'key' => '/root/.ssh/id_rsa'],
        'rcon'    => ['port' => 25575, 'password' => 'rcon_pass'],
        'mc_port' => 25566,
        'dir'     => '/opt/minecraft/modded',
    ],
];

// ------------------------------------------------------------------
// DATABASES
// ------------------------------------------------------------------
$DATABASES = [
    'mysql_main' => [
        'label'    => 'Main MySQL',
        'type'     => 'mysql',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'user'     => 'mcadmin',
        'password' => 'db_password',
        'default_db' => 'minecraft',
    ],
    'sqlite_survival' => [
        'label' => 'Survival SQLite',
        'type'  => 'sqlite',
        'path'  => '/opt/minecraft/survival/plugins/LuckPerms/luckperms.db',
    ],
    'mongodb_stats' => [
        'label' => 'Stats MongoDB',
        'type'  => 'mongodb',
        'uri'   => 'mongodb://localhost:27017',
        'db'    => 'mc_stats',
    ],
];

// ------------------------------------------------------------------
// Internal helpers — do not edit below this line
// ------------------------------------------------------------------
function get_server(string $id): ?array {
    global $SERVERS;
    return $SERVERS[$id] ?? null;
}

function get_database(string $id): ?array {
    global $DATABASES;
    return $DATABASES[$id] ?? null;
}
