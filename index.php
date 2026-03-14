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

$totalMedia = (int)$pdo->query('SELECT COUNT(*) FROM media')->fetchColumn();
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

$latestStmt = $pdo->query('
    SELECT id, user_id, name, file_path, created_at
    FROM media
    ORDER BY created_at DESC
    LIMIT 4
');
$latest = $latestStmt->fetchAll(PDO::FETCH_ASSOC);

$tagsStmt = $pdo->query('SELECT id, name FROM tags ORDER BY name ASC');
$tags = $tagsStmt->fetchAll(PDO::FETCH_ASSOC);

$tagPreviewMap = [
    'familie' => 'tagsbilder/familie.jpg',
    'tiere'   => 'tagsbilder/tiere.jpg',
    'urlaub'  => 'tagsbilder/urlaub.jpg',
    'natur'   => 'tagsbilder/natur.jpg',
];

function tag_key(string $name): string {
    return mb_strtolower(trim($name), 'UTF-8');
}

if (empty($_SESSION['csrf_delete_media'])) {
    $_SESSION['csrf_delete_media'] = bin2hex(random_bytes(16));
}
$csrfDelete = $_SESSION['csrf_delete_media'];
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Medien-Datenbank Startseite</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{--primary:#ffbbff;--primary-dark:#ff8fff;--primary-soft:#fff0ff;
      --bg-gradient-from:#fff7ff;--bg-gradient-to:#ffe6ff;--card:#ffffff;
      --text:#2b1830;--muted:#7c7280;--radius:20px;--shadow:0 10px 30px rgba(148,27,147,0.12);
      --danger:#b91c1c;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
      color:var(--text);background:linear-gradient(180deg,var(--bg-gradient-from),var(--bg-gradient-to));
      min-height:100vh;display:flex;flex-direction:column;}
    header{background:rgba(255,255,255,0.9);
      border-bottom:1px solid rgba(255,187,255,0.6);backdrop-filter:blur(10px);
      position:sticky;top:0;z-index:20;}
    .nav-wrap{max-width:1100px;margin:0 auto;padding:14px 20px;
      display:flex;align-items:center;justify-content:space-between;gap:18px;}
    .brand{font-size:24px;font-weight:700;color:#b91cbb;display:flex;gap:6px;}
    nav a{margin-left:16px;text-decoration:none;font-size:14px;color:#6b21a8;
      padding:4px 0;border-bottom:2px solid transparent;transition:.15s;}
    nav a:hover{color:#111827;border-bottom-color:var(--primary);}
    main{flex:1;max-width:1100px;width:100%;margin:0 auto;padding:26px 20px 20px;}
    .hero{background:radial-gradient(circle at top left,var(--primary-soft),#ffffff);
      border-radius:var(--radius);border:1px solid rgba(255,187,255,0.7);
      box-shadow:var(--shadow);padding:24px;display:flex;flex-wrap:wrap;
      gap:18px;margin-bottom:24px;}
    .hero-text{flex:1 1 380px;}
    .hero-title{font-size:28px;font-weight:700;color:#4b164c;margin-bottom:8px;}
    .hero-sub{font-size:14px;color:var(--muted);margin-bottom:14px;max-width:520px;}
    .hero-actions{display:flex;flex-wrap:wrap;gap:8px;}
    .btn{padding:9px 16px;border-radius:999px;text-decoration:none;
      font-size:14px;font-weight:500;border:1px solid transparent;transition:.15s;}
    .btn-primary{background:var(--primary);color:#3b0764;
      border-color:var(--primary-dark);box-shadow:0 4px 16px rgba(255,187,255,0.6);}
    .btn-primary:hover{background:var(--primary-dark);
      box-shadow:0 8px 22px rgba(184,0,184,0.35);transform:translateY(-1px);}
    .btn-outline{background:#ffffff;color:#6b21a8;border-color:#e9d5ff;}
    .btn-outline:hover{background:var(--primary-soft);color:#4c1d95;}
    .hero-stats{flex:0 0 180px;display:flex;flex-direction:column;gap:8px;font-size:12px;}
    .stat-box{background:#ffffff;border-radius:14px;border:1px solid rgba(255,187,255,0.7);
      padding:8px 10px;}
    .stat-label{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#a855f7;}
    .stat-value{font-size:18px;font-weight:700;color:#4c1d95;}
    .section-title{font-size:18px;font-weight:600;color:#4b164c;margin:10px 0;}
    .tag-folders{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));
      gap:20px;margin-bottom:26px;}
    .tag-card{background:#ffffff;border-radius:18px;border:1px solid rgba(255,187,255,0.85);
      box-shadow:0 10px 22px rgba(255,187,255,0.4);text-decoration:none;color:inherit;
      overflow:hidden;display:flex;flex-direction:column;transition:.18s;}
    .tag-card:hover{transform:translateY(-5px);
      box-shadow:0 16px 30px rgba(255,187,255,0.7);border-color:var(--primary-dark);}
    .tag-label{display:flex;align-items:center;gap:6px;padding:10px 14px 6px;
      font-size:16px;font-weight:600;color:#4c1d95;}
    .tag-thumb{width:100%;height:220px;object-fit:cover;border-radius:0 0 18px 18px;}
    .tag-placeholder{padding:8px 14px 12px;font-size:11px;color:var(--muted);}
    .latest-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));
      gap:16px;}
    .media-card{background:#ffffff;border-radius:16px;border:1px solid rgba(255,187,255,0.8);
      box-shadow:0 6px 16px rgba(148,27,147,0.15);padding:8px;display:flex;
      flex-direction:column;gap:4px;font-size:12px;}
    .media-thumb{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:12px;
      background:#ffe4ff;margin-bottom:4px;}
    .media-name{font-size:13px;font-weight:500;color:#4c1d95;white-space:nowrap;
      overflow:hidden;text-overflow:ellipsis;}
    .media-date{font-size:11px;color:var(--muted);}
    .media-actions{margin-top:4px;display:flex;gap:6px;}
    .btn-xs{padding:4px 9px;font-size:11px;border-radius:999px;border:none;
      cursor:pointer;text-decoration:none;display:inline-block;}
    .btn-edit{background:var(--primary-soft);color:#4c1d95;border:1px solid #e9d5ff;}
    .btn-edit:hover{background:#f5e1ff;}
    .btn-delete{background:#fef2f2;color:var(--danger);border:1px solid #fecaca;}
    .btn-delete:hover{background:#fee2e2;}
    footer{text-align:center;padding:10px 20px 12px;background:rgba(255,255,255,0.9);
      border-top:1px solid rgba(255,187,255,0.6);font-size:11px;color:#6b21a8;}
    footer span{color:#a855f7;font-weight:600;}
  </style>
</head>
<body>
<header>
  <div class="nav-wrap">
    <div class="brand">Medien-Datenbank</div>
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
        <a href="register.php">Registrieren</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main>
  <section class="hero">
    <div class="hero-text">
      <div class="hero-title">Willkommen in deiner Medien-Datenbank</div>
      <p class="hero-sub">
        Ordne deine Medien mit Tags wie <strong>Familie</strong>, <strong>Tiere</strong>, <strong>Urlaub</strong> u.v.m.
        und finde alles schnell in der Galerie.
      </p>
      <div class="hero-actions">
        <a href="gallery.php" class="btn btn-primary">Galerie öffnen</a>
        <?php if ($meId): ?>
          <a href="upload.php" class="btn btn-outline">Upload starten</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline">Einloggen</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="hero-stats">
      <div class="stat-box">
        <div class="stat-label">Gespeicherte Medien</div>
        <div class="stat-value"><?= $totalMedia ?></div>
      </div>
      <div class="stat-box">
        <div class="stat-label">Benutzer</div>
        <div class="stat-value"><?= $totalUsers ?></div>
      </div>
    </div>
  </section>

  <section>
    <div class="section-title">Kategorien (Tags)</div>
    <?php if ($tags): ?>
      <div class="tag-folders">
        <?php foreach ($tags as $tag): ?>
          <?php
            $name = (string)$tag['name'];
            $key  = tag_key($name);
            $preview = null;
            if (isset($tagPreviewMap[$key]) && is_file(__DIR__ . '/' . $tagPreviewMap[$key])) {
                $preview = $tagPreviewMap[$key];
            } else {
                $auto = 'tagsbilder/' . $key . '.jpg';
                if (is_file(__DIR__ . '/' . $auto)) {
                    $preview = $auto;
                }
            }
          ?>
          <a class="tag-card" href="gallery.php?tag=<?= urlencode($name) ?>">
            <div class="tag-label">📁 <?= e($name) ?></div>
            <?php if ($preview): ?>
              <img src="<?= e($preview) ?>" alt="<?= e($name) ?>" class="tag-thumb">
            <?php else: ?>
              <div class="tag-placeholder">
                Optionales Vorschaubild:
                <code>public/tagsbilder/<?= e($key) ?>.jpg</code>
              </div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="media-date">Noch keine Tags vorhanden.</p>
    <?php endif; ?>
  </section>

  <section>
    <div class="section-title">Neueste Uploads</div>
    <?php if ($latest): ?>
      <div class="latest-grid">
        <?php foreach ($latest as $m): ?>
          <?php
            $id      = (int)$m['id'];
            $ownerId = (int)$m['user_id'];
            $canEdit = $isAdmin || ($meId && $ownerId === $meId);
            $path    = (string)$m['file_path'];
            $isImg   = $path && preg_match('/\.(jpe?g|png|gif|webp)$/i', $path);
          ?>
          <div class="media-card">
            <?php if ($isImg && is_file(__DIR__ . '/' . $path)): ?>
              <img src="<?= e($path) ?>" alt="<?= e($m['name']) ?>" class="media-thumb">
            <?php else: ?>
              <div class="media-thumb"></div>
            <?php endif; ?>
            <div class="media-name"><?= e($m['name']) ?></div>
            <div class="media-date"><?= e($m['created_at']) ?></div>

            <?php if ($canEdit): ?>
              <div class="media-actions">
                <a class="btn-xs btn-edit" href="edit_media.php?id=<?= $id ?>">Bearbeiten</a>
                <form method="post" action="delete_media.php"
                      onsubmit="return confirm('Dieses Medium wirklich löschen?');">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <input type="hidden" name="csrf" value="<?= e($csrfDelete) ?>">
                  <button type="submit" class="btn-xs btn-delete">Löschen</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="media-date">Noch keine Medien vorhanden.</p>
    <?php endif; ?>
  </section>
</main>

<footer>
  Medien-Datenbank · erstellt mit <span>HTML</span>, <span>CSS</span>, <span>PHP</span> &amp; <span>MySQL</span>
</footer>
</body>
</html>
