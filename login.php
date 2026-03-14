<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

$pdo = DB::conn();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_login'])) {
    $_SESSION['csrf_login'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_login'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $error = 'Ungültige Anfrage. Bitte Seite neu laden.';
    } else {
        $login    = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($login === '' || $password === '') {
            $error = 'Bitte fülle alle Felder aus.';
        } else {
            $stmt = $pdo->prepare('
                SELECT id, username, email, password_hash, role
                FROM users
                WHERE username = ? OR email = ?
                LIMIT 1
            ');
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, (string)$user['password_hash'])) {
                $error = 'Benutzername/E-Mail oder Passwort ist falsch.';
            } else {
                $_SESSION['user_id']  = (int)$user['id'];
                $_SESSION['username'] = (string)$user['username'];
                $_SESSION['role']     = (string)$user['role'];
                unset($_SESSION['csrf_login'], $_SESSION['csrf_register']);

                header('Location: index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Login Medien-Datenbank</title>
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
      --radius:20px;
      --shadow:0 10px 30px rgba(148,27,147,0.12);
      --danger:#b91c1c;
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
      font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
      color:var(--text);
      background:linear-gradient(180deg,var(--bg-gradient-from),var(--bg-gradient-to));
      min-height:100vh;
      display:flex;
      flex-direction:column;
    }
    header{
      background:rgba(255,255,255,0.9);
      border-bottom:1px solid rgba(255,187,255,0.6);
      backdrop-filter:blur(10px);
    }
    .nav-wrap{
      max-width:900px;
      margin:0 auto;
      padding:14px 20px;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:16px;
    }
    .brand{
      font-size:22px;
      font-weight:700;
      color:#b91cbb;
      display:flex;
      align-items:center;
      gap:6px;
    }
    nav a{
      margin-left:16px;
      text-decoration:none;
      font-size:14px;
      color:#6b21a8;
      padding:4px 0;
      border-bottom:2px solid transparent;
      transition:all .15s ease;
    }
    nav a:hover{
      color:#111827;
      border-bottom-color:var(--primary);
    }
    main{
      flex:1;
      max-width:900px;
      width:100%;
      margin:0 auto;
      padding:26px 20px;
      display:flex;
      justify-content:center;
      align-items:flex-start;
    }
    .card{
      width:100%;
      max-width:420px;
      background:var(--card);
      border-radius:var(--radius);
      padding:22px 20px 18px;
      box-shadow:var(--shadow);
      border:1px solid rgba(255,187,255,0.9);
    }
    h1{
      font-size:24px;
      font-weight:700;
      margin-bottom:6px;
      color:#4b164c;
      text-align:center;
    }
    .subtitle{
      font-size:13px;
      color:var(--muted);
      margin-bottom:14px;
      text-align:center;
    }
    label{
      display:block;
      font-size:12px;
      font-weight:600;
      color:#4b164c;
      margin-bottom:3px;
    }
    input[type="text"],
    input[type="password"]{
      width:100%;
      padding:8px 10px;
      border-radius:10px;
      border:1px solid #e5d0ff;
      font-size:13px;
      background:#ffffff;
      color:var(--text);
      margin-bottom:10px;
    }
    .error{
      margin-bottom:10px;
      padding:8px 10px;
      background:#fef2f2;
      color:var(--danger);
      border-radius:10px;
      font-size:12px;
      border:1px solid #fecaca;
      text-align:left;
    }
    button{
      margin-top:4px;
      width:100%;
      padding:10px 16px;
      border-radius:999px;
      border:none;
      background:var(--primary);
      color:#3b0764;
      font-weight:600;
      font-size:14px;
      cursor:pointer;
      box-shadow:0 6px 16px rgba(255,187,255,0.8);
      transition:all .15s ease;
    }
    button:hover{
      background:var(--primary-dark);
      box-shadow:0 10px 22px rgba(184,0,184,0.35);
      transform:translateY(-1px);
    }
    .register-link{
      margin-top:8px;
      font-size:12px;
      text-align:center;
      color:var(--muted);
    }
    .register-link a{
      color:#7e22ce;
      text-decoration:none;
      font-weight:500;
    }
    .register-link a:hover{text-decoration:underline;}
    footer{
      padding:10px 20px 12px;
      text-align:center;
      font-size:11px;
      color:#6b21a8;
      background:rgba(255,255,255,0.9);
      border-top:1px solid rgba(255,187,255,0.6);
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
    <div class="brand"> Login</div>
    <nav>
      <a href="index.php">Startseite</a>
      <a href="gallery.php">Galerie</a>
      <a href="register.php">Registrieren</a>
    </nav>
  </div>
</header>

<main>
  <div class="card">
    <h1>Anmelden</h1>
    <p class="subtitle">Melde dich mit deinem Zugang zur Medien-Datenbank an.</p>

    <?php if ($error): ?>
      <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <label for="login">Benutzername oder E-Mail</label>
      <input type="text" id="login" name="login"
             value="<?= e($_POST['login'] ?? '') ?>" required>

      <label for="password">Passwort</label>
      <input type="password" id="password" name="password" required>

      <button type="submit">Einloggen</button>
    </form>

    <div class="register-link">
      Noch kein Konto? <a href="register.php">Jetzt registrieren</a>
    </div>
  </div>
</main>

<footer>
  <div>Medien-Datenbank · <span>Login</span></div>
</footer>

</body>
</html>


