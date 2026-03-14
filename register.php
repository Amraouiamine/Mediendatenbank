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

if (empty($_SESSION['csrf_register'])) {
    $_SESSION['csrf_register'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_register'];

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $errors[] = 'Ungültige Anfrage. Bitte Formular neu laden.';
    } else {
        $full_name = trim((string)($_POST['full_name'] ?? ''));
        $address   = trim((string)($_POST['address'] ?? ''));
        $email     = trim((string)($_POST['email'] ?? ''));
        $birthdate = trim((string)($_POST['birthdate'] ?? ''));
        $username  = trim((string)($_POST['username'] ?? ''));
        $password  = (string)($_POST['password'] ?? '');
        $password2 = (string)($_POST['password_confirm'] ?? '');

        if ($full_name === '') {
            $errors[] = 'Bitte gib deinen Namen an.';
        }
        if ($address === '') {
            $errors[] = 'Bitte gib deine Adresse an.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Bitte gib eine gültige E-Mail-Adresse an.';
        }
        if ($birthdate === '') {
            $errors[] = 'Bitte gib dein Geburtsdatum an.';
        }
        if ($username === '') {
            $errors[] = 'Bitte gib einen Benutzernamen an.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Passwort muss mindestens 6 Zeichen lang sein.';
        }
        if ($password !== $password2) {
            $errors[] = 'Passwort und Bestätigung stimmen nicht überein.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ((int)$stmt->fetchColumn() > 0) {
                $errors[] = 'Dieser Benutzername ist bereits vergeben.';
            }
        }
        if (!$errors) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ((int)$stmt->fetchColumn() > 0) {
                $errors[] = 'Diese E-Mail-Adresse wird bereits verwendet.';
            }
        }

        if (!$errors) {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare('
                INSERT INTO users (username, full_name, address, email, birthdate, password_hash, role, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ');

            $stmt->execute([
                $username,
                $full_name,
                $address,
                $email,
                $birthdate !== '' ? $birthdate : null,
                $hash,
                'user' 
            ]);

            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Registrierung – Medien-Datenbank</title>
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
      max-width:520px;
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
    .row{
      display:flex;
      gap:10px;
    }
    .field{
      margin-bottom:10px;
      flex:1;
    }
    label{
      display:block;
      font-size:12px;
      font-weight:600;
      color:#4b164c;
      margin-bottom:3px;
    }
    input[type="text"],
    input[type="email"],
    input[type="date"],
    input[type="password"]{
      width:100%;
      padding:8px 10px;
      border-radius:10px;
      border:1px solid #e5d0ff;
      font-size:13px;
      background:#ffffff;
      color:var(--text);
    }
    .errors{
      margin-bottom:10px;
      padding:8px 10px;
      background:#fef2f2;
      color:var(--danger);
      border-radius:10px;
      font-size:12px;
      border:1px solid #fecaca;
    }
    .success{
      margin-bottom:10px;
      padding:8px 10px;
      background:var(--primary-soft);
      color:#4b164c;
      border-radius:10px;
      font-size:12px;
      border:1px solid var(--primary);
      text-align:center;
    }
    button{
      margin-top:6px;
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
    .login-link{
      margin-top:8px;
      font-size:12px;
      text-align:center;
      color:var(--muted);
    }
    .login-link a{
      color:#7e22ce;
      text-decoration:none;
      font-weight:500;
    }
    .login-link a:hover{text-decoration:underline;}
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
    <div class="brand"> Registrierung</div>
    <nav>
      <a href="index.php">Startseite</a>
      <a href="gallery.php">Galerie</a>
      <a href="login.php">Login</a>
    </nav>
  </div>
</header>

<main>
  <div class="card">
    <h1>Konto erstellen</h1>
    <p class="subtitle">Erstelle deinen Zugang zur Medien-Datenbank.</p>

    <?php if ($errors): ?>
      <div class="errors">
        <?php foreach ($errors as $e): ?>
          • <?= e($e) ?><br>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="success">
        Registrierung erfolgreich. Du kannst dich jetzt <a href="login.php">einloggen</a>.
      </div>
    <?php else: ?>
      <form method="post" action="register.php" novalidate>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <div class="field">
          <label for="full_name">Name</label>
          <input type="text" id="full_name" name="full_name"
                 value="<?= e($_POST['full_name'] ?? '') ?>" required>
        </div>

        <div class="field">
          <label for="address">Adresse</label>
          <input type="text" id="address" name="address"
                 value="<?= e($_POST['address'] ?? '') ?>" required>
        </div>

        <div class="row">
          <div class="field">
            <label for="email">E-Mail-Adresse</label>
            <input type="email" id="email" name="email"
                   value="<?= e($_POST['email'] ?? '') ?>" required>
          </div>
          <div class="field">
            <label for="birthdate">Geburtsdatum</label>
            <input type="date" id="birthdate" name="birthdate"
                   value="<?= e($_POST['birthdate'] ?? '') ?>" required>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="username">Benutzername</label>
            <input type="text" id="username" name="username"
                   value="<?= e($_POST['username'] ?? '') ?>" required>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="password">Passwort</label>
            <input type="password" id="password" name="password" required>
          </div>
          <div class="field">
            <label for="password_confirm">Passwort wiederholen</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
          </div>
        </div>

        <button type="submit">Registrieren</button>
      </form>
    <?php endif; ?>

    <div class="login-link">
      Bereits ein Konto? <a href="login.php">Hier einloggen</a>
    </div>
  </div>
</main>

<footer>
  <div>Medien-Datenbank · <span>Registrierung</span></div>
</footer>

</body>
</html>
