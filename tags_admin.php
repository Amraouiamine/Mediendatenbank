<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$pdo = DB::conn();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'add' && !empty($_POST['name'])) {
        $stmt = $pdo->prepare('INSERT INTO tags (name) VALUES (:n)');
        $stmt->execute([':n' => trim($_POST['name'])]);
    }
    if ($action === 'rename' && !empty($_POST['id']) && !empty($_POST['new_name'])) {
        $stmt = $pdo->prepare('UPDATE tags SET name=:n WHERE id=:id');
        $stmt->execute([':n' => trim($_POST['new_name']), ':id' => (int)$_POST['id']]);
    }
    if ($action === 'delete' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare('DELETE FROM tags WHERE id=:id');
        $stmt->execute([':id' => (int)$_POST['id']]);
    }
    header('Location: tags_admin.php');
    exit;
}

$tags = $pdo->query('SELECT id, name FROM tags ORDER BY name ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Tags verwalten</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root {
  --primary: #ffbbff;
  --primary-dark: #ff8fff;
  --primary-soft: #fff0ff;
  --bg-gradient-from: #fff7ff;
  --bg-gradient-to: #ffe6ff;
  --card: #ffffff;
  --text: #2b1830;
  --muted: #7c7280;
  --radius: 20px;
  --shadow: 0 10px 30px rgba(148, 27, 147, 0.1);
}

* { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
  color: var(--text);
  background: linear-gradient(180deg, var(--bg-gradient-from), var(--bg-gradient-to));
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

header {
  background: rgba(255,255,255,0.9);
  border-bottom: 1px solid rgba(255,187,255,0.6);
  backdrop-filter: blur(10px);
  position: sticky;
  top: 0;
  z-index: 10;
}

.nav-wrap {
  max-width: 1100px;
  margin: 0 auto;
  padding: 14px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.brand {
  font-weight: 700;
  font-size: 24px;
  color: #b91cbb;
}

nav a {
  margin-left: 16px;
  text-decoration: none;
  font-size: 14px;
  color: #6b21a8;
  border-bottom: 2px solid transparent;
  transition: all 0.15s ease;
}
nav a:hover {
  color: #111827;
  border-bottom-color: var(--primary);
}

main {
  flex: 1;
  max-width: 900px;
  width: 100%;
  margin: 0 auto;
  padding: 26px 20px;
}

h1 {
  font-size: 24px;
  color: #4c1d95;
  margin-bottom: 20px;
  text-align: center;
}

.form-card, .tags-list {
  background: #fff;
  border-radius: var(--radius);
  border: 1px solid rgba(255,187,255,0.7);
  box-shadow: var(--shadow);
  padding: 20px;
  margin-bottom: 20px;
}

form {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  align-items: center;
}

input[type="text"] {
  flex: 1;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid #e9d5ff;
  font-size: 14px;
}

.btn {
  padding: 8px 14px;
  border-radius: 999px;
  font-size: 14px;
  font-weight: 500;
  border: 1px solid transparent;
  cursor: pointer;
  transition: 0.2s;
}
.btn-primary {
  background: var(--primary);
  color: #3b0764;
  border-color: var(--primary-dark);
}
.btn-primary:hover { background: var(--primary-dark); }
.btn-outline {
  background: #fff;
  color: #6b21a8;
  border: 1px solid #e9d5ff;
}
.btn-outline:hover {
  background: var(--primary-soft);
}

table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 10px;
}
th, td {
  border-bottom: 1px solid #f3e8ff;
  padding: 10px;
  text-align: left;
}
th { color: #4c1d95; font-weight: 600; font-size: 14px; }
td { font-size: 14px; }

.actions {
  display: flex;
  gap: 8px;
}

footer {
  text-align: center;
  padding: 12px 20px;
  background: rgba(255,255,255,0.9);
  border-top: 1px solid rgba(255,187,255,0.6);
  font-size: 12px;
  color: #6b21a8;
}
footer span { color: #a855f7; font-weight: 600; }
</style>
</head>
<body>

<header>
  <div class="nav-wrap">
    <div class="brand">📁 Tags verwalten</div>
    <nav>
      <a href="index.php">Startseite</a>
      <a href="gallery.php">Galerie</a>
      <a href="upload.php">Upload</a>
      <a href="tags_admin.php">Tags verwalten</a>
      <a href="logout.php">Logout</a>
    </nav>
  </div>
</header>

<main>
  <h1>Tags verwalten</h1>

  <div class="form-card">
    <form method="post">
      <input type="hidden" name="action" value="add">
      <input type="text" name="name" placeholder="Neuen Tag hinzufügen..." required>
      <button type="submit" class="btn btn-primary">➕ Hinzufügen</button>
    </form>
  </div>

  <div class="tags-list">
    <table>
      <tr><th>ID</th><th>Name</th><th>Aktionen</th></tr>
      <?php foreach ($tags as $tag): ?>
        <tr>
          <td><?= (int)$tag['id'] ?></td>
          <td><?= e($tag['name']) ?></td>
          <td class="actions">
            <form method="post" style="display:inline-flex;">
              <input type="hidden" name="action" value="rename">
              <input type="hidden" name="id" value="<?= (int)$tag['id'] ?>">
              <input type="text" name="new_name" placeholder="Neuer Name" required>
              <button class="btn btn-outline">✏️</button>
            </form>
            <form method="post" onsubmit="return confirm('Tag wirklich löschen?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$tag['id'] ?>">
              <button class="btn btn-outline">🗑️</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</main>

<footer>
  <div>Medien-Datenbank · <span>Tags verwalten</span> · Stil angepasst an Hauptdesign</div>
</footer>

</body>
</html>

