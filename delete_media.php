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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'Ungültige Methode.';
    exit;
}

$mediaId = (int)($_POST['id'] ?? 0);
$csrf    = (string)($_POST['csrf'] ?? '');

if ($mediaId <= 0) {
    echo 'Ungültige Medien-ID.';
    exit;
}

if (
    empty($_SESSION['csrf_delete_media']) ||
    !hash_equals($_SESSION['csrf_delete_media'], $csrf)
) {
    echo 'Ungültiges CSRF-Token.';
    exit;
}

$stmt = $pdo->prepare('SELECT user_id, file_path FROM media WHERE id = ?');
$stmt->execute([$mediaId]);
$media = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$media) {
    echo 'Medium nicht gefunden.';
    exit;
}

$ownerId = (int)$media['user_id'];
if (!$isAdmin && $ownerId !== $meId) {
    echo 'Du darfst dieses Medium nicht löschen.';
    exit;
}

if (!empty($media['file_path'])) {
    $abs = __DIR__ . '/' . $media['file_path'];
    if (is_file($abs)) {
        @unlink($abs);
    }
}

$pdo->prepare('DELETE FROM media_tags WHERE media_id = ?')->execute([$mediaId]);

$pdo->prepare('DELETE FROM media WHERE id = ?')->execute([$mediaId]);

header('Location: gallery.php');
exit;

