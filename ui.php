<?php
require_once __DIR__ . '/i18n.php';
/** ui.php -- shared layout for the tickets / account pages (matches the system's dark/light theme). */

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function ui_badge(string $text, string $kind): string {
    return '<span class="badge b-' . h(strtolower(preg_replace('/[^a-z]+/i', '-', $kind))) . '">' . h($text) . '</span>';
}

function ui_head(string $title, string $active = ''): void {
    $u = auth_current();
    $links = [
        'tickets' => ['tickets.php',       '🎫 Tickets'],
        'new'     => ['ticket_new.php',    '➕ New ticket'],
        'track'   => ['ticket_track.php',  '🔎 Tracking'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($title) ?> - IT Asset Monitoring Management</title>
<style>
:root{color-scheme:dark;--bg:#060c16;--surface:rgba(11,24,42,.95);--surface-2:rgba(15,33,68,.88);--text:#eaf4ff;--muted:#9bb3d6;--primary:#3ddcff;--primary-ink:#04202b;--border:rgba(98,193,255,.16);--danger:#ff5f78;--ok:#69dc8f;--warn:#ffc857;--shadow:0 24px 70px rgba(3,29,55,.45)}
[data-theme="light"]{color-scheme:light;--bg:#f4fbff;--surface:#fff;--surface-2:#eaf6ff;--text:#10233c;--muted:#56728e;--primary:#1d7ed6;--primary-ink:#fff;--border:#cfe2f4;--danger:#c73d4d;--ok:#2a8a45;--warn:#b7791f;--shadow:0 20px 60px rgba(29,126,214,.12)}
*{box-sizing:border-box}
body{margin:0;font-family:"Segoe UI",Tahoma,Geneva,Verdana,sans-serif;background:var(--bg);color:var(--text)}
a{color:inherit}
.wrap{max-width:1180px;margin:0 auto;padding:20px}
.topnav{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:18px}
.topnav .sp{flex:1}
.topnav a,.btn,button.btn{display:inline-block;background:var(--primary);color:var(--primary-ink);padding:9px 14px;border-radius:999px;text-decoration:none;border:0;cursor:pointer;font-weight:700;font-size:.92rem;font-family:inherit}
.topnav a.nav{background:var(--surface-2);color:var(--text);border:1px solid var(--border)}
.topnav a.nav.on{background:var(--primary);color:var(--primary-ink)}
.topnav a.av-link{display:inline-flex;align-items:center;gap:8px;background:transparent;color:var(--text);border:0;padding:0 4px;border-radius:0;font-size:.92rem}
.topnav a.av-link .av-name{white-space:nowrap}
.btn.ghost{background:var(--surface-2);color:var(--text);border:1px solid var(--border)}
.btn.danger{background:var(--danger);color:#fff}
.btn.sm{padding:6px 11px;font-size:.82rem}
.card{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);padding:20px;margin-bottom:18px}
h1{margin:0 0 4px;font-size:1.6rem} h2{margin:0 0 12px;font-size:1.15rem}
.muted{color:var(--muted)} small{color:var(--muted)}
.grid{display:grid;gap:14px;grid-template-columns:repeat(2,minmax(0,1fr))} .grid3{grid-template-columns:repeat(3,minmax(0,1fr))} .grid4{grid-template-columns:repeat(4,minmax(0,1fr))}
.full{grid-column:1/-1}
label{display:block;margin-bottom:5px;font-weight:700;font-size:.92rem}
input,select,textarea{width:100%;padding:11px 13px;border:1px solid var(--border);border-radius:12px;background:var(--surface-2);color:var(--text);font-family:inherit;font-size:.95rem}
textarea{min-height:110px;resize:vertical}
table{width:100%;border-collapse:collapse}
th,td{padding:11px 10px;border-bottom:1px solid var(--border);text-align:left;vertical-align:top;font-size:.93rem}
th{background:var(--surface-2);font-size:.82rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
tr:hover td{background:rgba(61,220,255,.04)}
.msg{padding:12px 15px;border-radius:12px;margin-bottom:14px;border:1px solid}
.msg.ok{background:rgba(105,220,143,.12);border-color:rgba(105,220,143,.35)} .msg.err{background:rgba(255,95,120,.12);border-color:rgba(255,95,120,.35)}
.badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:.78rem;font-weight:700;white-space:nowrap}
.b-open{background:rgba(61,160,255,.18);color:#7cc2ff}.b-in-progress{background:rgba(255,200,87,.18);color:var(--warn)}
.b-on-hold{background:rgba(160,170,190,.2);color:var(--muted)}.b-resolved{background:rgba(105,220,143,.18);color:var(--ok)}
.b-closed{background:rgba(120,130,150,.2);color:var(--muted)}
.b-low{background:rgba(160,170,190,.18);color:var(--muted)}.b-medium{background:rgba(61,160,255,.18);color:#7cc2ff}
.b-high{background:rgba(255,160,60,.2);color:#ffa94d}.b-critical{background:rgba(255,95,120,.22);color:var(--danger)}
.chips{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px}
.chip{display:block;padding:12px 16px;border-radius:14px;background:var(--surface-2);border:1px solid var(--border);text-decoration:none;min-width:110px}
.chip strong{display:block;font-size:1.5rem} .chip.on{outline:2px solid var(--primary)}
.steps{display:flex;gap:0;margin:14px 0}
.step{flex:1;text-align:center;font-size:.8rem;color:var(--muted);position:relative;padding-top:22px}
.step:before{content:"";position:absolute;top:6px;left:0;right:0;height:3px;background:var(--border)}
.step:after{content:"";position:absolute;top:0;left:50%;margin-left:-7px;width:14px;height:14px;border-radius:50%;background:var(--border)}
.step.done{color:var(--text)} .step.done:before,.step.done:after{background:var(--ok)}
.step.now{color:var(--text);font-weight:700} .step.now:after{background:var(--primary);box-shadow:0 0 0 4px rgba(61,220,255,.25)}
.timeline{list-style:none;margin:0;padding:0}
.timeline li{padding:0 0 14px 18px;border-left:2px solid var(--border);margin-left:6px;position:relative}
.timeline li:before{content:"";position:absolute;left:-6px;top:4px;width:10px;height:10px;border-radius:50%;background:var(--primary)}
.kv{display:grid;grid-template-columns:150px 1fr;gap:6px 12px} .kv dt{color:var(--muted)} .kv dd{margin:0}
.pre{white-space:pre-wrap}
.actions{display:flex;flex-wrap:wrap;gap:8px}
.pager{display:flex;gap:6px;flex-wrap:wrap;margin-top:14px}
.pager a,.pager span{padding:6px 11px;border-radius:10px;border:1px solid var(--border);text-decoration:none}
.pager .cur{background:var(--primary);color:var(--primary-ink)}
@media(max-width:820px){.grid,.grid3,.grid4{grid-template-columns:1fr}.kv{grid-template-columns:1fr}table,thead,tbody,tr,th,td{display:block}thead{display:none}tr{border:1px solid var(--border);border-radius:12px;margin-bottom:10px;padding:6px}td{border:0;padding:5px 8px}td[data-l]:before{content:attr(data-l) ": ";color:var(--muted);font-weight:700}}
.nav-drop{position:relative;display:inline-block}
.topnav summary.nav{list-style:none;display:inline-block;padding:9px 14px;border-radius:999px;background:var(--surface-2);color:var(--text);border:1px solid var(--border);font-weight:700;font-size:.92rem;cursor:pointer}
.topnav summary.nav::-webkit-details-marker{display:none}
.topnav summary.nav.on{background:var(--primary);color:var(--primary-ink)}
.nav-menu{position:absolute;top:calc(100% + 6px);right:0;min-width:270px;background:var(--surface);border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow);padding:6px;z-index:50}
.topnav .nav-menu a{display:block;background:transparent;color:var(--text);border:0;padding:10px 12px;border-radius:10px;font-weight:700;font-size:.92rem}
.topnav .nav-menu a:hover{background:var(--surface-2)}
.topnav .nav-menu a small{display:block;font-weight:400;color:var(--muted);font-size:.8rem}
.topnav .lang-select{width:auto;min-width:130px;padding:8px 12px;border-radius:999px}
@media print{.topnav,.no-print{display:none!important}body{background:#fff;color:#000}}
</style>
<script>
// Same behavior as the other pages: do not redirect to landing.php when coming from an in-app link
document.addEventListener('click',function(e){var a=e.target.closest('a');if(!a)return;var h=a.getAttribute('href')||'';
if(!h||/^(https?:|mailto:|#|javascript:)/.test(h))return;try{sessionStorage.setItem('app_nav_next','1')}catch(_){}} ,true);
document.addEventListener('submit',function(){try{sessionStorage.setItem('app_nav_next','1')}catch(_){}},true);
</script>
</head>
<body>
<div class="wrap">
<div class="topnav">
    <a class="nav" href="monitoring_index.php">← Dashboard</a>
    <?php foreach ($links as $key => [$href, $label]): ?>
        <a class="nav<?= $active === $key ? ' on' : '' ?>" href="<?= h($href) ?>"><?= $label ?></a>
    <?php endforeach; ?>
    <details class="nav-drop">
        <summary class="nav<?= in_array($active, ['account', 'users'], true) ? ' on' : '' ?>">⚙️ Account ▾</summary>
        <div class="nav-menu">
            <a href="account_settings.php">👤 My account <small>(name, picture, password)</small></a>
            <?php if (auth_is_super($u)): ?>
                <a href="manage_users.php">👥 IT accounts <small>(add, edit, delete staff)</small></a>
            <?php endif; ?>
        </div>
    </details>
    <span class="sp"></span>
    <?= avatar_block() ?><small><?= $u ? ' · ' . ($u['role'] === ROLE_SUPER ? 'Super IT' : 'IT Staff') : '' ?></small>
    <?= i18n_selector() ?>
    <button type="button" class="btn ghost sm" id="themeToggle">☀️ Light</button>
    <?php if (empty($GLOBALS['ui_hide_logout'])): ?><a class="nav" href="logout.php">Logout</a><?php endif; ?>
</div>
<?php if ($m = get_flash('success')): ?><div class="msg ok"><?= h($m) ?></div><?php endif; ?>
<?php if ($m = get_flash('error')): ?><div class="msg err"><?= h($m) ?></div><?php endif; ?>
<?php
}

function ui_foot(): void { ?>
</div>
<script>
(function(){var r=document.documentElement,t=document.getElementById('themeToggle'),s=null;
try{s=localStorage.getItem('app-theme')}catch(_){}
r.setAttribute('data-theme',s||'dark');
function lab(){t.textContent=r.getAttribute('data-theme')==='dark'?'☀️ '+(window.t?window.t('Light'):'Light'):'🌙 '+(window.t?window.t('Dark'):'Dark')}lab();
t.addEventListener('click',function(){var n=r.getAttribute('data-theme')==='dark'?'light':'dark';r.setAttribute('data-theme',n);try{localStorage.setItem('app-theme',n)}catch(_){}lab()})})();
</script>
<?php require_once __DIR__ . '/i18n.php'; echo i18n_apply(); ?>
</body>
</html>
<?php
}
