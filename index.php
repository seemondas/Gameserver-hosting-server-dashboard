<?php
/**
 * index.php — Creeper Panel Main Dashboard
 * Handles simple session-based auth then renders the full SPA.
 */
session_start();
require_once __DIR__ . '/config.php';

// ── Auth ──────────────────────────────────────────────────────────
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_login'])) {
    if ($_POST['password'] === DASHBOARD_PASSWORD) {
        $_SESSION['auth'] = true;
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    $loginError = 'Incorrect password.';
}
if (isset($_POST['_logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
if (!($_SESSION['auth'] ?? false)) {
    // Show login page
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Creeper Panel — Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{--bg:#07090D;--surface:#0D1117;--border:#1C2130;--text:#E2E8F0;--muted:#4A5568;--accent:#00FFA3;--red:#FF4B6E}
body{background:var(--bg);color:var(--text);font-family:'Space Grotesk',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center}
.login-wrap{width:360px}
.logo{text-align:center;margin-bottom:40px}
.logo-icon{font-size:48px;display:block;margin-bottom:12px}
.logo h1{font-size:22px;font-weight:600;letter-spacing:.5px}
.logo p{font-size:12px;color:var(--muted);margin-top:4px;font-family:'JetBrains Mono',monospace}
.card{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:32px}
label{display:block;font-size:11px;text-transform:uppercase;letter-spacing:1.5px;color:var(--muted);margin-bottom:8px}
input[type=password]{width:100%;background:#0A0E15;border:1px solid var(--border);border-radius:8px;padding:12px 16px;color:var(--text);font-family:'JetBrains Mono',monospace;font-size:14px;outline:none;transition:.2s}
input[type=password]:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(0,255,163,.08)}
.btn{margin-top:20px;width:100%;background:var(--accent);color:#000;border:none;border-radius:8px;padding:13px;font-family:'Space Grotesk',sans-serif;font-weight:600;font-size:14px;cursor:pointer;letter-spacing:.5px;transition:.2s}
.btn:hover{opacity:.9;transform:translateY(-1px)}
.error{margin-top:14px;padding:10px 14px;background:rgba(255,75,110,.1);border:1px solid rgba(255,75,110,.3);border-radius:6px;font-size:12px;color:var(--red);text-align:center}
.dots{position:fixed;inset:0;z-index:-1;background-image:radial-gradient(circle,#1C2130 1px,transparent 1px);background-size:32px 32px;opacity:.4}
</style>
</head>
<body>
<div class="dots"></div>
<div class="login-wrap">
  <div class="logo">
    <span class="logo-icon">⛏</span>
    <h1>Creeper Panel</h1>
    <p>minecraft server management</p>
  </div>
  <div class="card">
    <form method="POST">
      <label>Dashboard Password</label>
      <input type="password" name="password" autofocus placeholder="••••••••••">
      <button type="submit" name="_login" value="1" class="btn">Enter</button>
      <?php if ($loginError): ?><div class="error"><?= htmlspecialchars($loginError) ?></div><?php endif; ?>
    </form>
  </div>
</div>
</body>
</html>
<?php
    exit;
}

// ── Pass server config to JS ───────────────────────────────────────
$serversJson = json_encode(array_map(fn($id, $s) => [
    'id'    => $id, 'label' => $s['label'],
    'type'  => $s['type'], 'color' => $s['color'],
    'host'  => $s['host'], 'port'  => $s['mc_port'], 'dir' => $s['dir'],
], array_keys($SERVERS), $SERVERS));

$dbsJson = json_encode(array_map(fn($id, $d) => [
    'id' => $id, 'label' => $d['label'], 'type' => $d['type'],
], array_keys($DATABASES), $DATABASES));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Creeper Panel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ── Reset & Variables ─────────────────────────────────────────── */
*{margin:0;padding:0;box-sizing:border-box}
:root{
  --bg:#07090D;
  --surface:#0D1117;
  --surface2:#121820;
  --border:#1C2130;
  --border2:#222C3C;
  --text:#E2E8F0;
  --muted:#4A5568;
  --muted2:#6B7A99;
  --accent:#00FFA3;
  --accent-dim:rgba(0,255,163,.12);
  --accent-glow:rgba(0,255,163,.25);
  --red:#FF4B6E;
  --yellow:#F59E0B;
  --blue:#60A5FA;
  --purple:#A78BFA;
  --sidebar:56px;
  --header:52px;
}
body{background:var(--bg);color:var(--text);font-family:'Space Grotesk',sans-serif;display:flex;height:100vh;overflow:hidden;font-size:14px}
::-webkit-scrollbar{width:4px;height:4px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:var(--border2);border-radius:4px}
::-webkit-scrollbar-thumb:hover{background:var(--muted)}
button{cursor:pointer;font-family:'Space Grotesk',sans-serif}
input,textarea,select{font-family:'JetBrains Mono',monospace}

/* ── Sidebar ───────────────────────────────────────────────────── */
#sidebar{
  width:var(--sidebar);
  min-width:var(--sidebar);
  background:var(--surface);
  border-right:1px solid var(--border);
  display:flex;flex-direction:column;
  align-items:center;
  padding:0 0 16px;
  z-index:100;
  transition:width .25s cubic-bezier(.4,0,.2,1);
  overflow:hidden;
}
#sidebar.expanded{width:220px}
.sb-logo{
  width:100%;height:var(--header);
  display:flex;align-items:center;
  justify-content:center;
  border-bottom:1px solid var(--border);
  flex-shrink:0;
  gap:10px;
  padding:0 16px;
  overflow:hidden;
}
.sb-logo-icon{font-size:22px;flex-shrink:0}
.sb-logo-text{font-size:15px;font-weight:700;letter-spacing:.5px;white-space:nowrap;opacity:0;transition:opacity .2s}
#sidebar.expanded .sb-logo-text{opacity:1}
.sb-nav{flex:1;width:100%;padding:12px 0;overflow-y:auto}
.sb-item{
  width:100%;height:44px;
  display:flex;align-items:center;
  padding:0 16px;gap:14px;
  color:var(--muted);
  background:none;border:none;
  transition:.15s;
  white-space:nowrap;
  position:relative;
}
.sb-item:hover{color:var(--text);background:var(--surface2)}
.sb-item.active{color:var(--accent);background:var(--accent-dim)}
.sb-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--accent);border-radius:0 3px 3px 0}
.sb-icon{font-size:18px;flex-shrink:0;width:24px;text-align:center}
.sb-label{font-size:13px;font-weight:500;opacity:0;transition:opacity .2s;overflow:hidden}
#sidebar.expanded .sb-label{opacity:1}
.sb-section{
  font-size:10px;font-weight:600;letter-spacing:1.5px;
  text-transform:uppercase;color:var(--muted);
  padding:16px 0 6px 18px;white-space:nowrap;
  opacity:0;transition:opacity .2s;
}
#sidebar.expanded .sb-section{opacity:1}
.sb-divider{height:1px;background:var(--border);margin:8px 12px}
.sb-toggle{
  width:32px;height:32px;border-radius:8px;
  background:var(--surface2);border:1px solid var(--border);
  color:var(--muted2);display:flex;align-items:center;justify-content:center;
  font-size:16px;margin-top:8px;transition:.15s;
}
.sb-toggle:hover{color:var(--text);border-color:var(--border2)}
.sb-server-dot{width:7px;height:7px;border-radius:50%;flex-shrink:0;margin-right:-6px}

/* ── Main layout ───────────────────────────────────────────────── */
#main{flex:1;display:flex;flex-direction:column;min-width:0;overflow:hidden}

/* ── Top header ────────────────────────────────────────────────── */
#header{
  height:var(--header);min-height:var(--header);
  background:var(--surface);border-bottom:1px solid var(--border);
  display:flex;align-items:center;padding:0 20px;gap:16px;
  position:relative;z-index:50;
}
.header-title{font-size:15px;font-weight:600;flex:1}
.header-sub{font-size:12px;color:var(--muted);font-family:'JetBrains Mono',monospace}
.header-actions{display:flex;gap:8px;align-items:center}
.tag{
  font-size:10px;font-weight:600;letter-spacing:.8px;text-transform:uppercase;
  padding:3px 8px;border-radius:4px;
  background:var(--accent-dim);color:var(--accent);border:1px solid var(--accent-glow);
}
.tag.red{background:rgba(255,75,110,.1);color:var(--red);border-color:rgba(255,75,110,.3)}
.tag.yellow{background:rgba(245,158,11,.1);color:var(--yellow);border-color:rgba(245,158,11,.3)}
.tag.blue{background:rgba(96,165,250,.1);color:var(--blue);border-color:rgba(96,165,250,.3)}
.tag.purple{background:rgba(167,139,250,.1);color:var(--purple);border-color:rgba(167,139,250,.3)}
.btn-icon{
  width:32px;height:32px;border-radius:8px;
  background:var(--surface2);border:1px solid var(--border);
  color:var(--muted2);display:flex;align-items:center;justify-content:center;
  font-size:14px;transition:.15s;
}
.btn-icon:hover{color:var(--text);border-color:var(--accent);background:var(--accent-dim)}
.btn-sm{
  height:30px;padding:0 14px;border-radius:7px;
  background:var(--accent);color:#000;border:none;
  font-size:12px;font-weight:600;letter-spacing:.3px;
  display:flex;align-items:center;gap:6px;transition:.15s;
  font-family:'Space Grotesk',sans-serif;
}
.btn-sm:hover{opacity:.9;transform:translateY(-1px)}
.btn-sm.ghost{background:var(--surface2);color:var(--muted2);border:1px solid var(--border)}
.btn-sm.ghost:hover{color:var(--text);border-color:var(--border2);transform:none}
.btn-sm.danger{background:rgba(255,75,110,.15);color:var(--red);border:1px solid rgba(255,75,110,.3)}
.btn-sm.danger:hover{background:var(--red);color:#fff;transform:none}

/* ── Content area ──────────────────────────────────────────────── */
#content{flex:1;overflow:hidden;position:relative}
.panel{display:none;height:100%;flex-direction:column;overflow:hidden}
.panel.active{display:flex}

/* ── Overview Panel ────────────────────────────────────────────── */
.overview-grid{
  flex:1;overflow-y:auto;padding:24px;
  display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));
  gap:16px;align-content:start;
}
.server-card{
  background:var(--surface);border:1px solid var(--border);border-radius:12px;
  padding:20px;transition:.2s;cursor:pointer;position:relative;overflow:hidden;
}
.server-card:hover{border-color:var(--border2);transform:translateY(-2px);box-shadow:0 8px 32px rgba(0,0,0,.4)}
.server-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--c, #00FFA3)}
.sc-header{display:flex;align-items:center;gap:12px;margin-bottom:16px}
.sc-status{width:8px;height:8px;border-radius:50%;background:var(--red);flex-shrink:0}
.sc-status.online{background:var(--accent);box-shadow:0 0 8px var(--accent)}
.sc-icon{width:36px;height:36px;border-radius:9px;background:var(--surface2);display:flex;align-items:center;justify-content:center;font-size:18px;border:1px solid var(--border);flex-shrink:0}
.sc-info{flex:1;min-width:0}
.sc-name{font-size:14px;font-weight:600;margin-bottom:2px}
.sc-host{font-size:11px;color:var(--muted);font-family:'JetBrains Mono',monospace}
.sc-metrics{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px}
.sc-metric{background:var(--surface2);border-radius:8px;padding:10px 12px;border:1px solid var(--border)}
.sc-metric-val{font-size:18px;font-weight:600;font-family:'JetBrains Mono',monospace;color:var(--text);margin-bottom:2px}
.sc-metric-label{font-size:10px;text-transform:uppercase;letter-spacing:1px;color:var(--muted)}
.sc-metric-val.good{color:var(--accent)}
.sc-metric-val.warn{color:var(--yellow)}
.sc-metric-val.bad{color:var(--red)}
.sc-actions{display:flex;gap:8px}
.sc-actions button{flex:1;height:32px;border-radius:7px;border:1px solid var(--border);background:var(--surface2);color:var(--muted2);font-size:12px;font-weight:500;transition:.15s;font-family:'Space Grotesk',sans-serif}
.sc-actions button:hover{color:var(--text);border-color:var(--border2)}
.sc-actions button.primary{background:var(--accent-dim);color:var(--accent);border-color:var(--accent-glow)}
.sc-actions button.primary:hover{background:var(--accent);color:#000}
.sc-progress{display:flex;align-items:center;gap:8px;margin-bottom:14px}
.sc-progress-bar{flex:1;height:4px;background:var(--border);border-radius:2px;overflow:hidden}
.sc-progress-fill{height:100%;border-radius:2px;background:var(--accent);transition:width .5s}
.sc-progress-fill.warn{background:var(--yellow)}
.sc-progress-fill.bad{background:var(--red)}
.sc-progress-text{font-size:11px;color:var(--muted);font-family:'JetBrains Mono',monospace;white-space:nowrap}

/* ── Terminal Panel ─────────────────────────────────────────────── */
#panel-terminal{flex-direction:row}
.term-sidebar{
  width:220px;min-width:220px;background:var(--surface);
  border-right:1px solid var(--border);
  display:flex;flex-direction:column;
  overflow:hidden;
}
.term-server-list{flex:1;overflow-y:auto;padding:8px}
.term-server-item{
  padding:10px 12px;border-radius:8px;cursor:pointer;
  display:flex;align-items:center;gap:10px;
  transition:.15s;border:1px solid transparent;
}
.term-server-item:hover{background:var(--surface2)}
.term-server-item.active{background:var(--accent-dim);border-color:var(--accent-glow);color:var(--accent)}
.term-dot{width:7px;height:7px;border-radius:50%;flex-shrink:0}
.term-server-name{font-size:13px;font-weight:500}
.term-main{flex:1;display:flex;flex-direction:column;min-width:0}
.term-toolbar{
  height:44px;min-height:44px;background:var(--surface);border-bottom:1px solid var(--border);
  display:flex;align-items:center;padding:0 16px;gap:12px;
}
.term-dots{display:flex;gap:6px}
.term-dots span{width:12px;height:12px;border-radius:50%}
.term-screen{
  flex:1;background:#050709;overflow-y:auto;
  padding:16px;
  font-family:'JetBrains Mono',monospace;font-size:13px;line-height:1.6;
  color:#C0D0C0;
}
.term-screen .line{word-break:break-all}
.term-screen .line.cmd{color:#00FFA3}
.term-screen .line.err{color:#FF4B6E}
.term-screen .line.info{color:#60A5FA}
.term-input-bar{
  height:48px;min-height:48px;
  display:flex;align-items:center;
  background:var(--surface);border-top:1px solid var(--border);
  padding:0 16px;gap:10px;
}
.term-prompt{font-family:'JetBrains Mono',monospace;font-size:13px;color:var(--accent)}
#term-input{
  flex:1;background:transparent;border:none;outline:none;
  font-family:'JetBrains Mono',monospace;font-size:13px;color:var(--text);
}
.term-disconnected{
  flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;
  gap:16px;color:var(--muted);
}
.term-disconnected .icon{font-size:48px}
.term-status-bar{
  padding:6px 16px;background:var(--surface2);border-top:1px solid var(--border);
  display:flex;align-items:center;gap:8px;
}
.term-status-dot{width:7px;height:7px;border-radius:50%;background:var(--red)}
.term-status-dot.connected{background:var(--accent)}
.term-status-text{font-size:11px;color:var(--muted);font-family:'JetBrains Mono',monospace}

/* ── File Manager Panel ─────────────────────────────────────────── */
#panel-files{flex-direction:row}
.fm-tree{
  width:240px;min-width:240px;background:var(--surface);
  border-right:1px solid var(--border);display:flex;flex-direction:column;
  overflow:hidden;
}
.fm-tree-header{
  padding:12px 16px;border-bottom:1px solid var(--border);
  display:flex;align-items:center;gap:8px;
}
.fm-breadcrumb{
  flex:1;font-size:11px;font-family:'JetBrains Mono',monospace;
  color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.fm-tree-body{flex:1;overflow-y:auto;padding:8px 4px}
.fm-item{
  display:flex;align-items:center;gap:8px;
  padding:7px 12px;border-radius:6px;cursor:pointer;
  transition:.15s;user-select:none;
}
.fm-item:hover{background:var(--surface2)}
.fm-item.selected{background:var(--accent-dim);color:var(--accent)}
.fm-item-icon{font-size:14px;width:18px;text-align:center;flex-shrink:0}
.fm-item-name{font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fm-item-size{font-size:10px;color:var(--muted);font-family:'JetBrains Mono',monospace;margin-left:auto}
.fm-editor{flex:1;display:flex;flex-direction:column;min-width:0;overflow:hidden}
.fm-editor-toolbar{
  height:44px;min-height:44px;background:var(--surface);border-bottom:1px solid var(--border);
  display:flex;align-items:center;padding:0 16px;gap:10px;
}
.fm-editor-path{font-size:12px;font-family:'JetBrains Mono',monospace;color:var(--muted);flex:1;overflow:hidden;text-overflow:ellipsis}
.fm-editor-body{flex:1;overflow:hidden;position:relative}
#fm-textarea{
  width:100%;height:100%;background:#050709;
  border:none;outline:none;resize:none;
  font-family:'JetBrains Mono',monospace;font-size:13px;
  line-height:1.6;color:#C0D0C0;padding:16px;
}
.fm-placeholder{
  flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;
  gap:12px;color:var(--muted);
}
.fm-placeholder .icon{font-size:48px}

/* ── Database Panel ─────────────────────────────────────────────── */
#panel-db{flex-direction:row}
.db-sidebar{
  width:220px;min-width:220px;background:var(--surface);
  border-right:1px solid var(--border);display:flex;flex-direction:column;overflow:hidden;
}
.db-sidebar-header{
  padding:12px 16px;border-bottom:1px solid var(--border);font-size:12px;
  text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600;
}
.db-list{flex:1;overflow-y:auto;padding:8px 4px}
.db-entry{padding:4px 4px}
.db-entry-head{
  display:flex;align-items:center;gap:8px;
  padding:8px 12px;border-radius:6px;cursor:pointer;
  transition:.15s;
}
.db-entry-head:hover{background:var(--surface2)}
.db-entry-head.active{background:var(--accent-dim);color:var(--accent)}
.db-type-badge{
  font-size:9px;font-weight:700;letter-spacing:.5px;
  padding:2px 6px;border-radius:3px;text-transform:uppercase;
}
.db-type-badge.mysql{background:rgba(96,165,250,.15);color:var(--blue)}
.db-type-badge.sqlite{background:rgba(167,139,250,.15);color:var(--purple)}
.db-type-badge.mongodb{background:rgba(0,255,163,.1);color:var(--accent)}
.db-tables{padding:4px 0 4px 20px}
.db-table-item{
  padding:6px 12px;border-radius:5px;cursor:pointer;font-size:12px;
  color:var(--muted2);transition:.15s;display:flex;align-items:center;gap:6px;
}
.db-table-item:hover{background:var(--surface2);color:var(--text)}
.db-table-item.active{color:var(--accent)}
.db-main{flex:1;display:flex;flex-direction:column;min-width:0;overflow:hidden}
.db-query-area{
  background:var(--surface);border-bottom:1px solid var(--border);padding:16px;
}
.db-query-label{
  font-size:10px;text-transform:uppercase;letter-spacing:1.2px;
  color:var(--muted);margin-bottom:8px;font-weight:600;
}
#db-query{
  width:100%;height:80px;background:#050709;
  border:1px solid var(--border);border-radius:8px;
  padding:10px 14px;color:#C0D0C0;resize:vertical;
  font-size:13px;outline:none;transition:.2s;
}
#db-query:focus{border-color:var(--accent)}
.db-query-actions{display:flex;gap:8px;margin-top:10px;align-items:center}
.db-result-area{flex:1;overflow:auto;padding:16px}
.db-result-table{width:100%;border-collapse:collapse;font-size:12px;font-family:'JetBrains Mono',monospace}
.db-result-table th{
  text-align:left;padding:8px 12px;background:var(--surface);
  border-bottom:1px solid var(--border);color:var(--muted2);
  font-size:10px;text-transform:uppercase;letter-spacing:.8px;
  position:sticky;top:0;
}
.db-result-table td{padding:8px 12px;border-bottom:1px solid var(--border);color:var(--text)}
.db-result-table tr:hover td{background:var(--surface2)}
.db-result-info{font-size:11px;color:var(--muted);margin-bottom:10px}
.db-empty{
  flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;
  gap:12px;color:var(--muted);font-size:13px;
}

/* ── Players Panel ──────────────────────────────────────────────── */
.players-wrap{flex:1;overflow-y:auto;padding:24px}
.players-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;align-content:start}
.player-card{
  background:var(--surface);border:1px solid var(--border);border-radius:10px;
  padding:16px;display:flex;align-items:center;gap:14px;transition:.2s;
}
.player-card:hover{border-color:var(--border2);transform:translateY(-1px)}
.player-avatar{width:40px;height:40px;border-radius:8px;background:var(--surface2);border:1px solid var(--border);overflow:hidden;flex-shrink:0}
.player-avatar img{width:100%;height:100%;object-fit:cover;image-rendering:pixelated}
.player-info{flex:1;min-width:0}
.player-name{font-size:14px;font-weight:600;margin-bottom:3px}
.player-server{font-size:11px;color:var(--muted);font-family:'JetBrains Mono',monospace}
.player-actions{display:flex;gap:6px}
.player-action{
  width:28px;height:28px;border-radius:6px;
  background:var(--surface2);border:1px solid var(--border);
  color:var(--muted);font-size:13px;display:flex;align-items:center;justify-content:center;
  cursor:pointer;transition:.15s;
}
.player-action:hover{color:var(--text);border-color:var(--border2)}
.player-action.kick:hover{color:var(--yellow);border-color:rgba(245,158,11,.4)}
.player-action.ban:hover{color:var(--red);border-color:rgba(255,75,110,.4)}

/* ── Toast notifications ────────────────────────────────────────── */
#toast-container{position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;pointer-events:none}
.toast{
  background:var(--surface2);border:1px solid var(--border2);border-radius:8px;
  padding:12px 16px;min-width:260px;max-width:360px;
  display:flex;align-items:center;gap:10px;
  font-size:13px;pointer-events:all;
  animation:toastIn .25s ease;box-shadow:0 8px 32px rgba(0,0,0,.4);
}
.toast.success{border-left:3px solid var(--accent)}
.toast.error{border-left:3px solid var(--red)}
.toast.info{border-left:3px solid var(--blue)}
@keyframes toastIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
@keyframes toastOut{to{opacity:0;transform:translateY(10px)}}
.toast.out{animation:toastOut .25s ease forwards}

/* ── Misc ───────────────────────────────────────────────────────── */
.spinner{
  width:16px;height:16px;border:2px solid var(--border);border-top-color:var(--accent);
  border-radius:50%;animation:spin .7s linear infinite;display:inline-block;
}
@keyframes spin{to{transform:rotate(360deg)}}
.mono{font-family:'JetBrains Mono',monospace}
.truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.flex{display:flex}.items-center{align-items:center}.gap-2{gap:8px}.gap-3{gap:12px}
.flex-1{flex:1}.ml-auto{margin-left:auto}
.text-muted{color:var(--muted)}.text-accent{color:var(--accent)}.text-red{color:var(--red)}
.text-xs{font-size:11px}.text-sm{font-size:12px}
.loading-overlay{
  position:absolute;inset:0;background:rgba(7,9,13,.7);
  display:flex;align-items:center;justify-content:center;z-index:10;
  font-size:13px;gap:10px;color:var(--muted2);backdrop-filter:blur(2px);
}

/* ── Scrollbar in term screen ───────────────────────────────────── */
.term-screen::-webkit-scrollbar{width:3px}
</style>
</head>
<body>

<!-- ══ SIDEBAR ══════════════════════════════════════════════════════ -->
<nav id="sidebar">
  <div class="sb-logo">
    <span class="sb-logo-icon">⛏</span>
    <span class="sb-logo-text">Creeper Panel</span>
  </div>
  <div class="sb-nav">
    <button class="sb-item active" data-panel="overview">
      <span class="sb-icon">◈</span>
      <span class="sb-label">Overview</span>
    </button>
    <button class="sb-item" data-panel="terminal">
      <span class="sb-icon">⌨</span>
      <span class="sb-label">Terminal</span>
    </button>
    <button class="sb-item" data-panel="files">
      <span class="sb-icon">📂</span>
      <span class="sb-label">File Manager</span>
    </button>
    <button class="sb-item" data-panel="db">
      <span class="sb-icon">🗄</span>
      <span class="sb-label">Databases</span>
    </button>
    <button class="sb-item" data-panel="players">
      <span class="sb-icon">👥</span>
      <span class="sb-label">Players</span>
    </button>
  </div>
  <div class="sb-divider"></div>
  <form method="POST" style="width:100%;display:flex;justify-content:center">
    <button type="submit" name="_logout" value="1" class="sb-item" title="Logout" style="color:var(--muted)">
      <span class="sb-icon">⎋</span>
      <span class="sb-label">Logout</span>
    </button>
  </form>
  <button class="sb-toggle" id="sb-toggle" title="Expand sidebar">⇄</button>
</nav>

<!-- ══ MAIN ═════════════════════════════════════════════════════════ -->
<div id="main">
  <!-- Header -->
  <header id="header">
    <div>
      <div class="header-title" id="header-title">Overview</div>
      <div class="header-sub" id="header-sub">All Servers</div>
    </div>
    <div class="header-actions">
      <div id="global-status" class="tag">Loading…</div>
      <button class="btn-icon" id="refresh-btn" title="Refresh status">↻</button>
    </div>
  </header>

  <!-- Content -->
  <div id="content">

    <!-- ── OVERVIEW ──────────────────────────────────────────────── -->
    <div class="panel active" id="panel-overview">
      <div class="overview-grid" id="overview-grid">
        <div class="loading-overlay"><span class="spinner"></span> Fetching server status…</div>
      </div>
    </div>

    <!-- ── TERMINAL ──────────────────────────────────────────────── -->
    <div class="panel" id="panel-terminal">
      <div class="term-sidebar">
        <div style="padding:12px 16px;border-bottom:1px solid var(--border);font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600">Servers</div>
        <div class="term-server-list" id="term-server-list"></div>
      </div>
      <div class="term-main">
        <div class="term-toolbar">
          <div class="term-dots">
            <span style="background:#FF5F56"></span>
            <span style="background:#FEBC2E"></span>
            <span style="background:#27C93F"></span>
          </div>
          <span class="text-sm text-muted mono" id="term-title">No server selected</span>
          <div class="ml-auto flex gap-2">
            <button class="btn-sm ghost" id="term-connect-btn">Connect</button>
            <button class="btn-sm danger" id="term-disconnect-btn" style="display:none">Disconnect</button>
            <button class="btn-sm ghost" id="term-clear-btn">Clear</button>
          </div>
        </div>
        <div class="term-screen" id="term-screen">
          <div class="term-disconnected" id="term-disconnected">
            <div class="icon">⌨</div>
            <div>Select a server and click <strong>Connect</strong></div>
          </div>
          <div id="term-output" style="display:none"></div>
        </div>
        <div class="term-input-bar">
          <span class="term-prompt" id="term-prompt-label">$</span>
          <input id="term-input" type="text" placeholder="Enter command…" disabled autocomplete="off" spellcheck="false">
          <button class="btn-sm" id="term-send-btn" disabled>Send</button>
        </div>
        <div class="term-status-bar">
          <div class="term-status-dot" id="term-status-dot"></div>
          <span class="term-status-text" id="term-status-text">Disconnected</span>
        </div>
      </div>
    </div>

    <!-- ── FILES ─────────────────────────────────────────────────── -->
    <div class="panel" id="panel-files">
      <div class="fm-tree">
        <div class="fm-tree-header">
          <span class="text-sm" style="font-weight:600;margin-right:auto">Files</span>
          <select id="fm-server-select" style="background:var(--surface2);border:1px solid var(--border);color:var(--text);border-radius:6px;padding:4px 8px;font-size:12px;outline:none">
            <option value="">— Server —</option>
          </select>
        </div>
        <div class="fm-breadcrumb" id="fm-breadcrumb" style="padding:8px 16px;border-bottom:1px solid var(--border)">/</div>
        <div class="fm-tree-body" id="fm-tree-body">
          <div class="text-muted text-sm" style="padding:16px;text-align:center">Select a server</div>
        </div>
      </div>
      <div class="fm-editor">
        <div class="fm-editor-toolbar">
          <span class="fm-editor-path" id="fm-editor-path">No file open</span>
          <div class="ml-auto flex gap-2">
            <button class="btn-sm ghost" id="fm-mkdir-btn">+ Folder</button>
            <button class="btn-sm ghost" id="fm-download-btn" style="display:none">↓ Download</button>
            <button class="btn-sm" id="fm-save-btn" style="display:none">Save</button>
          </div>
        </div>
        <div class="fm-editor-body">
          <div class="fm-placeholder" id="fm-placeholder">
            <div class="icon">📄</div>
            <div>Click a file to open it</div>
          </div>
          <textarea id="fm-textarea" style="display:none" spellcheck="false"></textarea>
        </div>
      </div>
    </div>

    <!-- ── DATABASE ──────────────────────────────────────────────── -->
    <div class="panel" id="panel-db">
      <div class="db-sidebar">
        <div class="db-sidebar-header">Databases</div>
        <div class="db-list" id="db-list"></div>
      </div>
      <div class="db-main">
        <div class="db-query-area">
          <div class="db-query-label">Query</div>
          <textarea id="db-query" placeholder="SELECT * FROM tablename LIMIT 50;&#10;&#10;For MongoDB: use the filter input below"></textarea>
          <div class="db-query-actions">
            <button class="btn-sm" id="db-run-btn">▶ Run Query</button>
            <button class="btn-sm ghost" id="db-clear-btn">Clear</button>
            <span class="text-muted text-xs mono" id="db-query-info" style="margin-left:auto"></span>
          </div>
        </div>
        <div class="db-result-area" id="db-result-area">
          <div class="db-empty" id="db-empty">
            <div style="font-size:36px">🗄</div>
            <div>Select a database and run a query</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── PLAYERS ────────────────────────────────────────────────── -->
    <div class="panel" id="panel-players">
      <div class="players-wrap">
        <div id="players-grid" class="players-grid">
          <div class="loading-overlay" style="position:static;background:none;padding:40px 0">
            <span class="spinner"></span> Loading players…
          </div>
        </div>
      </div>
    </div>

  </div><!-- /content -->
</div><!-- /main -->

<div id="toast-container"></div>

<script>
// ════════════════════════════════════════════════════════════════
// CONFIG — injected from PHP
// ════════════════════════════════════════════════════════════════
const SERVERS = <?= $serversJson ?>;
const DATABASES = <?= $dbsJson ?>;
const SERVER_MAP = Object.fromEntries(SERVERS.map(s => [s.id, s]));
const DB_MAP = Object.fromEntries(DATABASES.map(d => [d.id, d]));

// ════════════════════════════════════════════════════════════════
// UTILITIES
// ════════════════════════════════════════════════════════════════
const $  = s => document.querySelector(s);
const $$ = s => document.querySelectorAll(s);

function toast(msg, type = 'info') {
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `<span style="font-size:16px">${type==='success'?'✓':type==='error'?'✕':'ℹ'}</span><span>${msg}</span>`;
  $('#toast-container').appendChild(el);
  setTimeout(() => { el.classList.add('out'); setTimeout(() => el.remove(), 250); }, 3000);
}

async function api(endpoint, params = {}, method = 'GET') {
  try {
    let url = endpoint, opts = { method };
    if (method === 'GET') {
      const q = new URLSearchParams(params);
      if (q.toString()) url += '?' + q;
    } else {
      opts.body = new URLSearchParams(params);
      opts.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
    }
    const r = await fetch(url, opts);
    return await r.json();
  } catch (e) { return { error: e.message }; }
}

function formatBytes(bytes) {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1048576) return (bytes/1024).toFixed(1) + ' KB';
  return (bytes/1048576).toFixed(1) + ' MB';
}

function formatDate(ts) {
  if (!ts) return '—';
  return new Date(ts * 1000).toLocaleString();
}

function serverIcon(type) {
  return type === 'bungeecord' ? '🔀' : type === 'fabric' ? '🧵' : '📄';
}

function tpsColor(tps) {
  if (tps >= 19) return 'good';
  if (tps >= 15) return 'warn';
  return 'bad';
}

// ════════════════════════════════════════════════════════════════
// SIDEBAR NAVIGATION
// ════════════════════════════════════════════════════════════════
const panelTitles = {
  overview: ['Overview', 'All Servers'],
  terminal: ['Terminal', 'SSH Shell Access'],
  files:    ['File Manager', 'SFTP Browser'],
  db:       ['Databases', 'MySQL · SQLite · MongoDB'],
  players:  ['Players', 'Online & Management'],
};

function switchPanel(id) {
  $$('.sb-item').forEach(b => b.classList.toggle('active', b.dataset.panel === id));
  $$('.panel').forEach(p => p.classList.toggle('active', p.id === 'panel-' + id));
  const [title, sub] = panelTitles[id] || [id, ''];
  $('#header-title').textContent = title;
  $('#header-sub').textContent = sub;
  if (id === 'players') loadPlayers();
}

$$('.sb-item[data-panel]').forEach(btn => {
  btn.addEventListener('click', () => switchPanel(btn.dataset.panel));
});

$('#sb-toggle').addEventListener('click', () => {
  $('#sidebar').classList.toggle('expanded');
});

$('#refresh-btn').addEventListener('click', loadOverview);

// ════════════════════════════════════════════════════════════════
// OVERVIEW
// ════════════════════════════════════════════════════════════════
async function loadOverview() {
  const grid = $('#overview-grid');
  grid.innerHTML = '<div class="loading-overlay"><span class="spinner"></span> Fetching server status…</div>';
  const data = await api('api/status.php', { action: 'all' });
  if (data.error) { grid.innerHTML = `<div class="text-red" style="padding:20px">${data.error}</div>`; return; }

  const servers = Object.values(data);
  const onlineCount = servers.filter(s => s.online).length;
  const totalPlayers = servers.reduce((a, s) => a + (s.players || 0), 0);

  const statusEl = $('#global-status');
  if (onlineCount === servers.length) { statusEl.textContent = `${onlineCount}/${servers.length} Online`; statusEl.className = 'tag'; }
  else if (onlineCount === 0) { statusEl.textContent = 'All Offline'; statusEl.className = 'tag red'; }
  else { statusEl.textContent = `${onlineCount}/${servers.length} Online`; statusEl.className = 'tag yellow'; }

  grid.innerHTML = servers.map(s => {
    const tpsClass = s.online ? tpsColor(s.tps) : '';
    const playersPercent = s.max > 0 ? (s.players / s.max * 100) : 0;
    return `
    <div class="server-card" style="--c:${s.color}" onclick="goTerminal('${s.id}')">
      <div class="sc-header">
        <div class="sc-status ${s.online ? 'online' : ''}"></div>
        <div class="sc-icon">${serverIcon(s.type)}</div>
        <div class="sc-info">
          <div class="sc-name">${s.label}</div>
          <div class="sc-host">${s.host}:${s.port}</div>
        </div>
        <span class="tag ${s.online ? '' : 'red'}">${s.online ? 'Online' : 'Offline'}</span>
      </div>
      <div class="sc-metrics">
        <div class="sc-metric">
          <div class="sc-metric-val ${tpsClass}">${s.online ? s.tps.toFixed(1) : '—'}</div>
          <div class="sc-metric-label">TPS</div>
        </div>
        <div class="sc-metric">
          <div class="sc-metric-val">${s.online ? s.players : '—'}</div>
          <div class="sc-metric-label">Players</div>
        </div>
        <div class="sc-metric">
          <div class="sc-metric-val">${s.max || '—'}</div>
          <div class="sc-metric-label">Max</div>
        </div>
      </div>
      ${s.max > 0 ? `
      <div class="sc-progress">
        <div class="sc-progress-bar"><div class="sc-progress-fill ${playersPercent>80?'warn':''}" style="width:${playersPercent}%"></div></div>
        <div class="sc-progress-text">${s.players}/${s.max}</div>
      </div>` : ''}
      <div class="sc-actions">
        <button onclick="event.stopPropagation();goTerminal('${s.id}')">⌨ Terminal</button>
        <button onclick="event.stopPropagation();goFiles('${s.id}')">📂 Files</button>
        <button class="primary" onclick="event.stopPropagation();powerAction('${s.id}','${s.online?'restart':'start'}')">
          ${s.online ? '↺ Restart' : '▶ Start'}
        </button>
      </div>
    </div>`;
  }).join('');
}

function goTerminal(serverId) {
  switchPanel('terminal');
  const item = $(`#term-server-list [data-id="${serverId}"]`);
  if (item) { item.click(); }
}

function goFiles(serverId) {
  switchPanel('files');
  const sel = $('#fm-server-select');
  sel.value = serverId;
  sel.dispatchEvent(new Event('change'));
}

async function powerAction(serverId, op) {
  const r = await api('api/status.php', { action: 'power', server: serverId, op }, 'POST');
  toast(r.error ? r.error : `${op} command sent to ${SERVER_MAP[serverId]?.label}`, r.error ? 'error' : 'success');
  setTimeout(loadOverview, 2000);
}

// ════════════════════════════════════════════════════════════════
// TERMINAL
// ════════════════════════════════════════════════════════════════
let termState = { serverId: null, connected: false, polling: null, history: [], histIdx: -1 };

function buildTermServerList() {
  const list = $('#term-server-list');
  list.innerHTML = SERVERS.map(s => `
    <div class="term-server-item" data-id="${s.id}">
      <div class="term-dot" style="background:${s.color}"></div>
      <span class="term-server-name">${s.label}</span>
    </div>`).join('');
  list.querySelectorAll('.term-server-item').forEach(item => {
    item.addEventListener('click', () => {
      list.querySelectorAll('.term-server-item').forEach(i => i.classList.remove('active'));
      item.classList.add('active');
      const id = item.dataset.id;
      if (termState.connected && termState.serverId !== id) termDisconnect();
      termState.serverId = id;
      const srv = SERVER_MAP[id];
      $('#term-title').textContent = srv.host + ' — ' + srv.label;
      $('#term-prompt-label').textContent = srv.ssh_user ? `${srv.ssh_user}@${srv.host}$` : '$';
      $('#term-connect-btn').style.display = '';
    });
  });
}

function termPrint(text, cls = '') {
  const out = $('#term-output');
  text.split('\n').forEach(line => {
    if (!line) return;
    const div = document.createElement('div');
    div.className = 'line ' + cls;
    div.textContent = line;
    out.appendChild(div);
  });
  const screen = $('#term-screen');
  screen.scrollTop = screen.scrollHeight;
}

async function termConnect() {
  if (!termState.serverId) { toast('Select a server first', 'error'); return; }
  termPrint(`Connecting to ${SERVER_MAP[termState.serverId].host}…`, 'info');
  const r = await api('api/terminal.php', { action: 'connect', server: termState.serverId }, 'POST');
  if (r.error) { termPrint('Error: ' + r.error, 'err'); toast(r.error, 'error'); return; }
  termState.connected = true;
  termSetUI(true);
  termState.polling = setInterval(termPoll, 250);
  toast('Terminal connected', 'success');
}

async function termPoll() {
  const r = await api('api/terminal.php', { action: 'output', server: termState.serverId });
  if (r.output) termPrint(r.output);
  if (!r.connected && termState.connected) termDisconnect();
}

async function termSend(input) {
  if (!termState.connected) return;
  termPrint('$ ' + input, 'cmd');
  termState.history.unshift(input);
  termState.histIdx = -1;
  await api('api/terminal.php', { action: 'input', server: termState.serverId, data: input + '\n' }, 'POST');
  $('#term-input').value = '';
}

async function termDisconnect() {
  if (termState.polling) clearInterval(termState.polling);
  if (termState.serverId && termState.connected) {
    await api('api/terminal.php', { action: 'disconnect', server: termState.serverId }, 'POST');
  }
  termState.connected = false;
  termSetUI(false);
  termPrint('Session ended.', 'info');
}

function termSetUI(connected) {
  $('#term-input').disabled = !connected;
  $('#term-send-btn').disabled = !connected;
  $('#term-connect-btn').style.display = connected ? 'none' : '';
  $('#term-disconnect-btn').style.display = connected ? '' : 'none';
  $('#term-disconnected').style.display = connected ? 'none' : '';
  $('#term-output').style.display = connected ? '' : 'none';
  $('#term-status-dot').className = 'term-status-dot' + (connected ? ' connected' : '');
  $('#term-status-text').textContent = connected ? 'Connected to ' + (termState.serverId ? SERVER_MAP[termState.serverId]?.host : '…') : 'Disconnected';
}

$('#term-connect-btn').addEventListener('click', termConnect);
$('#term-disconnect-btn').addEventListener('click', termDisconnect);
$('#term-clear-btn').addEventListener('click', () => { $('#term-output').innerHTML = ''; });
$('#term-send-btn').addEventListener('click', () => termSend($('#term-input').value.trim()));
$('#term-input').addEventListener('keydown', e => {
  if (e.key === 'Enter') { termSend($('#term-input').value.trim()); }
  if (e.key === 'ArrowUp') {
    termState.histIdx = Math.min(termState.histIdx + 1, termState.history.length - 1);
    $('#term-input').value = termState.history[termState.histIdx] || '';
  }
  if (e.key === 'ArrowDown') {
    termState.histIdx = Math.max(termState.histIdx - 1, -1);
    $('#term-input').value = termState.histIdx >= 0 ? termState.history[termState.histIdx] : '';
  }
});

// ════════════════════════════════════════════════════════════════
// FILE MANAGER
// ════════════════════════════════════════════════════════════════
let fmState = { server: null, path: '/', selected: null };

function buildFmServerSelect() {
  const sel = $('#fm-server-select');
  SERVERS.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.id; opt.textContent = s.label;
    sel.appendChild(opt);
  });
}

$('#fm-server-select').addEventListener('change', e => {
  const id = e.target.value;
  if (!id) return;
  fmState.server = id;
  fmState.path = SERVER_MAP[id].dir || '/';
  loadFmDir(fmState.path);
});

async function loadFmDir(path) {
  const body = $('#fm-tree-body');
  body.innerHTML = '<div style="padding:16px;text-align:center"><span class="spinner"></span></div>';
  $('#fm-breadcrumb').textContent = path;
  const r = await api('api/files.php', { action: 'list', server: fmState.server, path });
  if (r.error) { body.innerHTML = `<div class="text-red text-sm" style="padding:12px">${r.error}</div>`; return; }
  fmState.path = path;
  const parentPath = path.replace(/\/[^/]+$/, '') || '/';
  body.innerHTML = (path !== '/' ? `<div class="fm-item" onclick="loadFmDir('${parentPath}')">
    <span class="fm-item-icon">↩</span><span class="fm-item-name text-muted">..</span></div>` : '') +
    r.items.map(item => `
    <div class="fm-item" data-path="${item.path}" data-type="${item.type}"
      onclick="${item.type==='dir' ? `loadFmDir('${item.path}')` : `openFile('${item.path}')`}">
      <span class="fm-item-icon">${item.type==='dir' ? '📁' : fileIcon(item.name)}</span>
      <span class="fm-item-name">${item.name}</span>
      ${item.type==='file'?`<span class="fm-item-size">${formatBytes(item.size)}</span>`:''}
    </div>`).join('');
}

function fileIcon(name) {
  const ext = name.split('.').pop().toLowerCase();
  const icons = { yml:'⚙', yaml:'⚙', json:'{', txt:'📝', log:'📋', jar:'☕', properties:'⚙', xml:'<>', sh:'⚡', sql:'🗄', db:'🗄' };
  return icons[ext] || '📄';
}

async function openFile(path) {
  $('#fm-placeholder').style.display = 'none';
  $('#fm-textarea').style.display = 'block';
  $('#fm-textarea').value = 'Loading…';
  $('#fm-editor-path').textContent = path;
  $('#fm-save-btn').style.display = '';
  $('#fm-download-btn').style.display = '';
  fmState.selected = path;
  const r = await api('api/files.php', { action: 'read', server: fmState.server, path });
  if (r.error) { $('#fm-textarea').value = '// Error: ' + r.error; return; }
  $('#fm-textarea').value = r.content;
}

$('#fm-save-btn').addEventListener('click', async () => {
  if (!fmState.selected) return;
  const r = await api('api/files.php', { action: 'write', server: fmState.server, path: fmState.selected, content: $('#fm-textarea').value }, 'POST');
  toast(r.error ? r.error : 'File saved (' + formatBytes(r.bytes) + ')', r.error ? 'error' : 'success');
});

$('#fm-download-btn').addEventListener('click', () => {
  if (!fmState.selected) return;
  window.open(`api/files.php?action=download&server=${fmState.server}&path=${encodeURIComponent(fmState.selected)}`);
});

$('#fm-mkdir-btn').addEventListener('click', async () => {
  const name = prompt('New folder name:');
  if (!name) return;
  const newPath = fmState.path.replace(/\/$/, '') + '/' + name;
  const r = await api('api/files.php', { action: 'mkdir', server: fmState.server, path: newPath }, 'POST');
  toast(r.error ? r.error : 'Folder created', r.error ? 'error' : 'success');
  if (!r.error) loadFmDir(fmState.path);
});

// ════════════════════════════════════════════════════════════════
// DATABASE MANAGER
// ════════════════════════════════════════════════════════════════
let dbState = { dbId: null, database: null, table: null };

function buildDbList() {
  const list = $('#db-list');
  list.innerHTML = DATABASES.map(d => `
    <div class="db-entry">
      <div class="db-entry-head" data-id="${d.id}" onclick="selectDb('${d.id}')">
        <span class="db-type-badge ${d.type}">${d.type.toUpperCase().slice(0,5)}</span>
        <span style="font-size:13px;font-weight:500;flex:1">${d.label}</span>
        <span style="font-size:14px;color:var(--muted)">▸</span>
      </div>
      <div class="db-tables" id="db-tables-${d.id}"></div>
    </div>`).join('');
}

async function selectDb(dbId) {
  dbState.dbId = dbId; dbState.database = null; dbState.table = null;
  $$('.db-entry-head').forEach(e => e.classList.remove('active'));
  $(`.db-entry-head[data-id="${dbId}"]`)?.classList.add('active');
  const tablesDiv = $(`#db-tables-${dbId}`);
  tablesDiv.innerHTML = '<div style="padding:6px 12px"><span class="spinner" style="width:12px;height:12px"></span></div>';
  const d = DB_MAP[dbId];
  const action = d.type === 'mongodb' ? 'list_tables' : 'list_dbs';
  const r = await api('api/database.php', { action, db: dbId });
  if (r.error) { tablesDiv.innerHTML = `<div class="text-red text-xs" style="padding:6px 12px">${r.error}</div>`; return; }
  if (d.type === 'mysql' || d.type === 'mariadb') {
    const dbs = r.databases || [];
    tablesDiv.innerHTML = dbs.map(db => `
      <div class="db-table-item" onclick="selectMysqlDb('${dbId}','${db}')">
        🗃 <span>${db}</span>
      </div>`).join('');
  } else if (d.type === 'sqlite') {
    await loadDbTables(dbId, '');
  } else if (d.type === 'mongodb') {
    const cols = r.collections || [];
    tablesDiv.innerHTML = cols.map(c => `
      <div class="db-table-item ${dbState.table===c?'active':''}" onclick="selectMongoCol('${dbId}','${c}')">
        ◈ <span>${c}</span>
      </div>`).join('');
  }
}

async function selectMysqlDb(dbId, database) {
  dbState.database = database;
  await loadDbTables(dbId, database);
}

async function loadDbTables(dbId, database) {
  const tablesDiv = $(`#db-tables-${dbId}`);
  tablesDiv.innerHTML = '<div style="padding:6px 12px"><span class="spinner" style="width:12px;height:12px"></span></div>';
  const r = await api('api/database.php', { action: 'list_tables', db: dbId, database });
  if (r.error) { tablesDiv.innerHTML = `<div class="text-red text-xs" style="padding:6px 12px">${r.error}</div>`; return; }
  const tables = r.tables || [];
  tablesDiv.innerHTML = (database ? `<div class="text-muted text-xs" style="padding:6px 12px 2px">📁 ${database}</div>` : '') +
    tables.map(t => `
      <div class="db-table-item" onclick="selectTable('${dbId}','${database}','${t}')">
        ⬡ <span>${t}</span>
      </div>`).join('');
}

async function selectMongoCol(dbId, col) {
  dbState.table = col;
  $('#db-query').value = '{}';
  dbState.dbId = dbId;
  runDbQuery();
}

async function selectTable(dbId, database, table) {
  dbState.dbId = dbId; dbState.database = database; dbState.table = table;
  const d = DB_MAP[dbId];
  if (d.type === 'mysql' || d.type === 'mariadb') {
    $('#db-query').value = `SELECT * FROM \`${table}\` LIMIT 50;`;
  } else if (d.type === 'sqlite') {
    $('#db-query').value = `SELECT * FROM "${table}" LIMIT 50;`;
  }
  runDbQuery();
}

async function runDbQuery() {
  if (!dbState.dbId) { toast('Select a database first', 'error'); return; }
  const d = DB_MAP[dbState.dbId];
  const query = $('#db-query').value.trim();
  const area = $('#db-result-area');
  area.innerHTML = '<div class="loading-overlay" style="position:static;background:none;padding:20px"><span class="spinner"></span></div>';
  const t0 = Date.now();

  let params = { db: dbState.dbId };
  if (d.type === 'mongodb') {
    params.action = 'query'; params.collection = dbState.table; params.filter = query;
  } else {
    params.action = 'query'; params.sql = query;
    if (dbState.database) params.database = dbState.database;
  }
  const r = await api('api/database.php', params, 'POST');
  const elapsed = Date.now() - t0;

  if (r.error) { area.innerHTML = `<div style="padding:20px;color:var(--red);font-family:var(--mono)">Error: ${r.error}</div>`; return; }

  $('#db-empty').style.display = 'none';
  const rows = r.rows || [];
  if (rows.length === 0) {
    area.innerHTML = `<div style="padding:20px;color:var(--muted);font-size:13px">${r.affected !== undefined ? `${r.affected} row(s) affected` : 'No results'} <span class="mono text-xs">(${elapsed}ms)</span></div>`;
    return;
  }
  const cols = Object.keys(rows[0]);
  area.innerHTML = `
    <div class="db-result-info">${rows.length} row${rows.length!==1?'s':''} · ${elapsed}ms</div>
    <table class="db-result-table">
      <thead><tr>${cols.map(c=>`<th>${c}</th>`).join('')}</tr></thead>
      <tbody>${rows.map(row=>`<tr>${cols.map(c=>`<td title="${String(row[c]??'').replace(/"/g,'&quot;')}">${
        String(row[c]??'NULL').slice(0,120)
      }</td>`).join('')}</tr>`).join('')}</tbody>
    </table>`;
}

$('#db-run-btn').addEventListener('click', runDbQuery);
$('#db-clear-btn').addEventListener('click', () => { $('#db-query').value = ''; });
$('#db-query').addEventListener('keydown', e => {
  if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) runDbQuery();
});

// ════════════════════════════════════════════════════════════════
// PLAYERS
// ════════════════════════════════════════════════════════════════
async function loadPlayers() {
  const grid = $('#players-grid');
  grid.innerHTML = '<div style="padding:40px;color:var(--muted);text-align:center"><span class="spinner"></span> Loading…</div>';
  const allPlayers = [];
  for (const srv of SERVERS) {
    const r = await api('api/status.php', { action: 'rcon', server: srv.id, cmd: 'list' });
    if (r.output) {
      const match = r.output.match(/online:\s*(.+)/i);
      if (match) {
        const names = match[1].split(',').map(n => n.trim()).filter(Boolean);
        names.forEach(name => allPlayers.push({ name, server: srv }));
      }
    }
  }
  if (allPlayers.length === 0) {
    grid.innerHTML = '<div style="grid-column:1/-1;padding:60px;text-align:center;color:var(--muted)"><div style="font-size:48px;margin-bottom:12px">👥</div><div>No players online</div></div>';
    return;
  }
  grid.innerHTML = allPlayers.map(p => `
    <div class="player-card">
      <div class="player-avatar">
        <img src="https://mc-heads.net/avatar/${encodeURIComponent(p.name)}/40" alt="${p.name}" loading="lazy">
      </div>
      <div class="player-info">
        <div class="player-name">${p.name}</div>
        <div class="player-server">${p.server.label}</div>
      </div>
      <div class="player-actions">
        <button class="player-action" title="Message" onclick="playerMsg('${p.server.id}','${p.name}')">✉</button>
        <button class="player-action kick" title="Kick" onclick="playerKick('${p.server.id}','${p.name}')">⚡</button>
        <button class="player-action ban" title="Ban" onclick="playerBan('${p.server.id}','${p.name}')">🚫</button>
      </div>
    </div>`).join('');
}

async function playerMsg(serverId, name) {
  const msg = prompt(`Message to ${name}:`);
  if (!msg) return;
  const r = await api('api/status.php', { action: 'rcon', server: serverId, cmd: `msg ${name} ${msg}` }, 'POST');
  toast(r.error ? r.error : `Message sent to ${name}`, r.error ? 'error' : 'success');
}

async function playerKick(serverId, name) {
  if (!confirm(`Kick ${name}?`)) return;
  const r = await api('api/status.php', { action: 'rcon', server: serverId, cmd: `kick ${name}` }, 'POST');
  toast(r.error ? r.error : `${name} kicked`, r.error ? 'error' : 'success');
  setTimeout(loadPlayers, 1500);
}

async function playerBan(serverId, name) {
  const reason = prompt(`Ban reason for ${name}:`, 'Banned by admin');
  if (!reason) return;
  const r = await api('api/status.php', { action: 'rcon', server: serverId, cmd: `ban ${name} ${reason}` }, 'POST');
  toast(r.error ? r.error : `${name} banned`, r.error ? 'error' : 'success');
  setTimeout(loadPlayers, 1500);
}

// ════════════════════════════════════════════════════════════════
// INIT
// ════════════════════════════════════════════════════════════════
buildTermServerList();
buildFmServerSelect();
buildDbList();
loadOverview();

// Auto-refresh overview every 30s
setInterval(() => {
  if ($('#panel-overview').classList.contains('active')) loadOverview();
}, 30000);
</script>
</body>
</html>
