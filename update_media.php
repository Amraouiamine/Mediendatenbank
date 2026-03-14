<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/util.php';

$pdo = DB::conn();

$meId    = (int)($_SESSION['user_id'] ?? 0);
$role    = (string)($_SESSION['role'] ?? '');
$isAdmin = ($role === 'admin');

if (!$meId) {
    echo 'Bitte einloggen.';
    exit;
}

$mediaId = (int)($_GET['id'] ?? 0);
if ($mediaId <= 0) {
    echo 'Ungültige Medien-ID.';
    exit;
}

$stmt = $pdo->prepare('SELECT user_id FROM media WHERE id = ?');
$stmt->execute([$mediaId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    echo 'Medium nicht gefunden.';
    exit;
}

$ownerId = (int)$row['user_id'];
if (!$isAdmin && $ownerId !== $meId) {
    echo 'Du darfst dieses Medium nicht bearbeiten.';
    exit;
}

if (
    empty($_SESSION['csrf_edit_media']) ||
    empty($_POST['csrf']) ||
    !hash_equals($_SESSION['csrf_edit_media'], $_POST['csrf'])
) {
    echo 'Ungültiges CSRF-Token.';
    exit;
}
unset($_SESSION['csrf_edit_media']);

$name = trim((string)($_POST['name'] ?? ''));
$desc = trim((string)($_POST['description'] ?? ''));
$type = trim((string)($_POST['type'] ?? ''));
$tags = $_POST['tags'] ?? [];

if ($name === '') {
    echo 'Titel darf nicht leer sein.';
    exit;
}
if ($type === '') {
    $type = 'Sonstiges';
}

$u = $pdo->prepare('UPDATE media SET name = ?, description = ?, type = ? WHERE id = ?');
$u->execute([$name, $desc, $type, $mediaId]);

$pdo->prepare('DELETE FROM media_tags WHERE media_id = ?')->execute([$mediaId]);
if (is_array($tags)) {
    $ins = $pdo->prepare('INSERT INTO media_tags (media_id, tag_id) VALUES (?, ?)');
    foreach ($tags as $tid) {
        $tid = (int)$tid;
        if ($tid > 0) {
            $ins->execute([$mediaId, $tid]);
        }
    }
}

header('Location: gallery.php');
exit;
