<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

$pdo     = DB::conn();
$meId    = (int)($_SESSION['user_id'] ?? 0);
$meRole  = (string)($_SESSION['role'] ?? '');
$isAdmin = ($meRole === 'admin');

if (!$isAdmin) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_users'])) {
    $_SESSION['csrf_users'] = bin2hex(random_bytes(16));
}
$csrfToken = $_SESSION['csrf_users'];

function countAdmins(PDO $pdo): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
}

$flash = $_SESSION['users_admin_flash'] ?? null;
unset($_SESSION['users_admin_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_users'] ?? '', $_POST['csrf'] ?? '')) {
        $_SESSION['users_admin_flash'] = 'Ungültiges Sicherheits-Token.';
        header('Location: users_admin.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    $st = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
    $st->execute([$userId]);
    $user = $st->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['users_admin_flash'] = 'Benutzer nicht gefunden.';
        header('Location: users_admin.php');
        exit;
    }
    if ($action === 'change_role') {
        $newRole = $_POST['role'] ?? 'user';
        if ($newRole !== 'admin' && $newRole !== 'user') {
            $newRole = 'user';
        }

        if ((int)$user['id'] === $meId && $user['role'] === 'admin' && $newRole !== 'admin') {
            if (countAdmins($pdo) <= 1) {
                $_SESSION['users_admin_flash'] = 'Du kannst dich nicht als letzten Admin herabstufen.';
            } else {
                $upd = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
                $upd->execute([$newRole, $userId]);
                $_SESSION['users_admin_flash'] = 'Rolle aktualisiert.';
            }
        } else {
            $upd = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
            $upd->execute([$newRole, $userId]);
            $_SESSION['users_admin_flash'] = 'Rolle aktualisiert.';
        }
    }
    if ($action === 'reset_password') {
        $newPw = trim((string)($_POST['new_password'] ?? ''));
        if ($newPw === '') {
            $_SESSION['users_admin_flash'] = 'Neues Passwort darf nicht leer sein.';
        } else {
            $hash = password_hash($newPw, PASSWORD_DEFAULT);
            $upd  = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$hash, $userId]);
            $_SESSION['users_admin_flash'] = 'Passwort für Benutzer "' . e($user['username']) . '" wurde gesetzt.';
        }
    }
    if ($action === 'delete_user') {
        if ((int)$user['id'] === $meId) {
            $_SESSION['users_admin_flash'] = 'Du kannst deinen eigenen Account hier nicht löschen.';
        } else {
            if ($user['role'] === 'admin' && countAdmins($pdo) <= 1) {
                $_SESSION['users_admin_flash'] = 'Der letzte Admin kann nicht gelöscht werden.';
            } else {
                $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $del->execute([$userId]);
                $_SESSION['users_admin_flash'] = 'Benutzer "' . e($user['username']) . '" wurde gelöscht.';
            }
        }
    }

    header('Location: users_admin.php');
    exit;
}

$users = $pdo->query('
    SELECT id, username, role, created_at
    FROM users
    ORDER BY created_at ASC
')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Benutzer verwalten – Medien-Datenbank</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{
      --primary:#ffbbff;
      --primary-dark:#ff8fff;
      --primary-soft:#fff0ff;
      --bg-gradient-from:#fff7ff;
      --bg-gradient-to:#ffe6ff;
      --card:#ffffff;
      --text:#2b1830;
      --muted:#7c7280;
      --radius:18px;
      --shadow:0 10px 26px rgba(148,27,147,0.12);
      --danger:#b91c1c;
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
      font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
      color:var(--text);
      background:linear-gradient(180deg,var(--bg-gradient-from),var(--bg-gradient-to));
      min-height:100vh;
      display:flex;flex-direction:column;
    }
    header{
      background:rgba(255,255,255,0.9);
      border-bottom:1px solid rgba(255,187,255,0.6);
      backdrop-filter:blur(10px);
      position:sticky;top:0;z-index:10;
    }
    .nav-wrap{
      max-width:1100px;margin:0 auto;padding:14px 20px;
      display:flex;align-items:center;justify-content:space-between;gap:16px;
    }
    .brand{
      font-size:22px;font-weight:700;color:#b91cbb;
      display:flex;align-items:center;gap:6px;
    }
    nav a{
      margin-left:16px;font-size:14px;text-decoration:none;
      color:#6b21a8;padding:4px 0;border-bottom:2px solid transparent;
      transition:all .15s ease;
    }
    nav a:hover{color:#111827;border-bottom-color:var(--primary);}
    main{
      flex:1;max-width:1100px;width:100%;
      margin:0 auto;padding:24px 20px 20px;
    }
    h1{
      font-size:24px;font-weight:700;margin-bottom:6px;color:#4b164c;
    }
    .subtitle{
      font-size:13px;color:var(--muted);margin-bottom:14px;
    }
    .flash{
      margin-bottom:12px;padding:8px 10px;
      background:var(--primary-soft);
      border:1px solid var(--primary);
      border-radius:10px;
      font-size:12px;
      color:#4b164c;
    }
    table{
      width:100%;border-collapse:collapse;
      background:var(--card);
      border-radius:18px;
      box-shadow:var(--shadow);
      overflow:hidden;
      border:1px solid rgba(255,187,255,0.8);
      font-size:13px;
    }
    thead{
      background:var(--primary-soft);
    }
    th,td{
      padding:8px 10px;
      border-bottom:1px solid rgba(249,168,212,0.4);
      text-align:left;
      vertical-align:middle;
    }
    th{
      font-weight:600;
      color:#4c1d95;
      font-size:12px;
    }
    tr:last-child td{
      border-bottom:none;
    }
    .role-badge{
      display:inline-block;
      padding:2px 8px;
      border-radius:999px;
      font-size:11px;
      background:#ffe4ff;
      color:#7e22ce;
    }
    .role-admin{
      background:#fed7e2;
      color:#9d174d;
      font-weight:600;
    }
    form.inline{
      display:inline-flex;
      align-items:center;
      gap:4px;
      margin:0;
    }
    select.role-select{
      padding:3px 6px;
      border-radius:8px;
      border:1px solid #e5d0ff;
      font-size:11px;
      background:#fff;
      color:#4b164c;
    }
    input.pw-input{
      padding:3px 6px;
      border-radius:8px;
      border:1px solid #e5d0ff;
      font-size:11px;
      width:110px;
    }
    button.btn-sm{
      padding:3px 7px;
      border-radius:8px;
      border:none;
      font-size:10px;
      cursor:pointer;
      background:var(--primary);
      color:#3b0764;
      transition:all .15s ease;
      white-space:nowrap;
    }
    button.btn-sm:hover{
      background:var(--primary-dark);
      transform:translateY(-1px);
    }
    button.btn-danger{
      background:#fee2e2;
      color:var(--danger);
      border:1px solid #fecaca;
    }
    button.btn-danger:hover{
      background:#fecaca;
    }
    footer{
      padding:10px 20px 12px;
      text-align:center;
      font-size:11px;
      color:#6b21a8;
      background:rgba(255,255,255,0.9);
      border-top:1px solid rgba(255,187,255,0.6);
      margin-top:10px;
    }
    footer span{
      color:#a855f7;
      font-weight:600;
    }
  </style>
</head>
<body>

<header>
  <div class="nav-wrap">
    <div class="brand">👥 Benutzerverwaltung</div>
    <nav>
      <a href="index.php">Startseite</a>
      <a href="gallery.php">Galerie</a>
      <a href="upload.php">Upload</a>
      <a href="tags_admin.php">Tags verwalten</a>
      <a href="users_admin.php" style="border-bottom-color:var(--primary-dark)">Benutzer verwalten</a>
      <a href="logout.php">Logout</a>
    </nav>
  </div>
</header>

<main>
  <h1>Benutzer verwalten</h1>
  <p class="subtitle">
    Hier kannst du Rollen setzen, Passwörter zurücksetzen und Benutzerkonten löschen.
    Änderungen wirken sofort.
  </p>

  <?php if ($flash): ?>
    <div class="flash"><?= e($flash) ?></div>
  <?php endif; ?>

  <?php if (!$users): ?>
    <p class="subtitle">Keine Benutzer gefunden.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Benutzername</th>
          <th>Rolle</th>
          <th>Erstellt am</th>
          <th>Rolle ändern</th>
          <th>Passwort setzen</th>
          <th>Löschen</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <?php
            $uid   = (int)$u['id'];
            $uname = (string)$u['username'];
            $role  = (string)$u['role'];
            $created = (string)($u['created_at'] ?? '');
            $isMe  = ($uid === $meId);
          ?>
          <tr>
            <td><?= $uid ?></td>
            <td><?= e($uname) ?><?= $isMe ? ' (du)' : '' ?></td>
            <td>
              <span class="role-badge <?= $role === 'admin' ? 'role-admin' : '' ?>">
                <?= e($role) ?>
              </span>
            </td>
            <td><?= e($created) ?></td>

            <td>
              <form class="inline" method="post" action="users_admin.php">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="change_role">
                <input type="hidden" name="user_id" value="<?= $uid ?>">
                <select name="role" class="role-select">
                  <option value="user"  <?= $role === 'user'  ? 'selected' : '' ?>>user</option>
                  <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>admin</option>
                </select>
                <button type="submit" class="btn-sm">OK</button>
              </form>
            </td>
            <td>
              <form class="inline" method="post" action="users_admin.php">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" value="<?= $uid ?>">
                <input type="text" name="new_password" class="pw-input" placeholder="Neues Passwort">
                <button type="submit" class="btn-sm">Setzen</button>
              </form>
            </td>
            <td>
              <?php if (!$isMe): ?>
                <form class="inline" method="post" action="users_admin.php"
                      onsubmit="return confirm('Benutzer wirklich löschen?');">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="user_id" value="<?= $uid ?>">
                  <button type="submit" class="btn-sm btn-danger">Löschen</button>
                </form>
              <?php else: ?>
                <span style="font-size:10px;color:var(--muted);">Eigener Account</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>

<footer>
  <div>Medien-Datenbank · <span>Admin-Benutzerverwaltung</span></div>
</footer>

</body>
</html>
