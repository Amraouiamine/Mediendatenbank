<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

$pdo     = DB::conn();
$meId    = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');

if (!$meId) {
    header('Location: login.php');
    exit;
}

$tags = $pdo->query('SELECT id, name FROM tags ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Upload Medien-Datenbank</title>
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
      --shadow:0 10px 26px rgba(148,27,147,0.1);
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
      font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
      color:var(--text);
      background:linear-gradient(180deg,var(--bg-gradient-from),var(--bg-gradient-to));
      min-height:100vh;display:flex;flex-direction:column;
    }
    header{
      background:rgba(255,255,255,0.9);
      border-bottom:1px solid rgba(255,187,255,0.6);
      backdrop-filter:blur(10px);
      position:sticky;top:0;z-index:10;
    }
    .nav-wrap{
      max-width:900px;margin:0 auto;padding:14px 20px;
      display:flex;justify-content:space-between;align-items:center;
    }
    .brand{font-size:22px;font-weight:700;color:#b91cbb;}
    nav a{
      margin-left:16px;text-decoration:none;font-size:14px;color:#6b21a8;
      padding:4px 0;border-bottom:2px solid transparent;transition:all .15s ease;
    }
    nav a:hover{color:#111827;border-bottom-color:var(--primary);}
    main{
      flex:1;max-width:900px;width:100%;margin:0 auto;padding:24px 20px;
    }
    h1{font-size:24px;font-weight:700;margin-bottom:14px;color:#4b164c;}
    form{
      background:var(--card);padding:20px;border-radius:var(--radius);
      box-shadow:var(--shadow);border:1px solid rgba(255,187,255,0.8);
      display:flex;flex-direction:column;gap:14px;font-size:14px;
    }
    label{font-weight:500;color:#4b164c;margin-bottom:4px;display:block;}
    input[type="file"],
    select,
    textarea{
      width:100%;padding:8px 10px;border-radius:10px;
      border:1px solid #e5d0ff;font-size:14px;
    }
    textarea{min-height:80px;resize:vertical;}
    small{font-size:11px;color:var(--muted);}
    button{
      align-self:flex-start;margin-top:4px;
      padding:9px 18px;border-radius:999px;border:none;
      background:var(--primary);color:#3b0764;font-weight:600;
      cursor:pointer;box-shadow:0 6px 16px rgba(255,187,255,0.7);
      transition:all .15s ease;
    }
    button:hover{
      background:var(--primary-dark);
      box-shadow:0 10px 22px rgba(184,0,184,0.35);
      transform:translateY(-1px);
    }
    footer{
      padding:10px 20px 12px;text-align:center;font-size:11px;
      color:#6b21a8;background:rgba(255,255,255,0.9);
      border-top:1px solid rgba(255,187,255,0.6);margin-top:10px;
    }
  </style>
</head>
<body>
<header>
  <div class="nav-wrap">
    <div class="brand">Upload</div>
    <nav>
      <a href="index.php">Startseite</a>
      <a href="gallery.php">Galerie</a>
      <a href="upload.php" style="border-bottom-color:var(--primary-dark)">Upload</a>
      <?php if ($isAdmin): ?><a href="tags_admin.php">Tags verwalten</a><?php endif; ?>
      <a href="logout.php">Logout</a>
    </nav>
  </div>
</header>

<main>
  <h1>Neue Medien hochladen</h1>

  <form action="upload_action.php" method="post" enctype="multipart/form-data">
    <div>
      <label for="files">Dateien (Mehrfachauswahl, max. 5)</label>
      <input type="file" id="files" name="files[]" multiple required>
      <small>Unterstützt z. B. JPG, PNG, GIF, MP4 …</small>
    </div>

    <div>
      <label for="type">Medienart</label>
      <select id="type" name="type" required>
        <option value="Foto">Foto</option>
        <option value="Video">Video</option>
        <option value="Dokument">Dokument</option>
      </select>
    </div>

    <div>
      <label for="description">Beschreibung (optional – gilt für alle ausgewählten Dateien)</label>
      <textarea id="description" name="description"
        placeholder="Kurzbeschreibung zu diesem Upload…"></textarea>
    </div>

    <div>
      <label for="tags">Tags auswählen (Mehrfachauswahl möglich)</label>
      <select id="tags" name="tags[]" multiple>
        <?php foreach ($tags as $t): ?>
          <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <small>STRG / CMD gedrückt halten, um mehrere Tags zu wählen. Diese Tags gelten für alle ausgewählten Dateien.</small>
    </div>

    <button type="submit">Hochladen</button>
  </form>
</main>

<footer>
  <div>Medien-Datenbank · Mehrfach-Tags beim Upload</div>
</footer>
</body>
</html>
