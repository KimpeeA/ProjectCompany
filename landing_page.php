<?php
require_once __DIR__ . '/i18n.php';
require_once 'config.php';

// Prepare site-wide metrics for the landing page
$system_status = 'Operational';
$active_requests = $for_po = $for_cheque = $pending_approval = $in_purchasing = 0;
$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    $submitted_username = trim($_POST['username']);
    $submitted_password = trim($_POST['password']);

    // 1) Personal IT staff / Super IT account (users table)
    require_once __DIR__ . '/auth.php';
    $dbUser = auth_login($submitted_username, $submitted_password);
    if ($dbUser) {
        auth_start_session($dbUser);
        header('Location: it_dashboard.php');
        exit;
    }
    // [DEBUG - TEMPORARY] show why login failed; remove afterwards
    $GLOBALS['login_debug'] = '';
    try {
        $dbg = get_db()->prepare("SELECT role, active, password_hash FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $dbg->execute([$submitted_username]);
        $r = $dbg->fetch(PDO::FETCH_ASSOC);
        $GLOBALS['login_debug'] = $r
            ? ' [DEBUG] role=' . $r['role'] . ' active=' . $r['active'] . ' verify=' . (password_verify($submitted_password, $r['password_hash']) ? 'OK' : 'MALI') . ' db=' . MYSQL_DATABASE
            : ' [DEBUG] no such user; db=' . MYSQL_DATABASE;
    } catch (Throwable $e) {
        $GLOBALS['login_debug'] = ' [DEBUG] ' . $e->getMessage();
    }

    $credentials = [
        'IT' => [
            'password' => 'ItDEPT2026@!',
            'redirect' => 'it_dashboard.php'
        ],
        'ACCOUNTING' => [
            'password' => 'ACCTG2026@!',
            'redirect' => 'accounting/index.php'
        ],
        'PURCHASING' => [
            'password' => 'PURCH2026@!',
            'redirect' => 'purchasing/index.php'
        ]
    ];

    $normalized_username = strtoupper($submitted_username);

    $legacyBlocked = ($normalized_username === 'IT' && defined('LEGACY_IT_LOGIN') && LEGACY_IT_LOGIN === false);
    if (!$legacyBlocked && isset($credentials[$normalized_username]) && $credentials[$normalized_username]['password'] === $submitted_password) {
        $_SESSION['portal_user'] = $normalized_username;
        $_SESSION['portal_role'] = $normalized_username;
        $_SESSION['username'] = $normalized_username;
        $_SESSION['user_id'] = 1;

        header('Location: ' . $credentials[$normalized_username]['redirect']);
        exit;
    }

    $login_error = 'Invalid username or password.' . ($GLOBALS['login_debug'] ?? '');
}

try {
    $pdo = get_db();

    // Normalize a few legacy statuses (safe to run repeatedly)
    $pdo->exec("UPDATE requests SET status = 'For Approval' WHERE status IN ('For approval', 'For approval (boss)')");
    $pdo->exec("UPDATE requests SET status = 'Processed' WHERE status IN ('Done')");
    $pdo->exec("UPDATE requests SET status = 'Cheque (For Release)' WHERE status IN ('Cheque', 'Accounting')");

    $stmt = $pdo->query("SELECT COUNT(*) FROM requests WHERE status NOT IN ('Processed','Done')");
    $active_requests = (int) $stmt->fetchColumn();

    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE request_date = ?");
    $stmt->execute([$today]);
    $completed_today = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM requests WHERE status IN ('For Approval','For approval','For approval (boss)','For Approval (boss)')");
    $pending_approval = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM requests WHERE status IN ('Purchasing', 'Purchasing (For PO)', 'Purchasing PO')");
    $for_po = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM requests WHERE status IN ('Waiting for cheque')");
    $for_cheque = (int) $stmt->fetchColumn();

} catch (Exception $e) {
    $system_status = 'Offline';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>IT Asset Request Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
:root {
    --bg-main: #0b0f19;
    --text-main: #f9fafb;
    --text-muted: #9ca3af;
    --accent: #38bdf8;
    --accent-gradient: linear-gradient(135deg, #38bdf8 0%, #6366f1 100%);
    --border: rgba(255, 255, 255, 0.08);
}
* { 
    box-sizing: border-box; 
    margin: 0;
    padding: 0;
}

@keyframes scanlines {
  0% { transform: translateY(0); }
  100% { transform: translateY(10px); }
}

body {
    font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
    background: linear-gradient(135deg, #000814 0%, #020519 100%);
    background-attachment: fixed;
    color: var(--text-main);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: repeating-linear-gradient(0deg, rgba(0, 255, 255, 0.03) 0px, transparent 2px, transparent 4px, rgba(0, 255, 255, 0.03) 6px);
    pointer-events: none;
    z-index: 1;
    animation: scanlines 8s linear infinite;
}
.landing-container {
    width: 100%;
    max-width: 1000px;
    padding: 20px;
    position: relative;
    z-index: 2;
}
.hero-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    align-items: center;
}
.hero-content h1 {
    font-size: 3rem;
    font-weight: 900;
    margin-bottom: 20px;
    line-height: 1.2;
    background: linear-gradient(135deg, #00ffff 0%, #bf00ff 50%, #ff00ff 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    filter: drop-shadow(0 0 20px rgba(0, 255, 255, 0.4)) drop-shadow(0 0 40px rgba(191, 0, 255, 0.2));
    animation: neonPulse 3s ease-in-out infinite;
}

@keyframes neonPulse {
  0%, 100% { 
    filter: drop-shadow(0 0 20px rgba(0, 255, 255, 0.4)) drop-shadow(0 0 40px rgba(191, 0, 255, 0.2));
  }
  50% { 
    filter: drop-shadow(0 0 30px rgba(0, 255, 255, 0.6)) drop-shadow(0 0 60px rgba(191, 0, 255, 0.4));
  }
}
.hero-content p {
    font-size: 1.1rem;
    color: #00ffff;
    margin-bottom: 30px;
    line-height: 1.6;
    text-shadow: 0 0 10px rgba(0, 255, 255, 0.3);
}
.feature-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 40px;
}
.feature-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 12px;
    border-radius: 4px;
    background: rgba(0, 255, 255, 0.05);
    border: 1px solid rgba(0, 255, 255, 0.1);
    transition: all 0.2s ease;
}
.feature-item:hover {
    background: transparent;
    border-color: rgba(191, 0, 255, 0.45);
    box-shadow: none;
}
.feature-item:hover .feature-text strong {
    color: #bf00ff;
}
.feature-item:hover .feature-text span {
    color: #00ffff;
}
.feature-icon {
    width: 24px;
    height: 24px;
    background: linear-gradient(135deg, #00ffff 0%, #bf00ff 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #000;
    font-size: 0.85rem;
    font-weight: 700;
    flex-shrink: 0;
    margin-top: 2px;
    box-shadow: 0 0 15px rgba(0, 255, 255, 0.4);
}
.feature-text {
    flex: 1;
}
.feature-text strong {
    display: block;
    color: var(--text-main);
    margin-bottom: 4px;
}
.feature-text span {
    color: #7dd3fc;
    font-size: 0.9rem;
}
.cta-buttons {
    display: flex;
    gap: 12px;
}
.btn-landing {
    padding: 14px 32px;
    border-radius: 4px;
    font-weight: 700;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}
.btn-primary-landing {
    background: linear-gradient(135deg, #00ffff 0%, #bf00ff 100%);
    color: #000;
    font-weight: 800;
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.5), 0 0 40px rgba(191, 0, 255, 0.3), 0 0 1px rgba(0, 255, 255, 0.8) inset;
    position: relative;
    overflow: hidden;
    border: 2px solid rgba(0, 255, 255, 0.6);
    text-transform: uppercase;
    letter-spacing: 0.1em;
}
.btn-primary-landing::before {
    content: none;
}
.btn-primary-landing:hover {
    background: transparent;
    color: #bf00ff;
    border-color: #00ffff;
    box-shadow: none;
    filter: none;
    transform: none;
}
.btn-secondary-landing {
    background: transparent;
    border: 2px solid #00ffff;
    color: #00ffff;
    box-shadow: 0 0 15px rgba(0, 255, 255, 0.2) inset;
}
.btn-secondary-landing:hover {
    color: #bf00ff;
    border-color: #bf00ff;
    text-decoration: none;
    box-shadow: none;
}

/* Light theme (toggle at the top-right corner) */
[data-theme="light"] {
    --text-main: #10233c;
    --text-muted: #4a6785;
    --accent: #1d7ed6;
    --border: rgba(16, 35, 60, 0.12);
}
[data-theme="light"] body {
    background: linear-gradient(135deg, #f4fbff 0%, #e2f0fc 100%);
    background-attachment: fixed;
    color: #10233c;
}
[data-theme="light"] body::before {
    background: repeating-linear-gradient(0deg, rgba(29, 126, 214, 0.05) 0px, transparent 2px, transparent 4px, rgba(29, 126, 214, 0.05) 6px);
}
[data-theme="light"] .hero-content p { color: #0b5394; text-shadow: none; }
[data-theme="light"] .feature-item { background: rgba(29, 126, 214, 0.06); border-color: rgba(29, 126, 214, 0.22); }
[data-theme="light"] .feature-text span { color: #2f5f8a; }
[data-theme="light"] .feature-text strong { color: #10233c; }
[data-theme="light"] .feature-item:hover .feature-text span { color: #1d7ed6; }
[data-theme="light"] .visual-box { background: #ffffff !important; border-color: rgba(29, 126, 214, 0.25) !important; box-shadow: 0 12px 40px rgba(29, 126, 214, 0.15) !important; }
[data-theme="light"] .visual-stat-label { color: #4a6785; }
[data-theme="light"] .visual-stat-value { color: #1d7ed6; }
[data-theme="light"] .modal-content { background: #ffffff; border-color: rgba(29, 126, 214, 0.4); box-shadow: 0 10px 50px rgba(29, 126, 214, 0.2); }
[data-theme="light"] .login-input { background: #f4f9ff; color: #10233c; border-color: rgba(29, 126, 214, 0.3); }
[data-theme="light"] .login-input::placeholder { color: #6b87a3; }
.theme-toggle-fixed {
    position: fixed;
    top: 14px;
    right: 14px;
    z-index: 3000;
    padding: 9px 16px;
    border-radius: 999px;
    border: 1px solid rgba(56, 189, 248, 0.5);
    background: rgba(5, 15, 35, 0.85);
    color: #e6f7ff;
    font-weight: 700;
    font-size: 0.88rem;
    cursor: pointer;
}
[data-theme="light"] .theme-toggle-fixed { background: #ffffff; color: #10233c; border-color: rgba(29, 126, 214, 0.4); }

.btn-header-login {
    width: 100%;
    max-width: 400px;
    padding: 14px 32px;
    border-radius: 4px;
    border: 2px solid rgba(0, 255, 255, 0.6);
    background: linear-gradient(135deg, #00ffff 0%, #bf00ff 100%);
    color: #000;
    font-weight: 800;
    font-size: 0.95rem;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 0 25px rgba(0, 255, 255, 0.5), 0 0 50px rgba(191, 0, 255, 0.3), 0 0 2px rgba(0, 255, 255, 0.8) inset;
    font-family: 'Inter', sans-serif;
    overflow: hidden;
    position: relative;
}

.btn-header-login::before {
    content: none;
}

.btn-header-login:hover {
    background: transparent;
    color: #bf00ff;
    border-color: #00ffff;
    box-shadow: none;
    filter: none;
    transform: none;
}
.hero-visual {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 18px;
    perspective: 1000px;
}
.visual-box {
    width: 100%;
    max-width: 400px;
    background: rgba(0, 15, 40, 0.9);
    border: 2px solid rgba(0, 255, 255, 0.3);
    border-radius: 8px;
    padding: 30px;
    backdrop-filter: blur(10px);
    box-shadow: 0 0 30px rgba(0, 255, 255, 0.2), 0 0 60px rgba(191, 0, 255, 0.1);
}
.visual-header {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
}
.visual-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: rgba(0, 255, 255, 0.2);
    box-shadow: 0 0 8px rgba(0, 255, 255, 0.1);
}
.visual-dot.active {
    background: #00ffff;
    box-shadow: 0 0 15px rgba(0, 255, 255, 0.6);
}
.visual-stat {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid rgba(0, 255, 255, 0.1);
}
.visual-stat:last-child {
    border-bottom: none;
}
.visual-stat-label {
    color: #7dd3fc;
    font-size: 0.9rem;
}
.visual-stat-value {
    color: #00ffff;
    font-weight: 700;
    font-size: 1.1rem;
    text-shadow: 0 0 10px rgba(0, 255, 255, 0.3);
}
.badge-system {
    display: inline-block;
    background: rgba(0, 255, 255, 0.1);
    border: 2px solid rgba(0, 255, 255, 0.4);
    color: #00ffff;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 700;
    margin-bottom: 16px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    box-shadow: 0 0 10px rgba(0, 255, 255, 0.2);
}
 .login-form {
    margin-top: 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-width: 360px;
}
.login-fields {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.login-input {
    width: 100%;
    padding: 12px 14px;
    border: 2px solid rgba(0, 255, 255, 0.2);
    border-radius: 4px;
    background: rgba(0, 15, 40, 0.8);
    color: #00ffff;
    outline: none;
    font-family: 'Inter', sans-serif;
    transition: all 0.2s ease;
    text-transform: none;
    font-size: 0.85rem;
    letter-spacing: 0.02em;
}
.login-input:focus {
    border-color: rgba(0, 255, 255, 0.8);
    background: rgba(0, 255, 255, 0.1);
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.3);
}
.login-input::placeholder {
    color: rgba(0, 255, 255, 0.4);
}
.login-submit {
    padding: 12px 20px;
    border: none;
    border-radius: 4px;
    background: linear-gradient(135deg, #00ffff 0%, #bf00ff 100%);
    color: #000;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.4), 0 0 40px rgba(191, 0, 255, 0.2);
    text-transform: uppercase;
    letter-spacing: 0.1em;
}
.login-submit:hover {
    background: transparent;
    color: #bf00ff;
    border: 2px solid rgba(0, 255, 255, 0.8);
    transform: none;
    box-shadow: none;
    filter: none;
}
.login-error {
    color: #ff6b9d;
    font-size: 0.9rem;
    text-shadow: 0 0 10px rgba(255, 107, 157, 0.3);
}
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(4px);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}
.modal-overlay.active {
    display: flex;
}
.modal-content {
    background: linear-gradient(135deg, rgba(0, 10, 30, 0.98) 0%, rgba(5, 10, 25, 0.98) 100%);
    border: 2px solid rgba(0, 255, 255, 0.4);
    border-radius: 8px;
    padding: 48px;
    max-width: 400px;
    width: 100%;
    box-shadow: 0 0 50px rgba(0, 255, 255, 0.4), 0 0 100px rgba(191, 0, 255, 0.2), 0 0 1px rgba(0, 255, 255, 0.6) inset;
    position: relative;
    backdrop-filter: blur(10px);
}
.modal-header {
    margin-bottom: 24px;
    text-align: center;
}
.modal-header h2 {
    font-size: 1.8rem;
    font-weight: 800;
    background: linear-gradient(135deg, #00ffff 0%, #bf00ff 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.5px;
    text-shadow: 0 0 20px rgba(0, 255, 255, 0.3);
}
.modal-close {
    position: absolute;
    top: 16px;
    right: 16px;
    width: 32px;
    height: 32px;
    border: 2px solid rgba(0, 255, 255, 0.3);
    background: rgba(0, 255, 255, 0.1);
    color: #00ffff;
    font-size: 1.5rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    transition: all 0.3s ease;
    box-shadow: 0 0 10px rgba(0, 255, 255, 0.2) inset;
}
.modal-close:hover {
    background: rgba(0, 255, 255, 0.2);
    border-color: rgba(0, 255, 255, 0.7);
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.5);
    color: #00ffff;
}
@media (max-width: 768px) {
    .hero-grid {
        grid-template-columns: 1fr;
        gap: 40px;
    }
    .hero-content h1 {
        font-size: 2rem;
    }
    .cta-buttons {
        flex-direction: column;
    }
    .btn-landing {
        width: 100%;
    }
    .login-form {
        max-width: 100%;
    }
    .modal-content {
        padding: 32px 24px;
        max-width: 90%;
    }
}
</style>
</head>
<body>
<div class=landing-container>
    <div class=hero-grid>
        <div class=hero-content>
            <div style="color: #7dd3fc; font-size: 0.78rem; font-weight: 800; margin-bottom: 8px; letter-spacing: 0.14em; text-shadow: 0 0 8px rgba(56, 189, 248, 0.22); text-transform: uppercase; display:inline-block;">IT Asset Management System</div>
            <h1 style="font-size:3rem; line-height:1.05;">Streamline Your Asset Request Workflow</h1>
            <p>Manage IT hardware requests, track approvals, and optimize your procurement process with an intuitive, enterprise-grade portal.</p>
            <div class=feature-list>
                <div class=feature-item>
                    <div class=feature-icon>✓</div>
                    <div class=feature-text>
                        <strong>Smart Request Tracking</strong>
                        <span>Monitor asset requests through every approval stage</span>
                    </div>
                </div>
                <div class=feature-item>
                    <div class=feature-icon>✓</div>
                    <div class=feature-text>
                        <strong>Real-time Analytics</strong>
                        <span>Dashboard metrics on daily, weekly, monthly, and yearly trends</span>
                    </div>
                </div>
                <div class=feature-item>
                    <div class=feature-icon>✓</div>
                    <div class=feature-text>
                        <strong>File Management</strong>
                        <span>Attach photos and approval documents</span>
                    </div>
                </div>
                <div class=feature-item>
                    <div class=feature-icon>✓</div>
                    <div class=feature-text>
                        <strong>Asset Handling</strong>
                        <span>Accountability is easy to track and make</span>
                    </div>
                </div>
            </div>
            <div class=cta-buttons>
            </div>
        </div>
        <div class=hero-visual>
            <div class=visual-box>
                <div class=visual-header>
                    <div class=visual-dot active></div>
                    <div class=visual-dot></div>
                    <div class=visual-dot></div>
                </div>
                <div style="margin-bottom: 30px;">
                    <h5 style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 12px;">System Status</h5>
                    <div style="background: rgba(56, 189, 248, 0.06); border-left: 3px solid var(--accent); padding: 12px; border-radius: 4px; font-size: 0.9rem;">
                        <strong><?php echo htmlspecialchars($system_status); ?></strong>
                    </div>
                </div>
                <div style="margin-bottom: 20px;">
                    <h5 style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 12px;">Active Requests</h5>
                    <div style="font-size: 2rem; font-weight: 700; color: var(--accent);"><?php echo (int) $active_requests; ?></div>
                </div>
                <div>
                    <h5 style=font-size: 0.9rem; color: var(--text-muted); margin-bottom: 12px;>Activity</h5>
                    <div class=visual-stat>
                        <span class=visual-stat-label>FOR PO</span>
                        <span class=visual-stat-value><?php echo (int) $for_po; ?></span>
                    </div>
                    <div class=visual-stat>
                        <span class=visual-stat-label>FOR CHEQUE</span>
                        <span class=visual-stat-value><?php echo (int) $for_cheque; ?></span>
                    </div>
                </div>
            </div>
            <a href="report_issue.php" class="btn-header-login" style="display:block;text-align:center;text-decoration:none;margin-bottom:12px;">Report a Problem / Maintenance</a>
            <a href="public_track.php" class="btn-header-login" style="display:block;text-align:center;text-decoration:none;margin-bottom:12px;">Track My Report</a>
            <button id="loginBtn" type="button" class="btn-header-login">IT Staff / Super IT Login</button>
        </div>
    </div>
</div>

<div id="loginModal" class="modal-overlay">
    <div class="modal-content">
        <button id="modalClose" type="button" class="modal-close">✕</button>
        <div class="modal-header">
            <h2>IT Staff / Super IT Login</h2>
        </div>
        <form method="post" class="login-form" autocomplete="off">
            <div class="login-fields">
                <input type="text" name="username" class="login-input" placeholder="Username" required autofocus autocapitalize="none" autocorrect="off" spellcheck="false" />
                <input type="password" id="loginPassword" name="password" class="login-input" placeholder="Password" required autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="current-password" />
                <label style="display:flex;align-items:center;gap:8px;font-size:.9rem;cursor:pointer;opacity:.9">
                    <input type="checkbox" id="showLoginPassword" style="width:auto;margin:0"> Show password
                </label>
            </div>
            <button type="submit" class="login-submit">Login</button>
            <?php if (!empty($login_error)) { echo '<div class="login-error">' . htmlspecialchars($login_error) . '</div>'; } ?>
        </form>
    </div>
</div>

<script>
    (function() {
        function initLoginModal() {
            const loginBtn = document.getElementById('loginBtn');
            const loginModal = document.getElementById('loginModal');
            const modalClose = document.getElementById('modalClose');

            if (!loginBtn || !loginModal || !modalClose) {
                return;
            }

            loginBtn.addEventListener('click', function() {
                loginModal.classList.add('active');
            });

            modalClose.addEventListener('click', function() {
                loginModal.classList.remove('active');
            });

            const showPw = document.getElementById('showLoginPassword');
            const pwInput = document.getElementById('loginPassword');
            if (showPw && pwInput) {
                showPw.addEventListener('change', function() {
                    pwInput.type = showPw.checked ? 'text' : 'password';
                });
            }

            loginModal.addEventListener('click', function(e) {
                if (e.target === loginModal) {
                    loginModal.classList.remove('active');
                }
            });

        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initLoginModal);
        } else {
            initLoginModal();
        }
    })();
</script>

<div style="position:fixed;right:14px;bottom:14px;display:flex;gap:8px;align-items:center;z-index:10;"><?= i18n_selector() ?><button id="themeToggle" type="button" class="theme-toggle-fixed" style="position:static">🌙 Dark</button></div>
<script>
(function () {
    var root = document.documentElement;
    var btn = document.getElementById('themeToggle');
    var saved = null;
    try { saved = localStorage.getItem('app-theme'); } catch (e) {}
    function apply(theme) {
        root.setAttribute('data-theme', theme);
        btn.textContent = theme === 'dark' ? '☀️ ' + (window.t ? window.t('Light') : 'Light') : '🌙 ' + (window.t ? window.t('Dark') : 'Dark');
    }
    apply(saved === 'light' ? 'light' : 'dark');
    btn.addEventListener('click', function () {
        var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        apply(next);
        try { localStorage.setItem('app-theme', next); } catch (e) {}
    });
})();
</script>
<?php require_once __DIR__ . '/i18n.php'; echo i18n_apply(); ?>
</body>
</html>