<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
$me = auth_require();
$force = !empty($me['must_change']);

if (!$me['legacy'] && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $pdo = get_db();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'profile' && !$force) {
            $full = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $title = trim((string)($_POST['job_title'] ?? ''));
            if ($full === '') throw new InvalidArgumentException('Full name is required.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Invalid email.');
            $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ?');
            $dup->execute([$email, $me['id']]);
            if ($dup->fetch()) throw new InvalidArgumentException('That email is already used by another account.');
            $pdo->prepare('UPDATE users SET full_name = ?, email = ?, job_title = ? WHERE id = ?')
                ->execute([mb_substr($full, 0, 120), $email, mb_substr($title, 0, 120) ?: null, $me['id']]);
            flash('success', 'Profile saved.');
        } elseif ($action === 'password') {
            $cur = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $conf = (string)($_POST['confirm_password'] ?? '');
            $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $st->execute([$me['id']]);
            if (!password_verify($cur, (string)$st->fetchColumn())) throw new InvalidArgumentException('The current password is incorrect.');
            if ($new !== $conf) throw new InvalidArgumentException('The new passwords do not match.');
            if ($new === $cur) throw new InvalidArgumentException('The new password must be different from the old one.');
            if ($p = password_problem($new)) throw new InvalidArgumentException($p);
            set_user_password($pdo, (int)$me['id'], $new, false);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            if ($force) { header('Location: it_dashboard.php'); exit; }
        } elseif ($action === 'avatar' && !$force) {
            $f = $_FILES['avatar'] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Please choose an image file (up to 2 MB).');
            }
            if ($f['size'] > 2 * 1024 * 1024) throw new InvalidArgumentException('The image must be 2 MB or smaller.');
            $info = @getimagesize($f['tmp_name']);
            $ext = match ($info[2] ?? 0) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG  => 'png',
                IMAGETYPE_GIF  => 'gif',
                IMAGETYPE_WEBP => 'webp',
                default        => null,
            };
            if ($ext === null) throw new InvalidArgumentException('Only JPG, PNG, GIF, or WEBP images are allowed.');
            if (!is_dir(avatar_dir())) mkdir(avatar_dir(), 0755, true);
            $fileName = 'u' . (int)$me['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], avatar_dir() . '/' . $fileName)) {
                throw new RuntimeException('Upload failed.');
            }
            $old = $pdo->prepare('SELECT avatar_path FROM users WHERE id = ?');
            $old->execute([$me['id']]);
            avatar_delete((string)$old->fetchColumn());
            $pdo->prepare('UPDATE users SET avatar_path = ? WHERE id = ?')
                ->execute(['uploads/avatars/' . $fileName, $me['id']]);
            flash('success', 'Profile picture updated.');
        } elseif ($action === 'remove_avatar' && !$force) {
            $old = $pdo->prepare('SELECT avatar_path FROM users WHERE id = ?');
            $old->execute([$me['id']]);
            avatar_delete((string)$old->fetchColumn());
            $pdo->prepare('UPDATE users SET avatar_path = NULL WHERE id = ?')->execute([$me['id']]);
            flash('success', 'Profile picture removed.');
        }
    } catch (InvalidArgumentException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('account_settings: ' . $e->getMessage());
        flash('error', 'Not saved. Please try again.');
    }
    header('Location: account_settings.php' . ($force ? '?force=1' : ''));
    exit;
}

$row = null;
if (!$me['legacy']) {
    $st = get_db()->prepare('SELECT username, email, full_name, job_title, role, created_at, avatar_path FROM users WHERE id = ?');
    $st->execute([$me['id']]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
}

$GLOBALS['ui_hide_logout'] = true;
ui_head('Account settings', 'account');
?>
<h1>Account settings</h1>
<?php if ($me['legacy']): ?>
    <div class="card">
        <p>You are logged in with the <strong>shared “IT” login</strong>, so there is no personal profile or password to change here.</p>
        <p class="muted">Ask Super IT to create your own account in <em>IT accounts</em>, then log in with that.</p>
    </div>
<?php else: ?>
    <?php if ($force): ?><div class="msg err">Your password is still temporary. Change it before continuing.</div><?php endif; ?>
    <div class="card" style="margin-bottom:14px">
        <h2>Profile picture</h2>
        <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
            <?php $hasAvatar = !empty($row['avatar_path']) && is_file(__DIR__ . '/' . $row['avatar_path']); ?>
            <?php if ($hasAvatar): ?>
                <a href="#" id="avatarZoom" title="Click to view the full picture" style="display:inline-block;border-radius:50%"><?= avatar_visual(96) ?></a>
            <?php else: ?>
                <?= avatar_visual(96) ?>
            <?php endif; ?>
            <div style="flex:1;min-width:220px">
                <form method="post" enctype="multipart/form-data" autocomplete="off">
                    <?= csrf_field() ?><input type="hidden" name="action" value="avatar">
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp,image/gif" required <?= $force ? 'disabled' : '' ?>>
                    <small>JPG, PNG, GIF, or WEBP. Up to 2 MB.</small>
                    <div class="actions" style="margin-top:10px"><button class="btn" type="submit" <?= $force ? 'disabled' : '' ?>>Upload picture</button></div>
                </form>
                <?php if ($hasAvatar): ?>
                <form method="post" style="margin-top:10px" onsubmit="return confirm('Remove your profile picture?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="remove_avatar">
                    <button class="btn ghost sm" type="submit" <?= $force ? 'disabled' : '' ?>>Remove picture</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php if ($hasAvatar): ?>
    <div id="avatarViewer" style="display:none;position:fixed;inset:0;background:rgba(2,8,20,.85);z-index:60;align-items:center;justify-content:center;padding:20px;cursor:zoom-out">
        <img src="<?= h($row['avatar_path']) ?>" alt="Profile picture" style="max-width:90vw;max-height:90vh;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.5)">
    </div>
    <script>
    (function () {
        var zoom = document.getElementById('avatarZoom');
        var viewer = document.getElementById('avatarViewer');
        if (!zoom || !viewer) return;
        function open(e) { e.preventDefault(); viewer.style.display = 'flex'; }
        function close() { viewer.style.display = 'none'; }
        zoom.addEventListener('click', open);
        viewer.addEventListener('click', close);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
    </script>
    <?php endif; ?>
    <div class="grid">
        <form method="post" class="card">
            <?= csrf_field() ?><input type="hidden" name="action" value="profile">
            <h2>Profile</h2>
            <div class="grid">
                <div class="full"><label>Username</label><input value="<?= h($row['username']) ?>" disabled></div>
                <div class="full"><label>Role</label><input value="<?= $row['role'] === ROLE_SUPER ? 'Super IT' : 'IT Staff' ?>" disabled></div>
                <div class="full"><label for="full_name">Full name</label><input id="full_name" name="full_name" required value="<?= h($row['full_name']) ?>" <?= $force ? 'disabled' : '' ?>></div>
                <div class="full"><label for="job_title">Position</label><input id="job_title" name="job_title" value="<?= h($row['job_title']) ?>" <?= $force ? 'disabled' : '' ?>></div>
                <div class="full"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= h($row['email']) ?>" <?= $force ? 'disabled' : '' ?>></div>
            </div>
            <div class="actions" style="margin-top:14px"><button class="btn" type="submit" <?= $force ? 'disabled' : '' ?>>Save profile</button></div>
        </form>

        <form method="post" class="card" autocomplete="off">
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <h2>Change password</h2>
            <div class="grid">
                <div class="full"><label for="cp">Current password</label><input id="cp" type="password" name="current_password" required autocomplete="current-password"></div>
                <div class="full"><label for="np">New password</label><input id="np" type="password" name="new_password" required minlength="8" autocomplete="new-password"><small>At least 8 characters, with letters and numbers.</small></div>
                <div class="full"><label for="cf">Repeat new password</label><input id="cf" type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
                <div class="full"><label style="display:flex;align-items:center;gap:8px;font-weight:400;cursor:pointer"><input type="checkbox" id="showPwFields" style="width:auto;margin:0"> Show passwords</label></div>
            </div>
            <script>
                (function () {
                    const box = document.getElementById('showPwFields');
                    if (!box) return;
                    box.addEventListener('change', function () {
                        ['cp', 'np', 'cf'].forEach(function (id) {
                            const el = document.getElementById(id);
                            if (el) el.type = box.checked ? 'text' : 'password';
                        });
                    });
                })();
            </script>
            <div class="actions" style="margin-top:14px"><button class="btn" type="submit">Change password</button></div>
        </form>
    </div>
    <small>Account created on <?= h(substr($row['created_at'], 0, 10)) ?>.</small>
<?php endif; ?>
<div style="margin-top:18px"><a class="btn ghost" href="logout.php">Logout</a></div>
<?php ui_foot();
