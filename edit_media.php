<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

$pdo = DB::conn();

$meId     = (int)($_SESSION['user_id'] ?? 0);
$username = (string)($_SESSION['username'] ?? '');
$role     = (string)($_SESSION['role'] ?? '');
$isAdmin  = ($role === 'admin');

if (!$meId) {
    echo 'Bitte zuerst einloggen.';
    exit;
}

$mediaId = (int)($_GET['id'] ?? 0);
if ($mediaId <= 0) {
    echo 'Ungültige Medien-ID.';
    exit;
}

$stmt = $pdo->prepare('SELECT id, user_id, name, description, type, file_path, created_at FROM media WHERE id = ?');
$stmt->execute([$mediaId]);
$media = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$media) {
    echo 'Medium nicht gefunden.';
    exit;
}

$ownerId = (int)$media['user_id'];
if (!$isAdmin && $ownerId !== $meId) {
    echo 'Du darfst dieses Medium nicht bearbeiten.';
    exit;
}

$allTags = $pdo->query('SELECT id, name FROM tags ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

$mt = $pdo->prepare('SELECT tag_id FROM media_tags WHERE media_id = ?');
$mt->execute([$mediaId]);
$currentTagIds = array_map('intval', array_column($mt->fetchAll(PDO::FETCH_ASSOC), 'tag_id'));

$_SESSION['csrf_edit_media'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_edit_media'];
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Medium bearbeiten – Medien-Datenbank</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{
      --primary:#ffbbff;--primary-dark:#ff8fff;--primary-soft:#fff0ff;
      --bg-gradient-from:#fff7ff;--bg-gradient-to:#ffe6ff;
      --card:#ffffff;--text:#2b1830;--muted:#7c7280;
      --radius:20px;--shadow:0 10px 30px rgba(148,27,147,0.12);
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
      position:sticky;top:0;z-index:20;
    }
    .nav-wrap{
      max-width:900px;
      margin:0 auto;
      padding:14px 20px;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:18px;
    }
    .brand{
      font-size:20px;
      font-weight:700;
      color:#b91cbb;
    }
    nav a{
      margin-left:16px;
      text-decoration:none;
      font-size:14px;
      color:#6b21a8;
      padding:4px 0;
      border-bottom:2px solid transparent;
      transition:.15s;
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
      padding:24px 20px 20px;
    }
    .page-title{
      font-size:24px;
      font-weight:700;
      color:#4b164c;
      margin-bottom:12px;
    }
    .card{
      background:var(--card);
      border-radius:var(--radius);
      padding:18px 18px 16px;
      box-shadow:var(--shadow);
      border:1px solid rgba(255,187,255,0.85);
      display:grid;
      grid-template-columns:minmax(0,260px) minmax(0,1fr);
      gap:18px;
      align-items:flex-start;
    }
    .preview-wrap{
      display:flex;
      flex-direction:column;
      gap:8px;
      font-size:12px;
      color:var(--muted);
    }
    .preview-wrap img{
      width:100%;
      border-radius:16px;
      object-fit:cover;
      max-height:260px;
      background:#ffe4ff;
    }
    .form-wrap{
      display:flex;
      flex-direction:column;
      gap:10px;
      font-size:13px;
    }
    label span{
      display:block;
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.08em;
      color:#a855f7;
      margin-bottom:2px;
    }
    input[type="text"],
    select,
    textarea{
      width:100%;
      border-radius:10px;
      border:1px solid #e5d0ff;
      padding:7px 9px;
      font-size:13px;
      font-family:inherit;
      color:var(--text);
      background:#fff;
    }
    textarea{
      resize:vertical;
      min-height:80px;
    }
    select[multiple]{
      min-height:90px;
    }
    .hint{
      font-size:10px;
      color:var(--muted);
      margin-top:-4px;
    }
    .btn-row{
      margin-top:6px;
      display:flex;
      gap:8px;
      flex-wrap:wrap;
      align-items:center;
    }
    .btn-primary{
      padding:8px 18px;
      border-radius:999px;
      border:none;
      background:var(--primary);
      color:#3b0764;
      font-size:13px;
      font-weight:600;
      cursor:pointer;
      box-shadow:0 6px 16px rgba(255,187,255,0.7);
      transition:.15s;
    }
    .btn-primary:hover{
      background:var(--primary-dark);
      box-shadow:0 8px 20px rgba(184,0,184,0.35);
      transform:translateY(-1px);
    }
    .link-back{
      font-size:12px;
      color:#7c3aed;
      text-decoration:none;
    }
    .link-back:hover{
      text-decoration:underline;
    }
  </style>
</head>
<body>
<header>
  <div class="nav-wrap">
    <div class="brand">✏️ Medium bearbeiten</div>
    <nav>
      <a href="index.php">Startseite</a>
      <a href="gallery.php">Galerie</a>
      <?php if ($meId): ?>
        <a href="upload.php">Upload</a>
        <?php if ($isAdmin): ?>
          <a href="tags_admin.php">Tags verwalten</a>
          <a href="users_admin.php">Benutzer verwalten</a>
        <?php endif; ?>
        <a href="logout.php">Logout (<?= e($username) ?>)</a>
      <?php else: ?>
        <a href="login.php">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main>
  <div class="page-title"><?= e($media['name']) ?></div>

  <div class="card">
    <div class="preview-wrap">
      <?php if (!empty($media['file_path']) && is_file(__DIR__ . '/' . $media['file_path'])): ?>
        <img src="<?= e($media['file_path']) ?>" alt="Vorschau">
      <?php else: ?>
        <div style="width:100%;height:220px;border-radius:16px;background:#ffe4ff;"></div>
      <?php endif; ?>
      <div>Erstellt am <?= e(substr($media['created_at'],0,16)) ?></div>
      <?php if ($isAdmin && $ownerId): ?>
        <div>Uploader-ID: <?= (int)$ownerId ?></div>
      <?php endif; ?>
    </div>

    <form class="form-wrap" method="post" action="update_media.php?id=<?= (int)$media['id'] ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <label>
        <span>Titel</span>
        <input type="text" name="name" value="<?= e($media['name']) ?>" required>
      </label>

      <label>
        <span>Beschreibung</span>
        <textarea name="description"><?= e($media['description'] ?? '') ?></textarea>
      </label>

      <label>
        <span>Medienart</span>
        <select name="type">
          <?php
          $types = ['Foto','Video','Audio','Dokument','Sonstiges'];
          $currentType = $media['type'] ?: 'Foto';
          foreach ($types as $t):
          ?>
            <option value="<?= e($t) ?>" <?= $t === $currentType ? 'selected' : '' ?>>
              <?= e($t) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>
        <span>Tags auswählen</span>
        <select name="tags[]" multiple>
          <?php foreach ($allTags as $t): ?>
            <?php $tid = (int)$t['id']; ?>
            <option value="<?= $tid ?>" <?= in_array($tid, $currentTagIds, true) ? 'selected' : '' ?>>
              <?= e($t['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="hint">Strg/⌘ gedrückt halten, um mehrere Tags zu wählen.</div>
      </label>

      <div class="btn-row">
        <button type="submit" class="btn-primary">Speichern</button>
        <a href="gallery.php" class="link-back">Zurück zur Galerie</a>
      </div>
    </form>
  </div>
</main>
</body>
</html>



